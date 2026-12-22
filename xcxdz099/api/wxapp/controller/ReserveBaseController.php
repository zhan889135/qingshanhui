<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\model\CommonModel;
use app\admin\model\CouponModel;
use app\admin\model\CouponUserModel;
use app\admin\model\ExchangeCouponModel;
use app\admin\model\ExchangeCouponUserModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderUserModel;
use app\admin\model\OtherCategoryModel;
use think\facade\Db;

/**
 * 预约商品（活动/服务）小程序 API 抽象基类
 *
 * 子类配置：$productModelClass / $orderModelClass / $categoryType / $orderLogType / $productIdParam / $goodsName
 * URL 即 /wxapp/{子类名}/{方法}，无需 route.php。
 */
abstract class ReserveBaseController extends AuthController
{
    /** @var string 商品模型类名 */
    protected $productModelClass;
    /** @var string 订单模型类名 */
    protected $orderModelClass;
    /** @var int 分类类型 1服务 2活动 */
    protected $categoryType = 1;
    /** @var int 订单日志类型（OrderLogEnum） */
    protected $orderLogType = 0;
    /** @var int 预约人订单类型 1服务 2活动 */
    protected $orderUserType = 1;
    /** @var string 下单参数名（parent_id） */
    protected $productIdParam = 'id';
    /** @var string 商品名称（用于报错提示） */
    protected $goodsName = '商品';

    /** @var string 列表返回字段（子类按表结构覆盖） */
    protected $listFields = '*';

    /**
     * 当前登录用户是否分销员
     */
    protected function isDistributor(): bool
    {
        $class = $this->productModelClass;
        return $class::isDistributor($this->user_info);
    }

    /**
     * 解析活动/服务对当前用户的实际单价（分销员取分销价，否则取原价）
     */
    protected function resolveProductPrice($product): string
    {
        $class = $this->productModelClass;
        return $class::resolvePrice($product['price'] ?? 0, $product['distribution_price'] ?? 0, $class::isDistributor($this->user_info) ? 1 : 0);
    }

