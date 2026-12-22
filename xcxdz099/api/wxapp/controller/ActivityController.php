<?php

namespace api\wxapp\controller;

use app\admin\model\ActivityModel;
use app\admin\model\ActivityOrderModel;

/**
 * 活动模块小程序 API
 */
class ActivityController extends ReserveBaseController
{
    protected $productModelClass = ActivityModel::class;
    protected $orderModelClass = ActivityOrderModel::class;
    protected $categoryType = 2;                    // 活动分类
    protected $orderLogType = 4;                    // OrderLogEnum::ACTIVITY_ORDER
    protected $orderUserType = 2;                   // 预约人订单类型 活动
    protected $productIdParam = 'parent_id';
    protected $goodsName = '活动';
    protected $listFields = 'id,cate_id,name,price,original_price,image,thumb,sell_count,show_sell_count,is_hot,start_time,end_time,address';
}
