<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\enum\WithdrawEnum;
use app\admin\model\AccountLog;
use app\admin\model\ActivityOrderModel;
use app\admin\model\ArticleModel;
use app\admin\model\BalanceModel;
use app\admin\model\BalanceOrderModel;
use app\admin\model\CommonModel;
use app\admin\model\CouponUserModel;
use app\admin\model\InvoiceModel;
use app\admin\model\InvoiceTitleModel;
use app\admin\model\MemberLevelModel;
use app\admin\model\MemberModel;
use app\admin\model\MemberOrderModel;
use app\admin\model\OrderModel;
use app\admin\model\ServiceOrderModel;
use app\admin\model\ShopModel;
use app\admin\model\SignModel;
use app\admin\model\WithdrawModel;
use think\facade\Db;

class UserController extends AuthController
{
    /**
     * @OA\Get(
     *     tags={"个人中心"},
     *     summary="个人信息",
     *     path="/wxapp/user/get_user_info",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_user_info()
    {
        $this->checkAuth();
        $user_info = $this->user_info;

        $map = [];
        $map[] = ['user_id', '=', $this->user_id];
        $map[] = ['status', '=', 1];
        $map[] = ['end_time', '>', time()];
        $map[] = ['used', '=', 0];
        $user_info['coupon_count'] = (new CouponUserModel())->where($map)->count();

        $user_info['today_signed'] = (new SignModel())->where(['user_id' => $this->user_id])->whereDay('sign_date')->count();

        $this->success('获取成功', $user_info);
    }

    /**
     * @OA\Post(
     *     tags={"个人中心"},
     *     summary="编辑个人信息",
     *     path="/wxapp/user/update_user",
     *     @OA\Parameter(
     *         name="avatar",
     *         in="query",
     *         description="头像",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="nickname",
     *         in="query",
     *         description="昵称",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_activity_msg",
     *         in="query",
     *         description="订阅新活动通知",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_new_user",
     *         in="query",
     *         description="新用户1是 0否",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function update_user()
    {
        $this->checkAuth();
        $data = $this->request->param();

        $model = new MemberModel();
        $model->allowField(['avatar', 'nickname', 'is_activity_msg', 'is_new_user'])->update($data, ['id' => $this->user_id]);

        $this->success('保存成功');
    }

    /**
     * @OA\Get(
     *     tags={"个人中心"},
     *     summary="账户流水",
     *     path="/wxapp/user/get_account_log",
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="bw:佣金 bnw:余额 integral:积分",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_account_log()
    {
        $this->checkAuth();

        $type = $this->request->param('type');

        $map = [];
        $map[] = ['user_id', '=', $this->user_id];
        // 佣金
        if ($type == 'bw') {
            $map[] = ['change_type', 'in', AccountLogEnum::getBwChangeType()];
        }
        // 余额
        if ($type == 'bnw') {
            $map[] = ['change_type', 'in', AccountLogEnum::getBnwChangeType()];
        }
        // 积分
        if ($type == 'integral') {
            $map[] = ['change_type', 'in', AccountLogEnum::getIntegralChangeType()];
        }

        $field = 'id,change_type,change_amount,action,association_sn,remark,create_time';
        $model = new AccountLog();
        $lists = $model->field($field)
            ->where($map)
            ->order('id desc')
            ->paginate(20)->each(function ($item) {
                $item['type_desc'] = AccountLogEnum::getChangeTypeDesc($item['change_type']);
                $item['type_desc'] .= "({$item['remark']})";
                $item['change_amount_desc'] = $item['action'] == AccountLogEnum::DEC ? '-' . $item['change_amount'] : '+' . $item['change_amount'];
                return $item;
            });

        $this->success('请求成功', $lists);
    }

    /**
     * @OA\Post(
     *     tags={"个人中心"},
     *     summary="我的团队",
     *     path="/wxapp/user/get_team_list",
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="用户ID 默认自己",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_team_list()
    {
        $this->checkAuth();
        $user_id = $this->request->param('user_id');
        if (empty($user_id)) $user_id = $this->user_id;

        $map = [];
        $map[] = ['first_leader', '=', $user_id];

        $model = new MemberModel();
        $data = $model->where($map)->field('id,avatar,nickname,phone,create_time,total_order_amount')->order('id desc')->append(['total_order_amount'])->paginate(10);

        $team_count = $model->where($map)->count();

        $this->success('请求成功', ['list' => $data, 'team_count' => $team_count]);
    }

    /**
     * @OA\Post(
     *     tags={"个人中心"},
     *     summary="我的团队 订单记录",
     *     path="/wxapp/user/get_team_order",
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="用户ID 默认自己",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="1商城 2服务 3活动",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_team_order()
    {
        $this->checkAuth();
        $user_id = $this->request->param('user_id');
        $type = $this->request->param('type');
        if (empty($user_id)) $user_id = $this->user_id;

        if ($type == 3) {
            $model = new ActivityOrderModel();
            $append = ['status_desc', 'user_info', 'order_user_count'];
        } elseif ($type == 2) {
            $model = new ServiceOrderModel();
            $append = ['status_desc', 'user_info', 'order_user_count'];
        } else {
            $model = new OrderModel();
            $append = ['status_desc', 'goods_list', 'user_info'];
        }

        $map = [];
        $map[] = ['user_id', '=', $user_id];
        $map[] = ['status', 'in', [2, 4, 6, 8]];
        $data = $model->where($map)->order('id desc')->append($append)->paginate(10);

        $this->success('请求成功', $data);
    }

    /**
     * @OA\Get(
     *     tags={"资讯"},
     *     summary="文章",
     *     path="/wxapp/user/get_article_list",
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="keyword",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_article_list()
    {
        $keyword = $this->request->param('keyword');
        $page_size = $this->request->param('page_size', 10);

        $map = [];
        $map[] = ['status', '=', 1];
        if (!empty($keyword)) $map[] = ['title', 'like', "%$keyword%"];

        $model = new ArticleModel();
        $list = $model->where($map)->order('list_order,id desc')->hidden(['content'])->paginate($page_size);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"资讯"},
     *     summary="文章信息",
     *     path="/wxapp/user/get_article_info",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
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
    public function get_article_info()
    {
        $this->checkAuth();
        $id = $this->request->param('id');

        $model = new ArticleModel();
        $info = $model->where(['id' => $id])->find();
        if (empty($info)) $this->error('查询失败');

        $this->success('获取成功', $info);
    }
}
