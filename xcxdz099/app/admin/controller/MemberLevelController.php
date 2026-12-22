<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/9/25
 * Time: 11:31
 */

namespace app\admin\controller;

use app\admin\model\MemberLevelModel;
use app\admin\model\MemberOrderModel;
use cmf\controller\AdminBaseController;
use plugins\php_excel\lib\ExcelPlugin;

class MemberLevelController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];

        $model = new MemberLevelModel();
        $list = $model->where($map)->order('id desc')->paginate(12);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function listOrder()
    {
        $model = new MemberLevelModel();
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
        $model = new MemberLevelModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $res = $model->create($data);

                $this->success("添加成功！", url("MemberLevel/index"));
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

            $model = new MemberLevelModel();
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

        $model = new MemberLevelModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function member_order()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.order_num|b.nickname|c.name', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        $map[] = ['a.status', '=', 2];

        $model = new MemberOrderModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname,c.name level_name')
            ->join('member b', 'a.user_id = b.id')
            ->join('member_level c', 'a.level_id = c.id')
            ->where($map)->order('a.id desc')
            ->paginate(10);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);

        return $this->fetch();
    }

    public function memberExcelExport()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.order_num|b.nickname|c.name', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        $map[] = ['a.status', '=', 2];

        $model = new MemberOrderModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname,c.name level_name')
            ->join('member b', 'a.user_id = b.id')
            ->join('member_level c', 'a.level_id = c.id')
            ->where($map)->order('a.id desc')
            ->select()->each(function ($item) {
                $item['create_time'] = date('Y-m-d H:i', $item['create_time']);
                $item['pay_time'] = date('Y-m-d H:i', $item['pay_time']);
                return $item;
            })->toArray();

        $headerRow = [
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 30],
            ['rowName' => '用户', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '金额', 'rowVal' => 'amount', 'width' => 30],
            ['rowName' => '会员等级', 'rowVal' => 'level_name', 'width' => 30],
            ['rowName' => '时长(天)', 'rowVal' => 'day', 'width' => 30],
            ['rowName' => '支付时间', 'rowVal' => 'pay_time', 'width' => 30],
            ['rowName' => '创建时间', 'rowVal' => 'create_time', 'width' => 30],
        ];
        $Excel = new ExcelPlugin();
        $Excel->excelExport($list, $headerRow, ['fileName' => '会员订单列表']);
    }
}
