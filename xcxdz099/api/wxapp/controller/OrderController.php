<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\model\AddressModel;
use app\admin\model\CartModel;
use app\admin\model\CategoryModel;
use app\admin\model\CommonModel;
use app\admin\model\CouponModel;
use app\admin\model\CouponUserModel;
use app\admin\model\ExchangeCouponModel;
use app\admin\model\ExchangeCouponUserModel;
use app\admin\model\ExpressModel;
use app\admin\model\FreightDataModel;
use app\admin\model\FreightModel;
use app\admin\model\GoodsModel;
use app\admin\model\GoodsSkuModel;
use app\admin\model\OrderCommentModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderModel;
use app\admin\model\OrderRefundModel;
use app\admin\model\SkuAttrModel;
use think\facade\Db;

class OrderController extends AuthController
{
    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="获取商城订单支付信息",
     *     path="/wxapp/order/get_order_page",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="商品id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="sku_id，如果商品有规格，就需要传sku_id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="cart_id",
     *         in="query",
     *         description="购物车下单就传这一个  数组",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="address_id",
     *         in="query",
     *         description="地址id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="coupon_id",
     *         in="query",
     *         description="优惠券id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="take_type",
     *         in="query",
     *         description="1快递 2自提 默认1",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_point",
     *         in="query",
     *         description="1积分抵扣",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_page()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $data = [];
            $exchange_coupon = null;
            try {
                // 开启事务
                Db::startTrans();

                $cart_id_arr = $this->request->param('cart_id');
                $coupon_id = $this->request->param('coupon_id', 0);
                $take_type = $this->request->param('take_type', 1);
                $is_point = $this->request->param('is_point', 0);
                $exchange_coupon_id = (int)$this->request->param('exchange_coupon_id', 0);

                $model = new OrderModel();
                $cartModel = new CartModel();
                $detailModel = new OrderDetailModel();
                $addressModel = new AddressModel();

                if ($exchange_coupon_id > 0 && !empty($cart_id_arr)) {
                    throw new \Exception('兑换券仅支持单商品兑换');
                }

                //地址信息
                $address_id = $this->request->param('address_id');
                $address_info = $addressModel->where(['id' => $address_id])->find();
                $city = $address_info['city'] ?? '';

                $order_num = generate_sn($model, 'order_num', 'M');

                if (!empty($cart_id_arr)) {
                    if (!is_array($cart_id_arr)) throw new \Exception('cart_id为数组');

                    // 一次性把整个购物车集合取出来，避免循环里 N 次 round-trip
                    $cartMap = [];
                    foreach ($cartModel->whereIn('id', $cart_id_arr)->select() as $row) {
                        $cartMap[$row['id']] = $row;
                    }

                    $goods_amount = 0;
                    $express_amount = 0;
                    foreach ($cart_id_arr as $k => $cart_id) {
                        $cart_info = $cartMap[$cart_id] ?? null;
                        if (empty($cart_info)) throw new \Exception('无此购物车数据');

                        $detail_res[$k] = $this->doAddOrderDetail($order_num, $cart_info['goods_id'], $cart_info['sku_id'], $cart_info['count'], $take_type, $city);
                        if ($detail_res[$k]['detail_res'] != true) throw new \Exception('订单创建失败');

                        $goods_amount += $detail_res[$k]['goods_amount'];
                        $express_amount += $detail_res[$k]['express_amount'];
                    }
                } else {
                    $goods_id = $this->request->param('goods_id');
                    $sku_id = $this->request->param('sku_id');
                    $count = $this->request->param('count', 1);

                    //兑换券预览：一张券兑 1 件，金额按 0 计算
                    $exchange_coupon = null;
                    if ($exchange_coupon_id > 0) {
                        $count = 1;
                        $exchange_coupon = ExchangeCouponUserModel::lockForExchange(
                            $exchange_coupon_id, (int)$this->user_id, ExchangeCouponModel::TYPE_GOODS, (int)$goods_id
                        );
                    }

                    $detail_res = $this->doAddOrderDetail($order_num, $goods_id, $sku_id, $count, $take_type, $city, $exchange_coupon_id > 0);
                    if ($detail_res['detail_res'] != true) throw new \Exception('订单创建失败');

                    $goods_amount = $detail_res['goods_amount'];
                    $express_amount = $detail_res['express_amount'];
                }

                //兑换订单不叠加优惠券、不使用积分抵扣
                $coupon_amount = 0;
                $deduct_point = 0;
                $deduct_amount = 0;
                if ($exchange_coupon_id > 0) {
                    $coupon_id = 0;
                } else {
                    //优惠券
                    $coupon_amount = $this->getCouponAmount($goods_amount, $coupon_id);

                    //订单抵扣
                    if ($is_point == 1) {
                        $point_data = $this->pointDeduct($goods_amount - $coupon_amount);
                        $deduct_point = $point_data['deduct_point'];
                        $deduct_amount = $point_data['deduct_amount'];
                    }
                }

                $last_need_pay = round(($goods_amount + $express_amount - $deduct_amount - $coupon_amount), 2);
                if ($last_need_pay <= 0) {
                    $last_need_pay = 0;
                }

                $goods_list = $detailModel->where(['order_num' => $order_num])->select();

                $data['goods_list'] = $goods_list;
                $data['goods_amount'] = round($goods_amount, 2);
                $data['coupon_amount'] = $coupon_amount;
                $data['express_amount'] = $express_amount;
                $data['deduct_point'] = $deduct_point;
                $data['deduct_amount'] = $deduct_amount;
                $data['amount'] = $last_need_pay;
                $data['exchange_coupon_id'] = $exchange_coupon_id;
                $data['exchange_coupon'] = empty($exchange_coupon) ? null : [
                    'id' => (int)$exchange_coupon['id'],
                    'name' => $exchange_coupon['name'],
                    'target_name' => $exchange_coupon['target_name'],
                    'end_time' => date('Y-m-d', (int)$exchange_coupon['end_time']),
                ];

                Db::rollback();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('成功', $data);
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="创建商城订单",
     *     path="/wxapp/order/create_shop_order",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="商品id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="sku_id，如果商品有规格，就需要传sku_id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="address_id",
     *         in="query",
     *         description="地址id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="cart_id",
     *         in="query",
     *         description="购物车下单就传这一个  数组",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="coupon_id",
     *         in="query",
     *         description="优惠券id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="remark",
     *         in="query",
     *         description="备注",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="take_type",
     *         in="query",
     *         description="1快递 2自提 默认1",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_point",
     *         in="query",
     *         description="1积分抵扣",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function create_shop_order()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $return = [];
            try {
                // 开启事务
                Db::startTrans();

                $cart_id_arr = $this->request->param('cart_id');
                $coupon_id = $this->request->param('coupon_id', 0);
                $take_type = $this->request->param('take_type', 1);
                $remark = $this->request->param('remark', '');
                $is_point = $this->request->param('is_point', 0);
                $exchange_coupon_id = (int)$this->request->param('exchange_coupon_id', 0);

                $model = new OrderModel();
                $cartModel = new CartModel();
                $detailModel = new OrderDetailModel();
                $addressModel = new AddressModel();

                $order_num = generate_sn($model, 'order_num', 'M');
                $pay_order_num = $order_num;
                $shop_id = 0;
                $exchange_coupon = null;

                //兑换券只能兑换单个商品，不支持购物车合并下单
                if ($exchange_coupon_id > 0 && !empty($cart_id_arr)) {
                    throw new \Exception('兑换券仅支持单商品兑换');
                }

                //地址信息
                $address_id = $this->request->param('address_id');
                $address_info = $addressModel->where(['id' => $address_id])->find();
                if (empty($address_info)) {
                    throw new \Exception('地址错误');
                }
                $city = $address_info['city'];

                if (!empty($cart_id_arr)) {
                    if (!is_array($cart_id_arr)) {
                        throw new \Exception('cart_id为数组');
                    }

                    // 一次性把整个购物车集合取出来，避免循环里 N 次 round-trip
                    $cartMap = [];
                    foreach ($cartModel->whereIn('id', $cart_id_arr)->select() as $row) {
                        $cartMap[$row['id']] = $row;
                    }

                    $goods_amount = 0;
                    $express_amount = 0;
                    $goods_name = [];
                    foreach ($cart_id_arr as $k => $cart_id) {
                        $cart_info = $cartMap[$cart_id] ?? null;
                        if (empty($cart_info)) {
                            throw new \Exception('无此购物车数据');
                        }

                        $detail_res[$k] = $this->doAddOrderDetail($order_num, $cart_info['goods_id'], $cart_info['sku_id'], $cart_info['count'], $take_type, $city);
                        if ($detail_res[$k]['detail_res'] != true) {
                            throw new \Exception('订单创建失败');
                        }

                        $goods_amount += $detail_res[$k]['goods_amount'];
                        $express_amount += $detail_res[$k]['express_amount'];
                        $goods_name[] = $detail_res[$k]['goods_name'];
                    }

                    $goods_name = implode(',', $goods_name);
                } else {
                    $goods_id = $this->request->param('goods_id');
                    $sku_id = $this->request->param('sku_id');
                    $count = $this->request->param('count', 1);

                    //兑换券：一张券兑 1 件，且商品必须与券的兑换范围一致
                    if ($exchange_coupon_id > 0) {
                        $count = 1;
                        $exchange_coupon = ExchangeCouponUserModel::lockForExchange(
                            $exchange_coupon_id, (int)$this->user_id, ExchangeCouponModel::TYPE_GOODS, (int)$goods_id
                        );
                    }

                    $detail_res = $this->doAddOrderDetail($order_num, $goods_id, $sku_id, $count, $take_type, $city, $exchange_coupon_id > 0);
                    if ($detail_res['detail_res'] != true) {
                        throw new \Exception('订单创建失败');
                    }

                    $goods_amount = $detail_res['goods_amount'];
                    $express_amount = $detail_res['express_amount'];
                    $goods_name = $detail_res['goods_name'];
                }

                //兑换订单不叠加优惠券、不使用积分抵扣，金额恒为 0
                $coupon_amount = 0;
                $deduct_point = 0;
                $deduct_amount = 0;
                if ($exchange_coupon_id > 0) {
                    $coupon_id = 0;
                } else {
                    //优惠券
                    $coupon_amount = $this->getCouponAmount($goods_amount, $coupon_id);

                    //积分抵扣
                    if ($is_point == 1) {
                        $point_data = $this->pointDeduct($goods_amount - $coupon_amount);
                        $deduct_point = $point_data['deduct_point'];
                        $deduct_amount = $point_data['deduct_amount'];
                    }
                }

                $last_need_pay = round(($goods_amount + $express_amount - $deduct_amount - $coupon_amount), 2);
                if ($last_need_pay <= 0) {
                    $last_need_pay = 0;
                }

                $params = [];
                $params['take_type'] = $take_type;
                $params['deduct_point'] = $deduct_point;
                $params['deduct_amount'] = $deduct_amount;
                $params['exchange_coupon_id'] = $exchange_coupon_id;
                $order_res = $this->doAddShopOrder($order_num, $pay_order_num, $goods_amount, $express_amount, $shop_id, $coupon_id, $address_info, $remark, 1, $params);
                if ($order_res) {
                    CommonModel::addOrderLogPay($pay_order_num, $last_need_pay, OrderLogEnum::ORDER);

                    //删除购物车
                    if (!empty($cart_id_arr)) {
                        $cartModel->where('id', 'in', $cart_id_arr)->delete();
                    }

                    //减库存
                    $detailModel->orderSetStockAndSellCount($order_num);

                    //优惠券已使用
                    if (!empty($coupon_id)) {
                        $userCouponModel = new CouponUserModel();
                        $userCouponModel->update(['used' => 1], ['id' => $coupon_id]);
                    }

                    //兑换券已使用（兑换后订单不可取消、不可退款）
                    if ($exchange_coupon_id > 0 && !empty($exchange_coupon)) {
                        ExchangeCouponUserModel::markUsed($exchange_coupon_id, $pay_order_num, (int)$exchange_coupon['coupon_id']);
                    }

                    //订单抵扣积分
                    if ($deduct_point > 0) {
                        CommonModel::accountLogAdd($this->user_id, AccountLogEnum::INTEGRAL_DEC_ORDER, AccountLogEnum::DEC, $deduct_point, $order_num, $goods_name);
                    }

                    if ($last_need_pay == 0) {
                        $orderLogModel = new OrderLogModel();
                        $orderLogModel->orderNotify($pay_order_num, 0);
                    }

                    $return['order_num'] = $pay_order_num;
                    $return['amount'] = $last_need_pay;
                    $return['type'] = OrderLogEnum::ORDER;
                } else {
                    throw new \Exception('创建订单失败');
                }

                Db::commit();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success('创建订单成功', $return);
        } else {
            $this->error('非法操作');
        }
    }

