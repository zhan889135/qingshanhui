<?php
declare (strict_types = 1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class AgreementModel extends BaseModel
{
    //
    protected $name = 'agreement';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    public function getContentAttr($value)
    {
        return cmf_replace_content_file_url(htmlspecialchars_decode($value));
    }
}
