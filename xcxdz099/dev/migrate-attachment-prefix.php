<?php
declare(strict_types=1);

/**
 * 将数据库中的旧附件 key 迁移到 qingshanhui 前缀。
 *
 * 默认只执行检查。确认目标文件齐全后，使用 --apply 写入数据库并补齐订单二维码。
 */
$projectRoot = dirname(__DIR__);
$environment = parse_ini_file($projectRoot . DIRECTORY_SEPARATOR . '.env');
if ($environment === false) {
    fwrite(STDERR, "读取 .env 失败。\n");
    exit(1);
}

$databaseHost = $environment['DATABASE_HOSTNAME'] ?? '127.0.0.1';
$databaseName = $environment['DATABASE_DATABASE'] ?? '';
$databaseUser = $environment['DATABASE_USERNAME'] ?? '';
$databasePassword = $environment['DATABASE_PASSWORD'] ?? '';
$databasePort = $environment['DATABASE_HOSTPORT'] ?? '3306';
$uploadPrefix = trim((string)($environment['UPLOAD_PATH_PREFIX'] ?? 'qingshanhui'), '/\\');

if ($uploadPrefix === '' || strpos($uploadPrefix, '..') !== false) {
    fwrite(STDERR, "UPLOAD_PATH_PREFIX 配置无效。\n");
    exit(1);
}

$uploadRoot = $projectRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'upload';
$privateCertificateRoot = $projectRoot . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'certificates';
$applyChanges = in_array('--apply', $argv, true);

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseHost . ';port=' . $databasePort . ';dbname=' . $databaseName . ';charset=utf8mb4',
        $databaseUser,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Throwable $exception) {
    fwrite(STDERR, "数据库连接失败，请核对 .env。\n");
    exit(1);
}

/**
 * 将旧 OSS、UEditor 和本地附件地址统一转换成带项目目录前缀的 key。
 *
 * @param string $value 数据库字段原值
 * @param string $prefix 项目附件前缀
 * @return string 转换后的字段值
 */
function normalizeAttachmentValue(string $value, string $prefix): string
{
    // JSON 中可能用反斜杠转义斜杠，先统一成普通 URL 路径格式。
    $value = str_replace('\\/', '/', $value);

    // OSS URL 只保留对象路径，图片处理参数不属于本地文件路径。
    $value = preg_replace_callback(
        "~(?:https?:)?//oss\\.ausite\\.cn/([^?&\\s\\\"'<>]+)(?:\\?[^&\\s\\\"'<>]*)?~i",
        function (array $matches): string {
            return ltrim($matches[1], '/\\');
        },
        $value
    );

    // 旧站 UEditor URL 转成当前附件目录下的对象 key。
    $value = preg_replace(
        '~https?://xcxdz099\\.zhenwen\\.net/ueditor/~i',
        'ueditor/',
        $value
    );

    // 富文本中以斜杠开头的 UEditor 路径改为相对 upload key。
    $quotedPrefix = preg_quote($prefix, '~');
    $value = preg_replace(
        '~(?<!' . $quotedPrefix . ')/ueditor/~i',
        'ueditor/',
        $value
    );

    // 为原有附件、二维码和 UEditor key 增加项目级目录前缀。
    $value = preg_replace_callback(
        '~(?<![A-Za-z0-9_/])((?:xcxdz099/(?:admin|default|wxapp)/|ueditor/|qr_code/|wx_qrcode/)[A-Za-z0-9_.%/-]*[A-Za-z0-9_.%-])~i',
        function (array $matches) use ($prefix): string {
            return $prefix . '/' . $matches[1];
        },
        $value
    );

    return $value;
}

/**
 * 检查字段值中的附件 key 是否有本地文件副本。
 *
 * @param string $value 已转换的字段值
 * @param string $uploadRoot 公开附件目录
 * @param string $privateCertificateRoot 私有证书目录
 * @param array<string, bool> $missing 缺失附件集合
 * @return void
 */