    public function pointDeduct($amount)
    {
        $set_config = cmf_get_option('set_config');

        $deduct_point_rate = $set_config['deduct_point_rate'];
        $deduct_point_max = $set_config['deduct_point_max'];

        if ($deduct_point_max > $amount) {
            $deduct_point_max = $amount;
        }

        $user_point = (int)$this->user_info['user_integral'];
        if ($user_point > 0 && $deduct_point_rate > 0 && $amount > 0) {
            $used_point = $user_point;
            $deduct_amount = round($used_point * $deduct_point_rate, 2);
            if ($deduct_amount > $deduct_point_max) {
                $used_point = round($deduct_point_max / $deduct_point_rate);
                $deduct_amount = $deduct_point_max;
            }
        } else {
            $used_point = 0;
            $deduct_amount = 0;
        }

        return ['deduct_point' => $used_point, 'deduct_amount' => $deduct_amount];
    }

    public function getCouponAmount($goods_amount, $coupon_id)
    {
        //优惠券
        $coupon_amount = 0;
        if (!empty($coupon_id)) {
            $userCouponModel = new CouponUserModel();
            $coupon_info = $userCouponModel->where(['id' => $coupon_id, 'user_id' => $this->user_id, 'used' => 0])->find();
            if (!empty($coupon_info)) {
                if ($coupon_info['full_amount'] > $goods_amount) {
                    throw new \Exception('金额不满优惠券');
                }
                //金额券直接取优惠金额，折扣券按订单金额折算，均按当前用户身份取值
                $coupon_amount = CouponModel::calcAmount($goods_amount, $coupon_info, GoodsModel::isDistributor($this->user_info) ? 1 : 0);
            } else {
                throw new \Exception('优惠券错误');
            }
        }

        return $coupon_amount;
    }

    public function getSkuNameValue($sku_id): array
    {
        $skuAttrModel = new  SkuAttrModel();

        $map = [];
        $map[] = ['a.sku_id', '=', $sku_id];
        $map[] = ['a.status', '=', 1];
        $sku_attr_list = $skuAttrModel->alias('a')
            ->field('b.attr_name,c.attr_value_name')
            ->join('shop_attr b', 'a.attr_id = b.id')
            ->join('shop_attr_value c', 'a.attr_value_id = c.id')
            ->where($map)->select();

        $sku_arr = [];
        $sku_value_arr = [];
        foreach ($sku_attr_list as $value) {
            $sku_value_arr[] = $value['attr_value_name'];
            $sku_arr[] = $value['attr_name'] . ':' . $value['attr_value_name'];
        }
        return ['sku_value' => implode(';', $sku_value_arr), 'sku_name_value' => implode(';', $sku_arr)];
    }

    public function doAddOrderDetail($order_num, $goods_id, $sku_id, $count, $take_type = 1, $city = '', $is_exchange = false): array
    {
        $goodsModel = new GoodsModel();
        $goods = $goodsModel->where(['id' => $goods_id])->find();
        if (empty($goods)) {
            throw new \Exception('商品错误');
        }
        if ($goods['status'] != 1) {
            throw new \Exception($goods['goods_name'] . '已下架');
        }

        //分销员下单按分销价结算（分销价为空时回落为商品价）
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        if (!CategoryModel::isVisibleToUser($goods['p_cate_id'] ?? 0, $is_distribution)) {
            throw new \Exception('无权购买该分类下的商品');
        }

        $data = [];
        $data['order_num'] = $order_num;
        $data['goods_id'] = $goods_id;
        $data['goods_name'] = $goods['goods_name'];
        $data['image'] = $goods['image'];
        $data['user_id'] = $this->user_id;
        $data['count'] = $count;

        if (!empty($sku_id)) {
            $skuModel = new GoodsSkuModel();
            $sku_info = $skuModel->where(['id' => $sku_id])->find();

            if (empty($sku_info) || $sku_info['status'] != 1) {
                throw new \Exception('商品规格错误，请重新选择！');
            }
            if ($count > $sku_info['stock'] || $sku_info['stock'] == 0) {
                throw new \Exception('库存不足');
            }

            $data['sku_id'] = $sku_id;
            $one_price = GoodsModel::resolvePrice($sku_info['price'], $sku_info['distribution_price'] ?? 0, $is_distribution);
            //兑换券兑换：商品金额记 0，券本身就是凭证
            $data['one_price'] = $is_exchange ? 0 : $one_price;
            $data['all_price'] = $data['one_price'] * $count;

            $return_sku_value = $this->getSkuNameValue($sku_id);
            $data['sku_value'] = $return_sku_value['sku_value'];
            $data['sku_name_value'] = $return_sku_value['sku_name_value'];
        } else {
            if ($count > $goods['stock'] || $goods['stock'] == 0) {
                throw new \Exception('库存不足');
            }

            $one_price = GoodsModel::resolvePrice($goods['price'], $goods['distribution_price'] ?? 0, $is_distribution);
            $data['one_price'] = $is_exchange ? 0 : $one_price;
            $data['all_price'] = $data['one_price'] * $count;
        }

        $goods_amount = $data['all_price'];

        $express_amount = 0;
        if (!$is_exchange && $take_type == 1 && !empty($goods['freight_id'])) {
            try {
                $express_amount = $this->calculateShippingCost($goods['freight_id'], $count, $city);
            } catch (\Exception $e) {
                throw new \Exception($e->getMessage());
            }
        }

        $model = new OrderDetailModel();
        $detail_res = $model->save($data);

        return ['detail_res' => $detail_res, 'goods_name' => $goods['goods_name'], 'goods_amount' => $goods_amount, 'express_amount' => $express_amount];
    }

