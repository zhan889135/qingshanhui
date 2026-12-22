<?php

namespace api\wxapp\controller;

use app\admin\enum\OrderLogEnum;
use app\admin\model\ActivityModel;
use app\admin\model\ActivityOrderModel;
use app\admin\model\AddressModel;
use app\admin\model\CommonModel;
use app\admin\model\ExchangeCouponModel;
use app\admin\model\ExchangeCouponUserModel;
use app\admin\model\GoodsModel;
use app\admin\model\GoodsSkuModel;
use app\admin\model\MemberModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderModel;
use app\admin\model\OrderUserModel;
use app\admin\model\ServiceModel;
use app\admin\model\ServiceOrderModel;
use app\admin\model\SkuAttrModel;
use think\facade\Db;

/**
 * 产品兑换券（小程序端）
 *
 * 券只能兑换指定的一个商品/服务/活动，兑换走对应的下单接口（带 exchange_coupon_id 参数），
 * 生成 0 元订单且不可取消、不可退款。
 *
 * 分发规则：
 *   普通用户 —— 只能自己使用
 *   分销员   —— 自己使用，或转赠给名下直属普通用户（first_leader = 自己 且非分销员）
 */
class ExchangeController extends AuthController
{
    /**
     * @OA\Get(
     *     tags={"兑换券"},
     *     summary="我的兑换券",
     *     path="/wxapp/exchange/my_list",
     *     @OA\Parameter(name="token", in="query", description="token", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", description="0未使用 1已兑换 2已过期，不传返回全部", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_list()
    {
        $this->checkAuth();

        $status = $this->request->param('status', '');
        $page_size = $this->request->param('page_size', 10);
        $now = time();

        $map = [];
        $map[] = ['user_id', '=', $this->user_id];
        if ($status === '1') {
            $map[] = ['status', '=', ExchangeCouponUserModel::STATUS_USED];
        } elseif ($status === '2') {
            $map[] = ['status', '=', ExchangeCouponUserModel::STATUS_UNUSED];
            $map[] = ['end_time', '<', $now];
        } elseif ($status === '0') {
            $map[] = ['status', '=', ExchangeCouponUserModel::STATUS_UNUSED];
            $map[] = ['end_time', '>=', $now];
        }

        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;

        $list = (new ExchangeCouponUserModel())
            ->where($map)
            ->order('status asc,id desc')
            ->paginate($page_size)
            ->each(function ($item) use ($is_distribution, $now) {
                //end_time 有 date 访问器，判断是否过期必须取原始时间戳
                $end_ts = (int)$item->getData('end_time');
                $item['type_desc'] = ExchangeCouponModel::typeDesc((int)$item['type']);
                $item['status_desc'] = $item->status_desc;
                $item['target_image'] = cmf_get_image_preview_url($item['target_image']);
                //分销员持有的未过期券可继续转赠给名下普通用户
                $item['can_give'] = ($is_distribution && (int)$item['status'] === ExchangeCouponUserModel::STATUS_UNUSED && $end_ts >= $now) ? 1 : 0;
                $item['is_from_give'] = (int)$item['from_user_id'] > 0 ? 1 : 0;
                unset($item['from_user_id']);
                return $item;
            });

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"兑换券"},
     *     summary="兑换券详情（含可兑换对象信息）",
     *     path="/wxapp/exchange/detail",
     *     @OA\Parameter(name="token", in="query", description="token", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="query", description="用户券ID", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function detail()
    {
        $this->checkAuth();

        $id = (int)$this->request->param('id', 0);
        $coupon = (new ExchangeCouponUserModel())->where(['id' => $id, 'user_id' => $this->user_id])->find();
        if (empty($coupon)) {
            $this->error('兑换券不存在');
        }

        $now = time();
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        //start_time/end_time 有 date 访问器，取原始时间戳判断状态
        $raw = $coupon->getData();
        $can_use = (int)$coupon['status'] === ExchangeCouponUserModel::STATUS_UNUSED && (int)$raw['end_time'] >= $now;

        //兑换对象（可能已下架/删除，前端据此提示）
        $target = ExchangeCouponModel::findTarget((int)$coupon['type'], (int)$coupon['target_id']);
        $target_info = null;
        if (!empty($target)) {
            $meta = ExchangeCouponModel::targetMeta((int)$coupon['type']);
            $targetRaw = method_exists($target, 'getData') ? $target->getData() : (array)$target;
            $target_info = [
                'id' => (int)$target['id'],
                'name' => (string)($targetRaw[$meta['name_field']] ?? ''),
                'image' => cmf_get_image_preview_url((string)($targetRaw[$meta['image_field']] ?? '')),
                'price' => isset($targetRaw['price']) ? (float)$targetRaw['price'] : 0,
                'status' => (int)($targetRaw['status'] ?? 0),
            ];

            //商品券：带出多规格信息，前端兑换前需要让用户选规格（传 sku_id）
            if ((int)$coupon['type'] === ExchangeCouponModel::TYPE_GOODS) {
                $is_attribute = (int)($targetRaw['is_attribute'] ?? 0);
                $target_info['is_attribute'] = $is_attribute;
                $target_info['sku'] = $is_attribute
                    ? GoodsModel::getSku((int)$target['id'], $is_distribution)
                    : [];
            }
        }

        $this->success('获取成功', [
            'id' => (int)$coupon['id'],
            'name' => $coupon['name'],
            'type' => (int)$coupon['type'],
            'type_desc' => ExchangeCouponModel::typeDesc((int)$coupon['type']),
            'target_id' => (int)$coupon['target_id'],
            'target_name' => $coupon['target_name'],
            'target_image' => cmf_get_image_preview_url($coupon['target_image']),
            'start_time' => date('Y-m-d', (int)$raw['start_time']),
            'end_time' => date('Y-m-d', (int)$raw['end_time']),
            'status' => (int)$coupon['status'],
            'status_desc' => $coupon->status_desc,
            'order_num' => $coupon['order_num'],
            'can_use' => $can_use ? 1 : 0,
            'can_give' => ($can_use && $is_distribution) ? 1 : 0,
            'target_info' => $target_info,
        ]);
    }

    /**
     * @OA\Post(
     *     tags={"兑换券"},
     *     summary="使用兑换券兑换（生成0元订单，兑换后不可取消/退款）",
     *     path="/wxapp/exchange/use",
     *     @OA\Parameter(name="token", in="query", description="token", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="query", description="用户券ID", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="address_id", in="query", description="收货地址ID（商品券必传）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="take_type", in="query", description="1配送 2自提（商品券）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="sku_id", in="query", description="规格ID（多规格商品券必传）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="remark", in="query", description="备注（商品券）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order_user", in="query", description="预约人数组[{username,sex,phone}]（服务/活动券必传，仅1人）", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function use()
    {
        $this->checkAuth();
        if (!$this->request->isPost()) {
            $this->error('非法操作');
        }

        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $coupon = (new ExchangeCouponUserModel())->where(['id' => $id, 'user_id' => $this->user_id])->find();
        if (empty($coupon)) {
            $this->error('兑换券不存在');
        }

        //start_time/end_time 有 date 访问器，判断必须取原始时间戳
        $raw = $coupon->getData();
        $now = time();
        if ((int)$raw['status'] !== ExchangeCouponUserModel::STATUS_UNUSED) {
            $this->error('该兑换券已使用或已转赠');
        }
        if ((int)$raw['start_time'] > $now) {
            $this->error('兑换券尚未到可用时间');
        }
        if ((int)$raw['end_time'] < $now) {
            $this->error('兑换券已过期');
        }

        try {
            Db::startTrans();

            //行锁 + 二次校验（状态/类型/兑换对象/有效期/券模板是否停用）
            $locked = ExchangeCouponUserModel::lockForExchange(
                $id, (int)$this->user_id, (int)$raw['type'], (int)$raw['target_id']
            );

            switch ((int)$locked['type']) {
                case ExchangeCouponModel::TYPE_SERVICE:
                    $result = $this->exchangeReserve($locked, false);
                    break;
                case ExchangeCouponModel::TYPE_ACTIVITY:
                    $result = $this->exchangeReserve($locked, true);
                    break;
                default:
                    $result = $this->exchangeGoods($locked);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('兑换成功', $result);
    }

    /**
     * 商品兑换：独立生成 0 元商城订单（不经过原下单接口）
     *
     * @throws \Exception
     */
    protected function exchangeGoods(array $coupon): array
    {
        $goods_id = (int)$coupon['target_id'];
        $goods    = (new GoodsModel())->where(['id' => $goods_id])->find();
        if (empty($goods)) throw new \Exception('兑换商品不存在');
        if ((int)$goods['status'] !== 1) throw new \Exception('商品已下架');

        $take_type = (int)$this->request->param('take_type', 1) === 2 ? 2 : 1;
        $remark    = (string)$this->request->param('remark', '');
        $sku_id    = (int)$this->request->param('sku_id', 0);

        //规格与库存
        $sku_info = null;
        if ((int)($goods['is_attribute'] ?? 0) === 1) {
            if ($sku_id <= 0) throw new \Exception('请选择商品规格');
            $sku_info = (new GoodsSkuModel())->where(['id' => $sku_id, 'goods_id' => $goods_id])->find();
            if (empty($sku_info) || (int)$sku_info['status'] !== 1) {
                throw new \Exception('商品规格错误，请重新选择');
            }
            if ((int)$sku_info['stock'] <= 0) throw new \Exception('库存不足');
            $sku_raw = $sku_info->getData();
            $image   = !empty($sku_raw['thumb']) ? $sku_raw['thumb'] : $goods['image'];
        } else {
            $sku_id = 0;
            if ((int)$goods['stock'] <= 0) throw new \Exception('库存不足');
            $image = $goods['image'];
        }

        //收货地址
        $address_id = (int)$this->request->param('address_id', 0);
        if ($address_id <= 0) throw new \Exception('请选择收货地址');
        $address_row = (new AddressModel())->where(['id' => $address_id, 'user_id' => $this->user_id])->find();
        if (empty($address_row)) throw new \Exception('收货地址错误');
        $address = $address_row->getData();

        $orderModel = new OrderModel();
        $order_num  = generate_sn($orderModel, 'order_num', 'M');

        //主订单：兑换单一律 0 元
        $data = [];
        $data['user_id']        = $this->user_id;
        $data['order_num']      = $order_num;
        $data['pay_order_num']  = $order_num;
        $data['type']           = 1;
        $data['shop_id']        = 0;
        $data['goods_amount']   = 0;
        $data['express_amount'] = 0;
        $data['total_amount']   = 0;
        $data['amount']         = 0;
        $data['deduct_point']   = 0;
        $data['deduct_amount']  = 0;
        $data['coupon_id']      = 0;
        $data['coupon_amount']  = 0;
        $data['exchange_coupon_id'] = (int)$coupon['id'];
        $data['take_type']      = $take_type;
        $data['remark']         = $remark;
        $data['promote_id']     = (int)($this->user_info['first_leader'] ?? 0);
        $data['give_point']     = 0;
        $data['status']         = 1;
        $data['create_time']    = time();
        $data['need_pay_time']  = time() + 1800;
        $data['username']       = $address['username'] ?? '';
        $data['user_phone']     = $address['phone'] ?? '';
        $data['user_address']   = implode(' ', [
            $address['province'] ?? '', $address['city'] ?? '', $address['county'] ?? '', $address['address'] ?? '',
        ]);
        $data['param'] = [
            'address' => [
                'username' => $address['username'] ?? '',
                'phone'    => $address['phone'] ?? '',
                'province' => $address['province'] ?? '',
                'city'     => $address['city'] ?? '',
                'county'   => $address['county'] ?? '',
                'address'  => $address['address'] ?? '',
                'lng'      => $address['lng'] ?? '',
                'lat'      => $address['lat'] ?? '',
            ],
        ];

        if (!$orderModel->create($data)) throw new \Exception('兑换失败，请重试');

        //订单明细：单价/总额均 0
        $detail = [
            'order_num'  => $order_num,
            'goods_id'   => $goods_id,
            'goods_name' => $goods['goods_name'],
            'image'      => $image,
            'user_id'    => $this->user_id,
            'count'      => 1,
            'one_price'  => 0,
            'all_price'  => 0,
        ];
        if ($sku_id > 0) {
            $sku_name = $this->getSkuNameValue($sku_id);
            $detail['sku_id']         = $sku_id;
            $detail['sku_value']      = $sku_name['sku_value'];
            $detail['sku_name_value'] = $sku_name['sku_name_value'];
        }
        (new OrderDetailModel())->create($detail);

        //支付日志（0 元）→ 库存销量扣减 → 券置已兑换 → 0 元直接支付成功
        CommonModel::addOrderLogPay($order_num, 0, OrderLogEnum::ORDER);
        (new OrderDetailModel())->orderSetStockAndSellCount($order_num);
        if (!ExchangeCouponUserModel::markUsed((int)$coupon['id'], $order_num, (int)$coupon['coupon_id'])) {
            throw new \Exception('兑换失败，请重试');
        }
        (new OrderLogModel())->orderNotify($order_num, 0);

        return [
            'order_num'  => $order_num,
            'amount'     => 0,
            'type'       => OrderLogEnum::ORDER,
            'type_desc'  => '商品',
            'target_id'  => $goods_id,
            'target_name' => $coupon['target_name'],
        ];
    }

