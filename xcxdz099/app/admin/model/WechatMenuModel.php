<?php
declare (strict_types = 1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class WechatMenuModel extends BaseModel
{
    //
    protected $name = 'wechat_menu';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
}
