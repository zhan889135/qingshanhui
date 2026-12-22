<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * 分类设置（服务/活动/优惠券共用）
 * type: 1=服务分类 2=活动分类 3=优惠券分类
 */
class OtherCategoryModel extends BaseModel
{
    const TYPE_SERVICE = 1;
    const TYPE_ACTIVITY = 2;
    const TYPE_COUPON = 3;

    protected $name = 'xc_other_category';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $singleImageFields = ['image'];
}
