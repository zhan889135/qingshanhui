<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\enum\AccountLogEnum;
use app\admin\enum\OrderLogEnum;
use app\admin\traits\SoftDeleteTrait;

/**
 * 预约订单（活动/服务）抽象基类
 *
 * 订单状态流：1待支付 →(支付) 2待核销 →(核销) 4已核销 →(评价) 6已完成；10已取消
 * 订单表统一用 parent_id/name 存商品（活动也存这里）。
 */
abstract class ReserveOrderModel extends BaseModel
{
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $autoWriteTimestamp = true;
    protected $singleImageFields = ['qr_code'];
    protected $multiImageFields = ['comment_thumb'];

    /** @var bool 核销后是否支持用户评价（活动订单核销即完成，关闭评价） */
    protected $allowComment = true;

    public function isAllowComment(): bool
    {
        return $this->allowComment;
    }

    public $status_list = [
        1 => ['status' => 1,  'name' => '待支付', 'color' => 'layui-bg-red'],
        2 => ['status' => 2,  'name' => '待核销', 'color' => 'layui-bg-cyan'],
        3 => ['status' => 4,  'name' => '已核销', 'color' => 'layui-bg-blue'],
        4 => ['status' => 6,  'name' => '已完成', 'color' => 'layui-bg-green'],
        5 => ['status' => 10, 'name' => '已取消', 'color' => 'layui-bg-gray'],
    ];

    public function getStatusDescAttr($value, $data)
    {
        foreach ($this->status_list as $val) {
            if ($val['status'] == $data['status']) {
                return $val['name'];
            }
        }
        return '';
    }

    public function getStatusColorAttr($value, $data)
    {
        foreach ($this->status_list as $val) {
            if ($val['status'] == $data['status']) {
                return $val['color'];
            }
        }
        return '';
    }

    public function getPayTypeDescAttr($value, $data)
    {
        return OrderLogEnum::getPayTypeDesc($data['pay_type']);
    }

    public function getVerifyUserInfoAttr($value, $data)
    {
        return MemberModel::where(['id' => $data['verify_user_id']])->field('id,nickname,avatar,phone')->find();
    }

    /**
     * 预约人列表（cmf_xc_order_user）
     */
    public function getOrderUserAttr($value, $data)
    {
        if (empty($data['order_num'])) return [];
        return OrderUserModel::where(['order_num' => $data['order_num']])->order('id asc')->select()->toArray();
    }

    public function getOrderUserCountAttr($value, $data)
    {
        if (empty($data['order_num'])) return [];
        return OrderUserModel::where(['order_num' => $data['order_num']])->count();
    }

    /**
     * 预加载缓存：user_id => 会员信息
     * 后台订单列表先 preloadUsers() 批量取回，再 append(['user_info']) 命中缓存，避免 N+1
     */
    protected static $preloadedUsers = [];

    public function getUserInfoAttr($value, $data)
    {
        if (empty($data['user_id'])) return [];
        if (!empty(static::$preloadedUsers[$data['user_id']])) {
            return static::$preloadedUsers[$data['user_id']];
        }
        return MemberModel::field('id,nickname,avatar,phone')->where(['id' => $data['user_id']])->find();
    }

    public static function preloadUsers($rows): void
    {
        static::$preloadedUsers = [];

        $userIds = [];
        foreach ($rows as $r) {
            if (!empty($r['user_id'])) $userIds[(int)$r['user_id']] = true;
        }
        if (empty($userIds)) return;

        foreach (MemberModel::whereIn('id', array_keys($userIds))->field('id,nickname,avatar,phone')->select() as $u) {
            static::$preloadedUsers[$u['id']] = $u;
        }
    }

    /**
     * 统一查询：$page_size=-1 或 $id>0 返回 select()（详情/全部），否则 paginate($page_size）
     */
    public function getInfo($map, $page_size = 10, $id = 0, $field = 'a.*', $list_order = 'a.id desc')
    {
        $query = $this->alias('a')
            ->field($field)
            ->where($map)
            ->order($list_order)
            ->append(['status_desc', 'status_color', 'order_user', 'order_user_count']);

        $list = $page_size == -1 || !empty($id) ? $query->select() : $query->paginate($page_size);
        return $id ? $list[0] ?? [] : $list;
    }

    /**
     * 核销：status 2待核销 → 4已核销（支持评价）或 6已完成（核销即完成，关闭评价）
     */
    public function verifyOrder($id, $verifyUserId, $categoryType)
    {
        $info = $this->where(['id' => $id, 'status' => 2])->find();
        if (empty($info)) return false;

        //订单赠送积分
        if ($info['give_point'] > 0) {
            $change_type = ($categoryType == 1) ? AccountLogEnum::INTEGRAL_INC_S_ORDER : AccountLogEnum::INTEGRAL_INC_A_ORDER;
            CommonModel::accountLogAdd($info['user_id'], $change_type, AccountLogEnum::INC, $info['give_point'], $info['order_num']);
        }

        return $this->update([
            'status'         => $this->allowComment ? 4 : 6,
            'verify_time'    => time(),
            'verify_user_id' => $verifyUserId,
        ], ['id' => $id]);
    }

    /**
     * 取消未支付订单：返还优惠券/积分、回滚销量，status → 10
     */
    public function cancelOrder($order_num)
    {
        $order = $this->where(['order_num' => $order_num])->find();
        if (empty($order)) return false;

        //优惠券返还
        if (!empty($order['coupon_id'])) {
            (new CouponUserModel())->update(['used' => 0], ['id' => $order['coupon_id']]);
        }

        //积分退回
        if (!empty($order['deduct_point']) && $order['deduct_point'] > 0) {
            CommonModel::accountLogAdd($order['user_id'], AccountLogEnum::INTEGRAL_INC_CANCEL_ORDER, AccountLogEnum::INC, $order['deduct_point'], $order['order_num']);
        }

        //回滚销量
        $this->productModel()->decSellCount($order['parent_id'], $order['count']);

        return $this->update(['status' => 10], ['order_num' => $order_num]);
    }

    /**
     * 子类返回对应的商品模型（用于销量回滚）
     */
    abstract protected function productModel();
}
