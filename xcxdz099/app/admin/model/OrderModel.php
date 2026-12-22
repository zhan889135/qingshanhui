<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\traits\SoftDeleteTrait;
use think\Collection;

/**
 * @mixin \think\Model
 */
class OrderModel extends BaseModel
{
    //
    protected $name = 'shop_order';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $json = ['param'];
    protected $jsonAssoc = true;

    /**
     * 预加载缓存：跨请求（PHP-FPM 共享 worker）共享，
     * 因此每次 preloadRelations() 调用都先把 cache 清空再批量回填。
     *
     *   goods_list => [ order_num => [detail1, detail2, …] ]
     *   shops      => [ shop_id   => [id, shop_name, logo]   ]
     *   users      => [ user_id   => [id, nickname, avatar, phone] ]
     */
    protected static $preloadedRelations = [
        'goods_list' => [],
        'shops' => [],
        'users' => [],
    ];

    public $status_list = [
        1 => [
            'status' => 1,
            'name' => '待付款',
            'color' => 'layui-bg-red'
        ],
        2 => [
            'status' => 2,
            'name' => '待发货',
            'color' => 'layui-bg-cyan'
        ],
        3 => [
            'status' => 4,
            'name' => '待收货',
            'color' => 'layui-bg-blue'
        ],
        4 => [
            'status' => 6,
            'name' => '待评价',
            'color' => 'layui-bg-green'
        ],
        5 => [
            'status' => 8,
            'name' => '已完成',
            'color' => 'layui-bg-orange'
        ],
        6 => [
            'status' => 12,
            'name' => '售后/退款',
            'color' => 'layui-bg-gray'
        ],
        7 => [
            'status' => 10,
            'name' => '已取消/关闭',
            'color' => 'layui-bg-red'
        ]
    ];

    public function getNeedPayTimeAttr($value, $data)
    {
        if ($data['status'] == 1 && $value > time()) return $value - time();
        return 0;
    }

    public function getIsPayTypeAttr($value, $data)
    {
        return OrderLogEnum::getPayTypeDesc($data['pay_type']);
    }

    public function getStatusDescAttr($value, $data)
    {
        $status_desc = '';
        foreach ($this->status_list as $key => $val) {
            if ($val['status'] == $data['status']) {
                $status_desc = $val['name'];
            }
        }
        if (!empty($data['refund_status'])) {
            $arr = [1 => '售后中', 2 => '已退款', 4 => '部分退款',];

            if ($data['refund_status'] == 2) {
                $status_desc = $arr[$data['refund_status']];
            } else {
                $status_desc .= "({$arr[$data['refund_status']]})";
            }
        }
        return $status_desc;
    }

    public function getStatusColorAttr($value, $data)
    {
        $status_color = 'layui-bg-red';
        foreach ($this->status_list as $key => $val) {
            if ($val['status'] == $data['status']) {
                $status_color = $val['color'];
            }
        }
        return $status_color;
    }

    public function getGoodsListAttr($value, $data)
    {
        if (!empty(static::$preloadedRelations['goods_list'][$data['order_num']] ?? null)) {
            return static::$preloadedRelations['goods_list'][$data['order_num']];
        }
        return OrderDetailModel::where(['order_num' => $data['order_num']])->append(['refund_status', 'refund_status_desc'])->select()->toArray();
    }

    public function getShopInfoAttr($value, $data)
    {
        if (empty($data['shop_id'])) return [];

        if (!empty(static::$preloadedRelations['shops'][$data['shop_id']] ?? null)) {
            return static::$preloadedRelations['shops'][$data['shop_id']];
        }
        return ShopModel::field('id,shop_name,logo')->where(['id' => $data['shop_id']])->find();
    }

    public function getUserInfoAttr($value, $data)
    {
        if (empty($data['user_id'])) return [];

        if (!empty(static::$preloadedRelations['users'][$data['user_id']] ?? null)) {
            return static::$preloadedRelations['users'][$data['user_id']];
        }
        return MemberModel::field('id,nickname,avatar,phone')->where(['id' => $data['user_id']])->find();
    }

