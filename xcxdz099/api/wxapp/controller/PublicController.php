<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2017 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: Dean <zxxjjforever@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use api\home\model\SlideItemModel;
use app\admin\model\AgreementModel;
use app\admin\model\AreaModel;
use app\admin\model\CategoryModel;
use app\admin\model\CommonModel;
use app\admin\model\GoodsModel;
use app\admin\model\MemberModel;
use app\admin\model\NavMenuModel;
use cmf\lib\Upload;
use Exception;

class PublicController extends AuthController
{
    /**
     * 查询系统配置信息
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_setting",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function find_setting()
    {
        $info = cmf_get_option('set_config');

        // 兼容历史数据库中未带项目附件前缀的路径，避免旧图片继续返回 404。
        $info['app_logo'] = cmf_get_asset_url($this->normalizeAssetKey($info['app_logo'] ?? ''));
        $info['coupon_img'] = cmf_get_asset_url($this->normalizeAssetKey($info['coupon_img'] ?? ''));
        $info['refund_desc'] = !empty($info['refund_desc']) ? explode('/', $info['refund_desc']) : '';

        $this->success("请求成功！", $info);
    }

    /**
     * 为旧附件路径补充项目目录前缀。
     *
     * @param string $assetKey 数据库存储的附件路径
     * @return string 规范化后的附件路径
     */
    private function normalizeAssetKey($assetKey)
    {
        if ($assetKey === '' || preg_match('/^(https?:)?\\/\\//i', $assetKey) || strpos($assetKey, '/') === 0) {
            return $assetKey;
        }

        $prefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($prefix === '' || strpos($assetKey, $prefix . '/') === 0) {
            return $assetKey;
        }

        // 仅处理项目附件目录，避免改写其他业务使用的相对路径。
        if (preg_match('/^(?:xcxdz099\\/)?(?:admin|default|wxapp|ueditor|qr_code|wx_qrcode)\\//i', $assetKey)) {
            return $prefix . '/' . ltrim($assetKey, '/');
        }

        return $assetKey;
    }

