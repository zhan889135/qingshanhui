<?php


namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

class BalanceOrderModel extends BaseModel
{
    protected $name = 'balance_order';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
}