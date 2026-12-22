<?php

namespace app\admin\controller;

use app\admin\model\CategoryModel;
use cmf\controller\AdminBaseController;

class CategoryController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $parent_id = $this->request->param('parent_id');
        if (empty($parent_id)) $parent_id = 0;

        $map = [];
        $map[] = ['parent_id', '=', $parent_id];
        if (!empty($keyword)) $map[] = ['cate_name', 'like', "%$keyword%"];

        $model = new CategoryModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('parent_id', $parent_id);
        return $this->fetch();
    }

    public function listOrder()
    {
        $model = new CategoryModel();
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
        $parent_id = $this->request->param('parent_id');
        $model = new CategoryModel();
        $info = $model->where(['id' => $id])->find();
        if (!empty($info)) {
            $parent_id = $info['parent_id'];
        }
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $res = $model->create($data);
            } else {
                $res = $model->update($data, ['id' => $id]);
            }

            $this->success("保存成功！", url("Category/index", ['parent_id' => $parent_id]));
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            $this->assign('parent_id', $parent_id);
            return $this->fetch();
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new CategoryModel();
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

        $model = new CategoryModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }
}
