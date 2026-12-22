<?php

namespace app\admin\controller;

use app\admin\model\MemberModel;
use app\admin\model\OrderLogModel;
use cmf\controller\AdminBaseController;
use plugins\php_excel\lib\ExcelPlugin;
use think\facade\Db;

/**
 * 预约订单（活动/服务）后台管理抽象基类
 *
 * 子类只需指定 $orderModelClass 与 $moduleTitle，模板按子类控制器名自动解析
 * （如 /admin/activity_order/index.html）。状态 tab + 计数、核销、退款、
 * Excel 导出等逻辑完全共用。
 */
abstract class ReserveOrderBaseController extends AdminBaseController
{
    /** @var string 订单模型类名（子类指定） */
    protected $orderModelClass;

    /** @var string 模块名称（用于导出文件名等） */
    protected $moduleTitle = '订单';

    public function index()
    {
        [$map, $status_map, $status_list] = $this->buildFilter();

        $model = new $this->orderModelClass();
        $list = $model->alias('a')
            ->field('a.*,b.nickname promote_name,b.phone promote_phone')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->where($status_map)
            ->order('a.id desc')->paginate(10);

        // 批量取会员信息，让 getUserInfoAttr 命中缓存，避免 N+1
        $model::preloadUsers($list->items());
        foreach ($list->items() as $item) {
            $item->append(['status_desc', 'status_color', 'user_info']);
        }

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        $this->assign('status', $this->request->param('status'));
        $this->assign('parent_id', $this->request->param('parent_id'));
        $this->assign('params', $this->request->param());
        $this->assign('count', $this->buildStatusCounts($model, $map, $status_list));

        return $this->fetch();
    }

