<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\model\ActivityOrderModel;
use app\admin\model\CommonModel;
use app\admin\model\CouponUserModel;
use app\admin\model\MemberModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderModel;
use app\admin\model\ServiceOrderModel;
use app\admin\model\SignModel;
use cmf\controller\RestBaseController;
use think\facade\Log;

class AutoDoController extends RestBaseController
{

    public function task()
    {
        $this->doUpdateUserCoupon();
        $this->autoCancelOrder();
        $this->autoConfirmOrder();
        $this->autoCancelReserveOrder();
        $this->signWeChatMsg();

        return 1;
    }

    /**
     * 自动取消活动/服务未支付订单（创建30分钟后）
     */
    public function autoCancelReserveOrder()
    {
        $map = [];
        $map[] = ['status', '=', 1];
        $map[] = ['create_time', '<', time() - 1800];

        foreach ([new ActivityOrderModel(), new ServiceOrderModel()] as $orderModel) {
            $list = $orderModel->where($map)->column('order_num');
            foreach ($list as $order_num) {
                $orderModel->cancelOrder($order_num);
            }
        }

        return 1;
    }

    public function signWeChatMsg()
    {
        if (time() > strtotime(date('Y-m-d') . ' 12:00:00')) {

            $WeChat = new \plugins\weipay\lib\WeChatPlugin();

            $openids = (new MemberModel())->where(['is_sign_msg' => 1])->column('openid', 'id');
            foreach ($openids as $uid => $openid) {
                $is_sign = (new SignModel())->where(['user_id' => $uid])->whereDay('sign_date')->count();
                if ($is_sign) {
                    continue;
                }

                $data = [];
                //模板ID
                $data['template_id'] = 'wDnczjYzv29rYl3J7I-mMo450aKm3InMs5PCAX9yeH0';
                //用户openID
                $data['touser'] = $openid;
                //跳转小程序页面
                $data['page'] = 'pages/index/index';
                //模板数据
                $data['data'] = [
                    "thing2" => [
                        "value" => '今天还没签到呦',
                    ],
                    "thing1" => [
                        "value" => '签到的积分',
                    ],
                    "number6" => [
                        "value" => (new SignModel())->where(['user_id' => $uid])->count(),
                    ],
                ];

                $WeChat->sendSubscribeByData($data, []);

                (new MemberModel())->update(['is_sign_msg' => 0], ['id' => $uid]);
            }
        }
    }

    /**
     * 更新过期优惠券
     */
    public function doUpdateUserCoupon()
    {
        $model = new CouponUserModel();

        $map[] = ['status', '=', 1];
        $map[] = ['end_time', '<', time()];
        $map[] = ['used', '=', 0];
        $model->update(['used' => 2], $map);

        return 1;
    }

    /**
     * 自动取消商城订单
     */
    public function autoCancelOrder()
    {
        $model = new OrderModel();

        $map = [];
        $map[] = ['status', '=', 1];
        $map[] = ['need_pay_time', '<', time()];
        $list = $model->where($map)->column('order_num');
        foreach ($list as $key => $order_num) {
            $model->orderCancel($order_num);
        }

        return 1;
    }

    /**
     * 自动确认收货
     */
    public function autoConfirmOrder()
    {
        $model = new OrderModel();

        $map = [];
        $map[] = ['status', '=', 4];
        $map[] = ['refund_status', 'in', [0, 4]];
        $map[] = ['take_time', '<', time() - 604800];
        $list = $model->where($map)->column('order_num');
        foreach ($list as $key => $order_num) {
            $model->orderConfirm($order_num);
        }

        return 1;
    }

    /**
     * 自动微信发货
     */
    public function autoWxShippingOrder()
    {
        $WeChat = new \plugins\weipay\lib\WeChatPlugin();
        $isTrade = $WeChat->isTradeUploadShipping();
        if ($isTrade['code'] == 1 && !empty($isTrade['data']) && $isTrade['data'] == true) {
            $shopOrderModel = new OrderModel();
            $map = [];
            $map[] = ['take_type', '=', 2];
            $map[] = ['status', 'in', [4, 6, 8]];
            $map[] = ['wx_shipping', '=', 0];
            $map[] = ['pay_type', '=', OrderLogEnum::WECHAT_PAY];
            $list = $shopOrderModel->where($map)->field('id,order_num,trade_no,user_id')->select()->toArray();
            foreach ($list as $key => $val) {
                $openid = (new MemberModel())->where(['id' => $val['user_id']])->value('openid', '');
                $res = $WeChat->uploadShippingInfo($val['trade_no'], $openid, '订单发货', 2);
                if ($res['code'] != 1) {
                    Log::write('uploadShippingInfo-' . $res['msg'], $val['order_num']);
                }

                $shopOrderModel->update(['wx_shipping' => 1], ['id' => $val['id']]);
            }
        }

        return 1;
    }
}
