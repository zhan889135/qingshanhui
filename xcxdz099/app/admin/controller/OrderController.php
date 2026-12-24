<?php

namespace app\admin\controller;

use app\admin\enum\OrderLogEnum;
use app\admin\model\ExpressModel;
use app\admin\model\MemberModel;
use app\admin\model\OrderCommentModel;
use app\admin\model\OrderDetailModel;
use app\admin\model\OrderLogModel;
use app\admin\model\OrderModel;
use cmf\controller\AdminBaseController;
use plugins\php_excel\lib\ExcelPlugin;
use think\facade\Db;

class OrderController extends AdminBaseController
{
    public function index()
    {
        [$map, $status_map, $status_list] = $this->buildFilter();

        $model = new OrderModel();

        $list = $model->alias('a')
            ->field('a.*,b.nickname promote_name,b.phone promote_phone')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->where($status_map)
            ->order('id desc')
            ->paginate(10);

        // 先把详情 / 店铺 / 会员 / 退款一并发回缓存，再让 accessors 命中缓存，
        // 避免 paginate(10) 默认下对每行 4 次 round-trip 的 N+1。
        OrderModel::preloadRelations($list);
        $this->appendOrderAccessors($list->items(), ['is_pay_type', 'goods_list', 'status_desc', 'status_color', 'shop_info', 'user_info']);

        $list->appends($this->request->param());

        // 获取分页显示
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('status', $this->request->param('status'));
        $this->assign('params', $this->request->param());

        $this->assign('count', $this->buildStatusCounts($model, $map, $status_list));

        return $this->fetch();
    }

    /** 导出筛选范围内的全部订单，按下单时的商品名称分列统计数量。 */
    public function excelExport()
    {
        [$map, $status_map] = $this->buildFilter();

        $model = new OrderModel();
        $list = $model->alias('a')
            ->field('a.*')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->where($status_map)
            ->order('id desc')
            ->select();

        OrderModel::preloadRelations($list);
        $headerRow = [
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 26],
            ['rowName' => '用户', 'rowVal' => 'nickname', 'width' => 18],
            ['rowName' => '姓名', 'rowVal' => 'username', 'width' => 16],
            ['rowName' => '手机号', 'rowVal' => 'user_phone', 'width' => 17],
            ['rowName' => '地址', 'rowVal' => 'user_address', 'width' => 56, 'wrap' => true],
        ];

        // 商品名只作表头，内部用独立列键，避免商品与订单字段重名。
        $goodsColumns = [];
        $rows = [];
        foreach ($list as $order) {
            $row = $order->getData();
            $row['is_take_type'] = $order['take_type'] == 1 ? '快递发货' : '门店自提';
            $row['nickname'] = $order['user_info']['nickname'] ?? '';
            $row['status_desc'] = $order['status_desc'];
            $row['amount'] = (float)$order['amount'];

            foreach ($order['goods_list'] as $detail) {
                $name = trim($detail['goods_name']);
                if (!isset($goodsColumns[$name])) {
                    $goodsColumns[$name] = 'goods_qty_' . count($goodsColumns);
                    $headerRow[] = [
                        'rowName' => $name,
                        'rowVal' => $goodsColumns[$name],
                        // 长商品名在表头换行，减少横向滚动。
                        'width' => max(13, min(26, mb_strwidth($name, 'UTF-8') + 5)),
                        'default' => '-',
                        'sum' => true,
                    ];
                }
                // 同一订单内的同名商品（包括不同规格）累加到同一列。
                $key = $goodsColumns[$name];
                $row[$key] = ($row[$key] ?? 0) + (int)$detail['count'];
            }
            $rows[] = $row;
        }

