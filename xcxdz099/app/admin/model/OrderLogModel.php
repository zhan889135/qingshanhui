<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use plugins\weipay\lib\PayPlugin;
use think\facade\Db;
use think\facade\Log;

/**
 * @mixin \think\Model
 */
class OrderLogModel extends BaseModel
{
    //
    protected $name = 'order_log';

    /**
     * @throws \Exception
     */
    public function orderNotify($order_num, $pay_type = 1, $trade_no = '')
    {
        try {
            // 开启事务
            Db::startTrans();

            $order_log = $this->where('order_num', $order_num)->find();
            if (empty($order_log)) throw new \Exception('查询信息失败！');

            $order_num = $order_log['order_num'];
            //支付完成更改订单状态
            $this->update(['status' => 2, 'pay_type' => $pay_type], ['order_num' => $order_num]);

            $where = ['pay_order_num' => $order_num];
            $update = ['status' => 2, 'pay_time' => time(), 'pay_type' => $pay_type, 'trade_no' => $trade_no];

            if ($order_log['type'] == OrderLogEnum::ORDER) {
                $model = new OrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::MEMBER_ORDER) {
                $model = new MemberOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::BALANCE_ORDER) {
                $model = new BalanceOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::ACTIVITY_ORDER) {
                $model = new ActivityOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::SERVICE_ORDER) {
                $model = new ServiceOrderModel();
            } else {
                throw new \Exception('订单类型错误！');
            }

            $order = $model->where($where)->select()->toArray();
            if (empty($order)) {
                throw new \Exception('查询订单详情失败！');
            }
            $model->update($update, $where);

            //累计消费达标赠送优惠券：仅统计会改变会员累计消费的订单类型
            $gift_user_ids = [];
            foreach ($order as $key => $item) {
                if (in_array($order_log['type'], [OrderLogEnum::ORDER, OrderLogEnum::SERVICE_ORDER, OrderLogEnum::ACTIVITY_ORDER], true)
                    && !empty($item['user_id'])) {
                    $gift_user_ids[(int)$item['user_id']] = 1;
                }

                if ($order_log['type'] == OrderLogEnum::ORDER) {
                    if ($item['take_type'] == 2) {
                        $model->update(['status' => 4, 'take_time' => time()], ['order_num' => $item['order_num']]);
                    }
                } elseif ($order_log['type'] == OrderLogEnum::MEMBER_ORDER) {
                    $memberModel = new MemberModel();
                    $user_info = $memberModel->where('id', $item['user_id'])->find();
                    if (empty($user_info)) throw new \Exception('用户不存在！');

                    if ($user_info['member_time'] > time()) {
                        $member_time = $user_info['member_time'] + ($item['day'] * 86400);
                    } else {
                        $member_time = time() + ($item['day'] * 86400);
                    }
                    $memberModel->update(['level_id' => $item['level_id'], 'member_time' => $member_time], ['id' => $item['user_id']]);
                } elseif ($order_log['type'] == OrderLogEnum::BALANCE_ORDER) {
                    CommonModel::accountLogAdd($item['user_id'], AccountLogEnum::BNW_INC_RECHARGE, AccountLogEnum::INC, $item['balance'], $item['order_num']);
                }
            }

            Db::commit();

            //支付成功后累计消费达标自动赠送优惠券（失败不阻断回调）
            if (!empty($gift_user_ids)) {
                try {
                    $gift_model = new GiftLogModel();
                    foreach (array_keys($gift_user_ids) as $gift_user_id) {
                        $gift_model->checkSpendGift((int)$gift_user_id);
                    }
                } catch (\Throwable $e) {
                    Log::write('累计消费达标赠送优惠券异常: ' . $e->getMessage(), 'gift');
                }
            }

            return true;
        } catch (\Exception $e) {
            // 如果发生错误，则回滚事务
            Db::rollback();

            throw new \Exception($e->getMessage());
        }
    }

    /**
     * @throws \Exception
     */
    public function orderRefund($order_num, $refund = 0)
    {
        try {
            // 开启事务
            Db::startTrans();

            $order_log = $this->where('order_num', $order_num)->find();
            if (empty($order_log)) throw new \Exception('查询信息失败！');

            if ($order_log['type'] == OrderLogEnum::ORDER) {
                $model = new OrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::MEMBER_ORDER) {
                $model = new MemberOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::BALANCE_ORDER) {
                $model = new BalanceOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::ACTIVITY_ORDER) {
                $model = new ActivityOrderModel();
            } elseif ($order_log['type'] == OrderLogEnum::SERVICE_ORDER) {
                $model = new ServiceOrderModel();
            } else {
                throw new \Exception('订单类型错误！');
            }

            $order = $model->where('pay_order_num', $order_num)->find();
            if (empty($order)) {
                throw new \Exception('查询订单信息失败！');
            }

            $amount = $order['amount'];
            $user_id = $order['user_id'];
            $pay_type = $order['pay_type'];

            if ($refund == 0) {
                if ($pay_type == OrderLogEnum::INTEGRAL_PAY) {
                    $refund = $order['deduct_point'] ?? 0;
                } else {
                    $refund = $order['amount'];
                }
            }

            if ($pay_type == OrderLogEnum::WECHAT_PAY) {
                $PayPlugin = new PayPlugin();
                $res = $PayPlugin->wxPayRefund($order_num, (float)$refund, (float)$amount);
                if ($res['code'] != 1) {
                    throw new \Exception($res['msg']);
                }
            } elseif ($pay_type == OrderLogEnum::BALANCE_PAY) {
                CommonModel::accountLogAdd($user_id, AccountLogEnum::BNW_INC_CANCEL_ORDER, AccountLogEnum::INC, $refund, $order_num);
            } elseif ($pay_type == OrderLogEnum::INTEGRAL_PAY) {
                CommonModel::accountLogAdd($user_id, AccountLogEnum::INTEGRAL_INC_CANCEL_INTEGRAL, AccountLogEnum::INC, $refund, $order_num);
            } elseif ($pay_type == OrderLogEnum::ALI_PAY) {
                $PayPlugin = new PayPlugin();
                $res = $PayPlugin->aliPayRefund($order_num, (float)$refund);
                if ($res['code'] != 1) {
                    throw new \Exception($res['msg']);
                }
            } else {
                throw new \Exception('支付方式错误！');
            }

            Db::commit();

            return true;
        } catch (\Exception $e) {
            // 如果发生错误，则回滚事务
            Db::rollback();

            throw new \Exception($e->getMessage());
        }
    }
}
