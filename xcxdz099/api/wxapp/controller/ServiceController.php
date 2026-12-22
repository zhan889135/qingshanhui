<?php

namespace api\wxapp\controller;

use app\admin\model\ServiceModel;
use app\admin\model\ServiceOrderModel;

/**
 * 服务模块小程序 API
 *
 * 具体逻辑在 ReserveBaseController（继承），这里仅覆盖方法声明以提供正确的
 * Swagger 文档路径（/wxapp/service/*）。
 */
class ServiceController extends ReserveBaseController
{
    protected $productModelClass = ServiceModel::class;
    protected $orderModelClass = ServiceOrderModel::class;
    protected $categoryType = 1;                    // 服务分类
    protected $orderLogType = 5;                    // OrderLogEnum::SERVICE_ORDER
    protected $orderUserType = 1;                   // 预约人订单类型 服务
    protected $productIdParam = 'parent_id';
    protected $goodsName = '服务';

    /**
     * @OA\Get(
     *     tags={"服务"},
     *     summary="获取服务分类",
     *     path="/wxapp/service/get_category",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_category()
    {
        parent::get_category();
    }

    /**
     * @OA\Get(
     *     tags={"服务"},
     *     summary="获取服务列表",
     *     path="/wxapp/service/get_list",
     *     @OA\Parameter(name="page", in="query", description="page", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="keyword", in="query", description="关键词", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="cate_id", in="query", description="分类id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_hot", in="query", description="1热门", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort", in="query", description="排序 空综合 sales销量 new新品 price价格", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order", in="query", description="排序方向 desc降序 asc升序", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_list()
    {
        parent::get_list();
    }

    /**
     * @OA\Get(
     *     tags={"服务"},
     *     summary="获取服务详情",
     *     path="/wxapp/service/get_info",
     *     @OA\Parameter(name="id", in="query", description="id", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_info()
    {
        parent::get_info();
    }

    /**
     * @OA\Post(
     *     tags={"服务"},
     *     summary="服务下单金额计算",
     *     path="/wxapp/service/get_order_page",
     *     @OA\Parameter(name="parent_id", in="query", description="服务id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="coupon_id", in="query", description="通用优惠券id（可选）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point", in="query", description="1积分抵扣", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order_user", in="query", description="预约人数组[{username,sex,phone}]", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point_pay", in="query", description="1积分支付", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_order_page()
    {
        parent::get_order_page();
    }

    /**
     * @OA\Post(
     *     tags={"服务"},
     *     summary="创建服务订单",
     *     path="/wxapp/service/create_order",
     *     @OA\Parameter(name="parent_id", in="query", description="服务id", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="coupon_id", in="query", description="通用优惠券id（可选）", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point", in="query", description="1积分抵扣", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order_user", in="query", description="预约人数组[{username,sex,phone}]", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_point_pay", in="query", description="1积分支付", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function create_order()
    {
        parent::create_order();
    }

    /**
     * @OA\Get(
     *     tags={"服务"},
     *     summary="我的服务订单",
     *     path="/wxapp/service/my_order_list",
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", description="订单状态 1待支付 2待核销 4已核销 6已完成 10已取消", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="type", in="query", description="1我的订单 2核销记录", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_order_list()
    {
        parent::my_order_list();
    }

    /**
     * @OA\Get(
     *     tags={"服务"},
     *     summary="服务订单详情",
     *     path="/wxapp/service/order_info",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_info()
    {
        parent::order_info();
    }

    /**
     * @OA\Post(
     *     tags={"服务"},
     *     summary="取消服务订单",
     *     path="/wxapp/service/cancel_order",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function cancel_order()
    {
        parent::cancel_order();
    }

    /**
     * @OA\Post(
     *     tags={"服务"},
     *     summary="核销服务订单（需 is_verify 权限）",
     *     path="/wxapp/service/verify_order",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function verify_order()
    {
        parent::verify_order();
    }

    /**
     * @OA\Post(
     *     tags={"服务"},
     *     summary="评价服务订单",
     *     path="/wxapp/service/order_comment",
     *     @OA\Parameter(name="order_num", in="query", description="订单号", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="comment", in="query", description="评价内容", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="comment_point", in="query", description="评分", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="comment_thumb", in="query", description="评价图片(数组)", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function order_comment()
    {
        parent::order_comment();
    }
}
