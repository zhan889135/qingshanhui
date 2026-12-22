<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-present http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: kane <chengjin005@163.com>
// +----------------------------------------------------------------------
namespace app\user\controller;

use cmf\controller\HomeBaseController;
use cmf\lib\Upload;
use think\exception\HttpResponseException;
use think\Response;

/**
 * 百度编辑器文件上传处理控制器
 * Class Ueditor
 * @package app\asset\controller
 */
class UeditorController extends HomeBaseController
{

    private $stateMap = [ //上传状态映射表，国际化用户需考虑此处数据的国际化
        "SUCCESS", //上传成功标记，在UEditor中内不可改变，否则flash判断会出错
        "文件大小超出 upload_max_filesize 限制",
        "文件大小超出 MAX_FILE_SIZE 限制",
        "文件未被完整上传",
        "没有文件被上传",
        "上传文件为空",
        "ERROR_TMP_FILE" => "临时文件错误",
        "ERROR_TMP_FILE_NOT_FOUND" => "找不到临时文件",
        "ERROR_SIZE_EXCEED" => "文件大小超出网站限制",
        "ERROR_TYPE_NOT_ALLOWED" => "文件类型不允许",
        "ERROR_CREATE_DIR" => "目录创建失败",
        "ERROR_DIR_NOT_WRITEABLE" => "目录没有写权限",
        "ERROR_FILE_MOVE" => "文件保存时出错",
        "ERROR_FILE_NOT_FOUND" => "找不到上传文件",
        "ERROR_WRITE_CONTENT" => "写入文件内容错误",
        "ERROR_UNKNOWN" => "未知错误",
        "ERROR_DEAD_LINK" => "链接不可用",
        "ERROR_HTTP_LINK" => "链接不是http链接",
        "ERROR_HTTP_CONTENTTYPE" => "链接contentType不正确"
    ];

    /**
     * 初始化
     */
    public function initialize()
    {
        $adminId = cmf_get_current_admin_id();
        $userId = cmf_get_current_user_id();
        if (empty($adminId) && empty($userId)) {
            $this->error("非法上传！");
        }
    }

    /**
     * 处理上传处理
     */
    public function upload()
    {
//        error_reporting(E_ERROR);
//        header("Content-Type: text/html; charset=utf-8");

        $action = $this->request->param('action');

        switch ($action) {

            case 'config':
                $result = $this->ueditorConfig();
                break;

            /* 上传图片 */
            case 'uploadimage':
                $result = $this->ueditorUpload("image");
                break;
            /* 上传涂鸦 */
            case 'uploadscrawl':
                $result = $this->ueditorUpload("image");
                break;
            /* 上传视频 */
            case 'uploadvideo':
                $result = $this->ueditorUpload("video");
                break;
            /* 上传文件 */
            case 'uploadfile':
                $result = $this->ueditorUpload("file");
                break;

            /* 列出图片 */
            case 'listimage':
                $result = $this->_get_listimage();
                break;
            /* 列出文件 */
            case 'listfile':
                $result = "";
                break;

            /* 抓取远程文件 */
            case 'catchimage':
                $result = $this->_get_remote_image();
                break;

            default:
                $result = json_encode(['state' => '请求地址出错']);
                break;
        }

        /* 输出结果 */
        if (isset($_GET["callback"]) && false) {//TODO 跨域上传
            if (preg_match("/^[\w_]+$/", $_GET["callback"])) {
                echo htmlspecialchars($_GET["callback"]) . '(' . $result . ')';
            } else {
                echo json_encode([
                    'state' => 'callback参数不合法'
                ]);
            }
        } else {
            $response = Response::create(json_decode($result, true), 'json');
            throw new HttpResponseException($response);
        }
    }


    /**
     * 获取远程图片
     */
    private function _get_remote_image()
    {
        $source = $this->request->param('source/a'); // 强制解析为数组

        $item = [
            "state" => "",
            "url" => "",
            "size" => "",
            "title" => "",
            "original" => "",
            "source" => ""
        ];
        $date = date("Ymd");
        $uploadSetting = cmf_get_upload_setting();
        $uploadMaxFileSize = $uploadSetting['file_types']['image']['upload_max_filesize'];
        $uploadMaxFileSize = empty($uploadMaxFileSize) ? 2048 : $uploadMaxFileSize;//默认2M
        $allowedExts = explode(',', $uploadSetting['file_types']['image']['extensions']);
        // 在线抓取图片和编辑器上传图片统一保存在项目专属附件目录。
        $uploadPrefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($uploadPrefix === '') {
            $uploadPrefix = 'qingshanhui';
        }
        $relativeDirectory = $uploadPrefix . '/ueditor/' . $date;
        $strSavePath = WEB_ROOT . 'upload' . DIRECTORY_SEPARATOR .
            str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory) . DIRECTORY_SEPARATOR;
        //远程抓取图片配置
        $config = [
            "savePath" => $strSavePath,
            "allowFiles" => $allowedExts,
            "maxSize" => $uploadMaxFileSize
        ];