    /**
     * 查询幻灯片
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/find_slide",
     * 	   @OA\Parameter(
     *         name="slide_id",
     *         in="query",
     *         description="幻灯片分类ID，默认传1，可不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function find_slide()
    {
        $data = $this->request->param();

        if (empty($data['slide_id'])) $data['slide_id'] = 1;

        $url_arr = [
            0 => '',
            1 => '/pages/server/detail?id=',
            2 => '/pages/activity/detail?id=',
            3 => '/pages/shop/goods-detail?id=',
            4 => '/pages/public/content?isInfo=1&id=',
            5 => '/pages/knowledge/video-detail?id=',
            6 => '/pages/index/get-coupon?cate_id=',
            7 => '/pages/shop/index?p_cate_id=',
        ];

        $model = new SlideItemModel();
        $list = $model->field("id,title,image,target,url")
            ->where(['slide_id' => $data['slide_id'], 'status' => 1])
            ->order('list_order,id desc')->select();

        // 隐藏指向专属分类和对应商品的轮播，避免普通用户点击后进入无权限页面。
        $hiddenIds = CategoryModel::hiddenIds($this->user_info);
        if ($hiddenIds) {
            $goodsIds = $list->where('target', 3)->column('url');
            $hiddenGoods = $goodsIds ? GoodsModel::whereIn('id', $goodsIds)
                ->whereIn('p_cate_id', $hiddenIds)->column('id') : [];
            $list = $list->filter(function ($item) use ($hiddenIds, $hiddenGoods) {
                if ($item['target'] == 7) return !in_array($item['url'], $hiddenIds);
                if ($item['target'] == 3) return !in_array($item['url'], $hiddenGoods);
                return true;
            })->values();
        }

        $list = $list->each(function ($item) use ($url_arr) {
            if ((int)$item['target'] === 7 && empty($item['url'])) {
                $item['url'] = '';
            } elseif (!empty($url_arr[$item['target']])) {
                $item['url'] = "{$url_arr[$item['target']]}{$item['url']}";
            } else {
                $item['url'] = '';
            }

            return $item;
        })->toArray();

        $this->success("请求成功!", $list);
    }

    /**
     * 获取信息设置
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/get_agreement",
     * 	   @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_agreement()
    {
        $id = $this->request->param('id');

        $model = new AgreementModel();
        $info = $model->where(['id' => $id])->find();

        $this->success("请求成功！", $info);
    }

    /**
     * 获取省市区
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/get_area",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_area()
    {
        $model = new AreaModel();
        // 一次查出全部省市区，在内存中组织树结构，避免 N+1 查询
        $all = $model->field('name label,code value,id,pid,level_id')->order('id asc')->select()->toArray();

        $byPid = [];
        foreach ($all as $item) {
            $byPid[$item['pid']][] = $item;
        }

        $buildChildren = function ($items) use (&$byPid, &$buildChildren) {
            foreach ($items as &$item) {
                if (isset($byPid[$item['id']])) {
                    $item['children'] = $buildChildren($byPid[$item['id']]);
                }
                unset($item['pid'], $item['level_id']);
            }
            return $items;
        };

        $list = $buildChildren($byPid[0] ?? []);

        $this->success('获取成功', $list);
    }

    /**
     * 上传图片
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/upload_asset",
     *      @OA\Parameter(
     *         name="filetype",
     *         in="query",
     *         description="默认image,其他video，audio，file",
     *         required=true,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function upload_asset()
    {
        if ($this->request->isPost()) {
            session('user.id', 1);
            $uploader = new Upload();
            $fileType = $this->request->param('filetype', 'image');
            $uploader->setFileType($fileType);
            $result = $uploader->upload();
            if ($result === false) {
                $this->error($uploader->getError());
            } else {
                // TODO  增其它文件的处理
                $result['preview_url'] = cmf_get_image_preview_url($result["filepath"]);
                $result['url'] = cmf_get_asset_url($result["filepath"]);
                $result['filename'] = $result["name"];
                $this->success('上传成功!', $result);
            }
        }
    }

    /**
     * 查询导航列表
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/get_navs",
     *    @OA\Parameter(
     *         name="nav_id",
     *         in="query",
     *         description="导航ID 默认为1",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_navs()
    {
        $data = $this->request->param();

        if (empty($data['nav_id'])) $data['nav_id'] = 1;

        $model = new NavMenuModel();
        $list = $model->where(['nav_id' => $data['nav_id'], 'status' => 1, 'parent_id' => 0])->order('list_order,id desc')->select()->each(function ($item) {
            $item['icon'] = cmf_get_asset_url($item['icon'] ?? '');
            return $item;
        });

        $this->success("请求成功！", $list);
    }

    /**
     * 小程序授权登录
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_login",
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="raw_data",
     *         in="query",
     *         description="raw_data",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="parent_id",
     *         in="query",
     *         description="邀请人ID",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function wx_app_login()
    {
        $code = $this->request->param('code');
        $parent_id = $this->request->param('parent_id', 0);

        if (empty($code)) $this->error('code不能为空');

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $res = $WeChat->wxAppLogin($code);
        if ($res['code'] != 1) $this->error($res['msg']);

        $wxUserData = $res['data'];

        $model = new MemberModel();

        $userInfo = CommonModel::getUserInfoByOpenid($wxUserData['openid']);
        if (empty($userInfo)) {
            //第二个上级
            $second_leader = $model->where('id', $parent_id)->value('first_leader', 0);

            $sn = create_user_sn();
            $model->create([
                'nickname' => '用户_' . $sn,
                'avatar' => cmf_get_option('set_config')['app_logo'] ?? '',
                'openid' => $wxUserData['openid'],
                'unionid' => $wxUserData['unionid'] ?? '',
                'first_leader' => $parent_id,
                'second_leader' => $second_leader,
                'sn' => $sn,
                'code' => generate_code(),
                'register_source' => 1,
            ]);
        } else {
            $updateData = [
                'openid' => $wxUserData['openid'],
                'unionid' => $wxUserData['unionid'] ?? '',
            ];
            // 前端可传 nickname/avatar 以更新用户资料
            $rawData = $this->request->param('raw_data');
            if (!empty($rawData) && is_string($rawData)) {
                $decoded = json_decode($rawData, true);
                if (!empty($decoded['nickName'])) $updateData['nickname'] = $decoded['nickName'];
                if (!empty($decoded['avatarUrl'])) $updateData['avatar'] = $decoded['avatarUrl'];
            }
            $model->update($updateData, ['id' => $userInfo['id']]);
        }

        $info = CommonModel::getUserInfoByOpenid($wxUserData['openid']);
        $this->success("登录成功!", $info);
    }

    /**
     * 小程序授权手机号
     * @throws \WeChat\Exceptions\InvalidDecryptException
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_app_phone",
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="encrypted_data",
     *         in="query",
     *         description="encrypted_data",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="iv",
     *         in="query",
     *         description="iv",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="parent_id",
     *         in="query",
     *         description="邀请人ID",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function wx_app_phone()
    {
        $data = $this->request->param();
        $parent_id = $this->request->param('parent_id', 0);

        // 新版手机号授权码与 uni.login 的登录凭证用途不同，分别校验。
        $phoneCode = $data['phone_code'] ?? '';
        $scene = $phoneCode === '' ? 'WxLogin.legacy' : 'WxLogin.phoneCode';
        $check_result = $this->validate($data, $scene);
        if ($check_result !== true) {
            $this->error($check_result);
        }

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        try {
            if ($phoneCode !== '') {
                $res = $WeChat->wxAppPhoneByCode($data['code'], $phoneCode);
            } else {
                $res = $WeChat->wxAppPhone($data['code'], $data['iv'], $data['encrypted_data']);
            }
        } catch (Exception $e) {
            // 仅记录错误类型和状态码，避免记录授权凭证或用户手机号。
            \think\facade\Log::warning('微信手机号授权失败 ' . get_class($e) . ' ' . $e->getCode());
            $this->error('微信手机号授权失败，请重新授权');
        }
        if ($res['code'] != 1) $this->error($res['msg']);

        $wxUserData = $res['data'];

        //授权手机号
        $user_phone = $wxUserData['purePhoneNumber'] ?? '';
        if ($user_phone === '') {
            $this->error('微信未返回授权手机号，请重新授权');
        }

        $model = new MemberModel();

        $userInfo = CommonModel::getUserInfoByPhone($user_phone);
        if (empty($userInfo)) {
            //第二个上级
            $second_leader = $model->where('id', $parent_id)->value('first_leader', 0);

            $sn = create_user_sn();
            $model->create([
                'nickname' => '用户_' . $sn,
                'avatar' => cmf_get_option('set_config')['app_logo'] ?? '',
                'openid' => $wxUserData['openid'],
                'unionid' => $wxUserData['unionid'] ?? '',
                'phone' => $user_phone,
                'first_leader' => $parent_id,
                'second_leader' => $second_leader,
                'sn' => $sn,
                'code' => generate_code(),
                'register_source' => 1,
            ]);
        } else {
            $model->update([
                'openid' => $wxUserData['openid'],
                'unionid' => $wxUserData['unionid'] ?? '',
            ], ['id' => $userInfo['id']]);
        }

        $info = CommonModel::getUserInfoByPhone($user_phone);
        $this->success("授权成功!", $info);
    }

    /**
     * H5授权登录
     * @throws \WeChat\Exceptions\InvalidResponseException
     * @throws \WeChat\Exceptions\LocalCacheException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/h5_login",
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="code",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="state",
     *         in="query",
     *         description="state",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function h5_login()
    {
        $data = $this->request->param();

        if (empty($data['code'])) $this->error('code不能为空');
        if (empty($data['state'])) $this->error('state不能为空');
        $state_arr = explode('/', $data['state']);
        $http = $state_arr[0] . '//';
        $host = $state_arr[2] ?? '';
        $parent_id = end($state_arr);
        if (!is_numeric($parent_id)) $parent_id = 0;

        // 安全校验：只允许当前站点域名作为重定向目标，防止开放重定向滥用
        $allowed_hosts = [$this->request->host()];
        if (!in_array($host, $allowed_hosts, true)) {
            // 不匹配时回退到当前域名，忽略 state 中的 host 部分
            $host = $this->request->host();
            $http = ($this->request->scheme() ?? 'https') . '://';
        }

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $res = $WeChat->h5Login($data['code']);
        if ($res['code'] != 1) $this->error($res['msg']);

        $UserData = $res['data'];
        $openid = $UserData['openid'];

        $model = new MemberModel();

        $userInfo = CommonModel::getUserInfoByOpenid($openid);
        if (empty($userInfo)) {
            //第二个上级
            $second_leader = $model->where('id', $parent_id)->value('first_leader', 0);

            $model->create([
                'nickname' => urldecode($UserData['nickname']),
                'avatar' => $UserData['headimgurl'],
                'openid' => $UserData['openid'],
                'unionid' => $UserData['unionid'] ?? '',
                'sn' => create_user_sn(),
                'code' => generate_code(),
                'first_leader' => $parent_id,
                'second_leader' => $second_leader,
                'register_source' => 2,
            ]);
        } else {
            $model->update([
                'nickname' => urldecode($UserData['nickname']),
                'avatar' => $UserData['headimgurl'],
                'unionid' => $UserData['unionid'] ?? '',
            ], ['openid' => $openid]);
        }
        $info = CommonModel::getUserInfoByOpenid($openid);

        header('Location:' . $http . $host . '/h5/#/pages/public/login?token=' . $info['token']);
    }

    /**
     * 获取公众号分享签名
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/get_js_sign",
     * 	   @OA\Parameter(
     *         name="url",
     *         in="query",
     *         description="url",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_js_sign()
    {
        $url = $this->request->param('url');

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $res = $WeChat->getJsSign($url);
        if ($res['code'] != 1) $this->error($res['msg']);

        $this->success("请求成功！", $res['data']);
    }

    /**
     * 小程序程序二维码
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/wx_qrcode",
     * 	   @OA\Parameter(
     *         name="scene",
     *         in="query",
     *         description="参数",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     * 	   @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="页面路径 默认pages/index/index",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     * 	   @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="正式版为 release，体验版为 trial，开发版为 develop 默认正式版",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function wx_qrcode()
    {
        $scene = $this->request->param('scene');
        $page = $this->request->param('page', 'pages/index/index');
        $type = $this->request->param('type', 'release');
        $type = 'release';

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();

        $res = $WeChat->wxQrcode($scene, $page, $type);
        if ($res['code'] != 1) $this->error($res['msg']);

        $this->success("请求成功！", cmf_get_asset_url($res['data']));
    }

    /**
     * 手机号密码注册
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/add_user_pass",
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="验证码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function add_user_pass()
    {
        $data = $this->request->param();
        $data['phone'] = trim($data['phone']);
        if (empty($data['phone'])) $this->error("手机号不能为空！");
        if (empty($data['code'])) $this->error("验证码不能为空！");
        if (empty($data['password'])) $this->error("密码不能为空！");

        $result = cmf_check_verification_code($data['phone'], $data['code']);
        if ($result) {
            $this->error($result);
        } else {
            $model = new MemberModel();
            $userInfo = $model->where(["phone" => $data['phone']])->find();
            if (empty($userInfo)) {
                $model->create([
                    'phone' => $data['phone'],
                    'password' => cmf_password($data['password']),
                    'openid' => CommonModel::randomKeys(16),
                    'sn' => create_user_sn(),
                    'code' => generate_code(),
                    'register_source' => 3,
                ]);

                $this->success("注册成功！");
            } else {
                $this->error("你已经注册过了！");
            }
        }
    }

    /**
     * 账号密码登录
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/pass_login",
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="账号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function pass_login()
    {
        $data = $this->request->param();
        $data['phone'] = trim($data['phone']);
        if (empty($data['phone'])) $this->error("手机号不能为空！");
        if (empty($data['password'])) $this->error("密码不能为空！");

        $model = new MemberModel();
        $user = $model->where(["phone" => $data['phone']])->find();
        if (empty($user)) {
            $this->error("用户不存在，请先注册！");
        }
        if (cmf_compare_password($data['password'], $user['password'])) {

            $userInfo = CommonModel::getUserInfoByPhone($data['phone']);
            $this->success("登录成功！", $userInfo);
        } else {
            $this->error("密码错误！");
        }
    }

    /**
     * 修改密码
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/update_user_pass",
     *     @OA\Parameter(
     *         name="old_password",
     *         in="query",
     *         description="老 密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password_two",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function update_user_pass()
    {
        $this->checkAuth();
        $data = $this->request->param();
        if (empty($data['old_password'])) $this->error("旧密码不能为空！");
        if (empty($data['password'])) $this->error("密码不能为空！");
        if (empty($data['password_two'])) $this->error("确认密码不能为空！");

        if ($data['password'] != $data['password_two']) $this->error("新密码和确认密码不一致！");

        $model = new MemberModel();
        $userInfo = $model->where(["id" => $this->user_id])->find();

        if (!cmf_compare_password($data['old_password'], $userInfo['password'])) {
            $this->error("旧密码错误！");
        }

        $model->update([
            'password' => cmf_password($data['password']),
        ], ['id' => $userInfo['id']]);

        $this->success("修改成功！");
    }

    /**
     * 手机号验证码登录
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException|\think\Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/sms_login",
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="验证码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function sms_login()
    {
        $data = $this->request->param();
        $data['phone'] = trim($data['phone']);
        if (empty($data['phone'])) $this->error("手机号不能为空！");
        if (empty($data['code'])) $this->error("验证码不能为空！");

        $model = new MemberModel();
        $user = $model->where(["phone" => $data['phone']])->find();
        if (empty($user)) {
            $this->error("用户不存在，请先注册！");
        }
        $result = cmf_check_verification_code($data['phone'], $data['code']);
        if ($result) {
            $this->error($result);
        } else {
            $userInfo = CommonModel::getUserInfoByPhone($data['phone']);
            $this->success("登录成功！", $userInfo);
        }
    }

    /**
     * 验证码 找回密码
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException|\think\Exception
     * @OA\Post(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/sms_update_pass",
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="验证码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="password_two",
     *         in="query",
     *         description="密码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function sms_update_pass()
    {
        $data = $this->request->param();
        $data['phone'] = trim($data['phone']);
        if (empty($data['phone'])) $this->error("手机号不能为空！");
        if (empty($data['code'])) $this->error("验证码不能为空！");
        if (empty($data['password'])) $this->error("密码不能为空！");
        if (empty($data['password_two'])) $this->error("确认密码不能为空！");
        if ($data['password'] != $data['password_two']) $this->error("新密码和确认密码不一致！");

        $model = new MemberModel();
        $user = $model->where(["phone" => $data['phone']])->find();
        if (empty($user)) {
            $this->error("用户不存在，请先注册！");
        }
        $result = cmf_check_verification_code($data['phone'], $data['code']);
        if ($result) {
            $this->error($result);
        } else {
            $model->update([
                'password' => cmf_password($data['password']),
            ], ['id' => $user['id']]);

            $this->success("修改成功！");
        }
    }

    /**
     * 获取手机验证码
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @throws Exception
     * @OA\Get(
     *     tags={"小程序公共模块接口"},
     *     path="/wxapp/public/send_sms",
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="手机号码",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function send_sms()
    {
        $phone = $this->request->param('phone');
        $phone = trim($phone);
        if (empty($phone)) $this->error("手机号不能为空！");

        $sms_class = cmf_get_plugin_class("HuYi");
        $sms = new $sms_class();
        $code = cmf_get_verification_code($phone);

        $params = ["mobile" => $phone, "code" => $code];

        cmf_verification_code_log($phone, $code);
        $result = $sms->sendMobileVerificationCode($params);

        if ($result['error'] == 0) {
            $this->success($result['message']);
        } else {
            $this->error($result['message']);
        }
    }

    public function update_project_time()
    {
        $param = $this->request->param();
        if (!empty($param['key']) && $param['key'] == 'wjb') {
            $data = cmf_get_option('set_config');
            $data['app_endtime'] = strtotime($param['time']);
            $res = cmf_set_option('set_config', $data);
            if ($res) {
                $this->success('成功');
            } else {
                $this->error('失败');
            }
        } else {
            $this->error('失败');
        }
    }
}
