<?php

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/** 商城商品分类。小程序按一级分类控制可见范围，下级分类继承父级设置。 */
class CategoryModel extends BaseModel
{
    protected $name = 'shop_category';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['image'];

    /** 仅排除设置了限制的一级分类，保留旧商品原有的显示规则。 */
    public static function hiddenIds($userInfo): array
    {
        if (GoodsModel::isDistributor($userInfo)) {
            return [];
        }
        return self::where(['parent_id' => 0, 'distribution_only' => 1])->column('id');
    }

    /**
     * 判断用户是否可以查看指定商品分类。
     *
     * @param int $categoryId 一级商品分类编号
     * @param int $isDistribution 是否为分销员
     * @return bool
     */
    public static function isVisibleToUser($categoryId, $isDistribution = 0)
    {
        if ($isDistribution || (int)$categoryId <= 0) {
            return true;
        }
        return !self::where(['id' => $categoryId, 'parent_id' => 0, 'distribution_only' => 1])->count();
    }
}
