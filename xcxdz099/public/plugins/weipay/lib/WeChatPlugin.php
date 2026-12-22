<?php

namespace plugins\weipay\lib;
include __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/CertificatePath.php';

use cmf\lib\Storage;
use Exception;
use think\facade\Log;
use WeChat\Contracts\BasicWeChat;
use WeChat\Oauth;
use WeChat\Script;
use WeMini\Crypt;
use WeMini\Qrcode;

class WeChatPlugin
{
    /**
     * @var array
     */
    public $wx_config;

    public function __construct()
    {
        //获取初始化信息
        $plugin_config = cmf_get_option('weipay');

        $this->wx_config = [
            //微信基本信息
            'token' => $plugin_config['wx_token'],
            'appid' => !empty($plugin_config['wx_mp_app_id']) ? $plugin_config['wx_mp_app_id'] : $plugin_config['wx_mini_app_id'],
            'appsecret' => !empty($plugin_config['wx_mp_app_secret']) ? $plugin_config['wx_mp_app_secret'] : $plugin_config['wx_mini_app_secret'],
            'encodingaeskey' => $plugin_config['wx_encodingaeskey'],
            // 配置商户支付参数
            'mch_id' => $plugin_config['wx_mch_id'],
            'mch_key' => $plugin_config['wx_v2_mch_secret_key'],
            // 配置商户支付双向证书目录 （p12 | key,cert 二选一，两者都配置时p12优先）
            //	'ssl_p12'        => __DIR__ . DIRECTORY_SEPARATOR . 'cert' . DIRECTORY_SEPARATOR . '1332187001_20181030_cert.p12',
            'ssl_key' => CertificatePath::resolve($plugin_config['wx_mch_secret_cert']),
            'ssl_cer' => CertificatePath::resolve($plugin_config['wx_mch_public_cert_path']),
            // 将微信接口缓存放在运行目录，避免站点静态访问。
            'cache_path' => runtime_path() . 'wechat',
        ];
    }

    /**
     * 小程序授权登录
     * @param $code | code
     * @return array 返回参数 code=1 成功
     * @throws \WeChat\Exceptions\LocalCacheException
     */
    public function wxAppLogin($code): array
    {
        if (empty($code)) return ['code' => 0, 'msg' => 'code不能为空', 'data' => ''];

        $mini = new Crypt($this->wx_config);

        $data = $mini->session($code);
        if (empty($data) || empty($data['openid'])) return ['code' => 0, 'msg' => '授权失败!', 'data' => ''];

        return ['code' => 1, 'msg' => '成功!', 'data' => $data];
    }

    /**
     * 小程序授权手机号
     * @param $code | code
     * @param $iv | iv
     * @param $encrypted_data | encrypted_data
     * @return array 返回参数 code=1 成功
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     */
    public function wxAppPhone($code, $iv, $encrypted_data): array
    {
        if (empty($code)) return ['code' => 0, 'msg' => 'code不能为空', 'data' => ''];
        if (empty($iv)) return ['code' => 0, 'msg' => 'iv不能为空', 'data' => ''];
        if (empty($encrypted_data)) return ['code' => 0, 'msg' => 'encrypted_data不能为空', 'data' => ''];

        $mini = new Crypt($this->wx_config);

        $data = $mini->userInfo($code, $iv, $encrypted_data);
        if (empty($data) || empty($data['openid'])) return ['code' => 0, 'msg' => '授权失败!', 'data' => ''];

        return ['code' => 1, 'msg' => '成功!', 'data' => $data];
    }

