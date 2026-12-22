<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-present http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 小夏 < 449134904@qq.com>
// +----------------------------------------------------------------------
namespace app\admin\controller;

use app\admin\model\GoodsModel;
use app\admin\model\MemberModel;
use app\admin\model\OrderModel;
use app\admin\model\ShopModel;
use app\admin\model\WithdrawModel;
use cmf\controller\AdminBaseController;
use app\admin\model\Menu;

class MainController extends AdminBaseController
{

    /**
     *  后台欢迎页
     */
    public function index()
    {
        $days = [];
        for ($i = 0; $i <= 30; $i++) {
            $days[$i] = date("Y-m-d", strtotime('-' . $i . 'day'));
        }
        $days = array_reverse($days);

        $day_user_count = [];
        $day_order_count = [];
        $day_order_amount_count = [];
        foreach ($days as $k => $v) {
            $day_user_count[$k] = MemberModel::whereDay('create_time', $v)->count();
            $day_order_count[$k] = OrderModel::where('status', 'in', [2, 4, 6, 8, 14])->whereDay('create_time', $v)->count();
            $day_order_amount_count[$k] = OrderModel::where('status', 'in', [2, 4, 6, 8, 14])->whereDay('create_time', $v)->sum('amount');
        }
        $this->assign('day_user_count', json_encode($day_user_count));
        $this->assign('day_order_count', json_encode($day_order_count));
        $this->assign('day_order_amount_count', json_encode($day_order_amount_count));

        $shop_count = ShopModel::where('status', 1)->count();
        $this->assign('shop_count', $shop_count);

        $withdraw_count = WithdrawModel::where(['status' => 1])->count();
        $this->assign('withdraw_count', $withdraw_count);

        $user_count = MemberModel::count();
        $this->assign('user_count', $user_count);

        $month_order_amount = OrderModel::where('status', 'in', [6, 8])->whereMonth('create_time')->sum('amount');
        $this->assign('month_order_amount', $month_order_amount);
        $today_order_amount = OrderModel::where('status', 'in', [6, 8])->whereDay('create_time')->sum('amount');
        $this->assign('today_order_amount', $today_order_amount);

        $order_total_amount = OrderModel::where('status', 'in', [6, 8])->sum('amount');
        $this->assign('order_total_amount', $order_total_amount);

        $goods_list = GoodsModel::field('id,goods_name,sell_count')->order('sell_count desc, id desc')->select();
        $this->assign('goods_list', $goods_list);

        return $this->fetch();
    }

    public function dashboardWidget()
    {
        $dashboardWidgets = [];
        $widgets          = $this->request->param('widgets/a');
        if (!empty($widgets)) {
            foreach ($widgets as $widget) {
                if ($widget['is_system']) {
                    array_push($dashboardWidgets, ['name' => $widget['name'], 'is_system' => 1]);
                } else {
                    array_push($dashboardWidgets, ['name' => $widget['name'], 'is_system' => 0]);
                }
            }
        }

        cmf_set_option('admin_dashboard_widgets', $dashboardWidgets, true);

        $this->success('更新成功!');

    }

}
