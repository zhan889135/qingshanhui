<?php

namespace app\admin\controller;

use app\admin\model\LabelModel;
use app\admin\model\OtherCategoryModel;
use app\admin\model\ServiceModel;
use cmf\controller\AdminBaseController;

class ServiceController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $cate_id = $this->request->param('cate_id');
        $status = $this->request->param('status');

        $map = [];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];
        if (!empty($cate_id)) $map[] = ['cate_id', '=', $cate_id];
        if ($status !== '' && $status !== null) $map[] = ['status', '=', $status];

        $model = new ServiceModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        $this->assign('cate_list', (new OtherCategoryModel())->where(['type' => 1, 'status' => 1])->order('list_order,id desc')->select());
        return $this->fetch();
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new ServiceModel();
        $info = $model->where(['id' => $id])->find();

        if ($this->request->isPost()) {
            $data = $this->request->param();

            //开关未勾选时不提交，需手动兜底
            $data['status'] = !empty($data['status']) ? 1 : 2;
            $data['is_hot'] = !empty($data['is_hot']) ? 1 : 0;
            //分销价为留空时存 0，表示不设分销价（分销员按原价购买）
            $data['distribution_price'] = (!isset($data['distribution_price']) || $data['distribution_price'] === '')
                ? 0 : $data['distribution_price'];

            if (empty($info)) {
                $model->create($data);
                $this->success("添加成功！", url("Service/index"));
            } else {
                $model->update($data, ['id' => $id]);
                $this->success("保存成功！");
            }
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            $this->assign('label_list', (new LabelModel())->where(['type' => 2])->order('id desc')->select()->toArray());
            $this->assign('cate_list', (new OtherCategoryModel())->where(['type' => 1, 'status' => 1])->order('list_order,id desc')->select());
            return $this->fetch();
        }
    }

    public function listOrder()
    {
        $model = new ServiceModel();
        $status = parent::listOrders($model);
        if ($status) {
            $this->success("排序更新成功！");
        } else {
            $this->error("排序更新失败！");
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new ServiceModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }

    public function set()
    {
        $id = $this->request->param('id');
        $value = $this->request->param('value');
        $field = $this->request->param('field');

        $model = new ServiceModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }
}