    public function doAddShopOrder($order_num, $pay_order_num, $goods_amount, $express_amount, $shop_id, $coupon_id, $address_info, $remark = '', $coupon_amount_rate = 1, $param = []): bool
    {
        $data = [];
        $data['user_id'] = $this->user_id;
        $data['order_num'] = $order_num;
        $data['pay_order_num'] = $pay_order_num;
        $data['goods_amount'] = $goods_amount;
        $data['express_amount'] = $express_amount;
        $data['shop_id'] = $shop_id;
        $data['remark'] = $remark;
        $data['take_type'] = $param['take_type'] ?? 1;
        $data['deduct_point'] = $param['deduct_point'] ?? 0;
        $deduct_amount = $param['deduct_amount'] ?? 0;
        $data['deduct_amount'] = $deduct_amount;
        $data['promote_id'] = $this->user_info['first_leader'] ?? '';

        //优惠券
        try {
            $coupon_total_amount = $this->getCouponAmount($goods_amount, $coupon_id);
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }

        $coupon_amount = round($coupon_total_amount * $coupon_amount_rate, 2);

        $data['coupon_id'] = $coupon_id;
        $data['coupon_amount'] = $coupon_amount;
        $data['exchange_coupon_id'] = (int)($param['exchange_coupon_id'] ?? 0);

        $data['total_amount'] = round($goods_amount + $express_amount, 2);

        $last_need_pay = round($goods_amount + $express_amount - $deduct_amount - $coupon_amount, 2);
        if ($last_need_pay <= 0) {
            $last_need_pay = 0;
        }
        $data['amount'] = $last_need_pay;

        $set_config = cmf_get_option('set_config');
        $give_point_rate = $set_config['give_point_rate'] ?? 0;
        $data['give_point'] = $last_need_pay * $give_point_rate;

        $data['create_time'] = time();
        $data['need_pay_time'] = time() + 1800;

        $param_info['address'] = [
            'username' => $address_info['username'] ?? '',
            'phone' => $address_info['phone'] ?? '',
            'province' => $address_info['province'] ?? '',
            'city' => $address_info['city'] ?? '',
            'county' => $address_info['county'] ?? '',
            'address' => $address_info['address'] ?? '',
            'lng' => $address_info['lng'] ?? '',
            'lat' => $address_info['lat'] ?? '',
        ];
        $data['param'] = $param_info;

        $data['username'] = $address_info['username'] ?? '';
        $data['user_phone'] = $address_info['phone'] ?? '';
        $user_address = [$address_info['province'] ?? '', $address_info['city'] ?? '', $address_info['county'] ?? '', $address_info['address'] ?? ''];
        $data['user_address'] = implode(' ', $user_address);

        $model = new OrderModel();
        return $model->save($data);
    }

    public function calculateShippingCost($freight_id, $count, $city)
    {
        $model = new FreightModel();
        $dataModel = new FreightDataModel();
        $freightTemplate = $model->where(['id' => $freight_id])->find();
        if (empty($freightTemplate)) {
            throw new \Exception("运费模板错误");
        }

        // 检查是否包邮
        if ($freightTemplate['is_free'] == 1) {
            return 0; // 包邮，运费为0
        }

        // 一次性查运费模板的配送规则（type=1 可配送 + type=2 不可配送），避免两次查询
        $freightRules = $dataModel->where('freight_id', $freight_id)
            ->where('type', 'in', [1, 2])
            ->select()
            ->toArray();

        $notDeliverableCities = '';
        $deliverableCities = [];
        foreach ($freightRules as $rule) {
            if ($rule['type'] == 2) {
                $notDeliverableCities = $rule['citys'] ?? '';
            } else {
                $deliverableCities[] = $rule;
            }
        }

        if ($this->isCityExistence($city, $notDeliverableCities)) {
            throw new \Exception("{$city}无法配送");
        }

        foreach ($deliverableCities as $val) {
            if ($this->isCityExistence($city, $val['citys'])) {
                $num = 0;
                // 计算运费
                if ($val['price_rule'] == 1) {
                    $num = $count;
                } elseif ($val['price_rule'] == 2) {
                    $num = 1; // 可以根据实际情况调整
                } elseif ($val['price_rule'] == 3) {
                    // 假设你有一个预定义的商品体积
                    $num = 1; // 可以根据实际情况调整
                }

                return $this->calculateCost($val, $num);
            }
        }

        $num = 0;
        // 计算运费
        if ($freightTemplate['price_rule'] == 1) {
            $num = $count;
        } elseif ($freightTemplate['price_rule'] == 2) {
            $num = 1; // 可以根据实际情况调整
        } elseif ($freightTemplate['price_rule'] == 3) {
            // 假设你有一个预定义的商品体积
            $num = 1; // 可以根据实际情况调整
        }

        return $this->calculateCost($freightTemplate, $num);
    }

    public function isCityExistence($city, $citys)
    {
        $city_arr = explode(',', $citys);

        return in_array($city, $city_arr);
    }

    public function calculateCost($template, $num)
    {
        // 计算运费
        $price_rule = $template['price_rule'] ?? 1;

        $cost = 0;
        if ($price_rule == 1) {
            // 按数量计算运费
            if ($num <= $template['first_number']) {
                $cost = $template['first_price'];
            } else {
                $additionalQuantity = $num - $template['first_number'];
                $additionalCost = ceil($additionalQuantity / $template['continue_number']) * $template['continue_price'];
                $cost = $template['first_price'] + $additionalCost;
            }
        } elseif ($price_rule == 2) {
            // 按重量计算基础运费
            if ($num <= $template['first_number']) {
                $cost = $template['first_price'];
            } else {
                $additionalWeight = $num - $template['first_number'];
                $additionalCost = ceil($additionalWeight / $template['continue_number']) * $template['continue_price'];
                $cost = $template['first_price'] + $additionalCost;
            }
        } elseif ($price_rule == 3) {
            // 按体积计算基础运费
            if ($num <= $template['first_number']) {
                $cost = $template['first_price'];
            } else {
                $additionalVolume = $num - $template['first_number'];
                $additionalCost = ceil($additionalVolume / $template['continue_number']) * $template['continue_price'];
                $cost = $template['first_price'] + $additionalCost;
            }
        }

        return round($cost, 2);
    }

