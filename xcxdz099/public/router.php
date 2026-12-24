<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2019 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
// $Id$

if (is_file($_SERVER["DOCUMENT_ROOT"] . $_SERVER["SCRIPT_NAME"])) {
    return false;
}

// 本地开发兼容迁移前的图片链接，仅匹配旧目录和图片文件名。
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/upload/(xcxdz099/(?:admin/\d{8}|default/\d{8}|wxapp)/[\w-]+\.(?:jpe?g|png|gif|webp))$~iD', $path, $matches)) {
    $image = __DIR__ . '/upload/qingshanhui/' . $matches[1];
    if (is_file($image)) {
        header('Content-Type: ' . mime_content_type($image));
        header('Content-Length: ' . filesize($image));
        readfile($image);
        return true;
    }
}

$_SERVER["SCRIPT_FILENAME"] = __DIR__ . '/index.php';
require __DIR__ . "/index.php";
