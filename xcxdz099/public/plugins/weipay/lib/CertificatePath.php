<?php
namespace plugins\weipay\lib;

/**
 * 微信支付证书路径处理类，证书统一保存在站点公开目录之外。
 */
class CertificatePath
{
    /**
     * 根据数据库保存的路径，取得私有目录中的证书绝对路径。
     *
     * @param string|null $configuredPath 数据库中保存的附件路径
     * @return string 证书绝对路径，路径为空时返回空字符串
     */
    public static function resolve($configuredPath): string
    {
        $normalizedPath = str_replace('\\', '/', trim((string)$configuredPath));
        $fileName = basename($normalizedPath);

        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return '';
        }

        return root_path() . 'private/certificates/' . $fileName;
    }

    /**
     * 将后台上传到公开上传目录的证书移入私有目录。
     *
     * @param string|null $configuredPath 数据库中保存的附件路径
     * @return bool 私有证书已存在或成功移入时返回 true
     */
    public static function moveToPrivate($configuredPath): bool
    {
        $relativePath = trim(str_replace('\\', '/', (string)$configuredPath), '/');
        if ($relativePath === '') {
            return false;
        }

        $pathParts = explode('/', $relativePath);
        if (in_array('..', $pathParts, true)) {
            return false;
        }

        $privatePath = self::resolve($relativePath);
        if ($privatePath === '') {
            return false;
        }

        if (is_file($privatePath)) {
            return true;
        }

        $uploadRoot = realpath(root_path() . 'public/upload');
        if ($uploadRoot === false) {
            return false;
        }

        $sourcePath = realpath(root_path() . 'public/upload/' . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($sourcePath === false || !is_file($sourcePath)) {
            return false;
        }

        $uploadPrefix = rtrim($uploadRoot, '/\\') . DIRECTORY_SEPARATOR;
        if (strncasecmp($sourcePath, $uploadPrefix, strlen($uploadPrefix)) !== 0) {
            return false;
        }

        $privateDirectory = dirname($privatePath);
        if (!is_dir($privateDirectory) && !mkdir($privateDirectory, 0750, true) && !is_dir($privateDirectory)) {
            return false;
        }

        if (@rename($sourcePath, $privatePath)) {
            return true;
        }

        if (!@copy($sourcePath, $privatePath)) {
            return false;
        }

        return @unlink($sourcePath) && is_file($privatePath);
    }
}