    /**
     * 使用小程序登录凭证获取用户身份，再使用一次性的手机号授权码换取手机号。
     * 小程序登录始终使用小程序凭证，避免后台公众号配置覆盖小程序 AppID。
     */
    public function wxAppPhoneByCode(string $code, string $phoneCode): array
    {
        $pluginConfig = cmf_get_option('weipay');
        $miniConfig = $this->wx_config;
        $miniConfig['appid'] = $pluginConfig['wx_mini_app_id'] ?? '';
        $miniConfig['appsecret'] = $pluginConfig['wx_mini_app_secret'] ?? '';

        $mini = new Crypt($miniConfig);
        $session = $mini->session($code);
        if (empty($session['openid'])) {
            throw new \WeChat\Exceptions\InvalidResponseException(
                '微信登录凭证无效',
                (int) ($session['errcode'] ?? 0)
            );
        }

        // SDK 负责 access token 的获取和缓存。手机号仅从微信服务端返回值读取。
        $phoneResponse = $mini->getPhoneNumber($phoneCode);
        $phone = $phoneResponse['phone_info']['purePhoneNumber'] ?? '';
        if ($phone === '') {
            return ['code' => 0, 'msg' => '微信未返回授权手机号，请重新授权', 'data' => ''];
        }

        return ['code' => 1, 'msg' => '成功!', 'data' => [
            'openid' => $session['openid'],
            'unionid' => $session['unionid'] ?? '',
            'purePhoneNumber' => $phone,
        ]];
    }

    /**
     * H5授权登录
     * @param $code | code
     * @return array 返回参数 code=1 成功
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     */
    public function h5Login($code): array
    {
        if (empty($code)) return ['code' => 0, 'msg' => 'code不能为空', 'data' => ''];

        $WeChat = new Oauth($this->wx_config);

        $return = $WeChat->getOauthAccessToken($code);

        if (empty($return)) return ['code' => 0, 'msg' => '授权失败!', 'data' => ''];

        $h5_access_token = $return['access_token'];
        $openid = $return['openid'];

        $data = $WeChat->getUserInfo($h5_access_token, $openid);

        return ['code' => 1, 'msg' => '成功!', 'data' => $data];
    }

    /**
     * 获取公众号分享签名
     * @param $url | url
     * @return array 返回参数 code=1 成功
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     */
    public function getJsSign($url): array
    {
        $WeChat = new Script($this->wx_config);

        $data = $WeChat->getJsSign(urldecode($url));
        return ['code' => 1, 'msg' => '成功!', 'data' => $data];
    }

    /**
     * 小程序程序二维码
     * @param $scene | scene
     * @param $page | page
     * @param $type | type
     * @return array 返回参数 code=1 成功
     */
    public function wxQrcode($scene, string $page = 'pages/index/index', string $type = 'release'): array
    {
        // 微信码与普通附件共用项目专属目录前缀。
        $uploadPrefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($uploadPrefix === '') {
            $uploadPrefix = 'qingshanhui';
        }
        $relativeDirectory = $uploadPrefix . '/wx_qrcode/' . date('Ymd');
        $dir = WEB_ROOT . 'upload/' . $relativeDirectory;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = time() . rand(1000, 9999);
        $file_path = $relativeDirectory . '/' . $filename . '.jpg';
        $upload_path = $dir . '/' . $filename . '.jpg';

        $mini = new Qrcode($this->wx_config);
        try {
            //要打开的小程序版本。正式版为 release，体验版为 trial，开发版为 develop
            $result = $mini->createMiniScene($scene, $page, $type);
            file_put_contents($upload_path, $result);
            //上传Oss储存
            $storage = cmf_get_option('storage');
            $storageType = $storage['type'] ?? 'Local';
            $storageConfig = $storage['storages'][$storageType] ?? [];
            $storageDriver = new Storage($storageType, $storageConfig);
            $storageDriver->upload($file_path, $upload_path);

            // 本地驱动需要保留二维码文件，云驱动上传完成后删除临时源文件。
            if ($storageType !== 'Local' && is_file($upload_path)) {
                unlink($upload_path);
            }
        } catch (Exception $e) {
            return ['code' => 0, 'msg' => $e->getMessage(), 'data' => ''];
        }

        return ['code' => 1, 'msg' => '成功!', 'data' => $file_path];
    }

    /**
     * 公众号操作
     * @param array $wx_config | 公众号信息
     * @throws \WeChat\Exceptions\InvalidResponseException
     */
    public function operationWeChat(array $wx_config = []): \WeChat\Contracts\BasicPushEvent
    {
        if (empty($wx_config)) $wx_config = $this->wx_config;

        return new \WeChat\Contracts\BasicPushEvent($wx_config);
    }