    /**
     * 服务/活动兑换：独立生成 0 元订单（不经过原下单接口）
     *
     * @param bool $is_activity true=活动 false=服务
     * @throws \Exception
     */
    protected function exchangeReserve(array $coupon, bool $is_activity): array
    {
        //预约人：兑换券一次仅 1 个名额
        $order_user = $this->request->param('order_user', []);
        if (!is_array($order_user) || empty($order_user)) throw new \Exception('请填写预约人信息');
        if (count($order_user) > 1) throw new \Exception('兑换券一次仅可兑换 1 个名额');
        $ou = reset($order_user);
        if (!is_array($ou)) throw new \Exception('预约人信息格式错误');
        if (empty($ou['username']) && empty($ou['phone'])) throw new \Exception('请填写预约人信息');

        $product_id   = (int)$coupon['target_id'];
        $productModel = $is_activity ? new ActivityModel() : new ServiceModel();
        $product      = $productModel->where(['id' => $product_id, 'status' => 1])->find();
        if (empty($product)) throw new \Exception(($is_activity ? '活动' : '服务') . '不存在或已下架');

        if ($is_activity) {
            //名额与报名时间校验（与原下单口径一致）
            $apply_count = (new ActivityOrderModel())
                ->where(['parent_id' => $product_id])
                ->where('status', 'in', [2, 4, 6])
                ->sum('count');
            if ((int)$product['apply_limit'] <= $apply_count) throw new \Exception('活动名额已满');

            $praw = $product->getData();
            $start = (int)strtotime((string)$praw['apply_start_time']);
            $end   = (int)strtotime((string)$praw['apply_end_time']);
            if ($start > 0 && $start > time()) throw new \Exception('活动报名尚未开始');
            if ($end > 0 && $end < time()) throw new \Exception('活动报名已结束');

            $orderModel = new ActivityOrderModel();
            $log_type   = OrderLogEnum::ACTIVITY_ORDER;
            $user_type  = 2;
            $cat_type   = 2;
        } else {
            $orderModel = new ServiceOrderModel();
            $log_type   = OrderLogEnum::SERVICE_ORDER;
            $user_type  = 1;
            $cat_type   = 1;
        }

        $order_num = generate_sn($orderModel, 'order_num');

        $data = [];
        $data['order_num']          = $order_num;
        $data['pay_order_num']      = $order_num;
        $data['user_id']            = $this->user_id;
        $data['parent_id']          = $product_id;
        $data['name']               = $product['name'];
        $data['image']              = $product['image'];
        $data['price']              = 0;
        $data['count']              = 1;
        $data['total_amount']       = 0;
        $data['deduct_point']       = 0;
        $data['deduct_amount']      = 0;
        $data['coupon_id']          = 0;
        $data['coupon_amount']      = 0;
        $data['exchange_coupon_id'] = (int)$coupon['id'];
        $data['amount']             = 0;
        $data['give_point']         = 0;
        $data['qr_code']            = CommonModel::getCodeQrImg($order_num . '_' . $cat_type);
        $data['status']             = 1;
        $data['create_time']        = time();
        $data['promote_id']         = (int)($this->user_info['first_leader'] ?? 0);

        if (!$orderModel->create($data)) throw new \Exception('兑换失败，请重试');

        (new OrderUserModel())->create([
            'type'      => $user_type,
            'order_num' => $order_num,
            'username'  => $ou['username'] ?? '',
            'sex'       => $ou['sex'] ?? '',
            'phone'     => $ou['phone'] ?? '',
        ]);

        CommonModel::addOrderLogPay($order_num, 0, $log_type);
        $productModel->incSellCount($product_id, 1);
        if (!ExchangeCouponUserModel::markUsed((int)$coupon['id'], $order_num, (int)$coupon['coupon_id'])) {
            throw new \Exception('兑换失败，请重试');
        }
        (new OrderLogModel())->orderNotify($order_num, 0);

        return [
            'order_num'   => $order_num,
            'amount'      => 0,
            'type'        => $log_type,
            'type_desc'   => $is_activity ? '活动' : '服务',
            'target_id'   => $product_id,
            'target_name' => $coupon['target_name'],
        ];
    }