        $headerRow = array_merge($headerRow, [
            ['rowName' => '订单金额', 'rowVal' => 'amount', 'width' => 17, 'sum' => true, 'format' => '#,##0.00'],
            ['rowName' => '类型', 'rowVal' => 'is_take_type', 'width' => 14],
            ['rowName' => '状态', 'rowVal' => 'status_desc', 'width' => 19],
        ]);
        $Excel = new ExcelPlugin();
        $Excel->excelExport($rows, $headerRow, [
            'fileName' => '订单列表',
            'goodsCount' => count($goodsColumns),
        ]);
    }

    public function details()
    {
        $model = new OrderModel();
        $id = $this->request->param('id');
        $order_num = $this->request->param('order_num');

        $map = [];
        if (!empty($order_num)) {
            $map[] = ['order_num', '=', $order_num];
        } else {
            $map[] = ['id', '=', $id];
        }

        $info = $model->withTrashed()->where($map)->find();

        if ($info) {
            OrderModel::preloadRelations([$info]);
            $info->append(['is_pay_type', 'goods_list', 'status_desc', 'shop_info', 'user_info']);
        }

        $this->assign('info', $info);
        $this->assign('goods_list', $info['goods_list'] ?? []);

        return $this->fetch();
    }

    public function send()
    {
        $id = $this->request->param('id');
        $model = new OrderModel();
        $expressModel = new ExpressModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            try {
                // 开启事务
                Db::startTrans();

                $exp_id = $this->request->param('exp_id');
                $exp_num = $this->request->param('exp_num');
                $logistics_type = (int)$this->request->param('logistics_type', 1);

                if (empty($info)) throw new \Exception('订单信息错误');

                $express_info = $expressModel->where(['id' => $exp_id])->find();
                $express = $express_info['name'] ?? '';
                $abbr = $express_info['abbr'] ?? '';

                if ($logistics_type == 2) {
                    $abbr = '';
                    $express = '自配送';
                    $exp_num = '';
                }

                $param = $info['param'];
                $phone = $info['user_phone'];
                $param['express'] = ['name' => $express, 'num' => $exp_num, 'abbr' => $abbr];
                $param_str = $param;
                $model->update(['param' => $param_str, 'express' => $express, 'express_num' => $exp_num, 'status' => 4, 'wx_shipping' => 1, 'take_time' => time()], ['id' => $id]);

                if ($info['pay_type'] == OrderLogEnum::WECHAT_PAY) {
                    $WeChat = new \plugins\weipay\lib\WeChatPlugin();
                    $isTrade = $WeChat->isTradeUploadShipping();
                    if ($isTrade['code'] == 1 && !empty($isTrade['data']) && $isTrade['data'] == true) {
                        $openid = (new MemberModel())->where(['id' => $info['user_id']])->value('openid', '');
                        $uploadShipping = $WeChat->uploadShippingInfo($info['trade_no'], $openid, '订单发货', $logistics_type, $abbr, $exp_num, $phone);
                        if ($uploadShipping['code'] != 1) {
                            //Log::write('uploadShippingInfo-' . $uploadShipping['msg'], $info['pay_order_num']);
                            throw new \Exception($uploadShipping['msg']);
                        }
                    }
                }

                Db::commit();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('发货成功');
        } else {
            $username = $info['username'] ?? '';
            $phone = $info['user_phone'] ?? '';
            $address = $info['user_address'] ?? '';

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

    public function refund()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');
            $refund = $this->request->param('refund');

            $model = new OrderModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) {
                $this->error('订单不存在');
            }
            if (!in_array($info['status'], [2, 4, 6, 8])) {
                $this->error('订单状态错误');
            }
            //兑换券兑换的订单不支持退款
            if ((int)($info['exchange_coupon_id'] ?? 0) > 0) {
                $this->error('兑换券兑换的订单不支持退款');
            }
            if (empty($refund)) {
                $this->error('请填写退款金额');
            }
            if (!is_numeric($refund)) {
                $this->error('退款金额请填写数字');
            }
            if ($refund > $info['amount']) {
                $this->error('退款金额不能大于订单金额');
            }
            if ($refund < 0) {
                $this->error('退款金额无效');
            }

            try {
                // 开启事务
                Db::startTrans();

                if ($refund > 0) {
                    $pay_order_num = $info['pay_order_num'];

                    $orderLogModel = new OrderLogModel();
                    $orderLogModel->orderRefund($pay_order_num, $refund);
                }

                //退款成功
                $model->update(['refund_status' => 2], ['id' => $id]);
                $model->orderCancel($info['order_num']);

                Db::commit();
            } catch (\Exception $e) {
                // 如果发生错误，则回滚事务
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success("成功！");
        } else {
            $this->error('非法操作');
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new OrderModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }

    public function setRemark()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');
            $remark = $this->request->param('remark');

            $model = new OrderModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('订单信息错误');

            $res = $model->update(['admin_remark' => $remark], ['id' => $id]);
            if ($res) {
                $this->success("操作成功！");
            } else {
                $this->error('操作失败');
            }
        } else {
            $this->error('非法请求');
        }
    }

    public function comment()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        if (!empty($keyword)) $map[] = ['b.nickname|a.order_num|a.content', 'like', "%$keyword%"];

        $model = new OrderCommentModel();
        $list = $model->alias('a')
            ->field('a.*,b.nickname')
            ->join('member b', 'a.user_id = b.id')
            ->where($map)
            ->order('a.id desc')
            ->paginate(10);

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function setComment()
    {
        $id = $this->request->param('id');
        $status = $this->request->param('status');

        $model = new OrderCommentModel();
        $res = $model->update(['is_show' => $status], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    /**
     * Build the shared search filter (where + status where) used by index() and excelExport().
     * Returns [map, status_map, status_list]. status_list is included so callers don't hit
     * the model property again.
     */
    private function buildFilter(): array
    {
        $order_num = $this->request->param('order_num');
        $goods_id = $this->request->param('goods_id');
        $goods_name = $this->request->param('goods_name');
        $delivery_name = $this->request->param('delivery_name');
        $delivery_mobile = $this->request->param('delivery_mobile');
        $order_date = $this->request->param('order_date');
        $status = $this->request->param('status');
        $promote_name = $this->request->param('promote_name');

        $model = new OrderModel();
        $status_list = $model->status_list;

        $map = [];
        if (!empty($goods_id) || !empty($goods_name)) {
            $detailModel = new OrderDetailModel();
            $order_num_arr = [];
            if (!empty($goods_id)) {
                $order_num_arr = array_merge($order_num_arr, $detailModel->where('goods_id', '=', $goods_id)->column('order_num'));
            }
            if (!empty($goods_name)) {
                $order_num_arr = array_merge($order_num_arr, $detailModel->where('goods_name', 'like', "%$goods_name%")->column('order_num'));
            }
            $map[] = ['a.order_num', 'in', array_unique($order_num_arr)];
        }
        if (!empty($order_date)) {
            $order_date_arr = explode(' - ', $order_date);
            $map[] = ['a.create_time', '>=', strtotime($order_date_arr[0])];
            $map[] = ['a.create_time', '<=', strtotime($order_date_arr[1])];
        }
        if (!empty($delivery_name)) $map[] = ['a.username', 'like', "%$delivery_name%"];
        if (!empty($delivery_mobile)) $map[] = ['a.user_phone', 'like', "%$delivery_mobile%"];
        if (!empty($order_num)) $map[] = ['a.order_num', '=', $order_num];
        if (!empty($promote_name)) $map[] = ['b.nickname|b.phone', 'like', "%$promote_name%"];

        $status_map = [];
        if (!empty($status_list[$status])) {
            if ($status_list[$status]['status'] == 12) {
                $status_map[] = ['a.refund_status', 'in', [1, 2, 4]];
            } else {
                $status_map[] = ['a.status', '=', $status_list[$status]['status']];
            }
        }

        return [$map, $status_map, $status_list];
    }

    /**
     * 对一组订单 Model 顺序调用 append([...])，让各自的 getter accessor 命中
     * OrderModel::preloadRelations 已填充的缓存。该调用替换原本写在 Query 上的 ->append()，
     * 避免 paginate / select 在还未预加载的情况下对每行都触发一次 N+1 查询。
     */
    private function appendOrderAccessors(iterable $rows, array $attrs): void
    {
        foreach ($rows as $row) {
            if (is_object($row) && method_exists($row, 'append')) {
                $row->append($attrs);
            }
        }
    }

    /**
     * Aggregate per-status counts with a single GROUP BY query instead of N count()s.
     * Returns the same shape index() previously assigned to the template: $count[$key] = ['count' => int, 'name' => string].
     */
    private function buildStatusCounts(OrderModel $model, array $map, array $status_list): array
    {
        $refund_inflight = [1, 2, 4];
        $refund_other = [0, 4];

        $rows = $model->alias('a')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->field('status, refund_status, COUNT(*) AS cnt')
            ->group('status, refund_status')
            ->select()
            ->toArray();

        $count = [];
        foreach ($status_list as $key => $val) {
            $cnt = 0;
            foreach ($rows as $r) {
                if ($val['status'] == 12) {
                    if (in_array((int)$r['refund_status'], $refund_inflight, true)) {
                        $cnt += (int)$r['cnt'];
                    }
                } else {
                    if ((int)$r['status'] === (int)$val['status']
                        && in_array((int)$r['refund_status'], $refund_other, true)) {
                        $cnt += (int)$r['cnt'];
                    }
                }
            }
            $count[$key] = ['count' => $cnt, 'name' => $val['name']];
        }
        return $count;
    }
}
