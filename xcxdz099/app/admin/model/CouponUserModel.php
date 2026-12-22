<?php
declare (strict_types = 1);

namespace app\admin\model;

/**
 * @mixin \think\Model
 */
class CouponUserModel extends BaseModel
{
    protected $name = 'shop_coupon_user';

    protected $timeFields = [
        'start_time' => 'Y-m-d',
        'end_time'   => 'Y-m-d',
    ];

    public function getTypeDescAttr($value, $data)
    {
        return CouponModel::typeDesc((int)$data['type']);
    }

    public function getCouponTypeDescAttr($value, $data)
    {
        return (int)($data['coupon_type'] ?? CouponModel::COUPON_TYPE_AMOUNT) === CouponModel::COUPON_TYPE_DISCOUNT ? '折扣券' : '金额券';
    }

    /**
     * 优惠内容描述（金额券：满X减Y元；折扣券：满X享Y折）
     */
    public function getValueDescAttr($value, $data)
    {
        return CouponModel::buildValueDesc($data, 0);
    }
}