    /**
     * 公众号操作获取个人信息
     * @param $openid | openid
     * @param array $wx_config | 公众号信息
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     */
    public function userInfoWeChat($openid, array $wx_config = []): array
    {
        if (empty($wx_config)) $wx_config = $this->wx_config;

        $User = new \WeChat\User($wx_config);

        return $User->getUserInfo($openid);
    }

    /**
     * 公众号模板消息
     * @param $data | 发送数据
     * @param array $wx_config | 公众号信息
     */
    public function sendTemplateByData($data, array $wx_config = [])
    {
        /*//模板ID
        $data['template_id'] = '';
        //用户openID
        $data['touser'] = 'openid';
        //关联小程序
        $data['miniprogram'] = [
            'appid' => 'wxfd8dd0fae75731b3',
            'pagepath' => 'pages/index/index',
        ];
        //模板数据
        $data['data'] = [
            "first" => [
                "value" => '',
            ],
            "keyword1" => [
                "value" => '',
            ],
            "keyword2" => [
                "value" => '',
            ],
            "remark" => [
                "value" => '',
            ],
        ];*/
        if (empty($wx_config)) $wx_config = $this->wx_config;

        try {
            $WeChat = new \WeChat\Template($wx_config);
            $res = $WeChat->send($data);
            Log::write($res, 'sendTemplateByOrderNum');
        } catch (\Exception $e) {
            Log::write($e->getMessage(), 'sendTemplateByOrderNum');
        }
    }

    /**
     * 小程序订阅消息
     * @param $data | 发送数据
     * @param array $wx_config | 小程序信息
     * @param string $miniprogram_state | 跳转小程序类型：developer为开发版；trial为体验版；formal为正式版；默认为正式版
     */
    public function sendSubscribeByData($data, array $wx_config = [], string $miniprogram_state = 'formal')
    {
        /*//模板ID
        $data['template_id'] = '';
        //用户openID
        $data['touser'] = 'openid';
        //跳转小程序页面
        $data['page'] = 'pages/index/index';
        //模板数据
        $data['data'] = [
            "first" => [
                "value" => '',
            ],
            "keyword1" => [
                "value" => '',
            ],
            "keyword2" => [
                "value" => '',
            ],
            "remark" => [
                "value" => '',
            ],
        ];*/
        if (empty($wx_config)) $wx_config = $this->wx_config;

        //跳转小程序类型：developer为开发版；trial为体验版；formal为正式版；默认为正式版
        $data['miniprogram_state'] = $miniprogram_state;

        try {
            $WeMini = new \WeMini\Newtmpl($wx_config);
            $res = $WeMini->send($data);
            Log::write($res, 'sendSubscribeByData');
        } catch (\Exception $e) {
            Log::write($e->getMessage(), 'sendSubscribeByData');
        }
    }

    /**
     * 公众号菜单自定义
     * @param $type | create 创建 delete 删除
     * @param array $data | 创建
     * @param array $wx_config | 公众号信息
     */
    public function menuByData($type, array $data = [], array $wx_config = [])
    {
        /*$data = [
            'button' => [
                [
                    'name' => '找人找活',
                    'type' => 'miniprogram',
                    'appid' =>'appid',
                    'pagepath' => 'pages/index/index'
                ],
            ],
        ];*/
        if (empty($wx_config)) $wx_config = $this->wx_config;

        try {
            $WeChat = new \WeChat\Menu($wx_config);
            if ($type == 'delete') {
                $res = $WeChat->delete();
            } else {
                $res = $WeChat->create($data);
            }

            Log::write($res, 'menuByData');
        } catch (\Exception $e) {
            Log::write($e->getMessage(), 'menuByData');
        }
    }

    /**
     * 新增其他类型永久素材
     * @param $filename | create 创建 delete 删除
     * @param $type | 类型
     * @param array $description | 创建
     * @param array $wx_config | 公众号信息
     */
    public function addMaterial($filename, $type = 'image', $description = [], array $wx_config = [])
    {
        if (empty($wx_config)) $wx_config = $this->wx_config;

        try {
            $WeChat = new \WeChat\Media($wx_config);
            $data = $WeChat->addMaterial($filename, $type, $description);

            return ['code' => 1, 'msg' => '成功!', 'data' => $data];
        } catch (\Exception $e) {
            return ['code' => 0, 'msg' => $e->getMessage(), 'data' => ''];
        }
    }