    /**
     * @OA\Get(
     *     tags={"活动"},
     *     summary="获取活动/服务分类",
     *     path="/wxapp/activity/get_category",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_category()
    {
        $model = new OtherCategoryModel();
        $list = $model->where(['type' => $this->categoryType, 'status' => 1])->field('id,name,image')->order('list_order,id desc')->select();
        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"活动"},
     *     summary="获取活动/服务列表",
     *     path="/wxapp/activity/get_list",
     *     @OA\Parameter(name="page", in="query", description="page", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="keyword", in="query", description="关键词", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="cate_id", in="query", description="分类id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_hot", in="query", description="1热门", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort", in="query", description="排序 空综合 sales销量 new新品 price价格", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order", in="query", description="排序方向 desc降序 asc升序", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_list()
    {
        $page_size = $this->request->param('page_size', 10);
        $keyword = $this->request->param('keyword');
        $cate_id = $this->request->param('cate_id');
        $is_hot = $this->request->param('is_hot');
        $sort = $this->request->param('sort');
        $order = $this->request->param('order');

        $model = new $this->productModelClass();
        $is_distribution = $this->isDistributor() ? 1 : 0;
        $map = [];
        $map[] = ['status', '=', 1];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];
        if (!empty($cate_id)) $map[] = ['cate_id', '=', $cate_id];
        if (!empty($is_hot)) $map[] = ['is_hot', '=', 1];
        if ($this->categoryType == 2) {
            if ($is_distribution) {
                $map[] = ['is_distribution', '=', 1];
            } else {
                $map[] = ['is_user', '=', 1];
            }
            $field = 'id,cate_id,name,price,distribution_price,original_price,image,thumb,sell_count,show_sell_count,is_hot,tags';
        } else {
            $field = 'id,cate_id,name,price,distribution_price,original_price,image,thumb,sell_count,show_sell_count,is_hot,tags,pay_type,point';
        }

        $list = $model->getInfo($map, $page_size, 0, $field, $this->buildListOrder($sort, $order, $is_distribution), 1, $is_distribution);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"活动"},
     *     summary="获取活动/服务详情",
     *     path="/wxapp/activity/get_info",
     *     @OA\Parameter(name="id", in="query", description="id", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_info()
    {
        $id = $this->request->param('id');
        $model = new $this->productModelClass();
        $is_distribution = $this->isDistributor() ? 1 : 0;
        $data = $model->getInfo(['id' => $id, 'status' => 1], 0, $id, '*', 'id', 1, $is_distribution);
        if (empty($data)) $this->error('数据不存在');

        //评价列表（已评价的订单）
        $orderModel = new $this->orderModelClass();
        $comment_list = $orderModel->where(['parent_id' => $id])->where('comment', '<>', '')->order('id desc')->limit(5)->append(['user_info'])->select();
        $orderModel::preloadUsers($comment_list);
        $data['comment_list'] = $comment_list;
        $data['comment_count'] = $orderModel->where(['parent_id' => $id])->where('comment', '<>', '')->count();

        if ($this->categoryType == 2) {
            $data['apply_count'] = $orderModel->where(['parent_id' => $id])->where('status', 'in', [2, 4, 6])->sum('count');
            $data['remaining_apply_time'] = strtotime($data['apply_end_time']) > time() ? (int)(strtotime($data['apply_end_time']) - time()) : 0;
        }

        $this->success('获取成功', $data);
    }

    /**
     * @OA\Post(
     *     tags={"活动"},
     *     summary="活动下单金额计算",
     *     path="/wxapp/activity/get_order_page",
     *     @OA\Parameter(name="parent_id", in="query", description="活动/服务id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="coupon_id", in="query", description="通用优惠券id（可选）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point", in="query", description="1积分抵扣", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order_user", in="query", description="预约人数组[{username,sex,phone}]", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_page()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $data = [];
            try {
                $product_id = $this->request->param($this->productIdParam);
                $coupon_id = $this->request->param('coupon_id', 0);
                $is_point = $this->request->param('is_point', 0);
                $exchange_coupon_id = (int)$this->request->param('exchange_coupon_id', 0);
                //预约人信息（username/sex/phone 数组）
                $order_user = $this->request->param('order_user', []);
                $is_point_pay = $this->request->param('is_point_pay', 0);

                $productModel = new $this->productModelClass();
                $product = $productModel->where(['id' => $product_id, 'status' => 1])->find();
                if (empty($product)) throw new \Exception($this->goodsName . '不存在或已下架');

                //兑换券预览：金额按 0 计算
                $exchange_coupon = null;
                if ($exchange_coupon_id > 0) {
                    $exchange_type = $this->categoryType == 2 ? ExchangeCouponModel::TYPE_ACTIVITY : ExchangeCouponModel::TYPE_SERVICE;
                    $exchange_coupon = ExchangeCouponUserModel::lockForExchange(
                        $exchange_coupon_id, (int)$this->user_id, $exchange_type, (int)$product['id']
                    );
                    if (count($order_user) > 1) {
                        throw new \Exception('兑换券一次仅可兑换 1 个名额');
                    }
                }

                if (!empty($exchange_coupon)) {
                    $price = 0;
                    $product['price'] = 0;
                    $count = 1;
                    $total_amount = 0;
                    $coupon_amount = 0;
                    $deduct_point = 0;
                    $deduct_amount = 0;
                    $last_need_pay = 0;
                } elseif ($this->categoryType == 1 && $is_point_pay == 1) {
                    if (!in_array($product['pay_type'], [2, 3])) {
                        throw new \Exception('该服务不允许积分支付');
                    }

                    $price = 0;
                    $point = $product['point'];
                    $count = count($order_user);
                    $deduct_point = round($point * $count, 2);

                    $total_amount = 0;
                    $coupon_amount = 0;
                    $deduct_amount = 0;
                    $last_need_pay = 0;
                } else {
                    $price = $this->resolveProductPrice($product);
                    $product['price'] = $price;
                    $count = count($order_user);
                    $total_amount = round($price * $count, 2);

                    //优惠券（仅通用券）
                    $coupon_amount = $this->getCouponAmount($total_amount, $coupon_id);

                    //积分抵扣
                    $deduct_point = 0;
                    $deduct_amount = 0;
                    if ($is_point == 1) {
                        $point_data = $this->pointDeduct($total_amount - $coupon_amount);
                        $deduct_point = $point_data['deduct_point'];
                        $deduct_amount = $point_data['deduct_amount'];
                    }

                    $last_need_pay = round($total_amount - $coupon_amount - $deduct_amount, 2);
                    if ($last_need_pay <= 0) $last_need_pay = 0;
                }

                $data['info'] = $product;
                $data['price'] = $price;
                $data['count'] = $count;
                $data['total_amount'] = $total_amount;
                $data['coupon_amount'] = $coupon_amount;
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
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success('成功', $data);
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * @OA\Post(
     *     tags={"活动"},
     *     summary="创建活动订单",
     *     path="/wxapp/activity/create_order",
     *     @OA\Parameter(name="parent_id", in="query", description="活动/服务id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="coupon_id", in="query", description="通用优惠券id（可选）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point", in="query", description="1积分抵扣", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order_user", in="query", description="预约人数组[{username,sex,phone}]", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function create_order()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $return = [];
            try {
                // 开启事务
                Db::startTrans();

                $product_id = $this->request->param($this->productIdParam);
                $coupon_id = $this->request->param('coupon_id', 0);
                $is_point = $this->request->param('is_point', 0);
                $exchange_coupon_id = (int)$this->request->param('exchange_coupon_id', 0);
                //预约人信息（username/sex/phone 数组）
                $order_user = $this->request->param('order_user', []);
                $is_point_pay = $this->request->param('is_point_pay', 0);
                if (empty($order_user)) {
                    throw new \Exception('请填写预约人信息');
                }

                $seen = [];
                $duplicates = [];
                foreach ($order_user as $item) {
                    $key = $item['username'] . '|' . $item['phone'];
                    if (isset($seen[$key])) {
                        $duplicates[] = $item;
                    } else {
                        $seen[$key] = true;
                    }
                }
                if ($duplicates) {
                    throw new \Exception('预约信息重复');
                }

                $productModel = new $this->productModelClass();
                $product = $productModel->where(['id' => $product_id, 'status' => 1])->find();
                if (empty($product)) throw new \Exception($this->goodsName . '不存在或已下架');

                $orderModel = new $this->orderModelClass();

                if ($this->categoryType == 2) {
                    $apply_count = $orderModel->where(['parent_id' => $product_id])->where('status', 'in', [2, 4, 6])->sum('count');
                    if ($product['apply_limit'] <= $apply_count) {
                        throw new \Exception('活动名额已满');
                    }
                    if (strtotime($product['apply_start_time']) > time() || strtotime($product['apply_end_time']) < time()) {
                        throw new \Exception("活动报名时间{$product['apply_start_time']} ~ {$product['apply_end_time']}");
                    }
                }

                //兑换券：只能兑指定的服务/活动，一张券兑 1 个名额
                $exchange_coupon = null;
                if ($exchange_coupon_id > 0) {
                    $exchange_type = $this->categoryType == 2 ? ExchangeCouponModel::TYPE_ACTIVITY : ExchangeCouponModel::TYPE_SERVICE;
                    $exchange_coupon = ExchangeCouponUserModel::lockForExchange(
                        $exchange_coupon_id, (int)$this->user_id, $exchange_type, (int)$product['id']
                    );
                    if (count($order_user) > 1) {
                        throw new \Exception('兑换券一次仅可兑换 1 个名额');
                    }
                }

                $pay_type = 0;
                if (!empty($exchange_coupon)) {
                    //兑换订单：金额恒为 0，不叠加优惠券/积分
                    $price = 0;
                    $count = 1;
                    $total_amount = 0;
                    $coupon_amount = 0;
                    $coupon_id = 0;
                    $deduct_point = 0;
                    $deduct_amount = 0;
                    $last_need_pay = 0;
                } elseif ($this->categoryType == 1 && $is_point_pay == 1) {
                    if (!in_array($product['pay_type'], [2, 3])) {
                        throw new \Exception('该服务不允许积分支付');
                    }

                    $price = 0;
                    $point = $product['point'];
                    $count = count($order_user);
                    $deduct_point = round($point * $count, 2);
                    if ($deduct_point > $this->user_info['user_integral']) {
                        throw new \Exception('账户积分不足');
                    }

                    $total_amount = 0;
                    $coupon_amount = 0;
                    $deduct_amount = 0;
                    $last_need_pay = 0;
                    $pay_type = 3;
                } else {
                    $price = $this->resolveProductPrice($product);
                    $count = count($order_user);
                    $total_amount = round($price * $count, 2);

                    //优惠券（仅通用券）
                    $coupon_amount = $this->getCouponAmount($total_amount, $coupon_id);

                    //积分抵扣
                    $deduct_point = 0;
                    $deduct_amount = 0;
                    if ($is_point == 1) {
                        $point_data = $this->pointDeduct($total_amount - $coupon_amount);
                        $deduct_point = $point_data['deduct_point'];
                        $deduct_amount = $point_data['deduct_amount'];
                    }

                    $last_need_pay = round($total_amount - $coupon_amount - $deduct_amount, 2);
                    if ($last_need_pay <= 0) $last_need_pay = 0;
                }

                $order_num = generate_sn($orderModel, 'order_num');

                $set_config = cmf_get_option('set_config');
                $give_point_rate = $set_config['give_point_rate'] ?? 0;
                $give_point = $last_need_pay * $give_point_rate;

                $data = [];
                $data['order_num'] = $order_num;
                $data['pay_order_num'] = $order_num;
                $data['user_id'] = $this->user_id;
                $data['parent_id'] = $product['id'];
                $data['name'] = $product['name'];
                $data['image'] = $product['image'];
                $data['price'] = $price;
                $data['count'] = $count;
                $data['total_amount'] = $total_amount;
                $data['coupon_id'] = $coupon_id;
                $data['coupon_amount'] = $coupon_amount;
                $data['exchange_coupon_id'] = $exchange_coupon_id;
                $data['deduct_point'] = $deduct_point;
                $data['deduct_amount'] = $deduct_amount;
                $data['amount'] = $last_need_pay;
                $data['give_point'] = $give_point;
                $data['qr_code'] = CommonModel::getCodeQrImg($order_num . '_' . $this->categoryType);
                $data['status'] = 1;
                $data['create_time'] = time();
                $data['promote_id'] = $this->user_info['first_leader'] ?? '';

                $res = $orderModel->create($data);
                if (!$res) throw new \Exception('创建订单失败');

                if (!empty($order_user) && is_array($order_user)) {
                    $orderUserModel = new OrderUserModel();
                    foreach ($order_user as $ou) {
                        if (!is_array($ou)) continue;
                        if (empty($ou['username']) && empty($ou['phone'])) continue;
                        $orderUserModel->create([
                            'type' => $this->orderUserType,
                            'order_num' => $order_num,
                            'username' => $ou['username'] ?? '',
                            'sex' => $ou['sex'] ?? '',
                            'phone' => $ou['phone'] ?? '',
                        ]);
                    }
                }

                //写支付日志
                CommonModel::addOrderLogPay($order_num, $last_need_pay, $this->orderLogType);

                //加销量
                $productModel->incSellCount($product['id'], $count);

                //优惠券已使用
                if (!empty($coupon_id)) {
                    (new CouponUserModel())->update(['used' => 1], ['id' => $coupon_id]);
                }

                //兑换券已使用（兑换后订单不可取消、不可退款）
                if (!empty($exchange_coupon)) {
                    ExchangeCouponUserModel::markUsed($exchange_coupon_id, $order_num, (int)$exchange_coupon['coupon_id']);
                }

                //订单抵扣积分
                if ($deduct_point > 0) {
                    CommonModel::accountLogAdd($this->user_id, AccountLogEnum::INTEGRAL_DEC_ORDER, AccountLogEnum::DEC, $deduct_point, $order_num, $product['name']);
                }

                //金额为0直接支付成功
                if ($last_need_pay == 0) {
                    (new OrderLogModel())->orderNotify($order_num, $pay_type);
                }

                $return['order_num'] = $order_num;
                $return['amount'] = $last_need_pay;
                $return['type'] = $this->orderLogType;

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success('创建订单成功', $return);
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * @OA\Get(
     *     tags={"活动"},
     *     summary="我的活动/服务订单",
     *     path="/wxapp/activity/my_order_list",
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", description="订单状态 1待支付 2待核销 6已完成 10已取消", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="type", in="query", description="1我的订单 2核销记录", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_order_list()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size', 10);
        $status = $this->request->param('status');
        $type = $this->request->param('type');

        $map = [];
        if (!empty($status)) $map[] = ['status', '=', $status];
        if ($type == 2) {
            if (($this->user_info['is_verify'] ?? 0) != 1) {
                $this->error('无核销权限');
            }

            $map[] = ['verify_user_id', '=', $this->user_id];
        } else {
            $map[] = ['user_id', '=', $this->user_id];
        }

        $orderModel = new $this->orderModelClass();
        $list = $orderModel->getInfo($map, $page_size, 0, '*', 'id desc');

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"活动"},
     *     summary="活动/服务订单详情",
     *     path="/wxapp/activity/order_info",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_info()
    {
        $this->checkAuth();
        $order_num = $this->request->param('order_num');

        $orderModel = new $this->orderModelClass();
        $info = $orderModel->where(['order_num' => $order_num])->find();
        if (empty($info)) $this->error('订单不存在');
        $info->append(['status_desc', 'status_color', 'pay_type_desc', 'order_user', 'verify_user_info']);

        $this->success('获取成功', $info);
    }

    /**
     * @OA\Post(
     *     tags={"活动"},
     *     summary="取消活动/服务订单",
     *     path="/wxapp/activity/cancel_order",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function cancel_order()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $order_num = $this->request->param('order_num');

            $orderModel = new $this->orderModelClass();
            $info = $orderModel->where(['order_num' => $order_num, 'user_id' => $this->user_id])->find();
            if (empty($info)) $this->error('订单不存在');
            if ((int)($info['exchange_coupon_id'] ?? 0) > 0) $this->error('兑换券兑换的订单不支持取消');
            if (!in_array($info['status'], [1, 2])) $this->error('当前状态不能取消');

            try {
                Db::startTrans();

                if ($info['status'] == 2 && $info['amount'] > 0) {
                    $refund_amount = $info['amount'];
                    $pay_order_num = $info['pay_order_num'];

                    $orderLogModel = new OrderLogModel();
                    $orderLogModel->orderRefund($pay_order_num, $refund_amount);
                }

                $orderModel->cancelOrder($order_num);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            $this->success('取消成功');
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * @OA\Post(
     *     tags={"活动"},
     *     summary="核销活动/服务订单（需 is_verify 权限）",
     *     path="/wxapp/activity/verify_order",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function verify_order()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            if (($this->user_info['is_verify'] ?? 0) != 1) {
                $this->error('无核销权限');
            }

            $order_num = $this->request->param('order_num');
            $orderModel = new $this->orderModelClass();
            $info = $orderModel->where(['order_num' => $order_num])->find();
            if (empty($info)) $this->error('订单不存在');

            $res = $orderModel->verifyOrder($info['id'], $this->user_id, $this->categoryType);
            if ($res) {
                $this->success('核销成功');
            } else {
                $this->error('核销失败，仅待核销订单可核销');
            }
        } else {
            $this->error('非法操作');
        }
    }

    public function order_comment()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $order_num = $this->request->param('order_num');

            $orderModel = new $this->orderModelClass();
            $info = $orderModel->where(['order_num' => $order_num, 'user_id' => $this->user_id])->find();
            if (empty($info)) $this->error('订单不存在');
            if (!$orderModel->isAllowComment()) $this->error('该订单不支持评价');
            if ($info['status'] != 4) $this->error('当前不能评价');

            $data = [];
            $data['comment'] = $this->request->param('comment', '');
            $data['comment_point'] = $this->request->param('comment_point', 5);
            $data['comment_thumb'] = $this->request->param('comment_thumb', []);
            $data['comment_time'] = time();
            $data['status'] = 6;

            $res = $orderModel->update($data, ['order_num' => $order_num]);
            if ($res) {
                $this->success('评价成功');
            } else {
                $this->error('评价失败');
            }
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * 通用优惠券金额（仅 type=1 通用券）
     */
    public function getCouponAmount($goods_amount, $coupon_id)
    {
        $coupon_amount = 0;
        if (!empty($coupon_id)) {
            $userCouponModel = new CouponUserModel();
            $coupon_info = $userCouponModel
                ->where(['id' => $coupon_id, 'user_id' => $this->user_id, 'used' => 0])
                ->where('start_time', '<=', time())
                ->where('end_time', '>=', time())
                ->find();
            if (!empty($coupon_info)) {
                if ($coupon_info['full_amount'] > $goods_amount) {
                    throw new \Exception('金额不满优惠券');
                }
                //金额券直接取优惠金额，折扣券按订单金额折算，均按当前用户身份取值
                $coupon_amount = CouponModel::calcAmount($goods_amount, $coupon_info, $this->isDistributor() ? 1 : 0);
            } else {
                throw new \Exception('优惠券错误');
            }
        }

        return $coupon_amount;
    }

    /**
     * 积分抵扣（set_config.deduct_point_rate / deduct_point_max）
     */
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
}
