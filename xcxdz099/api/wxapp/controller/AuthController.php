<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2017 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: wuwu <15093565100@163.com>
// +----------------------------------------------------------------------
namespace api\wxapp\controller;

use app\admin\model\CommonModel;
use cmf\controller\RestBaseController;
use think\facade\Db;

class AuthController extends RestBaseController
{

    public $user_info;
    public $user_id;
    public $openid;

    public function initialize()
    {
        //账号到期全局拦截设置
        /*$info = cmf_get_option('set_config');
        if (isset($info['app_endtime']) && strtotime($info['app_endtime']) < time()) {
            $this->error("账号已到期,请联系管理员！");
        }*/

        $token = $this->request->header('token');
        if (empty($token)) {
            $token = $this->request->param('token');
        }
        $user_info = CommonModel::getUserInfoByToken($token);
        if (!empty($user_info)) {
            $this->user_info = $user_info;
            $this->user_id = $user_info['id'];
            $this->openid = $user_info['openid'] ?? '';
        }
    }

    public function checkAuth()
    {
        if (empty($this->user_id)) {
            $this->error('请先授权登录');
        }
    }

    /**
     * 列表排序构造
     * $sort: 空=综合(默认) sales=销量 new=新品 price=价格
     * $order: desc=降序(默认) asc=升序
     * $is_distribution: 分销员按分销价排序（分销价为空时回落 price）
     *
     * 注意：价格排序返回 Raw 表达式而非字符串。order() 收到字符串会按逗号拆分，
     * 含逗号的 SQL 表达式会被拆坏并抛 "order express error"，故必须用 Raw。
     */
    protected function buildListOrder($sort, $order, $is_distribution = 0)
    {
        $dir = $order === 'asc' ? 'ASC' : 'DESC';
        switch ($sort) {
            case 'sales':
                return "sell_count {$dir}, id desc";
            case 'new':
                return "id {$dir}";
            case 'price':
                if ($is_distribution) {
                    // NULLIF 把 0 转成 NULL，IFNULL 回落到原价，等价于「分销价>0 取分销价」
                    return Db::raw("IFNULL(NULLIF(distribution_price,0),price) {$dir}, id DESC");
                }
                return "price {$dir}, id desc";
            default:
                return 'list_order,id desc';
        }
    }
}