    public function excelExport()
    {
        [$map, $status_map] = $this->buildFilter();

        $model = new $this->orderModelClass();
        $list = $model->alias('a')
            ->field('a.*,b.nickname promote_name,b.phone promote_phone')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->where($status_map)
            ->append(['status_desc', 'user_info', 'order_user'])
            ->order('a.id desc')
            ->select()->each(function ($item) {
                $item['create_time'] = date('Y-m-d H:i', $item['create_time']);
                $item['pay_time'] = !empty($item['pay_time']) ? date('Y-m-d H:i', $item['pay_time']) : '';
                $item['verify_time'] = !empty($item['verify_time']) ? date('Y-m-d H:i', $item['verify_time']) : '';
                $item['nickname'] = $item['user_info']['nickname'] ?? '';
                $item['phone'] = $item['user_info']['phone'] ?? '';

                $order_user = '';
                foreach ($item['order_user'] as $key => $val) {
                    $order_user .= "{$val['username']}({$val['sex']}) {$val['phone']}\n";
                }
                $item['order_user_str'] = $order_user;

                return $item;
            })->toArray();

        $headerRow = [
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 30],
            ['rowName' => '用户', 'rowVal' => 'nickname', 'width' => 30],
            ['rowName' => '手机号', 'rowVal' => 'phone', 'width' => 30],
            ['rowName' => '业务员', 'rowVal' => 'promote_name', 'width' => 30],
            ['rowName' => '业务员手机号', 'rowVal' => 'promote_phone', 'width' => 30],
            ['rowName' => $this->moduleTitle, 'rowVal' => 'name', 'width' => 40],
            ['rowName' => '预约人员', 'rowVal' => 'order_user_str', 'width' => 40],
            ['rowName' => '金额', 'rowVal' => 'amount', 'width' => 30],
            ['rowName' => '状态', 'rowVal' => 'status_desc', 'width' => 30],
            ['rowName' => '支付时间', 'rowVal' => 'pay_time', 'width' => 30],
            ['rowName' => '核销时间', 'rowVal' => 'verify_time', 'width' => 30],
            ['rowName' => '创建时间', 'rowVal' => 'create_time', 'width' => 30],
        ];
        $Excel = new ExcelPlugin();
        $Excel->excelExport($list, $headerRow, ['fileName' => $this->moduleTitle . '订单列表']);
    }

    public function details()
    {
        $model = new $this->orderModelClass();
        $id = $this->request->param('id');
        $order_num = $this->request->param('order_num');

        $map = [];
        if (!empty($order_num)) {
            $map[] = ['order_num', '=', $order_num];
        } else {
            $map[] = ['id', '=', $id];
        }

        $info = $model->where($map)->find();

        if ($info) {
            $model::preloadUsers([$info]);
            $info->append(['status_desc', 'status_color', 'user_info', 'pay_type_desc', 'order_user']);
        }

        $this->assign('info', $info);
        return $this->fetch();
    }

    public function verify()
    {
        if (!$this->request->isPost()) {
            $this->error('非法操作');
        }
        $id = $this->request->param('id');
        $model = new $this->orderModelClass();
        $res = $model->verifyOrder($id, 0);
        if ($res) {
            $this->success('核销成功');
        } else {
            $this->error('核销失败，仅待核销订单可核销');
        }
    }

    public function refund()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');
            $refund = $this->request->param('refund');

            $model = new $this->orderModelClass();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) {
                $this->error('订单不存在');
            }
            if (!in_array($info['status'], [2, 4])) {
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
                Db::startTrans();

                if ($refund > 0) {
                    $pay_order_num = $info['pay_order_num'];
                    $orderLogModel = new OrderLogModel();
                    $orderLogModel->orderRefund($pay_order_num, $refund);
                }

                $model->cancelOrder($info['order_num']);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success("退款成功！");
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * 订单评价列表（评价字段直接存在订单行上，无独立评价表）
     */
    public function comment()
    {
        $keyword = $this->request->param('keyword');

        $map = [];
        $map[] = ['comment', '<>', ''];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];

        $model = new $this->orderModelClass();
        $list = $model->where($map)->order('id desc')->paginate(10);

        $model::preloadUsers($list->items());
        foreach ($list->items() as $item) {
            $item->append(['status_desc', 'user_info']);
        }

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign('page', $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new $this->orderModelClass();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * 后台列表搜索 + 状态过滤，返回 [map, status_map, status_list]
     */
    private function buildFilter(): array
    {
        $order_num = $this->request->param('order_num');
        $keyword = $this->request->param('keyword');
        $status = $this->request->param('status');
        $promote_name = $this->request->param('promote_name');
        $parent_id = $this->request->param('parent_id');

        $model = new $this->orderModelClass();
        $status_list = $model->status_list;

        $map = [];
        if (!empty($order_num)) $map[] = ['order_num', '=', $order_num];
        if (!empty($parent_id)) $map[] = ['parent_id', '=', $parent_id];
        if (!empty($keyword)) $map[] = ['name', 'like', "%$keyword%"];
        if (!empty($promote_name)) $map[] = ['b.nickname|b.phone', 'like', "%$promote_name%"];

        $status_map = [];
        if (!empty($status_list[$status])) {
            $status_map[] = ['status', '=', $status_list[$status]['status']];
        }

        return [$map, $status_map, $status_list];
    }

    /**
     * 单个 GROUP BY status 统计各状态订单数
     */
    private function buildStatusCounts($model, array $map, array $status_list): array
    {
        $rows = $model->alias('a')
            ->leftJoin('member b', 'a.promote_id = b.id')
            ->where($map)
            ->field('status, COUNT(*) AS cnt')
            ->group('status')
            ->select()->toArray();

        $count = [];
        foreach ($status_list as $key => $val) {
            $cnt = 0;
            foreach ($rows as $r) {
                if ((int)$r['status'] === (int)$val['status']) {
                    $cnt += (int)$r['cnt'];
                }
            }
            $count[$key] = ['count' => $cnt, 'name' => $val['name']];
        }
        return $count;
    }
}