    /**
     * 把指定订单集合里涉及的明细 / 店铺 / 会员一次性取回缓存，
     * 让上面的 getGoodsListAttr / getShopInfoAttr / getUserInfoAttr 走 O(1) 查表，
     * 配合 OrderDetailModel::preloadRefundsForOrderNums 可彻底消除后台订单列表的 N+1。
     *
     * 最佳用法：先取订单 (Collection / Paginator / array / Model)，立即调用一次本方法，
     * 然后再在每条上单独调用 $row->append([...])，让各自的 accessor 命中缓存。
     */
    public static function preloadRelations($rows): void
    {
        // 把各种入参统一成「可遍历的订单数组」
        if ($rows instanceof self) {
            $list = [$rows];
        } elseif ($rows instanceof \think\Paginator) {
            $list = $rows->items() ?: [];
            $list = $list instanceof Collection ? ($list->isEmpty() ? [] : $list->toArray()) : $list;
        } elseif ($rows instanceof Collection) {
            $list = $rows->isEmpty() ? [] : $rows->toArray();
        } elseif (is_array($rows)) {
            $list = $rows;
        } else {
            return;
        }

        static::clearPreloadedRelations();

        $orderNums = [];
        $shopIds = [];
        $userIds = [];
        foreach ($list as $r) {
            $rowData = is_array($r) ? $r : (array)$r;
            if (!empty($rowData['order_num'])) $orderNums[$rowData['order_num']] = true;
            if (!empty($rowData['shop_id'])) $shopIds[$rowData['shop_id']] = true;
            if (!empty($rowData['user_id'])) $userIds[$rowData['user_id']] = true;
        }
        $orderNums = array_keys($orderNums);
        $shopIds = array_keys($shopIds);
        $userIds = array_keys($userIds);

        if (empty($orderNums) && empty($shopIds) && empty($userIds)) {
            return;
        }

        // 1) 退款状态先批量预加载，让明细 append 不再触发额外的退款查询
        OrderDetailModel::preloadRefundsForOrderNums($orderNums);

        // 2) 明细批量带回退款 accessors
        if (!empty($orderNums)) {
            $details = OrderDetailModel::whereIn('order_num', $orderNums)
                ->append(['refund_status', 'refund_status_desc'])
                ->select()
                ->toArray();
            foreach ($details as $d) {
                static::$preloadedRelations['goods_list'][$d['order_num']][] = $d;
            }
        }

        // 3) 店铺 / 会员各一次 IN 查询
        if (!empty($shopIds)) {
            $shops = ShopModel::whereIn('id', $shopIds)->field('id,shop_name,logo')->select()->toArray();
            foreach ($shops as $s) static::$preloadedRelations['shops'][$s['id']] = $s;
        }
        if (!empty($userIds)) {
            $users = MemberModel::whereIn('id', $userIds)->field('id,nickname,avatar,phone')->select()->toArray();
            foreach ($users as $u) static::$preloadedRelations['users'][$u['id']] = $u;
        }
    }

    public static function clearPreloadedRelations(): void
    {
        static::$preloadedRelations = [
            'goods_list' => [],
            'shops' => [],
            'users' => [],
        ];
    }

    public static function orderCancel($order_num)
    {
        self::update(['status' => 10, 'finish_time' => time(), 'cancel_time' => time()], ['order_num' => $order_num]);

        $order = self::where(['order_num' => $order_num])->find();

        //优惠券返还
        if (!empty($order['coupon_id'])) {
            (new CouponUserModel())->update(['used' => 0], ['id' => $order['coupon_id']]);
        }

        //积分退回
        if (!empty($order['deduct_point']) && $order['deduct_point'] > 0) {
            CommonModel::accountLogAdd($order['user_id'], AccountLogEnum::INTEGRAL_INC_CANCEL_ORDER, AccountLogEnum::INC, $order['deduct_point'], $order['order_num']);
        }

        //加库存
        (new OrderDetailModel())->cancelSetStockAndSellCount($order_num);
    }

    public static function orderConfirm($order_num)
    {
        $set_config = cmf_get_option('set_config');
        $is_comment = $set_config['is_comment'] ?? 1;
        if ($is_comment == 0) {
            $data = ['status' => 8, 'receive_time' => time(), 'finish_time' => time()];
        } else {
            $data = ['status' => 6, 'receive_time' => time()];
        }

        self::update($data, ['order_num' => $order_num]);

        $order = self::where(['order_num' => $order_num])->find();

        //订单赠送积分
        if ($order['give_point'] > 0) {
            CommonModel::accountLogAdd($order['user_id'], AccountLogEnum::INTEGRAL_INC_ORDER, AccountLogEnum::INC, $order['give_point'], $order['order_num']);
        }

    }
}
