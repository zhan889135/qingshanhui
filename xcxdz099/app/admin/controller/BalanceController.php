<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/9/25
 * Time: 11:31
 */

namespace app\admin\controller;

use app\admin\model\BalanceOrderModel;
use cmf\controller\AdminBaseController;
use app\admin\model\BalanceModel;
use plugins\php_excel\lib\ExcelPlugin;

class BalanceController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        if (!empty($keyword)) $map[] = ['balance|giving|amount', 'like', "%$keyword%"];

        $model = new BalanceModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(12);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function listOrder()
    {
        $model = new BalanceModel();
        $status = parent::listOrders($model);
        if ($status) {
            $this->success("排序更新成功！");
        } else {
            $this->error("排序更新失败！");
        }
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new BalanceModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            $data['balance'] = $data['giving'] + $data['amount'];

            if (empty($info)) {
                $res = $model->create($data);

                $this->success("添加成功！", url("Balance/index"));
            } else {
                $res = $model->update($data, ['id' => $id]);

                $this->success("保存成功！");
            }
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            return $this->fetch();
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new BalanceModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) {
                $this->error('不存在');
            } else {
                $model->destroy($id);
                $this->success("删除成功！");
            }
        } else {
            $this->error('非法操作');
        }
    }

    public function set()
    {
        $id = $this->request->param('id');
        $value = $this->request->param('value');
        $field = $this->request->param('field');

        $model = new BalanceModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function balance_order()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.order_num|b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        $map[] = ['a.status', '=', 2];

        $model = new BalanceOrderModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)->order('a.id desc')
            ->paginate(10);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);

        return $this->fetch();
    }

    public function balanceExcelExport()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.order_num|b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        $map[] = ['a.status', '=', 2];

        $model = new BalanceOrderModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)->order('a.id desc')
            ->select()->each(function ($item) {
                $item['create_time'] = date('Y-m-d H:i', $item['create_time']);
                return $item;
            })->toArray();

        $headerRow = [
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 30],
            ['rowName' => '用户信息', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '充值金额', 'rowVal' => 'balance', 'width' => 30],
            ['rowName' => '付款金额', 'rowVal' => 'amount', 'width' => 30],
            ['rowName' => '支付时间', 'rowVal' => 'pay_time', 'width' => 30],
            ['rowName' => '创建时间', 'rowVal' => 'create_time', 'width' => 30],
        ];
        $Excel = new ExcelPlugin();
        $Excel->excelExport($list, $headerRow, ['fileName' => '余额订单列表']);
    }
}