        $storage_setting = cmf_get_cmf_settings('storage');
        $qiniu_domain = is_array($storage_setting) ? ($storage_setting['Qiniu']['domain'] ?? '') : '';
        $no_need_domains = $qiniu_domain ? [$qiniu_domain] : [];

        $list = [];
        foreach ($source as $imgUrl) {
            $host = str_replace(['http://', 'https://'], '', $imgUrl);
            $host = explode('/', $host);
            $host = $host[0];
            if (in_array($host, $no_need_domains)) {
                continue;
            }
            $return_img = $item;
            $return_img['source'] = $imgUrl;
            $imgUrl = str_replace("&amp;", "&", $imgUrl);
            //http开头验证
            if (strpos($imgUrl, "http") !== 0) {
                $return_img['state'] = $this->stateMap['ERROR_HTTP_LINK'];
                array_push($list, $return_img);
                continue;
            }

            // ========== 使用CURL替代readfile/get_headers 解决秀米403防盗链 ==========
            $ch = curl_init($imgUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // 跟随302跳转
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 25);
            // 模拟浏览器UA，解决秀米防盗链拦截【关键】
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_REFERER, 'https://xiumi.us/');
            $imgData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            curl_close($ch);

            if ($httpCode != 200 || empty($imgData)) {
                $return_img['state'] = $this->stateMap['ERROR_DEAD_LINK'];
                array_push($list, $return_img);
                continue;
            }

            // 修正ContentType判断逻辑（原代码写反导致全部拦截）
            if (!strstr($contentType, 'image/')) {
                $return_img['state'] = $this->stateMap['ERROR_HTTP_CONTENTTYPE'];
                array_push($list, $return_img);
                continue;
            }

            //大小验证
            $uriSize = strlen($imgData);
            $allowSize = 1024 * $config['maxSize'];
            if ($uriSize > $allowSize) {
                $return_img['state'] = $this->stateMap['ERROR_SIZE_EXCEED'];
                array_push($list, $return_img);
                continue;
            }

            // 获取图片后缀，兼容无后缀动态图片地址
            $ext = 'jpg';
            if (preg_match('/image\/(png|jpeg|jpg|gif|bmp|webp)/i', $contentType, $mt)) {
                $ext = strtolower($mt[1]);
                if ($ext == 'jpeg') $ext = 'jpg';
            }
            $file = uniqid() . "." . $ext;
            $savePath = $config['savePath'];
            $tmpName = $savePath . $file;

            //创建保存位置
            if (!file_exists($savePath)) {
                mkdir($savePath, 0777, true);
            }

            $file_write_result = file_put_contents($tmpName, $imgData);

