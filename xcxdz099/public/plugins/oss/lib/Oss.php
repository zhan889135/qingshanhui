<?php

namespace plugins\oss\lib;


use OSS\OssClient;
use think\facade\Cache;

class Oss
{

    private $config;

    private $storageRoot;

    /**
     * @var \plugins\oss\AilPayPlugin
     */
    private $plugin;

    /**
     * Oss constructor.
     * @param $config
     */
    public function __construct($config)
    {
        $pluginClass = cmf_get_plugin_class('Oss');

        $this->plugin = new $pluginClass();
        $this->config = $this->plugin->getConfig();
        $akConfig = $this->getAliAk();
        $this->config['accessKey'] = $akConfig[0];
        $this->config['secretKey'] = $akConfig[1];
        $this->storageRoot = $this->config['protocol'] . '://' . $this->config['domain'] . '/';
    }

    //扩展阿里云存储插件，将ak 从接口中获取
    public function getAliAk()
    {
        $ak_res = Cache::get('ali_ak');
        if (!$ak_res) {
            $data = $this->api_request("https://wjbopen.aejust.com/api/openapi/common/getAliOssConfig");
            $result = $this->decrypt_ecb($data['data']);
            $ak_res = explode("|", $result);
            Cache::set('ali_ak', $ak_res, 3600);
        }
        return $ak_res;
    }

    /**
     * AES-256-ECB 解密
     * @param $text
     * @return string
     */
    function decrypt_ecb($text)
    {
        $key = 'wjbabc123jjjjj888888';
        $decodeText = base64_decode($text);
        return openssl_decrypt($decodeText, 'AES-256-ECB', $key, 1);
    }

    function api_request($url, $params = [])
    {
        //初始化
        $curl = curl_init();
        //设置抓取的url
        curl_setopt($curl, CURLOPT_URL, $url);
        //设置头文件的信息作为数据流输出
        curl_setopt($curl, CURLOPT_HEADER, 0);
        //设置获取的信息以文件流的形式返回，而不是直接输出。
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        //设置post方式提交
        curl_setopt($curl, CURLOPT_POST, 1);

        $token = session('token');

        curl_setopt($curl, CURLOPT_HTTPHEADER, ["XX-Token: $token"]);
        //设置post数据
        curl_setopt($curl, CURLOPT_POSTFIELDS, $params);
        //执行命令
        $data = curl_exec($curl);
        //关闭URL请求
        curl_close($curl);
        //显示获得的数据

        return json_decode($data, true);
    }

    /**
     * 文件上传
     * @param string $file 上传文件路径
     * @param string $filePath 文件路径相对于upload目录
     * @param string $fileType 文件类型,image,video,audio,file
     * @param array $param 额外参数
     * @return mixed
     */
    public function upload($file, $filePath, $fileType = 'image', $param = null)
    {
        $accessKeyId = $this->config['accessKey'];
        $accessKeySecret = $this->config['secretKey'];
        $endpoint = 'http://oss-cn-beijing.aliyuncs.com';
        $bucket = $this->config['bucket'];

        // 文件名称
        $object = $file;

        $ossClient = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
        $ossClient->uploadFile($bucket, $object, $filePath);

        $previewUrl = $fileType == 'image' ? $this->getPreviewUrl($file) : $this->getFileDownloadUrl($file);
        $url = $fileType == 'image' ? $this->getImageUrl($file) : $this->getFileDownloadUrl($file);

        return [
            'preview_url' => $previewUrl,
            'url' => $url,
        ];
    }

    /**
     * 获取图片预览地址
     * @param string $file
     * @param string $style
     * @return mixed
     */
    public function getPreviewUrl($file, $style = 'watermark')
    {
        $url = $this->getUrl($file, $style);

        return $url;
    }

    /**
     * 获取图片地址
     * @param string $file
     * @param string $style
     * @return mixed
     */
    public function getImageUrl($file, $style = 'watermark')
    {
        $config = $this->config;
        $url = $this->storageRoot . $file;

        if (!empty($style)) {
            $url = $url . $config['style_separator'] . $style;
        }

        return $url;
    }

    /**
     * 获取文件地址
     * @param string $file
     * @param string $style
     * @return mixed
     */
    public function getUrl($file, $style = '')
    {
        $config = $this->config;
        $url = $this->storageRoot . $file;

        if (!empty($style)) {
            $url = $url . $config['style_separator'] . $style;
        }

        return $url;
    }

    /**
     * 获取文件下载地址
     * @param string $file
     * @param int $expires
     * @return mixed
     */
    public function getFileDownloadUrl($file, $expires = 3600)
    {
        return $this->storageRoot . $file;
    }

    /**
     * 获取云存储域名
     * @return mixed
     */
    public function getDomain()
    {
        return $this->config['domain'];
    }

    /**
     * 获取文件相对上传目录路径
     * @param string $url
     * @return mixed
     */
    public function getFilePath($url)
    {
        $parsedUrl = parse_url($url);

        if (!empty($parsedUrl['path'])) {
            $url = ltrim($parsedUrl['path'], '/\\');
            $config = $this->config;
            $styleSeparator = $config['style_separator'];

            $styleSeparatorPosition = strpos($url, $styleSeparator);
            if ($styleSeparatorPosition !== false) {
                $url = substr($url, 0, strpos($url, $styleSeparator));
            }
        } else {
            $url = '';
        }

        return $url;
    }

}