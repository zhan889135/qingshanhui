<?php

namespace app\admin\controller;

use app\admin\model\FeedbackModel;
use cmf\controller\AdminBaseController;

/**
 * 意见反馈管理
 */
class FeedbackController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $status = $this->request->param('status');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname|a.phone|a.content', 'like', "%$keyword%"];
        if ($status !== '' && $status !== null) $map[] = ['a.status', '=', $status];

        $model = new FeedbackModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)
            ->order('a.id desc')
            ->append(['status_desc', 'status_color'])
            ->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        $this->assign('status', $status);
        return $this->fetch();
    }

    public function set()
    {
        $id = $this->request->param('id');
        $value = $this->request->param('value');
        $field = $this->request->param('field');

        $model = new FeedbackModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new FeedbackModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }
}
