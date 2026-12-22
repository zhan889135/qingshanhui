<?php

namespace app\admin\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\WithdrawEnum;
use app\admin\model\CommonModel;
use app\admin\model\MemberModel;
use app\admin\model\WithdrawModel;
use cmf\controller\AdminBaseController;
use plugins\weipay\lib\PayPlugin;
use think\facade\Db;

class WithdrawController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $status = $this->request->param('status');
        $start_time = $this->request->param('start_time');
        $end_time = $this->request->param('end_time');
        $type = $this->request->param('type');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname|b.real_name|b.phone', 'like', "%$keyword%"];
        if (!empty($start_time)) $map[] = ['a.create_time', '>=', strtotime($start_time)];
        if (!empty($end_time)) $map[] = ['a.create_time', '<=', strtotime($end_time)];
        if (!empty($type)) $map[] = ['a.type', '=', $type];
        if (!empty($status)) $map[] = ['a.status', '=', $status - 1];

        $model = new WithdrawModel();
        $list = $model->getInfo($map);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();

        $this->assign("page", $page);
        $this->assign('list', $list);

        $where = [];
        $where[] = ['a.status', '=', 2];
        $count['total_amount'] = $model->alias('a')->leftjoin('member b', 'a.user_id = b.id')->where($map)->where($where)->sum('num');
        $where = [];
        $where[] = ['a.status', '=', 0];
        $count['withdrawing_amount'] = $model->alias('a')->leftjoin('member b', 'a.user_id = b.id')->where($map)->where($where)->sum('num');
        $this->assign('count', $count);

        $this->assign('status_list', WithdrawEnum::getStatusDesc(0, true));
        $this->assign('type_list', WithdrawEnum::getTypeDesc(0, true));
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

                $model = new WithdrawModel();
                $info = $model->where(['id' => $id])->find();
                if ($info['status'] != 0) {
                    throw new \Exception('不能进行此操作');
                }

                if ($status == 2) {
                    $model->update(['status' => WithdrawEnum::STATUS_FAIL, 'refuse_reason' => $text], ['id' => $info['id']]);
                    //拒绝
                    $log = CommonModel::accountLogAdd($info['user_id'], AccountLogEnum::BW_INC_REFUSE_WITHDRAWAL, AccountLogEnum::INC, $info['num'], $info['order_num'], '提现驳回', ['withdraw_id' => $id, 'reason' => $text]);
                    if (!$log) {
                        throw new \Exception('操作失败');
                    }
                } elseif ($status == 1) {
                    if ($info['type'] == WithdrawEnum::TYPE_WECHAT_CHANGE) {
                        $memberModel = new MemberModel();
                        $openid = $memberModel->where(['id' => $info['user_id']])->value('openid');

                        $notify_url = cmf_get_domain() . '/api/wxapp/pay/transferNotify';//回调地址
                        $PayClass = new PayPlugin();
                        $res = $PayClass->wxPayTransfer($info['money'], $openid, '商家转账', $notify_url, $info['order_num']);
                        if ($res['code'] != 1) {
                            throw new \Exception($res['msg'] ?? '转账失败');
                        }

                        $data = $res['data'];
                        if (isset($data['result_code']) && $data['result_code'] == 'SUCCESS') {
                            //存储返回信息
                            $out_bill_no = $data['out_bill_no'] ?? ''; //商户内部单号
                            $package_info = $data['package_info'] ?? '';//前端确认收款需要使用
                            $transfer_bill_no = $data['transfer_bill_no'] ?? '';//微信单号
                            $state = $data['state'] ?? '';//状态 一般是  WAIT_USER_CONFIRM
                            $wx_mch_id = $data['wx_mch_id'] ?? '';//提现商户号
                            $model->update([
                                'batch_id' => $transfer_bill_no,
                                'order_num' => $out_bill_no,
                                'status' => 1,
                                'refuse_reason' => $text,
                                'state' => $state,
                                'package_info' => $package_info,
                                'mch_id' => $wx_mch_id
                            ], ['id' => $info['id']]);
                        } else {
                            throw new \Exception($data['err_code_des'] ?? '转账失败');
                        }
                    } elseif ($info['type'] == WithdrawEnum::TYPE_ALI_CHANGE) {
                        $param = json_decode($info['param'], true);
                        $PayClass = new PayPlugin();
                        $res = $PayClass->aliPayTransfer($info['num'], $param['ali_account'], $param['real_name'], $info['order_num']);
                        if ($res && $res['code'] == 1) {
                            $model->update(['status' => WithdrawEnum::STATUS_SUCCESS], ['id' => $info['id']]);
                        } else {
                            throw new \Exception($res['msg'] ?? '转账失败');
                        }
                    } elseif ($info['type'] == WithdrawEnum::TYPE_BANK) {

                        throw new \Exception('暂未开通');

                    } elseif ($info['type'] == WithdrawEnum::TYPE_BALANCE) {
                        $log = CommonModel::accountLogAdd($info['user_id'], AccountLogEnum::BNW_INC_WITHDRAW, AccountLogEnum::INC, $info['num'], $info['order_num'], '提现成功', ['withdraw_id' => $id]);
                        if ($log) {
                            $model->update(['status' => WithdrawEnum::STATUS_SUCCESS], ['id' => $info['id']]);
                        } else {
                            throw new \Exception('操作失败');
                        }
                    }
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

            $model = new WithdrawModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }
}