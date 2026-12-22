<?php

namespace app\admin\controller;

use app\admin\model\ExchangeCouponModel;
use app\admin\model\ExchangeCouponUserModel;
use app\admin\model\MemberModel;
use cmf\controller\AdminBaseController;

/**
 * 产品兑换券（后台）
 *
 * 券模板的兑换范围锁定为某一个商品/服务/活动，兑换后生成 0 元订单且不可取消/退款。
 * 支持手动发放给指定用户或全部用户，每人可一次发多张。
 */
class ExchangeCouponController extends AdminBaseController
{
    public function index()
    {
        $type = (int)$this->request->param('type', 0);

        $map = [];
        if ($type > 0) {
            $map[] = ['type', '=', $type];
        }

        $model = new ExchangeCouponModel();
        $list = $model->where($map)->order('id desc')->paginate(10);
        $list->appends($this->request->param());

        $this->assign('page', $list->render());
        $this->assign('list', $list);
        $this->assign('type', $type);
        return $this->fetch();
    }

    public function post()
    {
        $id = (int)$this->request->param('id', 0);
        $model = new ExchangeCouponModel();

        if ($this->request->isPost()) {
            $data = $this->request->param();

            $name = trim((string)($data['name'] ?? ''));
            $type = (int)($data['type'] ?? ExchangeCouponModel::TYPE_GOODS);
            $target_id = (int)($data['target_id'] ?? 0);
            if ($name === '') {
                $this->error('请填写兑换券名称');
            }
            if (!in_array($type, [ExchangeCouponModel::TYPE_GOODS, ExchangeCouponModel::TYPE_SERVICE, ExchangeCouponModel::TYPE_ACTIVITY], true)) {
                $this->error('兑换范围错误');
            }
            if ($target_id <= 0) {
                $this->error('请选择兑换对象');
            }

            $target = ExchangeCouponModel::findTarget($type, $target_id);
            if (empty($target)) {
                $this->error('兑换对象不存在');
            }

            $start_time = !empty($data['start_time']) ? (int)strtotime($data['start_time']) : 0;
            $end_time = !empty($data['end_time']) ? (int)strtotime($data['end_time'] . ' 23:59:59') : 0;
            if ($end_time <= 0) {
                $this->error('请选择兑换有效期');
            }
            if ($end_time <= $start_time) {
                $this->error('兑换结束时间必须晚于开始时间');
            }

            $meta = ExchangeCouponModel::targetMeta($type);
            //取原始字段值，避免图片字段访问器写入完整 URL
            $targetRaw = method_exists($target, 'getData') ? $target->getData() : (array)$target;
            $save = [
                'name'         => $name,
                'type'         => $type,
                'target_id'    => $target_id,
                'target_name'  => (string)($targetRaw[$meta['name_field']] ?? ''),
                'target_image' => (string)($targetRaw[$meta['image_field']] ?? ''),
                'start_time'   => $start_time,
                'end_time'     => $end_time,
                'status'       => (int)($data['status'] ?? 1) === 1 ? 1 : 0,
                'remark'       => trim((string)($data['remark'] ?? '')),
            ];

            if ($id > 0) {
                $res = $model->where('id', $id)->update($save);
            } else {
                $save['create_time'] = time();
                $res = $model->create($save);
            }

            if ($res) {
                $this->success('保存成功');
            }
            $this->error('保存失败');
        }

        $info = $id > 0 ? $model->where('id', $id)->find() : null;

        //三类兑换对象一次性下发，页面上按类型切换显示
        $this->assign('info', $info);
        $this->assign('goods_list', ExchangeCouponModel::targetOptions(ExchangeCouponModel::TYPE_GOODS, '', 500));
        $this->assign('service_list', ExchangeCouponModel::targetOptions(ExchangeCouponModel::TYPE_SERVICE, '', 500));
        $this->assign('activity_list', ExchangeCouponModel::targetOptions(ExchangeCouponModel::TYPE_ACTIVITY, '', 500));
        return $this->fetch();
    }

    public function delete()
    {
        $id = (int)$this->request->param('id', 0);
        if ($id <= 0) {
            $this->error('参数错误');
        }

        $model = new ExchangeCouponModel();
        $info = $model->where('id', $id)->find();
        if (empty($info)) {
            $this->error('兑换券不存在');
        }

        $model->where('id', $id)->update(['delete_time' => time()]);
        $this->success('删除成功');
    }

    /**
     * 手动发放：GET 显示发放页，POST 执行发放
     *
     * send_type=all 发放给全部用户；send_type=ids 发放给勾选的用户。
     * qty 为每人张数，一次可发多张。
     */
    public function send()
    {
        $model = new ExchangeCouponModel();

        if ($this->request->isPost()) {
            $param = $this->request->param();
            $coupon_id = (int)($param['coupon_id'] ?? 0);
            $send_type = (string)($param['send_type'] ?? 'ids');
            $qty = max(1, min(99, (int)($param['qty'] ?? 1)));

            $coupon = $model->where('id', $coupon_id)->find();
            if (empty($coupon)) {
                $this->error('兑换券不存在');
            }
            if ((int)$coupon['status'] !== 1) {
                $this->error('兑换券已停用，不能发放');
            }
            $couponData = $coupon->getData();

            if ($send_type === 'all') {
                $userIds = (new MemberModel())->column('id');
            } else {
                $userIds = isset($param['user_ids']) ? (array)$param['user_ids'] : [];
            }
            $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
            if (empty($userIds)) {
                $this->error('请选择发放用户');
            }

            $total = ExchangeCouponModel::grant($couponData, $userIds, $qty);
            if ($total <= 0) {
                $this->error('发放失败');
            }

            $this->success('发放成功，共发放 ' . $total . ' 张');
        }

        $keyword = trim((string)$this->request->param('keyword', ''));
        $memberMap = [];
        if ($keyword !== '') {
            $memberMap[] = ['id|nickname|phone', 'like', "%{$keyword}%"];
        }
        $member = (new MemberModel())->where($memberMap)->order('id desc')->limit(500)->select();
        $coupon = $model->where('status', 1)->order('id desc')->select();

        //从列表页点「发放」带入的券
        $coupon_id = (int)$this->request->param('coupon_id', 0);

        $this->assign('member', $member);
        $this->assign('coupon', $coupon);
        $this->assign('keyword', $keyword);
        $this->assign('coupon_id', $coupon_id);
        return $this->fetch();
    }

    /**
     * 发放记录（用户持有的兑换券）
     */
    public function userList()
    {
        $coupon_id = (int)$this->request->param('coupon_id', 0);
        $status = $this->request->param('status', '');
        $keyword = trim((string)$this->request->param('keyword', ''));

        $map = [];
        if ($coupon_id > 0) {
            $map[] = ['a.coupon_id', '=', $coupon_id];
        }
        if ($status !== '' && $status !== null) {
            $map[] = ['a.status', '=', (int)$status];
        }
        if ($keyword !== '') {
            $map[] = ['c.id|c.nickname|c.phone', 'like', "%{$keyword}%"];
        }

        $model = new ExchangeCouponUserModel();
        $list = $model->alias('a')
            ->field('a.*,c.nickname,c.phone,f.nickname as from_nickname')
            ->join('member c', 'a.user_id = c.id', 'LEFT')
            ->join('member f', 'a.from_user_id = f.id', 'LEFT')
            ->where($map)
            ->order('a.id desc')
            ->paginate(10);

        $this->assign('page', $list->render());
        $this->assign('list', $list);
        $this->assign('coupon_id', $coupon_id);
        $this->assign('status', $status);
        $this->assign('keyword', $keyword);
        return $this->fetch();
    }
}
