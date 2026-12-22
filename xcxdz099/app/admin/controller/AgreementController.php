<?php

namespace app\admin\controller;

use app\admin\model\AgreementModel;
use cmf\controller\AdminBaseController;

class AgreementController extends AdminBaseController
{
    public function index()
    {
        $model = new AgreementModel();
        $list = $model->order('id desc')->select();
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new AgreementModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (empty($info)) {
                $res = $model->create($data);

                $this->success("添加成功！", url("Agreement/index"));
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
            $model = new AgreementModel();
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
}