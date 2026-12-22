<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/12/17
 * Time: 11:08
 */

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\enum\WithdrawEnum;
use app\admin\model\ActivityOrderModel;
use app\admin\model\BalanceOrderModel;
use app\admin\model\CommonModel;
use app\admin\model\GoodsModel;
use app\admin\model\MemberOrderModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderModel;
use app\admin\model\ServiceOrderModel;
use app\admin\model\WithdrawModel;
use plugins\weipay\lib\PayPlugin;
use think\facade\Db;
use think\facade\Log;

class PayController extends AuthController
{
    /**
     * @OA\Post(
     *     tags={"订单支付"},
     *     summary="订单支付",
     *     path="/wxapp/pay/order_pay",
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="类型 1订单支付 4活动 5服务",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="新订单 传订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="order_id",
     *         in="query",
     *         description="待支付订单 传订单id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="pay_type",
     *         in="query",
     *         description="支付方式 1微信 2余额",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_pay()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $return = [];
            try {
                // 开启事务
                Db::startTrans();

                $order_num = $this->request->param('order_num');
                $order_id = $this->request->param('order_id');
                $pay_type = $this->request->param('pay_type', 1);
                $type = $this->request->param('type', 1);

                if ($type == 3) {
                    $model = new BalanceOrderModel();
                } elseif ($type == 2) {
                    $model = new MemberOrderModel();
                } elseif ($type == 4) {
                    $model = new ActivityOrderModel();
                } elseif ($type == 5) {
                    $model = new ServiceOrderModel();
                } else {
                    $model = new OrderModel();
                }

                $orderLogModel = new OrderLogModel();
                if (!empty($order_num)) {
                    $order_log = $orderLogModel->where(['order_num' => $order_num])->find();
                    if (empty($order_log)) {
                        throw new \Exception('获取订单信息失败！');
                    }
                    if ($order_log['status'] != 1) {
                        throw new \Exception('当前订单不支持付款！');
                    }

                    $pay_order_num = $order_num;
                    $amount = $order_log['amount'];
                } else {
                    $order_info = $model->where(['id' => $order_id])->find();
                    if (empty($order_info)) {
                        throw new \Exception('获取订单信息失败！');
                    }

                    $pay_order_num = $order_info['pay_order_num'];
                    if ($order_info['status'] != 1) {
                        throw new \Exception('当前订单不支持付款！');
                    }

                    if ($type == 1) {
                        $detailModel = new OrderDetailModel();
                        $goodsModel = new GoodsModel();
                        $order_detail = $detailModel->where('order_num', $order_info['order_num'])->select()->toArray();

                        // 批量取商品信息，避免 foreach N+1
                        $goodsIds = array_column($order_detail, 'goods_id');
                        $goodsMap = [];
                        if (!empty($goodsIds)) {
                            $goodsRows = $goodsModel->whereIn('id', $goodsIds)->select()->toArray();
                            foreach ($goodsRows as $g) {
                                $goodsMap[$g['id']] = $g;
                            }
                        }
                        foreach ($order_detail as $v) {
                            $goods = $goodsMap[$v['goods_id']] ?? null;
                            if (empty($goods) || $goods['status'] != 1) {
                                throw new \Exception($v['goods_name'] . '已下架');
                            }
                        }
                    }

                    $orderLogModel = new OrderLogModel();
                    $order_log = $orderLogModel->where(['order_num' => $pay_order_num])->find();
                    if (empty($order_log) || $order_log['amount'] != $order_info['amount']) {
                        $pay_order_num = generate_sn($model, 'order_num', 'M');
                        $model->update(['pay_order_num' => $pay_order_num], ['id' => $order_info['id']]);

                        CommonModel::addOrderLogPay($pay_order_num, $order_info['amount'], $type);
                        $amount = $order_info['amount'];
                    } else {
                        $amount = $order_log['amount'];
                    }
                }

                if ($amount <= 0) {
                    throw new \Exception('订单金额错误！');
                }

                if ($pay_type == OrderLogEnum::BALANCE_PAY) {
                    if ($amount > $this->user_info['user_money']) {
                        throw new \Exception('您的余额不足请充值！');
                    }

                    CommonModel::accountLogAdd($this->user_id, AccountLogEnum::BNW_DEC_ORDER, AccountLogEnum::DEC, $amount, $pay_order_num);

                    $orderLogModel->orderNotify($pay_order_num, OrderLogEnum::BALANCE_PAY);
                } else {
                    $PayClass = new PayPlugin();
                    $res = $PayClass->wxPayMini($pay_order_num, $amount, $this->openid);
                    if ($res['code'] == 1) {
                        $return['order_num'] = $pay_order_num;
                        $return['data'] = $res['data'];
                    } else {
                        throw new \Exception($res['msg']);
                    }
                }

                Db::commit();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success('成功', $return);
        }
    }

    public function wxPayNotify(): string
    {
        $Pay = new PayPlugin();

        $pay_data = $Pay->wxPayNotify();
        if ($pay_data['code'] != 1) {
            Log::write($pay_data['msg'], 'wxPayNotify');
        }

        $data = $pay_data['data'];
        Log::write($data, '订单回调');

        if ($data['event_type'] === 'TRANSACTION.SUCCESS') {

            $result = $data['resource']['ciphertext'];
            $pay_amount = $result['amount']['total'];
            $order_num = $result['out_trade_no'];
            $trade_no = $result['transaction_id'];

            $orderLogModel = new OrderLogModel();
            $order_log = $orderLogModel->where('order_num', $order_num)->find();
            if (!empty($order_log)) {
                if ($order_log['status'] == 1) {
                    $amount = round($order_log['amount'] * 100);
                    if ($amount == $pay_amount) {

                        try {
                            //操作订单回调
                            $orderLogModel->orderNotify($order_num, OrderLogEnum::WECHAT_PAY, $trade_no);
                        } catch (\Exception $e) {
                            Log::write('Order err' . $e->getMessage(), $order_num);
                        }

                        Log::write('Order paid success', $order_num);
                    } else {
                        Log::write('Amount error[' . $amount . '-' . $pay_amount . ']', $order_num);
                    }
                } else {
                    Log::write('Order status error - ' . $order_log['status'], $order_num);
                }
            } else {
                Log::write('Order does not exist', $order_num);
            }
        } else {
            Log::write('event_type:' . $data['event_type']);
        }
        ob_clean();
        return $Pay->wxPaySuccess();
    }

    public function returnCallback()
    {
        $data = $this->request->param();
        Log::write($data, 'returnCallback');
    }

    public function aliPayNotify(): string
    {
        $Pay = new PayPlugin();

        $pay_data = $Pay->aliPayNotify();
        if ($pay_data['code'] != 1) {
            Log::write($pay_data['msg'], 'wxPayNotify');
        }

        $data = $pay_data['data'];
        Log::write($data, '订单回调');

        if (in_array($data['trade_status'], ['TRADE_SUCCESS', 'TRADE_FINISHED'])) {

            $pay_amount = $data['total_amount'];
            $order_num = $data['out_trade_no'];

            $orderLogModel = new OrderLogModel();
            $order_log = $orderLogModel->where('order_num', $order_num)->find();
            if (!empty($order_log)) {
                if ($order_log['status'] == 1) {
                    $amount = $order_log['amount'];
                    if ($amount == $pay_amount) {

                        try {
                            //操作订单回调
                            $orderLogModel->orderNotify($order_num, OrderLogEnum::ALI_PAY);
                        } catch (\Exception $e) {
                            Log::write('Order err' . $e->getMessage(), $order_num);
                        }

                        Log::write('Order paid success', $order_num);
                    } else {
                        Log::write('Amount error[' . $amount . '-' . $pay_amount . ']', $order_num);
                    }
                } else {
                    Log::write('Order status error - ' . $order_log['status'], $order_num);
                }
            } else {
                Log::write('Order does not exist', $order_num);
            }
        } else {
            Log::write('trade_status:' . $data['trade_status']);
        }
        ob_clean();
        return $Pay->aliPaySuccess();
    }

    public function transferNotify(): string
    {
        $Pay = new PayPlugin();

        $pay_data = $Pay->wxPayNotify();
        if ($pay_data['code'] != 1) {
            Log::write($pay_data['msg'], 'transferNotify');
        }

        $data = $pay_data['data'];
        Log::write($data, 'transfer 订单回调');

        if ($data['event_type'] === 'MCHTRANSFER.BILL.FINISHED') {

            $result = $data['resource']['ciphertext'];
            $order_num = $result['out_bill_no'];

            $model = new WithdrawModel();
            $info = $model->where('order_num', $order_num)->find();
            if (!empty($info)) {
                if ($info['status'] == 1) {
                    if ($result['state'] == 'SUCCESS') {
                        //转账成功
                        $model->update(['status' => WithdrawEnum::STATUS_SUCCESS, 'state' => $result['state']], ['id' => $info['id']]);
                    } elseif ($result['state'] == 'FAIL') {
                        //转账失败
                        $model->update(['status' => WithdrawEnum::STATUS_FAIL, 'fail_reason' => $result['fail_reason'], 'state' => $result['state']], ['id' => $info['id']]);

                        try {
                            //拒绝
                            CommonModel::accountLogAdd($info['user_id'], AccountLogEnum::BW_INC_REFUSE_WITHDRAWAL, AccountLogEnum::INC, $info['num'], $info['order_num'], '提现驳回', ['withdraw_id' => $info['id'], 'reason' => $result['fail_reason']]);
                        } catch (\Exception $e) {
                            Log::write('transfer accountLogAdd err' . $e->getMessage(), $order_num);
                        }
                    }
                } else {
                    Log::write('transfer status error - ' . $info['status'], $order_num);
                }
            } else {
                Log::write('transfer does not exist', $order_num);
            }
        } else {
            Log::write('transfer event_type:' . $data['event_type']);
        }
        ob_clean();
        return $Pay->wxPaySuccess();
    }
}
