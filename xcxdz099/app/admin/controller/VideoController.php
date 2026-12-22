<?php

namespace app\admin\controller;

use app\admin\model\VideoModel;
use app\admin\model\ViewLogModel;
use cmf\controller\AdminBaseController;

/**
 * 视频设置管理
 */
class VideoController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        if (!empty($keyword)) $map[] = ['title', 'like', "%$keyword%"];

        $model = new VideoModel();
        $list = $model->where($map)->order('list_order,id desc')->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function view_log()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');
        $type = $this->request->param('type');
        $parent_id = $this->request->param('parent_id');

        $map = [];
        $map[] = ['a.type', '=', $type];
        $map[] = ['a.parent_id', '=', $parent_id];
        if (!empty($keyword)) $map[] = ['b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];

        $model = new ViewLogModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)
            ->order('a.id desc')
            ->paginate(10);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('type', $type);
        $this->assign('parent_id', $parent_id);

        return $this->fetch();
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new VideoModel();
        $info = $model->where(['id' => $id])->find();

        if ($this->request->isPost()) {
            $data = $this->request->param();

            //开关未勾选时不提交，需手动兜底
            $data['status'] = !empty($data['status']) ? 1 : 2;

            if (empty($info)) {
                $model->create($data);
                $this->success("添加成功！", url("Video/index"));
            } else {
                $model->update($data, ['id' => $id]);
                $this->success("保存成功！");
            }
        } else {
            $this->assign('id', $id);
            $this->assign('info', $info);
            return $this->fetch();
        }
    }

    public function listOrder()
    {
        $model = new VideoModel();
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

            $model = new VideoModel();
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

        $model = new VideoModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }
}