function collectMissingAssets(string $value, string $uploadRoot, string $privateCertificateRoot, string $prefix, array &$missing): void
{
    preg_match_all(
        '~(' . preg_quote($prefix, '~') . '/(?:xcxdz099/(?:admin|default|wxapp)/|admin/|default/|wxapp/|ueditor/|qr_code/|wx_qrcode/)[A-Za-z0-9_.%/-]*[A-Za-z0-9_.%-])~i',
        $value,
        $matches
    );

    foreach ($matches[1] as $assetKey) {
        if (strtolower(pathinfo($assetKey, PATHINFO_EXTENSION)) === 'pem') {
            $filePath = $privateCertificateRoot . DIRECTORY_SEPARATOR . basename($assetKey);
        } else {
            $filePath = $uploadRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $assetKey);
        }

        // 订单二维码会在正式应用迁移时按订单号重新生成。
        if (!is_file($filePath) && strpos($assetKey, $prefix . '/qr_code/') !== 0) {
            $missing[$assetKey] = true;
        }
    }
}

/**
 * 为历史服务和活动订单补生成本地核销二维码。
 *
 * @param PDO $pdo 当前数据库连接
 * @param string $uploadRoot 公开附件目录
 * @param string $prefix 项目附件前缀
 * @return int 新生成的二维码数量
 */
function generateOrderQrcodes(PDO $pdo, string $uploadRoot, string $prefix): int
{
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'phpqrcode' . DIRECTORY_SEPARATOR . 'phpqrcode.php';

    $orderTypes = [
        'cmf_xc_service_order' => 1,
        'cmf_xc_activity_order' => 2,
    ];
    $generated = 0;

    foreach ($orderTypes as $tableName => $categoryType) {
        $query = $pdo->query("SELECT order_num, qr_code FROM `" . $tableName . "` WHERE qr_code IS NOT NULL AND qr_code <> ''");

        foreach ($query as $row) {
            $relativePath = normalizeAttachmentValue($row['qr_code'], $prefix);
            $expectedStart = $prefix . '/qr_code/';
            if (strpos($relativePath, $expectedStart) !== 0 || empty($row['order_num'])) {
                throw new RuntimeException('订单二维码路径或订单号无效。');
            }

            $targetPath = $uploadRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            if (is_file($targetPath)) {
                continue;
            }

            $targetDirectory = dirname($targetPath);
            if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
                throw new RuntimeException('创建二维码目录失败。');
            }

            \QRcode::png($row['order_num'] . '_' . $categoryType, $targetPath, 'L', 10, 1, false, 0xFFFFFF, 0x000000);
            if (!is_file($targetPath)) {
                throw new RuntimeException('生成订单二维码失败。');
            }
            $generated++;
        }
    }

    return $generated;
}

$columnQuery = $pdo->prepare(
    "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS " .
    "WHERE TABLE_SCHEMA = ? AND DATA_TYPE IN ('char','varchar','tinytext','text','mediumtext','longtext','json') " .
    'ORDER BY TABLE_NAME, ORDINAL_POSITION'
);
$columnQuery->execute([$databaseName]);
$updates = [];
$missingAssets = [];
$changedValues = 0;