    /**
     * @OA\Get(
     *     tags={"商城订单"},
     *     summary="我的订单",
     *     path="/wxapp/order/get_order_list",
     *     @OA\Parameter(
     *         name="page_size",
     *         in="query",
     *         description="page_size",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="不传取全部，订单状态 1待付款 2待发货 4待收货 6待评价 8已完成 10取消 12售后",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_list()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size', 10);
        $status = $this->request->param('status');

        $map = [];
        if (!empty($status)) {
            if ($status == 12) {
                $map[] = ['refund_status', 'in', [1, 2, 4]];
            } elseif ($status == 8) {
                $map[] = ['status', 'in', [6, 8]];
            } else {
                $map[] = ['status', '=', $status];
            }
        }
        $map[] = ['user_id', '=', $this->user_id];

        $model = new OrderModel();
        $list = $model->field('id,order_num,amount,total_amount,status,refund_status,create_time,need_pay_time')
            ->where($map)
            ->order('id desc')
            ->append(['status_desc', 'goods_list'])
            ->paginate($page_size);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"商城订单"},
     *     summary="订单详情",
     *     path="/wxapp/order/get_order_info",
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_info()
    {
        $this->checkAuth();
        $order_num = $this->request->param('order_num');

        $model = new OrderModel();

        $map = [];
        $map[] = ['order_num', '=', $order_num];
        $map[] = ['user_id', '=', $this->user_id];
        $info = $model->where($map)->hidden(['param'])->append(['is_pay_type', 'goods_list', 'status_desc', 'shop_info'])->find();
        if (empty($info)) $this->error('获取订单信息失败');

        $this->success('获取成功', $info);
    }

    /**
     * @OA\Get(
     *     tags={"商城订单"},
     *     summary="订单快递详情",
     *     path="/wxapp/order/get_order_express",
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_express()
    {
        $this->checkAuth();
        $order_num = $this->request->param('order_num');

        $model = new OrderModel();
        $order = $model->where(['order_num' => $order_num])->find();
        if (empty($order)) $this->error('获取订单失败');

        $info = $order['param'];
        if (empty($order['user_phone'])) $this->error('获取手机号失败');
        if (empty($order['express_num'])) $this->error('订单还未发货');

        $express_num = $order['express_num'];
        $express_abbr = $info['express']['abbr'] ?? '';

        $customerName = substr($order['user_phone'], -4, 4);
        if ($express_abbr == 'SFEXPRESS') {
            $express_num = $order['express_num'] . ':' . $customerName;
        }

        $express = cmf_get_plugin_class("AliExpress");
        $Express = new $express();
        $result = $Express->expressQuery($express_num, $express_abbr, $customerName);
        if ($result['code'] == 1) {
            $this->success('请求成功', $result['data']);
        } else {
            $this->error($result['msg']);
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="取消订单",
     *     path="/wxapp/order/cancel_order",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="detail_id",
     *         in="query",
     *         description="订单详情 传ID",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_reason",
     *         in="query",
     *         description="取消原因 待付款不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_desc",
     *         in="query",
     *         description="取消描述 待付款不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_thumb",
     *         in="query",
     *         description="取消凭证 待付款不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_type",
     *         in="query",
     *         description="1仅退款 2退货退款 3换货 待付款不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="exchange_sku_id",
     *         in="query",
     *         description="换货 规格ID 待付款不传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function cancel_order()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $message = '';
            try {
                // 开启事务
                Db::startTrans();

                $order_num = $this->request->param('order_num');
                $detail_id = $this->request->param('detail_id');
                $refund_reason = $this->request->param('refund_reason');
                $refund_desc = $this->request->param('refund_desc');
                $refund_thumb = $this->request->param('refund_thumb');
                $refund_type = $this->request->param('refund_type', 2);
                $exchange_sku_id = $this->request->param('exchange_sku_id', 0);

                $model = new OrderModel();
                $refundModel = new OrderRefundModel();
                $detailModel = new OrderDetailModel();

                // 订单行锁：同一订单号的「申请退款 / 取消订单 / 撤销退款」必须串行，
                // 否则两个分支同时改 order.status / refund_status 会丢更新或重复退券。
                $info = $model->where(['order_num' => $order_num])->lock(true)->find();
                if (empty($info)) {
                    throw new \Exception('订单不存在');
                }

                //兑换券兑换的订单不支持取消、退款、售后
                if ((int)($info['exchange_coupon_id'] ?? 0) > 0) {
                    throw new \Exception('兑换券兑换的订单不支持取消或退换');
                }

                $status = $info['status'];

                /*// 售后行锁：用户撤销/管理员同意如果同时进入，第二步 update 会读到旧 status。
                $refund_info = $refundModel->where(['detail_id' => $detail_id, 'status' => 1])->lock(true)->find();
                if (!empty($refund_info)) {
                    //撤销 — 状态机驱动新 status（cur=1 cancel → 20）
                    $newRefundStatus = OrderRefundModel::nextStatus(
                        (int)$refund_info['type'], (int)$refund_info['status'], OrderRefundModel::ACTION_CANCEL
                    );
                    $refund = $refundModel->update(['status' => $newRefundStatus, 'cancel_time' => time()], ['id' => $refund_info['id']]);
                    if (!$refund) {
                        throw new \Exception('撤销失败2');
                    }

                    // order.refund_status 由统一 refreshOrderRefundStatus 重算：
                    // 撤销后这条不再 IN_PROGRESS，于是看是否还存在 status=2 的已退款
                    // （→ 4）或都没有（→ 0）。
                    $orderRefundStatus = OrderRefundModel::refreshOrderRefundStatus($info['order_num']);
                    $res = $model->update(['refund_status' => $orderRefundStatus], ['order_num' => $order_num]);
                    if (!$res) {
                        throw new \Exception('撤销失败1');
                    }

                    $message = '撤销成功';
                } else*/if ($status == 1) {
                    //待付款取消
                    $model->orderCancel($order_num);

                    $message = '取消成功';
                } elseif ($status == 2) {
                    //未发货退款
                    $res = $model->update(['refund_status' => 2], ['order_num' => $order_num]);
                    if (!$res) {
                        throw new \Exception('申请失败');
                    }

                    $refund_amount = $info['amount'];
                    if ($refund_amount > 0) {
                        $pay_order_num = $info['pay_order_num'];

                        $orderLogModel = new OrderLogModel();
                        $orderLogModel->orderRefund($pay_order_num, $refund_amount);
                    }

                    $model->orderCancel($order_num);

                    $message = '取消成功，支付金额已退回';
                } elseif ($status == 4) {
                    //发货之后退款 — 先插记录，再用 refreshOrderRefundStatus 反算 order.refund_status。
                    // 之前版本直接写死 = 1，对 detail_id=detailA 提交的同时，detailB 也已经在另一笔售后中，
                    // 会把 order.refund_status 错误覆盖。现在由统一 helper 在 IN_PROGRESS 状态分布下重算，
                    // 写 1 是它自然结果之一，但仍交给 helper 一处维护。
                    $detail = $detailModel->where('id', $detail_id)->find();
                    if (!$detail) {
                        throw new \Exception('订单商品查询失败');
                    }

                    $detail_count = $detailModel->where(['order_num' => $order_num])->count();
                    if ($detail_count == 1) {
                        $refund_amount = $info['amount'];
                    } else {
                        $refund_amount = $detail['all_price'];
                        if ($info['coupon_amount'] > 0) {
                            $coupon_rate = round($info['coupon_amount'] / $info['total_amount'], 2);

                            $refund_amount = round($detail['all_price'] * (1 - $coupon_rate), 2);
                        }
                    }

                    $data = [];
                    $data['type'] = $refund_type;
                    $data['user_id'] = $this->user_id;
                    $data['order_num'] = $info['order_num'];
                    $data['pay_order_num'] = $info['pay_order_num'];
                    $data['detail_id'] = $detail_id;
                    $data['refund_amount'] = $refund_amount;
                    $data['status'] = 1;
                    $data['refund_reason'] = $refund_reason;
                    $data['refund_desc'] = $refund_desc;
                    $data['refund_thumb'] = $refund_thumb;
                    if ($refund_type == 3 && !empty($exchange_sku_id)) {
                        $skuModel = new GoodsSkuModel();
                        $sku_info = $skuModel->where('id', $exchange_sku_id)->find();
                        if (empty($sku_info)) {
                            throw new \Exception('换货规格选择错误');
                        }
                        //按当前用户身份解析价格（分销员取分销价），与订单明细单价口径保持一致
                        $exchange_sku_price = GoodsModel::resolvePrice($sku_info['price'], $sku_info['distribution_price'] ?? 0, GoodsModel::isDistributor($this->user_info) ? 1 : 0);
                        if ($exchange_sku_price != $detail['one_price']) {
                            throw new \Exception('换货价格和订单价格不一致');
                        }
                        $data['exchange_sku_id'] = $exchange_sku_id;
                        $data['exchange_sku_name'] = $sku_info['sku_name'];
                        $data['exchange_sku_price'] = $exchange_sku_price;
                    }

                    $refund = $refundModel->create($data);
                    if (!$refund) {
                        throw new \Exception('申请失败');
                    }

                    // 联动 order.refund_status（统一由 refreshOrderRefundStatus 算）：
                    // 这条刚插入的 status=1 落在 IN_PROGRESS，结果一般是 1。
                    $orderRefundStatus = OrderRefundModel::refreshOrderRefundStatus($info['order_num']);
                    $model->update(['refund_status' => $orderRefundStatus], ['order_num' => $order_num]);

                    $message = '申请成功，请等待商家审核';
                } else {
                    throw new \Exception('当前不可操作');
                }

