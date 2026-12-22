<?php

namespace app\admin\controller;

use app\admin\model\LabelModel;
use cmf\controller\AdminBaseController;

/**
 * 标签设置（type: 1商品 2服务 3活动）
 */
class LabelController extends AdminBaseController
{
    public function index()
    {
        $type = $this->request->param('type', 1);
        $keyword = $this->request->param('keyword');

        $map = [];
        $map[] = ['type', '=', $type];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];

        $model = new LabelModel();
        $list = $model->where($map)->order('id desc')->paginate(10);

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
        $model = new LabelModel();
        $info = $model->where(['id' => $id])->find();
        if (!empty($info)) {
            $type = $info['type'];
        }
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $model->create($data);
                $this->success("添加成功！", url("Label/index", ['type' => $type]));
            } else {
                $model->update($data, ['id' => $id]);
                $this->success("保存成功！");
            }
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            $this->assign('type', $type);
            return $this->fetch();
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new LabelModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }
}
