<?php

namespace app\admin\enum;

/**
 * 提现枚举
 * Class WithdrawEnum
 * @package app\common\enum
 */
class WithdrawEnum
{
    /**
     * 默认值
     */
    const DEFAULT_MIN_MONEY = 0.1;
    const DEFAULT_MAX_MONEY = 200;
    const DEFAULT_PERCENTAGE = 10;
    const DEFAULT_TYPE = [self::TYPE_BALANCE];

    /**
     * 提现类型
     */
    const TYPE_WECHAT_CHANGE = 1;   //微信零钱
    const TYPE_ALI_CHANGE = 2;      //支付宝
    const TYPE_BANK = 3;            //银行卡
    const TYPE_BALANCE = 4;         //余额


    /**
     * 提现状态
     */
    const STATUS_WAIT = 0;
    const STATUS_USER_WAIT = 1;
    const STATUS_SUCCESS = 2;
    const STATUS_FAIL = 3;
    const STATUS_ERROR = 4;


    /**
     * 微信零钱提现方式
     */
    const ENTERPRISE = 1;//企业付款到零钱
    const MERCHANT = 2;//商家转账到零钱

    /**
     * @notes 获取提现类型描述
     * @param $type
     * @param false $flag
     * @return string|string[]
     * @author Tab
     * @date 2021/8/6 16:56
     */
    public static function getTypeDesc($type, $flag = false)
    {
        $desc = [
            self::TYPE_WECHAT_CHANGE => '微信零钱',
            self::TYPE_ALI_CHANGE => '支付宝',
            self::TYPE_BANK => '银行卡',
            self::TYPE_BALANCE => '钱包余额',
        ];
        if($flag) {
            return $desc;
        }
        return $desc[$type] ?? '';
    }

    /**
     * @notes 获取状态描述
     * @param $status
     * @param false $flag
     * @return string|string[]
     * @author Tab
     * @date 2021/8/6 18:50
     */
    public static function getStatusDesc($status, $flag = false)
    {
        $desc = [
            self::STATUS_WAIT => '待提现',
            self::STATUS_USER_WAIT => '等待用户确认',
            self::STATUS_SUCCESS => '已提现',
            self::STATUS_FAIL => '提现未通过',
            self::STATUS_ERROR => '提现失败',
        ];
        if($flag) {
            return $desc;
        }
        return $desc[$status] ?? '';
    }
}
