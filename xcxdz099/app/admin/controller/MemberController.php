<?php

namespace app\admin\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\model\AccountLog;
use app\admin\model\CommonModel;
use app\admin\model\SignModel;
use cmf\controller\AdminBaseController;
use app\admin\model\MemberModel;
use plugins\php_excel\lib\ExcelPlugin;

class MemberController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $first_leader = $this->request->param('first_leader', 0);

        $map = [];
        if (!empty($keyword)) $map[] = ['id|nickname|phone', 'like', "%$keyword%"];
        if (!empty($first_leader)) $map[] = ['first_leader', '=', $first_leader];

        $model = new MemberModel();
        $list = $model->where($map)->order('id desc')->append(['first_leader_info'])->paginate(12);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        $this->assign('first_leader', $first_leader);
        return $this->fetch();
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new MemberModel();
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

        $model = new MemberModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function account_change()
    {
        $id = $this->request->param('id');
        $account_type = $this->request->param('account_type');
        if ($this->request->isPost()) {
            $num = $this->request->param('num');
            $type = $this->request->param('type');

            $model = new MemberModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $account_type_arr = [
                1 => [1 => AccountLogEnum::BNW_INC_ADMIN, 2 => AccountLogEnum::BNW_DEC_ADMIN],
                2 => [1 => AccountLogEnum::BW_INC_ADMIN, 2 => AccountLogEnum::BW_DEC_ADMIN],
                3 => [1 => AccountLogEnum::INTEGRAL_INC_ADMIN, 2 => AccountLogEnum::INTEGRAL_DEC_ADMIN],
            ];

            $change_type = $account_type_arr[$account_type][$type];
            if (empty($change_type)) {
                $this->error('类型错误');
            }

            $action = $type == 1 ? AccountLogEnum::INC : AccountLogEnum::DEC;

            CommonModel::accountLogAdd($id, $change_type, $action, $num);

            $this->success('操作成功');
        } else {
            $this->assign('id', $id);
            $this->assign('account_type', $account_type);
            return $this->fetch();
        }
    }

    public function first_leader()
    {
        $id = $this->request->param('id');
        $first_leader = $this->request->param('first_leader');
        $model = new MemberModel();
        if ($this->request->isPost()) {

            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->update(['first_leader' => $first_leader], ['id' => $id]);

            $this->success('操作成功');
        } else {
            $this->assign('id', $id);
            $this->assign('first_leader', $first_leader);

            $member_list = $model->where('id', '<>', $id)->order('id desc')->select();
            $this->assign('member_list', $member_list);
            return $this->fetch();
        }
    }

    public function sign_log()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];

        $model = new SignModel();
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

        return $this->fetch();
    }

    public function bill_log()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');
        $type = $this->request->param('type');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        if ($type == 1) {
            $map[] = ['change_type', 'in', AccountLogEnum::getBnwChangeType()];
        } elseif ($type == 2) {
            $map[] = ['change_type', 'in', AccountLogEnum::getBwChangeType()];
        } elseif ($type == 3) {
            $map[] = ['change_type', 'in', AccountLogEnum::getIntegralChangeType()];
        } else {
            $map[] = ['id', '=', -1];
        }

        $model = new AccountLog();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)
            ->order('a.id desc')
            ->paginate(10)->each(function ($item) {
                $item['change_type_desc'] = AccountLogEnum::getChangeTypeDesc($item['change_type']);
                $symbol = $item['action'] == AccountLogEnum::INC ? '+' : '-';
                $item['change_amount'] = $symbol . $item['change_amount'];
                return $item;
            });

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('type', $type);

        return $this->fetch();
    }

    public function billExcelExport()
    {
        $keyword = $this->request->param('keyword');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');
        $type = $this->request->param('type');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time . ' 00:00:00')];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time . ' 23:59:59')];
        if ($type == 1) {
            $map[] = ['change_type', 'in', AccountLogEnum::getBnwChangeType()];
        } elseif ($type == 2) {
            $map[] = ['change_type', 'in', AccountLogEnum::getIntegralChangeType()];
        } elseif ($type == 3) {
            $map[] = ['change_type', 'in', AccountLogEnum::getBwChangeType()];
        } else {
            $map[] = ['id', '=', -1];
        }

        $model = new AccountLog();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)
            ->order('a.id desc')
            ->select()->each(function ($item) {
                $item['create_time'] = date('Y-m-d H:i', $item['create_time']);
                $item['change_type_desc'] = AccountLogEnum::getChangeTypeDesc($item['change_type']);
                $symbol = $item['action'] == AccountLogEnum::INC ? '+' : '-';
                $item['change_amount'] = $symbol . $item['change_amount'];
                return $item;
            })->toArray();

        $headerRow = [
            ['rowName' => 'ID', 'rowVal' => 'id', 'width' => 30],
            ['rowName' => '用户信息', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '更改', 'rowVal' => 'change_amount', 'width' => 30],
            ['rowName' => '更改后', 'rowVal' => 'left_amount', 'width' => 30],
            ['rowName' => '类型', 'rowVal' => 'change_type_desc', 'width' => 30],
            ['rowName' => '关联单号', 'rowVal' => 'association_sn', 'width' => 30],
            ['rowName' => '创建时间', 'rowVal' => 'create_time', 'width' => 30],
        ];
        $Excel = new ExcelPlugin();
        $Excel->excelExport($list, $headerRow, ['fileName' => '记录导出']);
    }

}
