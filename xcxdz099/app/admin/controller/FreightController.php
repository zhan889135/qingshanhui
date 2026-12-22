<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-2019 http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 老猫 <thinkcmf@126.com>
// +----------------------------------------------------------------------
namespace app\admin\controller;

use app\admin\model\AreaModel;
use app\admin\model\FreightModel;
use app\admin\model\FreightDataModel;
use cmf\controller\AdminBaseController;
use think\facade\Cache;

class FreightController extends AdminBaseController
{
    public function index()
    {
        $search = $this->request->param();

        $model = new FreightModel();
        $list = $model->getInfo(self::getMap($search));
        
        $list->appends($this->request->param());
        $page = $list->render();

        // 解析ext字段
        foreach ($list as &$item) {
            if (!empty($item['ext'])) {
                $item['ext_data'] = unserialize($item['ext']);
            } else {
                $item['ext_data'] = [];
            }
        }

        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('search', $search);

        return $this->fetch();
    }

    //组织搜索数组
    public static function getMap($search): array
    {
        $map = [];
        $map[] = ['a.delete_time', '=', 0];
        if (!empty($search['keyword'])) $map[] = ['a.name', 'like', "%" . trim($search['keyword']) . "%"];

        return $map;
    }

    public function post()
    {
        $id = $this->request->param('id');
        $model = new FreightModel();

        if ($this->request->isPost()) {
            $param = $this->request->param();

            // 处理运费数据
            $cityData = [];
            $noCityData = [];

            // 处理指定地区运费
            if (!empty($param['city_names'])) {
                foreach ($param['city_names'] as $key => $cityName) {
                    if (empty($cityName)) continue;
                    $cityData[] = [
                        'city' => $cityName,
                        'code' => $param['city_codes'][$key] ?? '',
                        'first_number' => $param['city_first_number'][$key] ?? 1,
                        'first_price' => $param['city_first_price'][$key] ?? 0,
                        'continue_number' => $param['city_continue_number'][$key] ?? 1,
                        'continue_price' => $param['city_continue_price'][$key] ?? 0,
                    ];
                }
            }

            // 处理不可配送区域（只保留一行）
            if (!empty($param['no_city_names'])) {
                foreach ($param['no_city_names'] as $key => $cityName) {
                    if (empty($cityName)) continue;
                    $noCityData[] = [
                        'city' => $cityName,
                        'code' => $param['no_city_codes'][$key] ?? '',
                    ];
                }
            }

            // 序列化完整数据到ext字段
            $extData = [
                'name' => $param['name'],
                'transport' => $param['transport'],
                'is_free' => $param['is_free'],
                'first_number' => $param['first_number'] ?? 1,
                'first_price' => $param['first_price'] ?? 0,
                'continue_number' => $param['continue_number'] ?? 1,
                'continue_price' => $param['continue_price'] ?? 0,
                'cityData' => $cityData,
                'noCityData' => $noCityData,
            ];

            $param['ext'] = serialize($extData);

            if (empty($id)) {
                $param['create_time'] = time();
                $param['status'] = 1;
                $freight_id = $model->strict(false)->insertGetId($param);
                $msg = '添加成功';
            } else {
                $param['update_time'] = time();
                $model->where(['id' => $id])->strict(false)->save($param);
                $freight_id = $id;
                $msg = '更新成功';
            }

            // 保存运费详情到freight_data表
            $FreightDataModel = new FreightDataModel();
            $FreightDataModel->where('freight_id', '=', $freight_id)->delete();

            // 保存指定地区运费
            foreach ($cityData as $v) {
                $FreightDataModel->strict(false)->insert([
                    'type' => 1,
                    'freight_id' => $freight_id,
                    'citys' => $v['city'],
                    'code' => $v['code'],
                    'first_number' => $v['first_number'],
                    'first_price' => $v['first_price'],
                    'continue_number' => $v['continue_number'],
                    'continue_price' => $v['continue_price'],
                    'create_time' => time(),
                ]);
            }

            // 保存不可配送区域
            foreach ($noCityData as $v) {
                $FreightDataModel->strict(false)->insert([
                    'type' => 2,
                    'freight_id' => $freight_id,
                    'citys' => $v['city'],
                    'code' => $v['code'],
                    'create_time' => time(),
                ]);
            }

            if (empty($id)) {
                $this->success($msg, url('index'));
            } else {
                $this->success($msg);
            }
        } else {
            $data = [];
            if (!empty($id)) {
                $data = $model->where(['id' => $id])->find();
                if (!empty($data['ext'])) {
                    $extData = unserialize($data['ext']);
                    $data = array_merge($data->toArray(), $extData);
                }
            }
            $this->assign('data', $data);
            return $this->fetch();
        }
    }

    public function getArea()
    {
        $code = $this->request->param('code');
        $model = new AreaModel();
        if (!empty($code) || $code === 0 || $code === '0') {
            $pid = $model->where(['code' => $code])->value('id');
            $pid = empty($pid) ? 0 : $pid;
            $list = self::doGetArea($pid);
        } else {
            $list = Cache::get('area_list');
            if (empty($list)) {
                $list = self::doGetArea(0);
                foreach ($list as &$item) {
                    $child = self::doGetArea($item['id']);
                    foreach ($child as &$value) {
                        $three_child = self::doGetArea($value['id']);
                        $value['children'] = $three_child;
                    }
                    $item['children'] = $child;
                }
                Cache::set('area_list', $list);
            }
        }
        $this->success('获取成功', $list);
    }

    public static function doGetArea($pid): array
    {
        $model = new AreaModel();
        return $model->field('name label,code value,id')->where(['pid' => $pid])->select()->toArray();
    }

    public function getJsonAreaList()
    {
        $pid = $this->request->param('pid', 0);
        $map = [];
        $AreaModel = new AreaModel();

        if ($pid != 0) {
            $pid = $AreaModel->where(['code' => $pid])->value('id');
        }
        $map['pid'] = $pid;
        $result = $AreaModel->field('id,name,code')->where($map)->select();

        $this->success('', '', $result);
    }

    public function delete($id)
    {
        if ($this->request->isPost()) {
            $model = new FreightModel();
            $res = $model->where(['id' => $id])->save(['delete_time' => time()]);
            if ($res) {
                $this->success('删除成功');
            } else {
                $this->error('删除失败');
            }
        } else {
            $this->error('非法操作');
        }
    }
}