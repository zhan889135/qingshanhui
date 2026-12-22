<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class MemberLevelModel extends BaseModel
{
    protected $name = 'member_level';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['image'];
}
