<?php

namespace app\admin\enum;

/**
 * 订单枚举
 * Class OrderLogEnum
 * @package app\common\enum
 */
class OrderLogEnum
{
    /**
     * 类型
     */
    const ORDER = 1;
    const MEMBER_ORDER = 2;
    const BALANCE_ORDER = 3;
    const ACTIVITY_ORDER = 4;
    const SERVICE_ORDER = 5;

    /**
     * 支付类型
     */
    const WECHAT_PAY = 1;
    const BALANCE_PAY = 2;
    const INTEGRAL_PAY = 3;
    const ALI_PAY = 4;

    /**
     * @notes 获取支付方式
     * @param $type
     * @param false $flag
     * @return string|string[]
     * @author Tab
     * @date 2021/8/3 18:48
     */
    public static function getPayTypeDesc($type, $flag = false)
    {
        $desc = [
            self::WECHAT_PAY => '微信支付',
            self::BALANCE_PAY => '余额支付',
            self::INTEGRAL_PAY => '积分支付',
            self::ALI_PAY => '支付宝支付',
        ];
        if($flag) {
            return $desc;
        }
        return $desc[$type] ?? '';
    }
}
