<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 活动订单
 */
class ActivityOrderModel extends ReserveOrderModel
{
    protected $name = 'xc_activity_order';

    /** @var bool 活动订单核销即完成，关闭用户评价 */
    protected $allowComment = false;

    protected function productModel(): ActivityModel
    {
        return new ActivityModel();
    }
}
