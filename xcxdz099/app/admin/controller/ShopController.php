<?php

namespace app\admin\controller;

use app\admin\model\RoleUserModel;
use app\admin\model\ShopModel;
use app\admin\model\UserModel;
use cmf\controller\AdminBaseController;
use think\facade\Db;

class ShopController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $status = $this->request->param('status');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.shop_name|a.username|a.phone', 'like', "%$keyword%"];
        if (!empty($status)) $map[] = ['a.status', '=', $status - 1];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time)];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time)];

        $model = new ShopModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->leftJoin('member b', 'a.user_id = b.id')
            ->where($map)
            ->append(['status_desc'])
            ->order('a.id desc')
            ->paginate(10);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();

        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('status_list', $model->status_list);
        return $this->fetch();
    }

    public function info()
    {
        $id = $this->request->param('id');

        $map = [];
        $map[] = ['a.id', '=', $id];

        $model = new ShopModel();
        $info = $model->alias('a')
            ->field('a.*,b.nickname')
            ->leftJoin('member b', 'a.user_id = b.id')
            ->where($map)
            ->find();

        $this->assign("info", $info);
        return $this->fetch();
    }

    public function update()
    {
        if ($this->request->isPost()) {
            try {
                Db::startTrans();

                $status = $this->request->param('status');
                $id = $this->request->param('id');
                $text = $this->request->param('text', '');

                $model = new ShopModel();
                $info = $model->where(['id' => $id])->find();
                if ($info['status'] != 0) {
                    throw new \Exception('不能进行此操作');
                }

                if ($status == 2) {
                    $model->update(['status' => 2, 'refuse_reason' => $text], ['id' => $info['id']]);
                } elseif ($status == 1) {
                    $userModel = new UserModel();
                    $roleUserModel = new RoleUserModel();

                    $account = $info['shop_name'] . '_' . $id;
                    $password = 123456;
                    $admin_id = $userModel->insertGetId([
                        'user_type' => 1,
                        'user_status' => 1,
                        'user_login' => $account,
                        'user_pass' => cmf_password($password),
                        'user_nickname' => $account,
                    ]);
                    $roleUserModel->create(['role_id' => 2, 'user_id' => $admin_id]);

                    $model->update(['status' => 1, 'admin_id' => $admin_id, 'account' => $account, 'password' => $password], ['id' => $info['id']]);
                }

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('操作成功');
        } else {
            $this->error('非法操作');
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new ShopModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }
}
