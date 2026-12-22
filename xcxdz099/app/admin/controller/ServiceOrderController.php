<?php

namespace app\admin\controller;

use app\admin\model\ServiceOrderModel;

class ServiceOrderController extends ReserveOrderBaseController
{
    protected $orderModelClass = ServiceOrderModel::class;
    protected $moduleTitle = '服务';
}
