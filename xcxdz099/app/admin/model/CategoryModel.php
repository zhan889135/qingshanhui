<?php

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

class CategoryModel extends BaseModel
{
    protected $name = 'shop_category';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['image'];
}