            if ($file_write_result) {
                // ================== 修复：返回浏览器可访问URL，不能返回物理路径 ==================
                $webPath = '/upload/' . $relativeDirectory . '/' . $file;

                $return_img['state'] = 'SUCCESS';
                $return_img['url'] = $webPath;
                array_push($list, $return_img);

                //【预留】七牛云上传逻辑，后续开启云存储在这里扩展
                /*
                if (config('FILE_UPLOAD_TYPE') == 'Qiniu') {

                }
                */
            } else {
                $return_img['state'] = $this->stateMap['ERROR_WRITE_CONTENT'];
                array_push($list, $return_img);
            }
        }

        return json_encode([
            'state' => count($list) ? 'SUCCESS' : 'ERROR',
            'list' => $list
        ]);
    }

    /**
     * 文件上传
     * @param string $fileType 文件类型
     * @return string
     */
    private function ueditorUpload($fileType = 'image')
    {
        $uploader = new Upload();
        $uploader->setFileType($fileType);
        $uploader->setFormName('upfile');
        // UEditor 图片、视频和文件都集中到 qingshanhui/ueditor。
        $uploader->setUploadApp('ueditor');
        $result = $uploader->upload();

        if ($result === false) {
            return json_encode([
                'state' => $uploader->getError()
            ]);
        } else {
            return json_encode([
                'state' => 'SUCCESS',
                'url' => $result['url'],
                'title' => $result['name'],
                'original' => $result['name']
            ]);
        }

    }

    /**
     * 获取百度编辑器配置
     */
    private function ueditorConfig()
    {
        $config_text = preg_replace("/\/\*[\s\S]+?\*\//", "", file_get_contents(WEB_ROOT . "static/js/ueditor/config.json"));
        $config = json_decode($config_text, true);
        $upload_setting = cmf_get_upload_setting();

        // UEditor 客户端配置也使用相同的项目附件前缀。
        $uploadPrefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($uploadPrefix === '') {
            $uploadPrefix = 'qingshanhui';
        }
        $ueditorPath = '/upload/' . $uploadPrefix . '/ueditor/';
        $config['imagePathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['scrawlPathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['snapscreenPathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['catcherPathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['videoPathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['filePathFormat'] = $ueditorPath . '{yyyy}{mm}{dd}/{time}{rand:6}';
        $config['imageManagerListPath'] = $ueditorPath;
        $config['fileManagerListPath'] = $ueditorPath;

        $config['imageMaxSize'] = $upload_setting['file_types']['image']['upload_max_filesize'] * 1024;
        $config['imageAllowFiles'] = array_map([$this, 'ueditorExtension'], explode(",", $upload_setting['file_types']['image']['extensions']));
        $config['scrawlMaxSize'] = $upload_setting['file_types']['image']['upload_max_filesize'] * 1024;
//
        $config['catcherMaxSize'] = $upload_setting['file_types']['image']['upload_max_filesize'] * 1024;
        $config['catcherAllowFiles'] = array_map([$this, 'ueditorExtension'], explode(",", $upload_setting['file_types']['image']['extensions']));

        $config['videoMaxSize'] = $upload_setting['file_types']['video']['upload_max_filesize'] * 1024;
        $config['videoAllowFiles'] = array_map([$this, 'ueditorExtension'], explode(",", $upload_setting['file_types']['video']['extensions']));

        $config['fileMaxSize'] = $upload_setting['file_types']['file']['upload_max_filesize'] * 1024;
        $config['fileAllowFiles'] = array_map([$this, 'ueditorExtension'], explode(",", $upload_setting['file_types']['file']['extensions']));

        return json_encode($config);
    }

    /**
     * 格式化后缀
     * @param $str
     * @return string
     */
    private function ueditorExtension($str)
    {
        return "." . trim($str, '.');
    }

    /**
     * 自定义函数-图片在线管理
     */
    private function _get_listimage()
    {
        $allowFiles = array(".gif", ".png", ".jpg", ".jpeg", ".bmp"); //文件允许格式
        $listSize = 3000; //文件大小限制，单位KB
        //图片路径
        $path = 'upload';  //htdocs/app/user/controller 线上地址
        $allowFiles = substr(str_replace(".", "|", join("", $allowFiles)), 1);

        /* 获取参数 */
        $size = isset($_GET['size']) ? htmlspecialchars($_GET['size']) : $listSize;
        $start = isset($_GET['start']) ? htmlspecialchars($_GET['start']) : 0;
        $end = $start + $size;

        /* 获取文件列表 */
        $path = $_SERVER['DOCUMENT_ROOT'] . (substr($path, 0, 1) == "/" ? "" : "/") . $path;

        $files = $this->getfiles($path, $allowFiles);
        if (!count($files)) {
            return json_encode(array(
                "state" => "no match file",
                "list" => array(),
                "start" => $start,
                "total" => count($files)
            ));
        }

        /* 获取指定范围的列表 */
        $len = count($files);
        for ($i = min($end, $len) - 1, $list = array(); $i < $len && $i >= 0 && $i >= $start; $i--) {

            $list[] = $files[$i];
        }

        /* 返回数据 */
        $result = array(
            "state" => "SUCCESS",
            "list" => $list,
            "start" => $start,
            "total" => count($files)
        );

        return json_encode($result);
    }

    /**
     * 自定义函数-遍历获取目录下的指定类型的文件
     */
    private function getfiles($path, $allowFiles, &$files = [])
    {
        if (!is_dir($path)) return null;
        if (substr($path, strlen($path) - 1) != '/') $path .= '/';
        $handle = opendir($path);
        while (false !== ($file = readdir($handle))) {
            if ($file != '.' && $file != '..') {
                $path2 = $path . $file;
                if (is_dir($path2)) {
                    $this->getfiles($path2, $allowFiles, $files);
                } else {
                    if (preg_match("/\.(" . $allowFiles . ")$/i", $file)) {
                        $files[] = [
                            'url' => substr($path2, strlen($_SERVER['DOCUMENT_ROOT'])),
                            'mtime' => filemtime($path2)
                        ];
                    }
                }
            }
        }
        return $files;
    }
}
