<?php
declare (strict_types=1);

namespace app\admin\model;

use think\facade\Db;
use think\facade\Log;

/**
 * 达标自动赠送优惠券
 *
 * 后台 AppInfo「赠送优惠券」tab（cmf_option set_config）：
 *   sign_gift_status / sign_gift_days / sign_gift_coupon     累计签到满 N 天赠券
 *   spend_gift_status / spend_gift_amount / spend_gift_coupon 累计消费满 X 元赠券
 *
 * 每类仅在用户首次达到门槛时赠送一次（user_id + gift_type 唯一索引防并发重复发放），
 * 优惠券仅限 cmf_shop_coupon.get_type = 1（领取型）且在发放期内。
 * 累计消费口径与 MemberModel::getTotalOrderAmountAttr 一致：
 * shop_order + service_order + activity_order 已支付(status in 2/4/6/8)金额之和。
 */
class GiftLogModel extends BaseModel
{
    protected $name = 'xc_gift_log';

    protected $autoWriteTimestamp = true;

    /** 赠送类型：累计签到 */
    const TYPE_SIGN = 1;

    /** 赠送类型：累计消费 */
    const TYPE_SPEND = 2;

    /** 已支付订单状态（与会员累计消费口径一致） */
    const PAID_STATUS = [2, 4, 6, 8];

    /**
     * 签到达标检测：累计签到满 N 天后赠送一次
     */
    public function checkSignGift(int $userId): bool
    {
        if ($userId <= 0) return false;

        $config = $this->giftConfig();
        if (empty($config['sign_status']) || $config['sign_days'] <= 0 || $config['sign_coupon'] <= 0) {
            return false;
        }
        if ($this->hasGifted($userId, self::TYPE_SIGN)) {
            return false;
        }

        $total_days = (new SignModel())->where('user_id', $userId)->count();
        if ($total_days < $config['sign_days']) {
            return false;
        }

        return $this->giveCoupon($userId, self::TYPE_SIGN, $config['sign_coupon'], $total_days);
    }

    /**
     * 消费达标检测：累计消费满 X 元后赠送一次
     */
    public function checkSpendGift(int $userId): bool
    {
        if ($userId <= 0) return false;

        $config = $this->giftConfig();
        if (empty($config['spend_status']) || $config['spend_amount'] <= 0 || $config['spend_coupon'] <= 0) {
            return false;
        }
        if ($this->hasGifted($userId, self::TYPE_SPEND)) {
            return false;
        }

        $total_spend = $this->totalSpend($userId);
        if ($total_spend < $config['spend_amount']) {
            return false;
        }

        return $this->giveCoupon($userId, self::TYPE_SPEND, $config['spend_coupon'], $total_spend);
    }

    /**
     * 累计消费金额：商城 + 服务 + 活动 已支付订单金额之和
     */
    private function totalSpend(int $userId): float
    {
        $total = OrderModel::where('user_id', $userId)->where('status', 'in', self::PAID_STATUS)->sum('amount');
        $total += ServiceOrderModel::where('user_id', $userId)->where('status', 'in', self::PAID_STATUS)->sum('amount');
        $total += ActivityOrderModel::where('user_id', $userId)->where('status', 'in', self::PAID_STATUS)->sum('amount');

        return round((float)$total, 2);
    }

    /**
     * 是否已赠送过（user_id + gift_type）
     */
    private function hasGifted(int $userId, int $giftType): bool
    {
        return !empty($this->where(['user_id' => $userId, 'gift_type' => $giftType])->find());
    }

    /**
     * 发放优惠券：写入用户优惠券 + 赠送记录（同一事务）
     */
    private function giveCoupon(int $userId, int $giftType, int $couponId, $value): bool
    {
        $value = round((float)$value, 2);

        try {
            Db::startTrans();

            //事务内再校验一次，配合唯一索引防止并发重复发放
            if ($this->hasGifted($userId, $giftType)) {
                Db::rollback();
                return false;
            }

            $coupon = CouponModel::where('id', $couponId)->find();
            if (empty($coupon)) throw new \Exception('优惠券不存在');
            if ($coupon['get_type'] != 1) throw new \Exception('仅可赠送领取型优惠券');
            if ($coupon['status'] != 1) throw new \Exception('优惠券未启用');

            //start_time/end_time 在 $timeFields 中会被格式化为日期串，需取原始时间戳比较
            $start_time = (int)$coupon->getData('start_time');
            $end_time   = (int)$coupon->getData('end_time');
            if ($start_time > time() || $end_time <= time()) {
                throw new \Exception('优惠券不在发放期');
            }

            $couponUserModel = new CouponUserModel();
            $res = $couponUserModel->create([
                'user_id'     => $userId,
                'coupon_id'   => $couponId,
                'status'      => 1,
                'name'        => $coupon['name'],
                'type'        => $coupon['type'],
                'start_time'  => $start_time,
                'end_time'    => $end_time,
                'amount'      => $coupon['amount'],
                'distribution_amount'   => $coupon['distribution_amount'] ?? 0,
                'full_amount' => $coupon['full_amount'],
                'coupon_type' => $coupon['coupon_type'] ?? 1,
                'discount'    => $coupon['discount'] ?? 0,
                'distribution_discount' => $coupon['distribution_discount'] ?? 0,
                'goods_id'    => $coupon['goods_id'],
                'cate_id'     => $coupon['cate_id'],
                'is_send'     => 1,
                'create_time' => time(),
            ]);
            if (!$res) throw new \Exception('发放失败');

            $this->create([
                'user_id'    => $userId,
                'gift_type'  => $giftType,
                'coupon_id'  => $couponId,
                'value'      => $value,
            ]);

            Db::commit();

            return true;
        } catch (\Throwable $e) {
            Db::rollback();

            //唯一索引冲突 = 已赠送过，静默忽略
            if (stripos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), '1062') !== false) {
                return false;
            }

            Log::write('达标赠送优惠券失败: ' . $e->getMessage() . ' | user_id=' . $userId . ' gift_type=' . $giftType, 'gift');

            return false;
        }
    }

    /**
     * 读取 AppInfo 赠送优惠券配置
     */
    private function giftConfig(): array
    {
        $set_config = cmf_get_option('set_config');
        if (!is_array($set_config)) $set_config = [];

        return [
            'sign_status'  => (int)($set_config['sign_gift_status'] ?? 0),
            'sign_days'    => (int)($set_config['sign_gift_days'] ?? 0),
            'sign_coupon'  => (int)($set_config['sign_gift_coupon'] ?? 0),
            'spend_status' => (int)($set_config['spend_gift_status'] ?? 0),
            'spend_amount' => round((float)($set_config['spend_gift_amount'] ?? 0), 2),
            'spend_coupon' => (int)($set_config['spend_gift_coupon'] ?? 0),
        ];
    }
}
