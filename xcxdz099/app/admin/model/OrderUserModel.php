<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 订单预约人（参与者）
 * type: 1服务 2活动；order_num 关联 cmf_xc_service_order / cmf_xc_activity_order
 */
class OrderUserModel extends BaseModel
{
    protected $name = 'xc_order_user';
}
