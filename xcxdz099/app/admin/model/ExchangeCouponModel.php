<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;
use think\facade\Db;

/**
 * 产品兑换券（券模板）
 *
 * 后台创建，兑换范围锁定为某一个商品/服务/活动；由管理员手动发放给用户，
 * 用户小程序端用券兑换生成 0 元订单。兑换后不可取消、不可退款。
 *
 * 表：cmf_shop_exchange_coupon
 * 用户持有的券：cmf_shop_exchange_coupon_user（ExchangeCouponUserModel）
 */
class ExchangeCouponModel extends BaseModel
{
    use SoftDeleteTrait;

    protected $name = 'shop_exchange_coupon';

    protected $defaultSoftDelete = 0;

    /** 兑换范围：商品 */
    const TYPE_GOODS = 1;
    /** 兑换范围：服务 */
    const TYPE_SERVICE = 2;
    /** 兑换范围：活动 */
    const TYPE_ACTIVITY = 3;

    protected $timeFields = [
        'start_time' => 'Y-m-d',
        'end_time'   => 'Y-m-d',
    ];

    public function getTypeDescAttr($value, $data)
    {
        return self::typeDesc((int)$data['type']);
    }

    public static function typeDesc(int $type = 0): string
    {
        $arr = [self::TYPE_GOODS => '商品', self::TYPE_SERVICE => '服务', self::TYPE_ACTIVITY => '活动'];
        return $arr[$type] ?? '';
    }

    /**
     * 各兑换范围对应的模型与名称字段
     *
     * @return array{model:class-string,name_field:string,image_field:string}
     */
    public static function targetMeta(int $type): array
    {
        switch ($type) {
            case self::TYPE_SERVICE:
                return ['model' => ServiceModel::class, 'name_field' => 'name', 'image_field' => 'image'];
            case self::TYPE_ACTIVITY:
                return ['model' => ActivityModel::class, 'name_field' => 'name', 'image_field' => 'image'];
            default:
                return ['model' => GoodsModel::class, 'name_field' => 'goods_name', 'image_field' => 'image'];
        }
    }

    /**
     * 读取兑换目标（商品/服务/活动）
     *
     * @return array|null
     */
    public static function findTarget(int $type, int $targetId)
    {
        if ($targetId <= 0) {
            return null;
        }
        $meta = self::targetMeta($type);
        $modelClass = $meta['model'];
        $row = (new $modelClass())->where('id', $targetId)->find();
        return empty($row) ? null : $row;
    }

    /**
     * 兑换目标下拉数据（后台选择券范围用）
     *
     * @param int    $type    1商品 2服务 3活动
     * @param string $keyword 关键词
     */
    public static function targetOptions(int $type, string $keyword = '', int $limit = 300): array
    {
        $meta = self::targetMeta($type);
        $modelClass = $meta['model'];
        $nameField  = $meta['name_field'];

        $query = (new $modelClass())->field('id,' . $nameField . ' as name,' . $meta['image_field'] . ' as image');
        if ($keyword !== '') {
            $query->where($nameField, 'like', '%' . $keyword . '%');
        }
        $rows = $query->order('id desc')->limit($limit)->select()->toArray();

        return array_map(function ($row) {
            return [
                'id'    => (int)$row['id'],
                'name'  => (string)$row['name'],
                'image' => (string)($row['image'] ?? ''),
            ];
        }, $rows);
    }

    /**
     * 发放兑换券给指定用户
     *
     * @param array $coupon  券模板数据
     * @param array $userIds 接收人ID
     * @param int   $qty     每人张数
     * @return int 实际发放张数
     */
    public static function grant(array $coupon, array $userIds, int $qty = 1, int $fromUserId = 0): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds) || $qty <= 0) {
            return 0;
        }

        $now = time();
        $rows = [];
        foreach ($userIds as $userId) {
            for ($i = 0; $i < $qty; $i++) {
                $rows[] = [
                    'coupon_id'    => (int)$coupon['id'],
                    'user_id'      => $userId,
                    'from_user_id' => $fromUserId,
                    'status'       => ExchangeCouponUserModel::STATUS_UNUSED,
                    'name'         => $coupon['name'],
                    'type'         => (int)$coupon['type'],
                    'target_id'    => (int)$coupon['target_id'],
                    'target_name'  => $coupon['target_name'],
                    'target_image' => $coupon['target_image'],
                    'start_time'   => (int)$coupon['start_time'],
                    'end_time'     => (int)$coupon['end_time'],
                    'create_time'  => $now,
                ];
            }
        }

        $total = 0;
        foreach (array_chunk($rows, 300) as $chunk) {
            $total += (new ExchangeCouponUserModel())->insertAll($chunk);
        }

        if ($total > 0) {
            Db::name('shop_exchange_coupon')->where('id', $coupon['id'])->inc('send_count', $total)->update();
        }

        return $total;
    }
}
