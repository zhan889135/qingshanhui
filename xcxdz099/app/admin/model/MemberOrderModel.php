<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class MemberOrderModel extends BaseModel
{
    //
    protected $name = 'member_order';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
}
