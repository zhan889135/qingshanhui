<?php

namespace app\admin\controller;

use app\admin\model\OtherCategoryModel;
use cmf\controller\AdminBaseController;

/**
 * 分类设置（活动/服务共用）
 * type: 1=服务分类 2=活动分类
 */
class OtherCategoryController extends AdminBaseController
{
    public function index()
    {
        $type = $this->request->param('type', 1);
        $keyword = $this->request->param('keyword');

        $map = [];
        $map[] = ['type', '=', $type];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];

        $model = new OtherCategoryModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        $this->assign('type', $type);
        return $this->fetch();
    }

    public function post()
    {
        $id = $this->request->param('id');
        $type = $this->request->param('type', 1);
        $model = new OtherCategoryModel();
        $info = $model->where(['id' => $id])->find();
        if (!empty($info)) {
            $type = $info['type'];
        }
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $model->create($data);
            } else {
                $model->update($data, ['id' => $id]);
            }
            $this->success("保存成功！", url("OtherCategory/index", ['type' => $type]));
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            $this->assign('type', $type);
            return $this->fetch();
        }
    }

    public function listOrder()
    {
        $model = new OtherCategoryModel();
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

            $model = new OtherCategoryModel();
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

        $model = new OtherCategoryModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }
}
