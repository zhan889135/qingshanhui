<?php

namespace app\admin\controller;

use app\admin\model\CouponModel;
use cmf\controller\AdminBaseController;

class AppInfoController extends AdminBaseController
{
    public function index()
    {
        if ($this->request->isPost()) {
            $data = $this->request->param();

            //当前 tab（form 提交时带上，避免多选字段未勾选时无法清空）
            $type = (int)($data['type'] ?? 1);
            unset($data['type']);

            //合并已存配置，避免各 tab 单独保存时相互覆盖
            $set_config = cmf_get_option('set_config');
            $set_config = is_array($set_config) ? $set_config : [];

            //新人优惠券：多选组合成逗号分隔的 ID 串，未勾选时需要先清空旧值
            if ($type === 6) {
                $ids = $data['newcomer_coupons'] ?? [];
                $ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
                $data['newcomer_coupons'] = implode(',', $ids);
                $set_config['newcomer_coupons'] = '';
            }

            $data = array_merge($set_config, $data);

            $res = cmf_set_option('set_config', $data);
            if ($res) {
                $this->success('保存成功');
            } else {
                $this->error('保存失败');
            }
        } else {
            $info = cmf_get_option('set_config');
            //赠送优惠券下拉
            $coupon_list = (new CouponModel())->where(['status' => 1, 'get_type' => 1])->order('id desc')->select();
            $this->assign('coupon_list', $coupon_list);

            $type = (int)$this->request->param('type', 1);
            //新人优惠券：可配置多张，仅列出启用中的领取型/新人型券
            if ($type === 6) {
                $newcomer_coupon_list = (new CouponModel())
                    ->where('status', 1)
                    ->where('get_type', 'in', [CouponModel::GET_TYPE_RECEIVE, CouponModel::GET_TYPE_NEWCOMER])
                    ->order('id desc')
                    ->select();
                $newcomer_config = CouponModel::newcomerConfig();
                $this->assign('newcomer_coupon_list', $newcomer_coupon_list);
                $this->assign('newcomer_selected', $newcomer_config['coupons']);
            }

            $this->assign('info', $info);
            $this->assign('type', $type);
            return $this->fetch();
        }
    }

    /**
     * 地址转换为坐标
     */
    public function search_address()
    {
        $param = $this->request->param();
        $url = "https://apis.map.qq.com/ws/geocoder/v1/?key=6UIBZ-ICHC4-ETRUH-K25IF-IE3OS-FYBQS&address=" . $param['address'];
        $result = file_get_contents($url);
        exit($result);
    }

    /**
     * 地址转换为坐标
     */
    public function reverse_address()
    {
        $param = $this->request->param();
        $url = "https://apis.map.qq.com/ws/geocoder/v1/? location=" . $param['lnglat'] . "&key=6UIBZ-ICHC4-ETRUH-K25IF-IE3OS-FYBQS&get_poi=1";
        $result = file_get_contents($url);
        exit($result);
    }
}
