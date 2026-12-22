<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 用户持有的兑换券
 *
 * 表：cmf_shop_exchange_coupon_user
 *
 * 生命周期：
 *   平台发放（from_user_id=0）→ 未使用
 *   分销员转赠 → 原记录置「已转赠」+ 新记录（from_user_id=转赠人）
 *   小程序兑换 → 已兑换，写入 order_num；兑换后订单不可取消/退款
 */
class ExchangeCouponUserModel extends BaseModel
{
    protected $name = 'shop_exchange_coupon_user';

    /** 未使用 */
    const STATUS_UNUSED = 0;
    /** 已兑换 */
    const STATUS_USED = 1;
    /** 已转赠 */
    const STATUS_GIFTED = 2;

    protected $timeFields = [
        'start_time' => 'Y-m-d',
        'end_time'   => 'Y-m-d',
    ];

    public function getTypeDescAttr($value, $data)
    {
        return ExchangeCouponModel::typeDesc((int)$data['type']);
    }

    /**
     * 状态文案（未使用且已过期时显示「已过期」）
     */
    public function getStatusDescAttr($value, $data)
    {
        $status = (int)$data['status'];
        if ($status === self::STATUS_UNUSED) {
            $end_time = (int)($data['end_time'] ?? 0);
            if ($end_time > 0 && $end_time < time()) {
                return '已过期';
            }
            return '未使用';
        }
        $arr = [self::STATUS_USED => '已兑换', self::STATUS_GIFTED => '已转赠'];
        return $arr[$status] ?? '';
    }

    /**
     * 兑换前校验并锁定用户券（必须在事务内调用）
     *
     * 校验项：归属人、未使用、在兑换期内、券模板仍启用、兑换范围与当前下单目标一致。
     *
     * @param int $id       用户券ID
     * @param int $userId   当前用户
     * @param int $type     本次兑换范围 1商品 2服务 3活动
     * @param int $targetId 本次兑换目标ID
     * @return array 用户券行（已加行锁）
     * @throws \Exception
     */
    public static function lockForExchange(int $id, int $userId, int $type, int $targetId): array
    {
        $row = self::where('id', $id)->where('user_id', $userId)->lock(true)->find();
        if (empty($row)) {
            throw new \Exception('兑换券不存在');
        }

        $data = $row->getData();
        if ((int)$data['status'] !== self::STATUS_UNUSED) {
            throw new \Exception('该兑换券已使用或已转赠');
        }
        if ((int)$data['type'] !== $type) {
            throw new \Exception('该兑换券不能用于' . ExchangeCouponModel::typeDesc($type));
        }
        if ((int)$data['target_id'] !== $targetId) {
            throw new \Exception('该兑换券仅可兑换：' . $data['target_name']);
        }

        $now = time();
        if ((int)$data['start_time'] > $now) {
            throw new \Exception('兑换券尚未到可用时间');
        }
        if ((int)$data['end_time'] < $now) {
            throw new \Exception('兑换券已过期');
        }

        //券模板被停用/删除后，已发放的券同样不可再用
        $coupon = ExchangeCouponModel::where('id', $data['coupon_id'])->find();
        if (empty($coupon) || (int)$coupon['status'] !== 1) {
            throw new \Exception('该兑换券已停用');
        }

        return $data;
    }

    /**
     * 标记为已兑换（必须在事务内、lockForExchange 之后调用）
     *
     * @param int    $id       用户券ID
     * @param string $orderNum 兑换生成的订单号
     * @param int    $couponId 券模板ID（用于累加兑换数）
     */
    public static function markUsed(int $id, string $orderNum, int $couponId = 0): bool
    {
        $res = self::where('id', $id)
            ->where('status', self::STATUS_UNUSED)
            ->update([
                'status'    => self::STATUS_USED,
                'order_num' => $orderNum,
                'use_time'  => time(),
            ]);
        if ($res && $couponId > 0) {
            ExchangeCouponModel::where('id', $couponId)->inc('use_count')->update();
        }
        return (bool)$res;
    }
}
