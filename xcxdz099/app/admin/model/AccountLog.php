<?php

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * 账户流水记录模型
 * Class AccountLog
 * @package app\common\model
 */
class AccountLog extends BaseModel
{
    protected $name = 'account_log';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

}
