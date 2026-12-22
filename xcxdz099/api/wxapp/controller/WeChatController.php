<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-present http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: Dean <zxxjjforever@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use app\admin\model\WechatMenuModel;
use app\admin\model\WechatUserModel;
use think\facade\Log;

class WeChatController extends AuthController
{
    /**
     * 公众号服务器配置
     * 监听发送消息 关注&取关公众号
     */
    public function receive()
    {
        //https://xxx/api/wxapp/we_chat/receive
        try {
            $wx_config = [
                //微信基本信息
                'token' => '',
                'appid' => '',
                'appsecret' => '',
                'encodingaeskey' => '',
                // 配置缓存目录，需要拥有写权限
                'cache_path' => './wx_cache_path',
            ];

            $WeChat = new \plugins\weipay\lib\WeChatPlugin();
            $operationWeChat = $WeChat->operationWeChat($wx_config);

            $event = $operationWeChat->getReceive('Event');

            if ($event == 'subscribe') {
                //关注公众号获取unionid绑定用户
                $openid = $operationWeChat->getOpenid();

                $info = $WeChat->userInfoWeChat($openid, $wx_config);

                $model = new WechatUserModel();
                $user_info = $model->where('unionid', $info['unionid'])->find();
                if (empty($user_info)) {
                    $model->create(['openid' => $info['openid'], 'unionid' => $info['unionid']]);
                }
            } else if ($event == 'CLICK') {
                $event_key = $operationWeChat->getReceive('EventKey');
                $model = new WechatMenuModel();
                $content = $model->where('key', $event_key)->value('reply_content', '');

                $openid = $operationWeChat->getOpenid();
                $to_openid = $operationWeChat->getToOpenid();

                //返回信息
                $data = [
                    'ToUserName' => $openid,
                    'FromUserName' => $to_openid,
                    'CreateTime' => time(),
                    'MsgType' => 'text',
                    'Content' => $content,
                ];
                try {
                    ob_clean();
                    $send = $operationWeChat->reply($data, true);
                    echo $send;
                    exit;
                } catch (\Exception $e) {
                    // 出错啦，处理下吧
                    Log::write($e->getMessage(), 'WeChat');
                }
            }

            //回复消息
            /*if ($WeChat->getMsgType() === 'text') {

                $openid = $WeChat->getOpenid();
                $to_openid = $WeChat->getToOpenid();

                //$user_info = $this->getUserInfoByOpenid($openid);

                //返回信息
                $data = [
                    'ToUserName' => $openid,
                    'FromUserName' => $to_openid,
                    'CreateTime' => time(),
                    'MsgType' => 'text',
                    'Content' => '测试',
                ];
                try {
                    ob_clean();
                    $send = $WeChat->reply($data, true);
                    echo $send;
                    exit;
                } catch (\Exception $e) {
                    // 出错啦，处理下吧
                    Log::write($e->getMessage(), 'WeChat');
                }
            }*/
        } catch (\Exception $e) {
            Log::write($e->getMessage(), 'WeChat');
        }
        @ob_clean();
        exit($this->request->get('echostr'));
    }

    /**
     * 公众号模板消息
     * @param $data | 发送数据
     */
    public function sendTemplateByData($data)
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
        $wx_config = [];

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $WeChat->sendTemplateByData($data, $wx_config);
    }

    /**
     * 小程序订阅消息
     * @param $data | 发送数据
     * @param string $miniprogram_state | 跳转小程序类型：developer为开发版；trial为体验版；formal为正式版；默认为正式版
     */
    public function sendSubscribeByData($data, string $miniprogram_state = 'formal')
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

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $WeChat->sendSubscribeByData($data, []);
    }
}
