<?php
// +----------------------------------------------------------------------
// | Copyright (c) 2017-2018 http://www.wuwuseo.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: wuwu <15093565100@163.com>
// +----------------------------------------------------------------------
namespace plugins\ali_express;

use cmf\lib\Plugin;

class AliExpressPlugin extends Plugin
{
    public $info = array(
        'name' => 'AliExpress',
        'title' => '阿里云快递查询',
        'description' => '阿里云快递查询物流踪迹',
        'status' => 1,
        'author' => 'zzzkai.',
        'datetime' => '2025-10-16',
        'version' => '1.0'
    );

    public $has_admin = 0;//插件是否有后台管理界面

    public function install()
    {
        return true;//安装成功返回true，失败false
    }

    public function uninstall()
    {
        return true;//卸载成功返回true，失败false
    }

    /**
     * 查询快递物流轨迹信息
     * @param string $num 快递单号
     * @param string $abbr 快递公司编码
     * @param string $customer_name 收件人/寄件人手机号后四位
     * @return array
     */
    public function expressQuery($num, $abbr, $customer_name = ''): array
    {
        $config = $this->getConfig();

        if (!empty($num)) {
            $express = new \plugins\ali_express\lib\ExpressController($config['app_code']);
            $res = $express->query($num, $abbr, $customer_name);
            if (!empty($res['status']) && $res['status'] == 'success') {
                $result = ['code' => 1, 'msg' => '查询成功！', 'data' => $res['data']];
            } else {
                $result = ['code' => 0, 'msg' => $res['message'], 'data' => ''];
            }
        } else {
            $result = ['code' => 0, 'msg' => '请填写快递单号', 'data' => ''];
        }
        return $result;
    }
}
