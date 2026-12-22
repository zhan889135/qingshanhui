<?php

namespace app\admin\controller;

use app\admin\model\ArticleModel;
use cmf\controller\AdminBaseController;

class ArticleController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        if (!empty($keyword)) $map[] = ['title', 'like', "%$keyword%"];

        $model = new ArticleModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function listOrder()
    {
        $model = new ArticleModel();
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
        $model = new ArticleModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $res = $model->create($data);

                $this->success("添加成功！", url("Article/index"));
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

            $model = new ArticleModel();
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

        $model = new ArticleModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }
}