foreach ($columnQuery as $column) {
    $tableName = $column['TABLE_NAME'];
    $columnName = $column['COLUMN_NAME'];
    $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
    $quotedColumn = '`' . str_replace('`', '``', $columnName) . '`';
    $where = $quotedColumn . " LIKE '%oss.ausite.cn%' OR " .
        $quotedColumn . " LIKE '%wjbdzoss.aulod.com%' OR " .
        $quotedColumn . " LIKE '%qingshanhui%' OR " .
        $quotedColumn . " LIKE '%xcxdz099%' OR " .
        $quotedColumn . " LIKE '%ueditor%' OR " .
        $quotedColumn . " LIKE '%qr_code%' OR " .
        $quotedColumn . " LIKE '%wx_qrcode%'";
    $query = $pdo->query('SELECT DISTINCT ' . $quotedColumn . ' FROM ' . $quotedTable . ' WHERE ' . $where);

    while (($oldValue = $query->fetchColumn()) !== false) {
        if (!is_string($oldValue)) {
            continue;
        }

        // 已确认失效的历史头像清空，避免继续请求旧 OSS 对象。
        if ($tableName === 'cmf_member' && $columnName === 'avatar' && (
            strpos($oldValue, 'b608baa45a1ee0bd7101b36366db420b.jpg') !== false ||
            strpos($oldValue, 'wjbdzoss.aulod.com/kf010/') !== false
        )) {
            $newValue = '';
        } else {
            $newValue = normalizeAttachmentValue($oldValue, $uploadPrefix);
        }

        // 既有 qingshanhui key 也逐条检查文件，避免只验证本次发生转换的路径。
        collectMissingAssets($newValue, $uploadRoot, $privateCertificateRoot, $uploadPrefix, $missingAssets);

        if ($newValue === $oldValue) {
            continue;
        }

        $updates[] = [$tableName, $columnName, $oldValue, $newValue];
        $changedValues++;
    }
}

echo '数据库字段值将变更 ' . $changedValues . ' 组。' . PHP_EOL;
echo '缺失的非二维码附件 ' . count($missingAssets) . ' 个。' . PHP_EOL;
foreach (array_keys($missingAssets) as $assetKey) {
    echo '缺失 key ' . $assetKey . PHP_EOL;
}

if ($missingAssets) {
    fwrite(STDERR, "附件文件不齐，请先补齐目标文件再执行迁移。\n");
    exit(2);
}

if (!$applyChanges) {
    echo "当前为检查模式。确认结果后使用 --apply 写入数据库。" . PHP_EOL;
    exit(0);
}

$generatedQrcodes = generateOrderQrcodes($pdo, $uploadRoot, $uploadPrefix);
$affectedRows = 0;
$pdo->beginTransaction();
try {
    foreach ($updates as $update) {
        [$tableName, $columnName, $oldValue, $newValue] = $update;
        $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
        $quotedColumn = '`' . str_replace('`', '``', $columnName) . '`';
        $statement = $pdo->prepare('UPDATE ' . $quotedTable . ' SET ' . $quotedColumn . ' = ? WHERE ' . $quotedColumn . ' = ?');
        $statement->execute([$newValue, $oldValue]);
        $affectedRows += $statement->rowCount();
    }

    // 移除旧插件注册数据，避免后台再次启用已经淘汰的 OSS 驱动。
    $pdo->exec("DELETE FROM cmf_hook_plugin WHERE plugin = 'Oss'");
    $pdo->exec("DELETE FROM cmf_plugin WHERE name = 'Oss'");
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

// 使用 ThinkCMF 方法同步存储选项并清除本地缓存。
define('CMF_ROOT', $projectRoot . DIRECTORY_SEPARATOR);
define('CMF_DATA', CMF_ROOT . 'data' . DIRECTORY_SEPARATOR);
define('APP_PATH', CMF_ROOT . 'app' . DIRECTORY_SEPARATOR);
define('WEB_ROOT', CMF_ROOT . 'public' . DIRECTORY_SEPARATOR);
require CMF_ROOT . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
$application = new \think\App();
$application->initialize();
cmf_set_option('storage', [
    'type' => 'Local',
    'storages' => [
        'Local' => [
            'name' => '服务器本地存储',
            'driver' => '',
        ],
    ],
], true);

// 清除所有 ThinkCMF 选项缓存，确保 PHP 请求立即读取新 key。
$optionNames = $pdo->query('SELECT option_name FROM cmf_option')->fetchAll(PDO::FETCH_COLUMN);
foreach ($optionNames as $optionName) {
    cache('cmf_options_' . $optionName, null);
}

echo '数据库迁移完成，更新行数 ' . $affectedRows . '。' . PHP_EOL;
echo '新生成历史订单二维码 ' . $generatedQrcodes . ' 张。' . PHP_EOL;
