<?php

namespace app\admin\controller;

use app\admin\model\CategoryModel;
use app\admin\model\CouponModel;
use app\admin\model\CouponUserModel;
use app\admin\model\GoodsModel;
use app\admin\model\MemberModel;
use app\admin\model\OtherCategoryModel;
use cmf\controller\AdminBaseController;

class CouponController extends AdminBaseController
{
    public function index()
    {
        $type = $this->request->param('type');

        $map = [];
        if (!empty($type)) $map[] = ['type', '=', $type];

        $model = new CouponModel();
        $list = $model->where($map)->order('id desc')->paginate(10);

        // 获取分页显示
        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function couponUserList()
    {
        $model = new CouponModel();
        $id = $this->request->param('id');

        $map = [];
        $map[] = ['a.id', '=', $id];

        $list = $model->alias('a')
            ->field('a.*,b.used,c.nickname,b.id,b.user_id')
            ->join('shop_coupon_user b', 'a.id = b.coupon_id')
            ->join('member c', 'c.id = b.user_id')
            ->where($map)
            ->order('a.id desc')
            ->paginate(10)->each(function ($item) {
                $status_arr = [0 => '未使用', 1 => '已使用', 2 => '已过期'];
                $item['is_status'] = $status_arr[$item['used']];
                return $item;
            });

        $list->appends($this->request->param());
        $page = $list->render();
        $this->assign("page", $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new CouponModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            //优惠类型 1金额券 2折扣券；两类互斥字段做归一化，避免脏数据
            $coupon_type = (int)($data['coupon_type'] ?? 1) === CouponModel::COUPON_TYPE_DISCOUNT
                ? CouponModel::COUPON_TYPE_DISCOUNT
                : CouponModel::COUPON_TYPE_AMOUNT;
            $data['coupon_type'] = $coupon_type;

            $distribution_amount = (isset($data['distribution_amount']) && $data['distribution_amount'] !== '')
                ? (float)$data['distribution_amount'] : 0;
            $discount = (isset($data['discount']) && $data['discount'] !== '') ? (float)$data['discount'] : 0;
            $distribution_discount = (isset($data['distribution_discount']) && $data['distribution_discount'] !== '')
                ? (float)$data['distribution_discount'] : 0;

            if ($coupon_type === CouponModel::COUPON_TYPE_DISCOUNT) {
                if ($discount <= 0 || $discount >= 10) {
                    $this->error('折扣券请填写 0~10 之间的折扣（如 7 表示 7 折）');
                }
                if ($distribution_discount < 0 || $distribution_discount >= 10) {
                    $this->error('分销员折扣请填写 0~10 之间的折扣，留空或 0 表示与普通用户相同');
                }
                $data['amount'] = 0;
                $data['distribution_amount'] = 0;
                $data['discount'] = $discount;
                $data['distribution_discount'] = $distribution_discount;
            } else {
                if ($distribution_amount < 0) {
                    $this->error('分销员优惠金额不能为负数');
                }
                $data['discount'] = 0;
                $data['distribution_discount'] = 0;
                $data['amount'] = (float)($data['amount'] ?? 0);
                $data['distribution_amount'] = $distribution_amount;
            }

            if (empty($info)) {
                $res = $model->create($data);

                $this->success("添加成功！", url("Coupon/index"));
            } else {
                $res = $model->update($data, ['id' => $id]);

                $this->success("保存成功！");
            }
        } else {
            $this->assign('info', $info);
            $this->assign('id', $id);
            $this->assign('goods_list', $this->getGoodsList());
            $this->assign('cate_list', $this->getCategoryList());
            //优惠券分类（通用分类表 type=3）
            $coupon_cate_list = (new OtherCategoryModel())
                ->where(['type' => OtherCategoryModel::TYPE_COUPON, 'status' => 1])
                ->order('list_order,id desc')
                ->select();
            $this->assign('coupon_cate_list', $coupon_cate_list);
            return $this->fetch();
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new CouponModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('优惠券不存在');

            $model->destroy($id);
            $this->success("删除成功!");
        } else {
            $this->error('非法操作');
        }
    }

    public function setCoupon()
    {
        $id = $this->request->param('id');
        $status = $this->request->param('status');
        $model = new CouponModel();

        $model->update(['status' => $status], ['id' => $id]);

        $this->success('设置成功');
    }

    public function send()
    {
        $model = new CouponModel();
        $couponUserModel = new CouponUserModel();
        if ($this->request->isPost()) {
            $param = $this->request->param();

            if (empty($param['user_ids'])) {
                $this->error('请选择发送用户');
            }

            $coupon_info = $model->where(['id' => $param['coupon_id']])->find();
            if (empty($coupon_info)) {
                $this->error('不存在');
            }

            $data = [];
            foreach ($param['user_ids'] as $k => $v) {
                $data[$k]['user_id'] = $v;
                $data[$k]['coupon_id'] = $coupon_info['id'];
                $data[$k]['name'] = $coupon_info['name'];
                $data[$k]['start_time'] = $coupon_info['start_time'];
                $data[$k]['end_time'] = $coupon_info['end_time'];
                $data[$k]['full_amount'] = $coupon_info['full_amount'];
                $data[$k]['amount'] = $coupon_info['amount'];
                $data[$k]['distribution_amount'] = $coupon_info['distribution_amount'] ?? 0;
                $data[$k]['coupon_type'] = $coupon_info['coupon_type'] ?? 1;
                $data[$k]['discount'] = $coupon_info['discount'] ?? 0;
                $data[$k]['distribution_discount'] = $coupon_info['distribution_discount'] ?? 0;
                $data[$k]['type'] = $coupon_info['type'];
                $data[$k]['goods_id'] = $coupon_info['goods_id'];
                $data[$k]['cate_id'] = $coupon_info['cate_id'];
                $data[$k]['is_send'] = 1;
            }

            $res = $couponUserModel->saveAll($data);
            if ($res) {
                $this->success('发放成功');
            } else {
                $this->error('发放失败');
            }
        } else {
            $keyword = $this->request->param('keyword');
            $map = [];
            if (!empty($keyword)) $map[] = ['id|nickname|phone', 'like', "%$keyword%"];
            $memberModel = new MemberModel();
            $member = $memberModel->where($map)->order('id desc')->select();
            $coupon = $model->order('id desc')->select();
            $this->assign('member', $member);
            $this->assign('coupon', $coupon);
            $this->assign('keyword', $keyword);
            return $this->fetch();
        }
    }

    public function getGoodsList()
    {
        $model = new GoodsModel();
        return $model->where(['status' => 1])->order('list_order,id desc')->select();
    }

    public function getCategoryList()
    {
        $model = new CategoryModel();
        return $model->where(['status' => 1, 'parent_id' => 0])->order('list_order,id desc')->select();
    }
}