                Db::commit();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success($message);
        } else {
            $this->error('非法请求');
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="确认收货",
     *     path="/wxapp/order/confirm_order",
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function confirm_order()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $order_num = $this->request->param('order_num');

            $model = new OrderModel();
            $info = $model->where(['order_num' => $order_num])->find();
            if (empty($info)) $this->error('订单不存在');

            if ($info['status'] == 4 && in_array($info['refund_status'], [0, 4])) {
                $model->orderConfirm($order_num);

                $this->success('收货成功');
            } else {
                $this->error('当前订单不能确认收货');
            }
        } else {
            $this->error('非法请求');
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="评价",
     *     path="/wxapp/order/order_comment",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="detail_list",
     *         in="query",
     *         description="[['goods_id'=>1,'point'=>5,'content'=>'评价','thumb'=>'图片数组']]",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_comment()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $order_num = $this->request->param('order_num');
            $detail_list = $this->request->param('detail_list', []);

            $model = new OrderModel();
            $commentModel = new OrderCommentModel();

            $info = $model->where(['order_num' => $order_num])->find();
            if (empty($info)) $this->error('订单不存在');

            if ($info['status'] != 6 || !in_array($info['refund_status'], [0, 4])) $this->error('当前不能评价');

            try {
                Db::startTrans();

                foreach ($detail_list as $k => $v) {
                    if (empty($v['goods_id'])) {
                        continue;
                    }
                    $data = [];
                    $data['user_id'] = $this->user_id;
                    $data['order_num'] = $order_num;
                    $data['goods_id'] = $v['goods_id'];
                    $data['shop_id'] = 0;
                    $data['point'] = $v['point'] ?? 5;
                    $data['express_point'] = 0;
                    $data['ques_point'] = 0;
                    $data['content'] = $v['content'] ?? '';
                    $data['thumb'] = $v['thumb'] ?? [];
                    $commentModel->create($data);
                }

                $model->update(['status' => 8, 'finish_time' => time()], ['order_num' => $order_num]);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('评价成功');
        } else {
            $this->error('非法请求');
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城订单"},
     *     summary="删除订单",
     *     path="/wxapp/order/delete_shop_order",
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function delete_shop_order()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $order_num = $this->request->param('order_num');

            $model = new OrderModel();
            $info = $model->where(['user_id' => $this->user_id, 'order_num' => $order_num])->find();
            if (empty($info)) $this->error('订单不存在');

            if (in_array($info['status'], [1, 6, 8, 10])) {
                $info->destroy($info['id']);

                $this->success('删除成功');
            } else {
                $this->error('当前不能删除订单');
            }
        } else {
            $this->error('非法请求');
        }
    }

    /**
     * @OA\Get(
     *     tags={"商城订单"},
     *     summary="获取订单统计",
     *     path="/wxapp/order/get_order_count",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_count()
    {
        $this->checkAuth();
        $model = new OrderModel();

        $status_arr = [1, 2, 4, 6, 8, 10];
        $count = [];
        foreach ($status_arr as $status) {
            $count['status_' . $status] = 0;
        }

        $rows = $model->where('user_id', $this->user_id)
            ->field('status, COUNT(*) AS cnt')
            ->whereIn('status', $status_arr)
            ->group('status')
            ->select()
            ->toArray();
        foreach ($rows as $row) {
            $count['status_' . $row['status']] = (int)$row['cnt'];
        }

        $this->success('获取成功', $count);
    }

    /**
     * @OA\Get(
     *     tags={"订单售后"},
     *     summary="售后订单",
     *     path="/wxapp/order/refund_order_list",
     *     @OA\Parameter(
     *         name="page_size",
     *         in="query",
     *         description="page_size",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="不传取全部，1售后中 2已通过 4已拒绝 12已取消",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function refund_order_list()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size', 10);
        $status = $this->request->param('status');

        $map = [];
        if (!empty($status)) {
            if ($status == 2) {
                $map[] = ['status', 'in', [2, 6, 7, 8, 12, 14]];
            } elseif ($status == 4) {
                $map[] = ['status', 'in', [4, 10, 11]];
            } else {
                $map[] = ['status', '=', $status];
            }
        }
        $map[] = ['user_id', '=', $this->user_id];

        $model = new OrderRefundModel();
        $list = $model->where($map)->order('id desc')->append(['status_desc', 'goods_list'])->paginate($page_size);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"订单售后"},
     *     summary="售后订单详情",
     *     path="/wxapp/order/refund_order_info",
     *     @OA\Parameter(
     *         name="detail_id",
     *         in="query",
     *         description="订单详情id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function refund_order_info()
    {
        $this->checkAuth();
        $detail_id = $this->request->param('detail_id');

        $model = new OrderRefundModel();

        $map = [];
        $map[] = ['detail_id', '=', $detail_id];
        $info = $model->where($map)->hidden(['param'])->append(['goods_list', 'status_desc'])->find();
        if (empty($info)) $this->error('获取订单信息失败');

        $this->success('获取成功', $info);
    }

    /**
     * @OA\Get(
     *     tags={"订单售后"},
     *     summary="快递公司列表",
     *     path="/wxapp/order/get_express_list",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_express_list()
    {
        $model = new ExpressModel();
        $data = $model->where(['status' => 1])->order('id desc')->select();
        $this->success('请求成功', $data);
    }

    /**
     * @OA\Post(
     *     tags={"订单售后"},
     *     summary="添加退货信息",
     *     path="/wxapp/order/order_refund_express",
     *     @OA\Parameter(
     *         name="order_num",
     *         in="query",
     *         description="订单编号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="detail_id",
     *         in="query",
     *         description="订单详情ID",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_exp_name",
     *         in="query",
     *         description="快递名称",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="refund_exp_num",
     *         in="query",
     *         description="快递号",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_refund_express()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $order_num = $this->request->param('order_num');
            $detail_id = $this->request->param('detail_id');
            $refund_exp_name = $this->request->param('refund_exp_name');
            $refund_exp_num = $this->request->param('refund_exp_num');

            if (empty($refund_exp_name) || empty($refund_exp_num)) $this->error('请填写');

            $model = new OrderRefundModel();
            // 售后行锁：买家提交退货快递的同时，管理员可能正点拒绝/同意；
            // 取行锁让两条链路在事务里串行，避免状态从 6/7 被别的请求改成别的值。
            $info = $model->where(['order_num' => $order_num, 'user_id' => $this->user_id, 'detail_id' => $detail_id])
                ->where('status', 'in', [6, 7])
                ->lock(true)
                ->find();
            if (!empty($info)) {
                // 状态机 ACTION_BUYER_SHIP：仅 type=2 status=6 或 type=3 status=7 可跳到 8。
                // 若管理员已经同步拒了这条，状态机抛异常阻止提交快递号。
                $newRefundStatus = OrderRefundModel::nextStatus(
                    (int)$info['type'], (int)$info['status'], OrderRefundModel::ACTION_BUYER_SHIP
                );
                $model->update([
                    'refund_exp_name' => $refund_exp_name,
                    'refund_exp_num' => $refund_exp_num,
                    'refund_exp_time' => time(),
                    'status' => $newRefundStatus,
                ], ['id' => $info['id']]);

                $this->success('提交成功');
            } else {
                $this->error('当前不可操作');
            }
        } else {
            $this->error('非法请求');
        }
    }

    /**
     * @OA\Get(
     *     tags={"我的地址"},
     *     summary="添加、编辑、删除、设置默认收货地址",
     *     path="/wxapp/order/post_address_data",
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="add,edit,delete,default",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="编辑、删除、设置默认时传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="province",
     *         in="query",
     *         description="省",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="city",
     *         in="query",
     *         description="市",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="county",
     *         in="query",
     *         description="县区",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="address",
     *         in="query",
     *         description="详细地址",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="username",
     *         in="query",
     *         description="姓名",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="phone",
     *         in="query",
     *         description="电话",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_default",
     *         in="query",
     *         description="1默认",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function post_address_data()
    {
        if ($this->request->isPost()) {
            $this->checkAuth();
            $data = $this->request->param();
            $type = $this->request->param('type');
            $id = $this->request->param('id');
            $is_default = $this->request->param('is_default', 0);

            $model = new AddressModel();

            if ($type == 'add' || $type == 'edit') {
                $check_res = $this->validate($data, 'Address');

                if ($check_res !== true) {
                    $this->error($check_res);
                }
            }

            if ($type == 'add') {
                if ($is_default == 1) {
                    //清除其他的默认
                    $model->update(['is_default' => 0], ['is_default' => 1, 'user_id' => $this->user_id]);
                }

                $data['user_id'] = $this->user_id;
                $data['is_default'] = $is_default;

                /*  //经纬度
                  $lng_lat = $this->search_address($data['province'].$data['city'].$data['county'].$data['address']);

                  $data['lng'] = $lng_lat['lng'];
                  $data['lat'] = $lng_lat['lat'];*/

                $res = $model->create($data);
                if ($res) {
                    $this->success("添加成功!");
                } else {
                    $this->error('添加失败');
                }
            } elseif ($type == 'edit') {
                if ($is_default == 1) {
                    //清除其他的默认
                    $model->update(['is_default' => 0], ['is_default' => 1, 'user_id' => $this->user_id]);
                }

                $model = $model->where(['id' => $id, 'user_id' => $this->user_id])->find();
                if (empty($model)) {
                    $this->error('地址不存在');
                } else {
                    $data['is_default'] = $is_default;

                    /* //经纬度
                     $lng_lat = $this->search_address($data['province'].$data['city'].$data['county'].$data['address']);

                     $data['lng'] = $lng_lat['lng'];
                     $data['lat'] = $lng_lat['lat'];*/

                    $model->update($data, ['id' => $id, 'user_id' => $this->user_id]);
                }
                $this->success("更新成功!");
            } elseif ($type == 'delete') {

                $info = $model->where(['id' => $id, 'user_id' => $this->user_id])->find();
                if (empty($info)) {
                    $this->error('地址不存在');
                } else {
                    $model->update(['status' => 0], ['id' => $id, 'user_id' => $this->user_id]);
                }
                $this->success("删除成功!");
            } elseif ($type == 'default') {

                $info = $model->where(['id' => $id, 'user_id' => $this->user_id])->find();
                if (empty($info)) {
                    $this->error('地址不存在');
                } else {
                    $model->update(['is_default' => 0], ['is_default' => 1, 'user_id' => $this->user_id]);

                    $model->update(['is_default' => 1], ['id' => $id, 'user_id' => $this->user_id]);
                }
                $this->success("设置成功!");
            } else {
                $this->error('类型错误');
            }
        } else {
            $this->error('非法传参');
        }
    }

    /**
     * @OA\Get(
     *     tags={"我的地址"},
     *     summary="获取地址信息",
     *     path="/wxapp/order/get_address_info",
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="传id获取详情 不传获取列表",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_address_info()
    {
        $this->checkAuth();
        $id = $this->request->param('id');

        $model = new AddressModel();
        if (empty($id)) {
            $map = [];
            $map[] = ['status', '=', 1];
            $map[] = ['user_id', '=', $this->user_id];
            $data = $model->where($map)->order('is_default desc,id desc')->select();
        } else {
            $data = $model->where(['id' => $id])->find();
        }

        $this->success('获取成功', $data);
    }

    /**
     * @OA\Get(
     *     tags={"优惠券"},
     *     summary="获取能使用的优惠券 购物车/直接购买/价格",
     *     path="/wxapp/order/get_can_use_coupon",
     *     @OA\Parameter(
     *         name="cart_id",
     *         in="query",
     *         description="购物车id 数组",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="price",
     *         in="query",
     *         description="价格",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="商品id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="规格id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_can_use_coupon()
    {
        $this->checkAuth();
        $cart_id_arr = $this->request->param('cart_id');
        $goods_id = $this->request->param('goods_id');
        $price = $this->request->param('price');
        $type = $this->request->param('type', 2);

        $skuModel = new GoodsSkuModel();
        $cartModel = new CartModel();
        $goodsModel = new GoodsModel();
        $categoryModel = new CategoryModel();
        $userCouponModel = new CouponUserModel();
        //分销员按分销价计算满减门槛（与实际结算金额一致）
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;

        if (!empty($cart_id_arr)) {
            $list = [];
            $cate_info = [];
            $total_price = 0;
            $cart_list = $cartModel->where('id', 'in', $cart_id_arr)->order('id desc')->select()->toArray();

            // 批量取商品 + SKU 信息，避免 foreach 内 N+1
            $goodsIds = array_unique(array_column($cart_list, 'goods_id'));
            $skuIds = array_unique(array_filter(array_column($cart_list, 'sku_id')));
            $goodsMap = [];
            $skuMap = [];
            if (!empty($goodsIds)) {
                foreach ($goodsModel->whereIn('id', $goodsIds)->select()->toArray() as $g) {
                    $goodsMap[$g['id']] = $g;
                }
            }
            if (!empty($skuIds)) {
                foreach ($skuModel->whereIn('id', $skuIds)->select()->toArray() as $s) {
                    $skuMap[$s['id']] = $s;
                }
            }

            foreach ($cart_list as &$value) {
                $goods = $goodsMap[$value['goods_id']] ?? [];
                $cate_id = $goods['p_cate_id'] ?? 0;
                $value['price'] = $goods['price'] ?? 0;
                $value['distribution_price'] = $goods['distribution_price'] ?? 0;
                if (!empty($value['sku_id']) && isset($skuMap[$value['sku_id']])) {
                    $value['price'] = $skuMap[$value['sku_id']]['price'];
                    $value['distribution_price'] = $skuMap[$value['sku_id']]['distribution_price'] ?? 0;
                }
                //分销员按分销价计算满减门槛（与实际结算金额一致）
                $value['price'] = GoodsModel::resolvePrice($value['price'], $value['distribution_price'], $is_distribution);
                $this_item_price = $value['price'] * $value['count'];
                $total_price += $this_item_price;

                //单商品优惠券
                $map_g = [];
                $map_g[] = ['user_id', '=', $this->user_id];
                $map_g[] = ['start_time', '<=', time()];
                $map_g[] = ['end_time', '>=', time()];
                $map_g[] = ['used', '=', 0];
                $map_g[] = ['full_amount', '<=', $this_item_price];
                $map_g[] = ['type', '=', 2];//商品
                $map_g[] = ['goods_id', '=', $value['goods_id']];//商品
                $one_coupon = $userCouponModel->where($map_g)->select()->toArray();
                if (!empty($one_coupon)) {
                    $list = $one_coupon;
                }
                if (empty($cate_info[$cate_id])) {
                    $cate_info[$cate_id] = 0;
                }

                $cate_info[$cate_id] += $this_item_price;
            }

            foreach ($cate_info as $cate_id => $item_price) {
                $map_c = [];
                $map_c[] = ['user_id', '=', $this->user_id];
                $map_c[] = ['start_time', '<=', time()];
                $map_c[] = ['end_time', '>=', time()];
                $map_c[] = ['used', '=', 0];
                $map_c[] = ['full_amount', '<=', $item_price];
                $map_c[] = ['type', '=', 3];//分类
                $map_c[] = ['cate_id', '=', $cate_id];
                $two_coupon = $userCouponModel->where($map_c)->select()->toArray();
                if (!empty($two_coupon)) {
                    $list = array_merge($list, $two_coupon);
                }
            }

            $total_price = round($total_price, 2);

            $map = [];
            $map[] = ['user_id', '=', $this->user_id];
            $map[] = ['start_time', '<=', time()];
            $map[] = ['end_time', '>=', time()];
            $map[] = ['used', '=', 0];
            $map[] = ['full_amount', '<=', $total_price];
            $map[] = ['type', '=', 1];//通用
            $three_coupon = $userCouponModel->where($map)->select()->toArray();
            if (!empty($three_coupon)) {
                $list = array_merge($list, $three_coupon);
            }

            // 批量取商品名 + 分类名，避免 foreach N+1
            $goodsIds = array_unique(array_filter(array_column($list, 'goods_id')));
            $cateIds = array_unique(array_filter(array_column($list, 'cate_id')));
            $goodsNameMap = [];
            $cateNameMap = [];
            if (!empty($goodsIds)) {
                foreach ($goodsModel->whereIn('id', $goodsIds)->column('goods_name', 'id') as $id => $name) {
                    $goodsNameMap[$id] = $name;
                }
            }
            if (!empty($cateIds)) {
                foreach ($categoryModel->whereIn('id', $cateIds)->column('cate_name', 'id') as $id => $name) {
                    $cateNameMap[$id] = $name;
                }
            }

            $type_name = [1 => '通用', 2 => '商城类', 3 => '商城类目', 4 => '服务类', 5 => '活动类'];
            foreach ($list as &$item) {
                $item['type_name'] = $type_name[$item['type']];
                $item['goods_name'] = $goodsNameMap[$item['goods_id']] ?? '';
                $item['cate_name'] = $cateNameMap[$item['cate_id']] ?? '';
            }
        } elseif (!empty($goods_id)) {
            $sku_id = $this->request->param('sku_id');
            $count = $this->request->param('count', 1);

            $goods = $goodsModel->where(['id' => $goods_id])->find();
            if (empty($goods)) $this->error('商品错误');

            $cate_id = $goods['p_cate_id'];

            if (!empty($sku_id)) {
                //取sku信息
                $sku_info = $skuModel->where(['id' => $sku_id])->find();
                if (empty($sku_info)) $this->error('商品错误');

                if ($count > $sku_info['stock'] || $sku_info['stock'] == 0) $this->error('库存不足');
                $total_price = GoodsModel::resolvePrice($sku_info['price'], $sku_info['distribution_price'] ?? 0, $is_distribution) * $count;
            } else {
                if ($count > $goods['stock'] || $goods['stock'] == 0) $this->error('库存不足');
                $total_price = GoodsModel::resolvePrice($goods['price'], $goods['distribution_price'] ?? 0, $is_distribution) * $count;
            }

            $map = [];
            $map[] = ['user_id', '=', $this->user_id];
            $map[] = ['start_time', '<=', time()];
            $map[] = ['end_time', '>=', time()];
            $map[] = ['used', '=', 0];
            $map[] = ['full_amount', '<=', $total_price];
            $map[] = ['type', '=', 1];//通用

            $map_g = [];
            $map_g[] = ['user_id', '=', $this->user_id];
            $map_g[] = ['start_time', '<=', time()];
            $map_g[] = ['end_time', '>=', time()];
            $map_g[] = ['used', '=', 0];
            $map_g[] = ['full_amount', '<=', $total_price];
            $map_g[] = ['type', '=', 2];//商品
            $map_g[] = ['goods_id', '=', $goods_id];//商品

            $map_c = [];
            $map_c[] = ['user_id', '=', $this->user_id];
            $map_c[] = ['start_time', '<=', time()];
            $map_c[] = ['end_time', '>=', time()];
            $map_c[] = ['used', '=', 0];
            $map_c[] = ['full_amount', '<=', $total_price];
            $map_c[] = ['type', '=', 3];//分类
            $map_c[] = ['cate_id', '=', $cate_id];

            $list = $userCouponModel->whereOr([$map, $map_g, $map_c])->select()->toArray();

            $type_name = [1 => '通用', 2 => '商城类', 3 => '商城类目', 4 => '服务类', 5 => '活动类'];
            foreach ($list as &$item) {
                $item['type_name'] = $type_name[$item['type']];
                $item['goods_name'] = $goodsModel->where(['id' => $item['goods_id']])->value('goods_name', '');
                $item['cate_name'] = $categoryModel->where(['id' => $item['cate_id']])->value('cate_name', '');
            }
        } else {
            $map = [];
            $map[] = ['user_id', '=', $this->user_id];
            $map[] = ['start_time', '<=', time()];
            $map[] = ['end_time', '>=', time()];
            $map[] = ['used', '=', 0];
            $map[] = ['full_amount', '<=', $price];
            $map[] = ['type', 'in', [1, $type]];
            $list = $userCouponModel->where($map)->select()->toArray();
        }

        //按当前身份解析券面金额/折扣（金额券 amount，折扣券 discount）
        $resolve = function (array $items) use ($is_distribution) {
            foreach ($items as &$it) {
                $r = CouponModel::resolveForUser($it, $is_distribution);
                $it['coupon_type'] = $r['coupon_type'];
                $it['amount'] = $r['amount'];
                $it['discount'] = $r['discount'];
                $it['amount_desc'] = $r['amount_desc'];
                $it['value_desc'] = $r['value_desc'];
            }
            unset($it);
            return $items;
        };
        $list = $resolve($list);

        usort($list, function ($a, $b) {
            return $a['end_time'] <=> $b['end_time'];
        });

        $yes_ids = array_column($list, 'id');

        $not_map = [];
        $not_map[] = ['user_id', '=', $this->user_id];
        $not_map[] = ['start_time', '<=', time()];
        $not_map[] = ['end_time', '>=', time()];
        $not_map[] = ['used', '=', 0];
        $not_map[] = ['id', 'not in', $yes_ids];
        $not_map[] = ['type', 'in', [1, $type]];
        $not_list = $resolve($userCouponModel->where($not_map)->select()->toArray());

        $this->success('获取成功', ['list' => $list, 'not_list' => $not_list]);
    }

    /**
     * @OA\Get(
     *     tags={"优惠券"},
     *     summary="优惠券列表",
     *     path="/wxapp/order/get_coupon_list",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="get_type",
     *         in="query",
     *         description="类型 1领取 2积分兑换 3新人优惠券",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="cate_id",
     *         in="query",
     *         description="优惠券分类ID（分类在后台「分类管理-优惠券分类」维护），不传或传0返回全部",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_coupon_list()
    {
        $this->checkAuth();

        $get_type = $this->request->param('get_type', 1);
        $cate_id = $this->request->param('cate_id', 0);
        $page_size = $this->request->param('page_size', 10);

        $map = [];
        $map[] = ['status', '=', 1];
        $map[] = ['count', '>', 0];
        $map[] = ['end_time', '>', time()];
        $map[] = ['get_type', '=', $get_type];
        if (!empty($cate_id)) $map[] = ['coupon_cate_id', '=', (int)$cate_id];

        $model = new CouponModel();
        $list = $model->field('id,name,amount,full_amount,start_time,end_time,count,type,limit,get_type,point,coupon_cate_id,coupon_type,discount,distribution_amount,distribution_discount')->where($map)->order('id desc')->append(['type_desc', 'cate_name'])->paginate($page_size);
        // 批量获取用户已领取数量，替换逐行查询（N+1 -> 2 queries total）
        $couponIds = array_column($list->items(), 'id');
        $selectedCounts = [];
        if (!empty($couponIds)) {
            $couponUserModel = new CouponUserModel();
            $rows = $couponUserModel->where('coupon_id', 'in', $couponIds)
                ->where('user_id', $this->user_id)
                ->where('is_send', 0)
                ->group('coupon_id')
                ->column('COUNT(*)', 'coupon_id');
            foreach ($couponIds as $cid) {
                $selectedCounts[$cid] = (int)($rows[$cid] ?? 0);
            }
        }
        //分销员看到的券面金额/折扣为分销员专属值
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        $list->each(function ($item) use ($selectedCounts, $is_distribution) {
            $item['select'] = $selectedCounts[$item['id']] ?? 0;
            $item['is_receive'] = $item['select'] >= $item['limit'] ? 1 : 0;
            //金额券返回 amount，折扣券返回 discount，均按当前身份解析
            $resolved = CouponModel::resolveForUser($item->getData(), $is_distribution);
            $item['coupon_type'] = $resolved['coupon_type'];
            $item['amount'] = $resolved['amount'];
            $item['discount'] = $resolved['discount'];
            $item['amount_desc'] = $resolved['amount_desc'];
            $item['value_desc'] = $resolved['value_desc'];
            return $item;
        });
        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"优惠券"},
     *     summary="新人优惠券（只返回待领取的，已领取的不返回）",
     *     path="/wxapp/order/newcomer_coupon_list",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function newcomer_coupon_list()
    {
        $this->checkAuth();

        //分销员看到的券面金额/折扣为分销员专属值
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        $list = CouponModel::getNewcomerCoupons((int)$this->user_id, $this->user_info, $is_distribution);

        $this->success('获取成功', ['list' => $list, 'count' => count($list)]);
    }

    /**
     * newcomer_coupon_list 的别名，命名与 get_coupon_list 保持一致
     */
    public function get_newcomer_coupon_list()
    {
        $this->newcomer_coupon_list();
    }

    /**
     * @OA\Post(
     *     tags={"优惠券"},
     *     summary="领取/兑换优惠券（get_type=2 扣积分）",
     *     path="/wxapp/order/select_coupon",
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="优惠券id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function select_coupon()
    {
        $this->checkAuth();
        $coupon_id = (int)$this->request->param('id');

        try {
            $res = $this->doReceiveCoupon($coupon_id);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $this->success($res['is_exchange'] ? '兑换成功' : '领取成功');
    }

    /**
     * @OA\Post(
     *     tags={"优惠券"},
     *     summary="一键领取全部新人优惠券",
     *     path="/wxapp/order/newcomer_coupon_receive_all",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function newcomer_coupon_receive_all()
    {
        $this->checkAuth();

        $config = CouponModel::newcomerConfig();
        if (empty($config['status'])) {
            $this->error('新人优惠券活动未开启');
        }
        if (!CouponModel::isNewcomer($this->user_info, $config['days'])) {
            $this->error('新人优惠券仅限新用户领取');
        }

        //分销员看到的券面金额/折扣为分销员专属值
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;

        //只领取「待领取」的券（已领满的不在列表里）
        $list = CouponModel::getNewcomerCoupons((int)$this->user_id, $this->user_info, $is_distribution);
        if (empty($list)) {
            $this->error('暂无可领取的新人优惠券');
        }

        $success_list = [];
        $fail_list    = [];
        foreach ($list as $item) {
            try {
                //积分兑换券会扣积分，必须由用户单独确认，一键领取跳过
                $this->doReceiveCoupon((int)$item['id'], false);
                $success_list[] = [
                    'id'          => (int)$item['id'],
                    'name'        => $item['name'],
                    'amount'      => $item['amount'],
                    'amount_desc' => $item['amount_desc'],
                    'value_desc'  => $item['value_desc'],
                ];
            } catch (\Exception $e) {
                $fail_list[] = [
                    'id'   => (int)$item['id'],
                    'name' => $item['name'],
                    'msg'  => $e->getMessage(),
                ];
            }
        }

        //领取后重新查询，前端可直接用它刷新券列表
        $remain        = CouponModel::getNewcomerCoupons((int)$this->user_id, $this->user_info, $is_distribution);
        $success_count = count($success_list);

        if ($success_count <= 0) {
            $this->error('领取失败：' . ($fail_list[0]['msg'] ?? '未知原因'), [
                'total'         => count($list),
                'success_count' => 0,
                'fail_count'    => count($fail_list),
                'success_list'  => $success_list,
                'fail_list'     => $fail_list,
                'remain_list'   => $remain,
                'remain_count'  => count($remain),
            ]);
        }

        $this->success('成功领取' . $success_count . '张优惠券', [
            'total'         => count($list),
            'success_count' => $success_count,
            'fail_count'    => count($fail_list),
            'success_list'  => $success_list,
            'fail_list'     => $fail_list,
            'remain_list'   => $remain,
            'remain_count'  => count($remain),
        ]);
    }

    /**
     * newcomer_coupon_receive_all 的别名
     */
    public function receive_all_newcomer_coupon()
    {
        $this->newcomer_coupon_receive_all();
    }

    /**
     * 领取单张优惠券的核心逻辑（select_coupon / 一键领取共用）
     *
     * 与旧实现一致，只是把 $this->error() 换成抛异常，便于批量领取时逐张容错。
     *
     * @param int  $coupon_id  优惠券模板ID
     * @param bool $allow_point 是否允许积分兑换券（批量领取传 false，避免静默扣积分）
     * @return array{id:int,name:string,is_exchange:bool}
     * @throws \Exception
     */
    protected function doReceiveCoupon($coupon_id, $allow_point = true): array
    {
        $coupon_id = (int)$coupon_id;

        $model       = new CouponUserModel();
        $couponModel = new CouponModel();

        $coupon_info = $couponModel->where(['id' => $coupon_id])->find();
        if (empty($coupon_info)) throw new \Exception('优惠券不存在');
        if ($coupon_info['count'] <= 0) {
            throw new \Exception('优惠券已领取完');
        }

        //积分兑换校验（get_type: 1领取 2积分兑换）
        $is_exchange = ($coupon_info['get_type'] ?? 1) == 2;
        $need_point  = $is_exchange ? (int)($coupon_info['point'] ?? 0) : 0;
        if ($is_exchange && !$allow_point) {
            throw new \Exception('该券需积分兑换，请单独领取');
        }
        if ($is_exchange && (int)$this->user_info['user_integral'] < $need_point) {
            throw new \Exception('积分不足');
        }

        //新人优惠券：以 AppInfo 配置为准（开关、新人期限、每人限领张数）
        //放在通用限领校验之前，重复领取时提示更精准
        $newcomer          = CouponModel::newcomerConfig();
        $is_newcomer_coupon = (int)($coupon_info['get_type'] ?? 1) === CouponModel::GET_TYPE_NEWCOMER
            || in_array($coupon_id, $newcomer['coupons'], true);
        if ($is_newcomer_coupon) {
            if (empty($newcomer['status'])) {
                throw new \Exception('新人优惠券活动未开启');
            }
            if (!in_array($coupon_id, $newcomer['coupons'], true)) {
                throw new \Exception('该优惠券未配置为新人优惠券');
            }
            if (!CouponModel::isNewcomer($this->user_info, $newcomer['days'])) {
                throw new \Exception('新人优惠券仅限新用户领取');
            }
            //后台赠送/达标赠送同样视为已领取，避免重复发放
            $owned = (new CouponUserModel())->where(['user_id' => $this->user_id, 'coupon_id' => $coupon_id])->count();
            if ($owned >= max(1, (int)$coupon_info['limit'])) {
                throw new \Exception('你已领取过该优惠券');
            }
        }

        $limit = $coupon_info['limit'];
        $map   = [];
        $map['user_id']   = $this->user_id;
        $map['coupon_id'] = $coupon_id;
        $map['is_send']   = 0;
        $have_count = $model->where($map)->count();
        if ($have_count >= $limit) {
            throw new \Exception('超出可领取数量');
        }

        try {
            Db::startTrans();

            //积分兑换扣积分
            if ($is_exchange && $need_point > 0) {
                CommonModel::accountLogAdd($this->user_id, AccountLogEnum::INTEGRAL_DEC_COUPON, AccountLogEnum::DEC, $need_point, $coupon_id, $coupon_info['name']);
            }

            $data = [];
            $data['user_id']              = $this->user_id;
            $data['coupon_id']            = $coupon_id;
            $data['status']               = 1;
            $data['name']                 = $coupon_info['name'];
            $data['type']                 = $coupon_info['type'];
            $data['start_time']           = $coupon_info['start_time'];
            $data['end_time']             = $coupon_info['end_time'];
            $data['amount']               = $coupon_info['amount'];
            $data['distribution_amount']  = $coupon_info['distribution_amount'] ?? 0;
            $data['full_amount']          = $coupon_info['full_amount'];
            $data['coupon_type']          = $coupon_info['coupon_type'] ?? CouponModel::COUPON_TYPE_AMOUNT;
            $data['discount']             = $coupon_info['discount'] ?? 0;
            $data['distribution_discount'] = $coupon_info['distribution_discount'] ?? 0;
            $data['cate_id']              = $coupon_info['cate_id'];
            $data['goods_id']             = $coupon_info['goods_id'];
            $res = $model->create($data);
            if (!$res) throw new \Exception('获取失败');

            //优惠券数量减1
            $couponModel->where(['id' => $coupon_id])->dec('count')->update();
            $couponModel->where(['id' => $coupon_id])->inc('select_count')->update();

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw new \Exception($e->getMessage());
        }

        return [
            'id'          => $coupon_id,
            'name'        => (string)$coupon_info['name'],
            'is_exchange' => (bool)$is_exchange,
        ];
    }

    /**
     * @OA\Get(
     *     tags={"优惠券"},
     *     summary="我的优惠券",
     *     path="/wxapp/order/my_coupon",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="used",
     *         in="query",
     *         description="0未使用 1已使用 2已过期",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_coupon()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size');
        $used = $this->request->param('used');

        $map = [];
        $map[] = ['user_id', '=', $this->user_id];
        $map[] = ['status', '=', 1];
        $map[] = ['end_time', '>', time()];
        if (isset($used) && $used != '') $map[] = ['used', '=', $used];

        $model = new CouponUserModel();
        $list = $model->field('id,used,coupon_id,start_time,end_time,create_time,amount,full_amount,name,type,goods_id,cate_id,coupon_type,discount,distribution_amount,distribution_discount')->where($map)->order('id desc')->append(['type_desc'])->paginate($page_size);
        //分销员看到的券面金额/折扣为分销员专属值
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        $list->each(function ($item) use ($is_distribution) {
            $resolved = CouponModel::resolveForUser($item->getData(), $is_distribution);
            $item['coupon_type'] = $resolved['coupon_type'];
            $item['amount'] = $resolved['amount'];
            $item['discount'] = $resolved['discount'];
            $item['amount_desc'] = $resolved['amount_desc'];
            $item['value_desc'] = $resolved['value_desc'];
            return $item;
        });

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"优惠券"},
     *     summary="积分兑换记录",
     *     path="/wxapp/order/exchange_record",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="page_size",
     *         in="query",
     *         description="page_size",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *    @OA\Response(response="200", description="An example resource"),
     *    @OA\Response(response="default", description="An example resource")
     * )
     */
    public function exchange_record()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size', 10);

        //兑换记录 = 该用户领取的 get_type=2（积分兑换）优惠券，join 优惠券模板取兑换所需积分
        $model = new CouponUserModel();
        $list = $model->alias('a')
            ->field('a.id,a.coupon_id,a.used,a.create_time,a.name,a.amount,a.full_amount,a.coupon_type,a.discount,a.distribution_amount,a.distribution_discount,b.point')
            ->join('shop_coupon b', 'a.coupon_id = b.id')
            ->where(['a.user_id' => $this->user_id, 'a.status' => 1, 'b.get_type' => 2, 'b.delete_time' => 0])
            ->order('a.id desc')
            ->paginate($page_size)
            ->each(function ($item) {
                $status_arr = [0 => '未使用', 1 => '已使用', 2 => '已过期'];
                $item['used_desc'] = $status_arr[$item['used']] ?? '';
                $resolved = CouponModel::resolveForUser($item->getData(), GoodsModel::isDistributor($this->user_info) ? 1 : 0);
                $item['amount'] = $resolved['amount'];
                $item['discount'] = $resolved['discount'];
                $item['amount_desc'] = $resolved['amount_desc'];
                $item['value_desc'] = $resolved['value_desc'];
                return $item;
            });

        $this->success('获取成功', $list);
    }
}