    /**
     * 规格名称（attr_name:attr_value;…），与订单明细保持同一口径
     */
    protected function getSkuNameValue(int $sku_id): array
    {
        $map   = [];
        $map[] = ['a.sku_id', '=', $sku_id];
        $map[] = ['a.status', '=', 1];
        $list  = (new SkuAttrModel())->alias('a')
            ->field('b.attr_name,c.attr_value_name')
            ->join('shop_attr b', 'a.attr_id = b.id')
            ->join('shop_attr_value c', 'a.attr_value_id = c.id')
            ->where($map)->select();

        $sku_arr = [];
        $sku_value_arr = [];
        foreach ($list as $value) {
            $sku_value_arr[] = $value['attr_value_name'];
            $sku_arr[]       = $value['attr_name'] . ':' . $value['attr_value_name'];
        }

        return ['sku_value' => implode(';', $sku_value_arr), 'sku_name_value' => implode(';', $sku_arr)];
    }

    /**
     * @OA\Get(
     *     tags={"兑换券"},
     *     summary="可转赠的下级普通用户（分销员）",
     *     path="/wxapp/exchange/sub_member_list",
     *     @OA\Parameter(name="token", in="query", description="token", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="keyword", in="query", description="昵称/手机号", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function sub_member_list()
    {
        $this->checkAuth();

        if (!GoodsModel::isDistributor($this->user_info)) {
            $this->error('仅分销员可转赠兑换券');
        }

        $keyword = trim((string)$this->request->param('keyword', ''));
        $page_size = $this->request->param('page_size', 20);

        $map = [];
        $map[] = ['first_leader', '=', $this->user_id];
        $map[] = ['is_distribution', '=', 0];
        if ($keyword !== '') {
            $map[] = ['nickname|phone', 'like', "%{$keyword}%"];
        }

        $list = (new MemberModel())
            ->where($map)
            ->field('id,nickname,avatar,phone')
            ->order('id desc')
            ->paginate($page_size)
            ->each(function ($item) {
                $item['avatar'] = cmf_get_image_preview_url($item['avatar']);
                //手机号脱敏
                $phone = (string)$item['phone'];
                $item['phone'] = strlen($phone) >= 11 ? substr($phone, 0, 3) . '****' . substr($phone, -4) : $phone;
                return $item;
            });

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Post(
     *     tags={"兑换券"},
     *     summary="转赠兑换券给名下普通用户（分销员）",
     *     path="/wxapp/exchange/send",
     *     @OA\Parameter(name="token", in="query", description="token", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id", in="query", description="用户券ID", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="user_id", in="query", description="接收人会员ID", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function send()
    {
        $this->checkAuth();
        if (!$this->request->isPost()) {
            $this->error('非法操作');
        }

        if (!GoodsModel::isDistributor($this->user_info)) {
            $this->error('仅分销员可转赠兑换券');
        }

        $id = (int)$this->request->param('id', 0);
        $to_user_id = (int)$this->request->param('user_id', 0);
        if ($id <= 0 || $to_user_id <= 0) {
            $this->error('参数错误');
        }
        if ($to_user_id === (int)$this->user_id) {
            $this->error('不能转赠给自己');
        }

        //接收人必须是当前分销员名下的直属普通用户
        $to_user = (new MemberModel())->where(['id' => $to_user_id])->find();
        if (empty($to_user)) {
            $this->error('接收人不存在');
        }
        if ((int)$to_user['first_leader'] !== (int)$this->user_id) {
            $this->error('只能转赠给名下用户');
        }
        if ((int)$to_user['is_distribution'] === 1) {
            $this->error('只能转赠给普通用户');
        }

        try {
            Db::startTrans();

            $coupon = (new ExchangeCouponUserModel())->where('id', $id)->where('user_id', $this->user_id)->lock(true)->find();
            if (empty($coupon)) {
                throw new \Exception('兑换券不存在');
            }
            $data = $coupon->getData();
            if ((int)$data['status'] !== ExchangeCouponUserModel::STATUS_UNUSED) {
                throw new \Exception('该兑换券已使用或已转赠');
            }
            if ((int)$data['end_time'] < time()) {
                throw new \Exception('兑换券已过期');
            }

            //原券标记已转赠，另生成一条归属接收人的新券（保留转赠链路 from_user_id）
            $updated = (new ExchangeCouponUserModel())
                ->where('id', $id)
                ->where('status', ExchangeCouponUserModel::STATUS_UNUSED)
                ->update(['status' => ExchangeCouponUserModel::STATUS_GIFTED]);
            if (!$updated) {
                throw new \Exception('转赠失败，请重试');
            }

            (new ExchangeCouponUserModel())->create([
                'coupon_id'    => $data['coupon_id'],
                'user_id'      => $to_user_id,
                'from_user_id' => (int)$this->user_id,
                'status'       => ExchangeCouponUserModel::STATUS_UNUSED,
                'name'         => $data['name'],
                'type'         => $data['type'],
                'target_id'    => $data['target_id'],
                'target_name'  => $data['target_name'],
                'target_image' => $data['target_image'],
                'start_time'   => $data['start_time'],
                'end_time'     => $data['end_time'],
                'create_time'  => time(),
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success('转赠成功');
    }
}
