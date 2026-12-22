<?php
declare (strict_types=1);

namespace app\admin\model;

use think\Model;

/**
 * @mixin \think\Model
 */
class OrderDetailModel extends BaseModel
{
    protected $name = 'shop_order_detail';
    protected $singleImageFields = ['image'];

    /**
     * 预加载缓存：detail_id => 最新一条退款记录
     * 给 OrderModel::preloadRelations 调用，避免每行明细触发两条退款查询。
     */
    protected static $preloadedRefunds = [];

    //销售更新商品销量 库存
    public function orderSetStockAndSellCount($order_num)
    {
        $goodsModel = new GoodsModel();
        $skuModel = new GoodsSkuModel();

        $map = [];
        if (is_array($order_num)) {
            $map[] = ['order_num', 'in', $order_num];
        } else {
            $map[] = ['order_num', '=', $order_num];
        }
        $order_detail = $this->where($map)->select()->toArray();
        foreach ($order_detail as $key => $item) {
            $count = (int)$item['count'];
            if (!empty($item['sku_id'])) {
                $skuModel->where(['id' => $item['sku_id']])->inc('sell_count', $count)->inc('stock', -$count)->update();
            }
            $goodsModel->where(['id' => $item['goods_id']])->inc('sell_count', $count)->inc('stock', -$count)->update();
        }
    }

    //取消更新商品销量 库存
    public function cancelSetStockAndSellCount($order_num, $detail_id = 0)
    {
        //销售额减 库存加
        $goodsModel = new GoodsModel();
        $skuModel = new GoodsSkuModel();

        if (!empty($detail_id)) {
            $order_detail = $this->where(['order_num' => $order_num, 'id' => $detail_id])->select()->toArray();
        } else {
            $order_detail = $this->where(['order_num' => $order_num])->select()->toArray();
        }
        foreach ($order_detail as $key => $item) {
            $count = (int)$item['count'];
            if (!empty($item['sku_id'])) {
                $skuModel->where(['id' => $item['sku_id']])->dec('sell_count', $count)->inc('stock', $count)->update();
            }
            $goodsModel->where(['id' => $item['goods_id']])->dec('sell_count', $count)->inc('stock', $count)->update();
        }
    }

    public function getRefundStatusAttr($value, $data)
    {
        $cached = static::$preloadedRefunds[$data['id']] ?? null;
        if ($cached) {
            return $cached['status'];
        }
        return OrderRefundModel::where(['detail_id' => $data['id']])->order('id desc')->value('status', 0);
    }

    public function getRefundStatusDescAttr($value, $data)
    {
        $cached = static::$preloadedRefunds[$data['id']] ?? null;
        if ($cached) {
            return $cached['status_desc'] ?? '';
        }
        $refund = OrderRefundModel::where(['detail_id' => $data['id']])->order('id desc')->append(['status_desc'])->find();
        return $refund['status_desc'] ?? '';
    }

    /**
     * 按订单号集合批量预加载每条明细的最新退款记录，让 getRefundStatusAttr /
     * getRefundStatusDescAttr 直接命中本类缓存，避免后台订单列表里 5 件商品 × 2 条
     * 退款查询 = 10 次 round-trip。
     */
    public static function preloadRefundsForOrderNums(array $orderNums): void
    {
        static::clearPreloadedRefunds();
        if (empty($orderNums)) return;

        $detailIds = static::whereIn('order_num', $orderNums)->column('id');
        if (empty($detailIds)) return;

        // 单次 WHERE IN 取全部退款，按 (detail_id, id desc) 让最新的在前，
        // 每组只保留首条；->append(['status_desc']) 走的是 OrderRefundModel 自带的
        // getStatusDescAttr（无 DB round-trip），结果直接落到行里，避免代码里再贴一份
        // 状态码 -> 描述 的硬编码 map 跟模型脱钩。
        $rows = OrderRefundModel::whereIn('detail_id', $detailIds)
            ->order('detail_id, id DESC')
            ->append(['status_desc'])
            ->select()
            ->toArray();

        foreach ($rows as $r) {
            $did = (int)$r['detail_id'];
            if (!isset(static::$preloadedRefunds[$did])) {
                static::$preloadedRefunds[$did] = $r;
            }
        }
    }

    public static function clearPreloadedRefunds(): void
    {
        static::$preloadedRefunds = [];
    }
}