    /**
     * 订单发货
     * @param $order_sn : 订单编号，我们自己生成的订单编号
     * @param $openid : 用户openID
     * @param $item_desc : 物品信息 必填
     * @param int $logistics_type : 物流模式 1、实体物流配送采用快递公司进行实体物流配送形式 2、同城配送 3、虚拟商品，虚拟商品，例如话费充值，点卡等，无实体配送形式 4、用户自提
     * @param string $express_company : 物流公司编码  配合腾讯的物流公司编码数据表
     * @param string $tracking_no : 物流单号
     * @param string $receiver_contact : 顺丰是需要收货人手机号  15236182399
     * @param array $wx_config
     * @return array
     */
    public function uploadShippingInfo($order_sn, $openid, $item_desc, int $logistics_type = 1, string $express_company = '', string $tracking_no = '', string $receiver_contact = '', array $wx_config = []): array
    {
        if (empty($wx_config)) $wx_config = $this->wx_config;

        try {
            $shipping_list = [
                'tracking_no' => $tracking_no,              //物流单号，物流快递发货时必填
                'express_company' => $express_company,      //物流公司编码，快递公司ID，参见「查询物流公司编码列表」，物流快递发货时必填
                'item_desc' => $item_desc,                  //商品信息，例如：微信红包抱枕*1个  必填
            ];
            if ($express_company == 'SF') {
                if (empty($receiver_contact)) return ['code' => 0, 'msg' => '顺丰快递需填写收件人手机号'];
                $shipping_list['contact']['receiver_contact'] = substr_replace($receiver_contact, '****', -8, 4);
                //联系方式，当发货的物流公司为顺丰时，联系方式为必填，收件人或寄件人联系方式二选一
                //'receiver_contact' 收件人联系方式，收件人联系方式为，采用掩码传输，最后4位数字不能打掩码 示例值: `189****1234, 021-****1234, ****1234, 0**2-***1234, 0**2-******23-10, ****123-8008` 值限制: 0 ≤ value ≤ 1024 字段加密: 使用APIv3定义的方式加密
            }
            $param = [
                'order_key' => [
                    'order_number_type' => 2,
                    'mchid' => $this->wx_config['mch_id'],//商户号
                    'transaction_id' => $order_sn,
                ],
                'logistics_type' => $logistics_type,
                'delivery_mode' => 1,
                'shipping_list' => [$shipping_list],
                'upload_time' => date("c", time()),
                'payer' => [
                    'openid' => $openid
                ]
            ];

            $WeChat = new \WeMini\Shipping($wx_config);
            $data = $WeChat->upload($param);
            if (!empty($data) && $data['errcode'] == 0) {
                return ['code' => 1, 'msg' => '成功', 'data' => ''];
            } else {
                return ['code' => 0, 'msg' => $data['errmsg'], 'data' => ''];
            }
        } catch (\Exception $e) {
            return ['code' => 0, 'msg' => $e->getMessage(), 'data' => ''];
        }
    }

    /**
     * 查询小程序是否已开通发货信息管理服务
     * @param array $wx_config | 小程序信息
     */
    public function isTradeUploadShipping(array $wx_config = []): array
    {
        if (empty($wx_config)) $wx_config = $this->wx_config;

        $appid = $wx_config['appid'] ?? '';

        try {
            $param = [
                'appid' => $appid,
            ];

            $WeChat = new \WeMini\Shipping($wx_config);
            $data = $WeChat->isTrade($param);
            if (!empty($data) && $data['errcode'] == 0) {
                return ['code' => 1, 'msg' => '成功', 'data' => $data['is_trade_managed']];
            } else {
                return ['code' => 0, 'msg' => $data['errmsg'], 'data' => false];
            }
        } catch (\Exception $e) {
            return ['code' => 0, 'msg' => $e->getMessage(), 'data' => false];
        }
    }
}
