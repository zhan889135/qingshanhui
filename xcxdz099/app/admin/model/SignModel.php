<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 签到记录
 * 签到日期存当天0点时间戳；user_id + sign_date 唯一索引防重复签到
 */
class SignModel extends BaseModel
{
    protected $name = 'xc_sign';

    protected $autoWriteTimestamp = true;
}
