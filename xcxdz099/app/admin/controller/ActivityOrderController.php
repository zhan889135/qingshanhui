<?php

namespace app\admin\controller;

use app\admin\model\ActivityOrderModel;

class ActivityOrderController extends ReserveOrderBaseController
{
    protected $orderModelClass = ActivityOrderModel::class;
    protected $moduleTitle = '活动';

    public function verify()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $orderModel = new $this->orderModelClass();
            $info = $orderModel->where(['id' => $id])->find();
            if (empty($info)) $this->error('订单不存在');

            $res = $orderModel->verifyOrder($info['id'], 0, 2);
            if ($res) {
                $this->success('核销成功');
            } else {
                $this->error('核销失败，仅待核销订单可核销');
            }
        } else {
            $this->error('非法操作');
        }
    }
}
