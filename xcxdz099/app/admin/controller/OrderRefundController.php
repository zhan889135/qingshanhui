<?php

namespace app\admin\controller;

use app\admin\model\ExpressModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderRefundModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderModel;
use cmf\controller\AdminBaseController;
use plugins\php_excel\lib\ExcelPlugin;
use think\facade\Db;

class OrderRefundController extends AdminBaseController
{
    public function index()
    {
        [$map, $status_map, $status_list] = $this->buildFilter();

        $model = new OrderRefundModel();

        $list = $model
            ->where($map)
            ->where($status_map)
            ->order('id desc')
            ->paginate(10);

        // 详情 + 会员批量预加载，再让每行的 appendors 命中缓存
        OrderRefundModel::preloadRelations($list);
        $this->appendAccessorAttrs($list->items(), ['goods_list', 'user_info', 'status_desc']);

        $list->appends($this->request->param());

        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('status', $this->request->param('status'));
        $this->assign('status_list', $model->status_desc_list);
        $this->assign('params', $this->request->param());

        $this->assign('count', $this->buildStatusCounts($model, $map, $status_list));

        return $this->fetch();
    }

    public function excelExport()
    {
        [$map, $status_map] = $this->buildFilter();

        $model = new OrderRefundModel();
        $list = $model
            ->where($map)
            ->where($status_map)
            ->order('id desc')
            ->select();

        OrderRefundModel::preloadRelations($list);
        $this->appendAccessorAttrs($list, ['goods_list', 'user_info', 'status_desc']);

        $list = $list->each(function ($item) {
            $item['create_time'] = date('Y-m-d H:i', $item['create_time']);
            $item['refund_time'] = !empty($item['refund_time']) ? date('Y-m-d H:i', $item['refund_time']) : '';
            $item['refuse_time'] = !empty($item['refuse_time']) ? date('Y-m-d H:i', $item['refuse_time']) : '';
            $item['agree_refund_time'] = !empty($item['agree_refund_time']) ? date('Y-m-d H:i', $item['agree_refund_time']) : '';
            $item['refund_exp_time'] = !empty($item['refund_exp_time']) ? date('Y-m-d H:i', $item['refund_exp_time']) : '';

            $detail = '';
            foreach ($item['goods_list'] as $key => $val) {
                $detail .= "{$val['goods_name']} {$val['sku_value']} [* {$val['count']}]\n";
            }
            $item['detail'] = $detail;
            $item['type_desc'] = $item['type'] == 2 ? '退货退款' : '仅退款';
            $item['nickname'] = $item['user_info']['nickname'] ?? '';

            return $item;
        })->toArray();

        $headerRow = [
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 30],
            ['rowName' => '用户', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '商品', 'rowVal' => 'detail', 'width' => 60],
            ['rowName' => '退款金额', 'rowVal' => 'refund_amount', 'width' => 30],
            ['rowName' => '类型', 'rowVal' => 'type_desc', 'width' => 30],
            ['rowName' => '状态', 'rowVal' => 'status_desc', 'width' => 30],
            ['rowName' => '退款原因', 'rowVal' => 'refund_reason', 'width' => 30],
            ['rowName' => '退款描述', 'rowVal' => 'refund_desc', 'width' => 30],
            ['rowName' => '同意退款时间', 'rowVal' => 'refund_time', 'width' => 30],
            ['rowName' => '拒绝原因', 'rowVal' => 'refuse_reason', 'width' => 30],
            ['rowName' => '拒绝时间', 'rowVal' => 'refuse_time', 'width' => 30],
            ['rowName' => '同意退货时间', 'rowVal' => 'agree_refund_time', 'width' => 30],
            ['rowName' => '退货快递', 'rowVal' => 'refund_exp_name', 'width' => 30],
            ['rowName' => '退货快递单号', 'rowVal' => 'refund_exp_num', 'width' => 30],
            ['rowName' => '退货时间', 'rowVal' => 'refund_exp_time', 'width' => 30],
            ['rowName' => '支付时间', 'rowVal' => 'pay_time', 'width' => 30],
            ['rowName' => '创建时间', 'rowVal' => 'create_time', 'width' => 30],
        ];
        $Excel = new ExcelPlugin();
        $Excel->excelExport($list, $headerRow, ['fileName' => '退款列表']);
    }

    public function confirmCancel()
    {
        if (!$this->request->isPost()) {
            $this->error('非法操作');
        }
        try {
            // 整个售后动作必须串行：取售后行 + 订单行两个 SELECT ... FOR UPDATE，
            // 让两个管理员并发点同一笔时会排队，不会出现「读同一状态 → 各自 update」的丢失更新
            // 或重复打款。
            Db::startTrans();

            $id = (int)$this->request->param('id');
            $stat = (int)$this->request->param('status');   // 1=同意 / 2=拒绝（前端约定，与 refund.status 不同）

            $refundModel = new OrderRefundModel();
            $info = $refundModel->where(['id' => $id])->lock(true)->find();
            if (empty($info)) {
                throw new \Exception('订单信息错误');
            }
            $orderModel = new OrderModel();
            $order = $orderModel->where('order_num', $info['order_num'])->lock(true)->find();
            if (empty($order)) {
                throw new \Exception('订单信息错误1');
            }

            if ($stat === 1) {
                $this->approveRefund($info, $order);
            } elseif ($stat === 2) {
                $text = (string)$this->request->param('text', '');
                $this->refuseRefund($info, $text);
            } else {
                throw new \Exception('操作失败');
            }

            Db::commit();
        } catch (\Throwable $e) {
            // 用 \Throwable 而不是 \Exception：approveRefund / refuseRefund 过去曾因类型注解
            // 不匹配抛 TypeError，但 TypeError 不继承 \Exception，那时事务不会回滚。
            // 这里统一兜底。
            Db::rollback();
            $this->error($e->getMessage());
        }
        $this->success('操作成功');
    }

    /**
     * 商家同意：状态机驱动下一态 + 联带动 order.refund_status。
     *
     * 三种 (type, cur) 走不同分支：
     *   - type=1 status=1 approve → 2 (立刻打款，退该 detail 库存/销量)
     *   - type=2 status=1 approve → 6 (仅标记「同意退货，等买家寄回」)
     *   - type=2 status=8 approve → 2 (收到退货、立刻打款，退该 detail 库存/销量)
     *   - type=3 status=1 approve → 7 (仅标记「同意换货」)
     *   - type=3 status=8 approve → 12 (确认收到退回的商品，准备寄新货)
     *
     * 是否触发「立刻打款」由 OrderRefundModel::actionIssuesRefund() 给出，
     * 避免在此处再贴一份 (type, cur) 判断表与状态机脱钩。
     *
     * 参数类型故意不写 array：think-orm 中 find() 返回 Model 对象，
     * 此处只用 array-like 访问 `$model['xxx']`，对 Model 和 array 都有效。
     */
    private function approveRefund($info, $order): void
    {
        $type = (int)$info['type'];
        $curStat = (int)$info['status'];
        $refundModel = new OrderRefundModel();

        $newStat = $refundModel->nextStatus($type, $curStat, OrderRefundModel::ACTION_APPROVE);

        $fields = ['status' => $newStat];

        if ($refundModel->actionIssuesRefund($type, $curStat, OrderRefundModel::ACTION_APPROVE)) {
            // 立刻退款：仅退款(type=1)/退货退款-已发货(type=2)
            $fields['refund_time'] = time();
            (new OrderLogModel())->orderRefund($info['pay_order_num'], $info['refund_amount']);

            (new OrderDetailModel())->cancelSetStockAndSellCount($info['order_num'], $info['detail_id']);
        } else {
            // 仅同意 / 等买家寄回：type=2 cur=1、type=3 cur=1、type=3 cur=8
            // 目标态不同，时间戳字段也不一样，统一从状态机取语义判断
            if ($newStat === OrderRefundModel::STATUS_ADMIN_RECEIVED) {
                // type=3 cur=8 approve → 12 (商家确认收到买家寄回的货)
                $fields['receive_time'] = time();
            } else {
                // 同意退货 / 同意换货（等买家寄回）
                $fields['agree_refund_time'] = time();
            }
        }

        $refundModel->update($fields, ['id' => $info['id']]);

        // order.refund_status / order.status 联动（state-driven）：
        //   refund_status 从「仍在售后」分布里重算（不区分 type）。
        //   当重算结果等于 2（整单已退），同步把订单关单 status=10。
        $orderRefundStatus = $refundModel->refreshOrderRefundStatus($info['order_num']);
        $orderModel = new OrderModel();
        if ($orderRefundStatus === 2) {
            $orderModel->update([
                'refund_status' => 2,
                'status' => 10,
                'cancel_time' => time()
            ], ['order_num' => $info['order_num']]);
        } else {
            $orderModel->update([
                'refund_status' => $orderRefundStatus,
            ], ['order_num' => $info['order_num']]);
        }
    }

    /**
     * 商家拒绝：状态机驱动下一态 + 联动 order.refund_status。
     *
     *   - type=1 cur=1 refuse → 4  (拒绝仅退款申请)
     *   - type=2 cur=1 refuse → 4  (拒绝退货退款申请，未发货)
     *   - type=2 cur=8 refuse → 10 (拒绝退货退款，已收到货但拒绝退款)
     *   - type=3 cur=1 refuse → 4  (拒绝换货申请)
     *   - type=3 cur=8 refuse → 11 (拒绝换货，已收到货但拒绝换)
     */
    /**
     * 同 approveRefund：参数类型不写 array，find() 返回 Model。
     */
    private function refuseRefund($info, string $text): void
    {
        $refundModel = new OrderRefundModel();

        $newStat = $refundModel->nextStatus(
            (int)$info['type'], (int)$info['status'], OrderRefundModel::ACTION_REFUSE
        );

        $refundModel->update([
            'status' => $newStat,
            'refuse_time' => time(),
            'refuse_reason' => $text,
        ], ['id' => $info['id']]);

        // 状态机：拒绝不会触发关单（refund_status 仍可能 = 4 因为其他 detail 还在走）。
        // 委托给统一的 refreshOrderRefundStatus 决定具体值。
        $orderRefundStatus = $refundModel->refreshOrderRefundStatus($info['order_num']);
        (new OrderModel())->update([
            'refund_status' => $orderRefundStatus,
        ], ['order_num' => $info['order_num']]);
    }

    public function reason()
    {
        $id = $this->request->param('id');
        $model = new OrderRefundModel();
        $info = $model->where(['id' => $id])->find();
        $this->assign('info', $info);
        return $this->fetch();
    }

    public function send()
    {
        $model = new OrderRefundModel();
        $expressModel = new ExpressModel();
        $id = $this->request->param('id');
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            try {
                Db::startTrans();

                $exp_id = $this->request->param('exp_id');
                $exp_num = $this->request->param('exp_num');

                // 锁上这一行再读，防止两位商家/角色同时换货发货时都从 status=12 → 14 各写一次。
                $info = $model->where(['id' => $id])->lock(true)->find();
                if (empty($info)) {
                    throw new \Exception('订单信息错误');
                }

                $express_info = $expressModel->where(['id' => $exp_id])->find();
                $express = $express_info['name'] ?? '';
                $express_abbr = $express_info['abbr'] ?? '';

                // 状态机驱动：仅 type=3 status=12 才允许 shipNew。若别的 (type, status) 调到这
                // （比如把仅退款的售后行误传到这里）会抛 InvalidArgumentException 拒绝写入。
                $newStatus = OrderRefundModel::nextStatus(
                    (int)$info['type'], (int)$info['status'], OrderRefundModel::ACTION_SHIP_NEW
                );

                $model->update([
                    'exp_name' => $express,
                    'exp_num' => $exp_num,
                    'exp_abbr' => $express_abbr,
                    'status' => $newStatus,
                    'exp_time' => time(),
                ], ['id' => $id]);

                // 状态机走完 type=3 status=12 → 14 (换货完成) 后联动订单，
                // 复用统一的 refreshOrderRefundStatus()。
                $orderRefundStatus = OrderRefundModel::refreshOrderRefundStatus($info['order_num']);
                (new OrderModel())->update([
                    'refund_status' => $orderRefundStatus
                ], ['order_num' => $info['order_num']]);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('发货成功');
        } else {
            $orderModel = new OrderModel();
            $order = $orderModel->where(['order_num' => $info['order_num']])->find();
            $username = $order['username'] ?? '';
            $phone = $order['user_phone'] ?? '';
            $address = $order['user_address'] ?? '';

            $this->assign('address', $address);
            $this->assign('username', $username);
            $this->assign('phone', $phone);
            $this->assign('id', $id);

            //快递信息
            $express = $expressModel->where(['status' => 1])->order('id desc')->select();
            $this->assign('express', $express);

            return $this->fetch();
        }
    }

    /**
     * index() / excelExport() 共用的搜索条件：
     *   [where 主条件, status 子条件, status_list 状态桶定义]
     *
     * 注意 status_list[4] 修复后这里得到的桶是「已取消」（[20]），
     * 之前误把 [12] 当成「已取消」会导致同样这份筛选条件被改。
     */
    private function buildFilter(): array
    {
        $order_num = $this->request->param('order_num');
        $order_date = $this->request->param('order_date');
        $status = $this->request->param('status');

        $model = new OrderRefundModel();
        $status_list = $model->status_list;

        $map = [];
        if (!empty($order_date)) {
            $order_date_arr = explode(' - ', $order_date);
            $map[] = ['create_time', '>=', strtotime($order_date_arr[0])];
            $map[] = ['create_time', '<=', strtotime($order_date_arr[1])];
        }
        if (!empty($order_num)) {
            // 走 idx_order_num（如 schema 索引已落）
            $map[] = ['order_num', '=', $order_num];
        }

        $status_map = [];
        if (!empty($status_list[$status])) {
            $status_map[] = ['status', 'in', $status_list[$status]['status']];
        }

        return [$map, $status_map, $status_list];
    }

    /**
     * 用一条 GROUP BY(status) 拿全部 status 的桶数量，PHP 端把多对多桶
     * （比如「已通过」汇总 status in [2,6,7,8,12,14]）统计到前台模板需要的
     * $count[$key] = ['count' => int, 'name' => string] 形状。原先这里 N+1
     * （每个 tab 一次 COUNT）现在一次搞定。
     */
    private function buildStatusCounts(OrderRefundModel $model, array $map, array $status_list): array
    {
        $rows = $model->where($map)
            ->field('status, COUNT(*) AS cnt')
            ->group('status')
            ->select()
            ->toArray();

        $byStatus = [];
        foreach ($rows as $r) {
            $byStatus[(int)$r['status']] = (int)$r['cnt'];
        }

        $count = [];
        foreach ($status_list as $key => $val) {
            $cnt = 0;
            foreach ($val['status'] as $s) {
                $cnt += $byStatus[$s] ?? 0;
            }
            $count[$key] = ['count' => $cnt, 'name' => $val['name']];
        }
        return $count;
    }

    private function appendAccessorAttrs(iterable $rows, array $attrs): void
    {
        foreach ($rows as $row) {
            if (is_object($row) && method_exists($row, 'append')) {
                $row->append($attrs);
            }
        }
    }
}
