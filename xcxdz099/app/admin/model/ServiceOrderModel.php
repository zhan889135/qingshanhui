<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 服务订单
 */
class ServiceOrderModel extends ReserveOrderModel
{
    protected $name = 'xc_service_order';

    protected function productModel(): ServiceModel
    {
        return new ServiceModel();
    }
}
