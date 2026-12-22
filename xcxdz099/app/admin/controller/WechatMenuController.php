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

use app\admin\model\WechatMenuModel;
use cmf\controller\AdminBaseController;

class WechatMenuController extends AdminBaseController
{
    public function index()
    {
        $parent_id = $this->request->param('parent_id');

        $map = [];
        $map[] = ['status', 'in', [1, 2]];
        if (empty($parent_id)) {
            $map[] = ['parent_id', '=', 0];
        } else {
            $map[] = ['parent_id', '=', $parent_id];
        }

        $model = new WechatMenuModel();
        $list = $model->where($map)->order('list_order,id')->paginate(10);

        foreach ($list as &$item) {
            $item['type_name'] = self::getButtonType($item['type']);
        }

        $list->appends($this->request->param());
        $page = $list->render();

        $this->assign("page", $page);
        $this->assign('list', $list);
        $this->assign('parent_id', $parent_id);
        return $this->fetch();
    }

    public function add()
    {
        $parent_id = $this->request->param('parent_id');
        if ($this->request->isPost()) {
            $data = $this->request->param();

            $model = new WechatMenuModel();

            if (!empty($data['parent_id'])) {
                $map = [];
                $map[] = ['parent_id', '=', $data['parent_id']];
                $total_child = $model->where($map)->count();
                if ($total_child >= 5) {
                    $this->error('最多添加5个子菜单');
                }
            }

            $data['status'] = 1;
            if (empty($parent_id)) $parent_id = 0;
            $data['parent_id'] = $parent_id;

            if (!empty($data['thumb'])) {
                $data['media_id'] = self::upload_media($data['thumb']);
            }

            $model->create($data);

            $this->success("添加成功！", url("index", ['parent_id' => $parent_id]));
        } else {
            $this->assign('parent_id', $parent_id);
            $this->assign('button_type_list', self::getButtonType());
            return $this->fetch();
        }
    }

    public function edit()
    {
        $id = $this->request->param('id');
        $model = new WechatMenuModel();
        $info = $model->where(['id' => $id])->find();
        if ($this->request->isPost()) {
            $data = $this->request->param();

            if (!empty($data['thumb'])) {
                $data['media_id'] = self::upload_media($data['thumb']);
            }

            if (empty($info)) {
                $this->error('不存在');
            }

            $model->where(['id' => $id])->update($data);

            $this->success("保存成功！", url("index", ['parent_id' => $data['parent_id']]));
        } else {
            $this->assign('data', $info);
            $this->assign('button_type_list', self::getButtonType());
            return $this->fetch();
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new WechatMenuModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) {
                $this->error('不存在');
            }

            $model->destroy($id);
            $this->success("删除成功！");
        } else {
            $this->error('非法操作');
        }
    }

    public function set()
    {
        $id = $this->request->param('id');
        $value = $this->request->param('value');
        $field = $this->request->param('field');

        $model = new WechatMenuModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function listOrder()
    {
        $model = new WechatMenuModel();
        parent::listOrders($model);
        $this->success("排序更新成功！");
    }

    public function pushMenu()
    {
        $model = new WechatMenuModel();
        $list = $model->where(['status' => 1, 'parent_id' => 0])->order('list_order,id')->select()->toArray();

        $menu = [];
        foreach ($list as $item) {
            $child = $model->where(['parent_id' => $item['id'], 'status' => 1])->order('list_order,id')->select();
            if (!$child->isEmpty()) {
                $sub_button = [];
                foreach ($child as $child_item) {
                    $sub_button[] = self::getButton($child_item);
                }
                $menu[] = [
                    'name' => $item['name'],
                    'sub_button' => $sub_button
                ];
            } else {
                $menu[] = self::getButton($item);
            }
        }

        $menu = [
            'button' => $menu
        ];

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();
        $WeChat->menuByData('create', $menu);

        $this->success("推送成功");
    }

    public static function getButton($data)
    {
        $return = [
            'type' => $data['type'],
            'name' => $data['name']
        ];
        if ($data['type'] == 'click') {
            $return['key'] = $data['key'];
        } elseif ($data['type'] == 'view') {
            $return['url'] = $data['url'];
        } elseif ($data['type'] == 'miniprogram') {
            $return['apparent_id'] = $data['apparent_id'];
            $return['pagepath'] = $data['pagepath'];
        } elseif ($data['type'] == 'media_id') {
            $return['media_id'] = $data['media_id'];
        }
        return $return;
    }

    public function upload_media($image)
    {
        $content = file_get_contents(cmf_get_asset_url($image));
        // 微信菜单临时素材也放在项目专属上传目录中。
        $uploadPrefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($uploadPrefix === '') {
            $uploadPrefix = 'qingshanhui';
        }
        $relativeDirectory = 'upload/' . $uploadPrefix . '/default';
        $path = WEB_ROOT . $relativeDirectory . '/' . time() . '.png';
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        file_put_contents($path, $content);

        $WeChat = new \plugins\weipay\lib\WeChatPlugin();
        $res = $WeChat->addMaterial($path, 'image');
        if ($res['code'] != 1) $this->error($res['msg']);

        $data = $res['data'] ?? [];

        if (file_exists($path)) {
            unlink($path);
        }
        return $data['media_id'] ?? '';
    }

    public static function getButtonType($type = -1)
    {
        //按钮类型 ，view，media_id，article_id，miniprogram
        $type_name = [
            'click' => '文本',
            'view' => '网页',
            'miniprogram' => '小程序',
        ];
        return $type == -1 ? $type_name : ($type_name[$type] ?? '无');
    }
}
