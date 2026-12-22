<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class CouponModel extends BaseModel
{
    /** 优惠类型：金额券（满 X 减 Y 元） */
    const COUPON_TYPE_AMOUNT = 1;
    /** 优惠类型：折扣券（满 X 享 Y 折） */
    const COUPON_TYPE_DISCOUNT = 2;

    /** 获取方式：领取 */
    const GET_TYPE_RECEIVE = 1;
    /** 获取方式：积分兑换 */
    const GET_TYPE_POINT = 2;
    /** 获取方式：新人优惠券 */
    const GET_TYPE_NEWCOMER = 3;

    protected $name = 'shop_coupon';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;

    protected $timeFields = [
        'start_time' => 'Y-m-d',
        'end_time' => 'Y-m-d',
    ];

    public function getTypeDescAttr($value, $data)
    {
        return self::typeDesc((int)$data['type']);
    }

    /**
     * 适用范围文案
     */
    public static function typeDesc($type = 0)
    {
        $arr = [1 => '通用', 2 => '商城类', 3 => '商城类目', 4 => '服务类', 5 => '活动类'];
        return $arr[$type] ?? '';
    }

    /**
     * 优惠券分类名称（关联 cmf_xc_other_category，type=3）
     * 同一请求内分类表只查一次，避免列表逐行查询
     */
    public function getCateNameAttr($value, $data)
    {
        static $cate_map = null;
        if ($cate_map === null) {
            $cate_map = OtherCategoryModel::where(['type' => OtherCategoryModel::TYPE_COUPON])->column('name', 'id');
        }
        return $cate_map[$data['coupon_cate_id'] ?? 0] ?? '';
    }

    public function getCouponTypeDescAttr($value, $data)
    {
        return (int)($data['coupon_type'] ?? self::COUPON_TYPE_AMOUNT) === self::COUPON_TYPE_DISCOUNT ? '折扣券' : '金额券';
    }

    /**
     * 普通用户可见的优惠内容，如「满100减20」「满100享7折」
     */
    public function getValueDescAttr($value, $data)
    {
        return self::buildValueDesc($data, 0);
    }

    /**
     * 分销员可见的优惠内容；未配置分销员专属值时显示「同普通」
     */
    public function getDistributionValueDescAttr($value, $data)
    {
        if (!self::hasDistributionValue($data)) {
            return '同普通';
        }
        return self::buildValueDesc($data, 1);
    }

    /**
     * 是否配置了分销员专属优惠（金额或折扣大于 0）
     */
    public static function hasDistributionValue($coupon): bool
    {
        $coupon = self::toArrayData($coupon);
        return (float)($coupon['distribution_amount'] ?? 0) > 0
            || (float)($coupon['distribution_discount'] ?? 0) > 0;
    }

    /**
     * 模型/数组统一转成字段数组
     * 注意：模型对象直接 (array) 强转得到的是内部属性，取不到字段值，必须走 getData()
     */
    private static function toArrayData($coupon): array
    {
        if ($coupon instanceof \think\Model) {
            return $coupon->getData();
        }
        if (is_object($coupon)) {
            return method_exists($coupon, 'getData') ? $coupon->getData() : (array)$coupon;
        }
        return (array)$coupon;
    }

    /**
     * 按用户身份解析该券的实际优惠参数
     *
     * 分销员优先取分销员专属值（>0 才生效），否则回落普通用户值。
     * 金额券 discount 恒为 0，折扣券 amount 恒为 0。
     *
     * @param array|object $coupon          cmf_shop_coupon / cmf_shop_coupon_user 行数据（字段同名）
     * @param int          $is_distribution 当前用户是否分销员
     * @return array coupon_type/amount/discount/amount_desc/value_desc
     */
    public static function resolveForUser($coupon, int $is_distribution = 0): array
    {
        $coupon   = self::toArrayData($coupon);
        $type     = (int)($coupon['coupon_type'] ?? self::COUPON_TYPE_AMOUNT);
        $amount   = (float)($coupon['amount'] ?? 0);
        $discount = (float)($coupon['discount'] ?? 0);

        if ($is_distribution) {
            $dist_amount   = (float)($coupon['distribution_amount'] ?? 0);
            $dist_discount = (float)($coupon['distribution_discount'] ?? 0);
            if ($dist_amount > 0) $amount = $dist_amount;
            if ($dist_discount > 0) $discount = $dist_discount;
        }

        if ($type === self::COUPON_TYPE_DISCOUNT) {
            $amount = 0;
            if ($discount <= 0 || $discount >= 10) $discount = 0;
            $amount_desc = $discount > 0 ? self::formatNumber($discount) . '折' : '—';
        } else {
            $discount = 0;
            $amount_desc = number_format($amount, 2, '.', '');
        }

        $resolved = $coupon;
        $resolved['coupon_type'] = $type;
        $resolved['amount']      = $amount;
        $resolved['discount']    = $discount;

        return [
            'coupon_type' => $type,
            'amount'      => $amount,
            'discount'    => $discount,
            'amount_desc' => $amount_desc,
            'value_desc'  => self::buildValueDesc($resolved, 0, $amount_desc),
        ];
    }

    /**
     * 计算该券在当前订单金额下可抵扣的金额
     *
     * 金额券：取优惠金额，不超过订单金额；
     * 折扣券：订单金额 × (1 - 折/10)，不超过订单金额。
     *
     * @param float        $goods_amount    订单商品金额（已按用户身份取价）
     * @param array|object $coupon          优惠券模板或用户券
     * @param int          $is_distribution 当前用户是否分销员
     */
    public static function calcAmount($goods_amount, $coupon, int $is_distribution = 0): float
    {
        $goods_amount = round((float)$goods_amount, 2);
        if ($goods_amount <= 0) {
            return 0.0;
        }

        $resolved = self::resolveForUser($coupon, $is_distribution);

        if ($resolved['coupon_type'] === self::COUPON_TYPE_DISCOUNT) {
            if ($resolved['discount'] <= 0) {
                return 0.0;
            }
            $cut = $goods_amount * (1 - $resolved['discount'] / 10);
        } else {
            $cut = $resolved['amount'];
        }

        $cut = round($cut, 2);
        if ($cut <= 0) {
            return 0.0;
        }
        return min($cut, $goods_amount);
    }

    /**
     * 优惠内容描述（后台列表与小程序接口统一使用）
     *
     * @param array  $coupon          券数据
     * @param int    $is_distribution 是否按分销员取值
     * @param string $amount_desc     预生成的金额/折扣文案（保留参数位，便于扩展）
     */
    public static function buildValueDesc($coupon, int $is_distribution = 0, string $amount_desc = ''): string
    {
        $coupon = self::toArrayData($coupon);
        $full   = (float)($coupon['full_amount'] ?? 0);
        $prefix = $full > 0 ? '满' . self::formatNumber($full) . '元' : '无门槛';

        if ((int)($coupon['coupon_type'] ?? self::COUPON_TYPE_AMOUNT) === self::COUPON_TYPE_DISCOUNT) {
            $discount = (float)($coupon['discount'] ?? 0);
            if ($is_distribution && (float)($coupon['distribution_discount'] ?? 0) > 0) {
                $discount = (float)$coupon['distribution_discount'];
            }
            if ($discount <= 0 || $discount >= 10) {
                return $prefix . '（未设置折扣）';
            }
            return $prefix . '享' . self::formatNumber($discount) . '折';
        }

        $amount = (float)($coupon['amount'] ?? 0);
        if ($is_distribution && (float)($coupon['distribution_amount'] ?? 0) > 0) {
            $amount = (float)$coupon['distribution_amount'];
        }
        return $prefix . '减' . self::formatNumber($amount) . '元';
    }

    /**
     * 去掉数字末尾多余的 0：7.00 → 7、7.50 → 7.5、20.00 → 20
     */
    public static function formatNumber($number): string
    {
        $str = number_format((float)$number, 2, '.', '');
        $str = rtrim(rtrim($str, '0'), '.');
        return $str === '' ? '0' : $str;
    }

    // ------------------------------------------------------------------
    // 新人优惠券
    //
    // 配置存放在 AppInfo（cmf_option set_config）：
    //   newcomer_status   总开关 1 开启 0 关闭
    //   newcomer_days     新人期限（天），0 表示不限制注册时间
    //   newcomer_coupons  优惠券 ID，逗号分隔，可配置多张
    //
    // 券来源以配置为准：只要券被配置进 AppInfo，领取时即按新人券校验，
    // 不强制要求券模板的 get_type 为 3（兼容运营复用已有领取型优惠券）。
    // ------------------------------------------------------------------

    /**
     * 读取 AppInfo 新人优惠券配置
     *
     * @return array{status:int,days:int,coupons:int[]}
     */
    public static function newcomerConfig(): array
    {
        $config = cmf_get_option('set_config');
        if (!is_array($config)) {
            $config = [];
        }

        $raw = $config['newcomer_coupons'] ?? '';
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        $ids = [];
        foreach ((array)$raw as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return [
            'status'  => (int)($config['newcomer_status'] ?? 0),
            'days'    => (int)($config['newcomer_days'] ?? 0),
            'coupons' => array_values($ids),
        ];
    }

    /**
     * 当前用户是否处于新人期
     *
     * $days <= 0 视为不限制注册时间；会员无 create_time 的历史数据同样放行，
     * 避免老用户因数据缺失被误拦截。
     *
     * @param array|object $user 会员信息（cmf_member 行）
     * @param int          $days 新人期限（天）
     */
    public static function isNewcomer($user, int $days = 0): bool
    {
        if ($days <= 0) {
            return true;
        }

        $data = self::toArrayData($user);
        $create_time = (int)($data['create_time'] ?? 0);
        if ($create_time <= 0) {
            return true;
        }

        return $create_time + $days * 86400 >= time();
    }

    /**
     * 待领取的新人优惠券（已领取的不返回）
     *
     * 过滤口径：
     *   1. 活动未开启 / 未配置券 / 用户不在新人期 → 空列表
     *   2. 券模板必须启用、在有效期内、还有剩余数量
     *   3. 用户已持有的数量（含后台赠送）达到该券「限领数量」→ 不再返回
     *
     * @param int          $userId          会员ID
     * @param array|object $user            会员信息
     * @param int          $is_distribution 是否分销员（决定券面金额/折扣取值）
     * @return array
     */
    public static function getNewcomerCoupons(int $userId, $user, int $is_distribution = 0): array
    {
        $config = self::newcomerConfig();
        if (empty($config['status']) || empty($config['coupons'])) {
            return [];
        }
        if (!self::isNewcomer($user, $config['days'])) {
            return [];
        }

        $list = self::where('id', 'in', $config['coupons'])
            ->where('status', 1)
            ->where('end_time', '>', time())
            ->where('count', '>', 0)
            ->order('id desc')
            ->select();
        if ($list->isEmpty()) {
            return [];
        }

        //该用户已持有的数量（含达标赠送），按券分组一次查出
        $owned = [];
        if ($userId > 0) {
            $ids   = array_column($list->toArray(), 'id');
            $owned = CouponUserModel::where('user_id', $userId)
                ->where('coupon_id', 'in', $ids)
                ->group('coupon_id')
                ->column('COUNT(*)', 'coupon_id');
        }

        $result = [];
        foreach ($list as $item) {
            $data  = $item->getData();
            $limit = max(1, (int)($data['limit'] ?? 1));
            if ((int)($owned[$data['id']] ?? 0) >= $limit) {
                continue;
            }

            $resolved = self::resolveForUser($data, $is_distribution);
            $result[] = [
                'id'             => (int)$data['id'],
                'name'           => $data['name'],
                'type'           => (int)$data['type'],
                'type_desc'      => self::typeDesc((int)$data['type']),
                'get_type'       => (int)($data['get_type'] ?? 1),
                'coupon_cate_id' => (int)($data['coupon_cate_id'] ?? 0),
                'cate_name'      => (string)($item['cate_name'] ?? ''),
                'coupon_type'    => $resolved['coupon_type'],
                'amount'         => $resolved['amount'],
                'discount'       => $resolved['discount'],
                'amount_desc'    => $resolved['amount_desc'],
                'value_desc'     => $resolved['value_desc'],
                'full_amount'    => (float)($data['full_amount'] ?? 0),
                'start_time'     => date('Y-m-d', (int)($data['start_time'] ?? 0)),
                'end_time'       => date('Y-m-d', (int)($data['end_time'] ?? 0)),
                'count'          => (int)($data['count'] ?? 0),
                'limit'          => $limit,
                'is_receive'     => 0,
            ];
        }

        return $result;
    }
}
