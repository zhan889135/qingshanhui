<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class WechatUserModel extends BaseModel
{
    //
    protected $name = 'wechat_user';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
}
