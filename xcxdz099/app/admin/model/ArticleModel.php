<?php
declare (strict_types = 1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class ArticleModel extends BaseModel
{
    //
    protected $name = 'article';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
    protected $singleImageFields = ['image'];

    public function getContentAttr($value)
    {
        return cmf_replace_content_file_url(htmlspecialchars_decode($value ?? ''));
    }
}
