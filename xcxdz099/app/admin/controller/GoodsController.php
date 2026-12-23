<?php

namespace app\admin\controller;

use app\admin\model\AttrModel;
use app\admin\model\AttrValueModel;
use app\admin\model\CategoryModel;
use app\admin\model\CommonModel;
use app\admin\model\FreightModel;
use app\admin\model\GoodsModel;
use app\admin\model\GoodsSkuModel;
use app\admin\model\LabelModel;
use app\admin\model\SkuAttrModel;
use cmf\controller\AdminBaseController;
use cmf\lib\Upload;
use think\facade\Db;

class GoodsController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $p_cate_id = $this->request->param('p_cate_id');
        $cate_id = $this->request->param('cate_id');

        $map = [];
        if (!empty($keyword)) $map[] = ['a.goods_name', 'like', "%$keyword%"];
        if (!empty($p_cate_id)) $map[] = ['a.p_cate_id', '=', $p_cate_id];
        if (!empty($cate_id)) $map[] = ['a.cate_id', '=', $cate_id];

        $model = new GoodsModel();

        $list = $model->getInfo($map);

        $list->appends($this->request->param());
        // 获取分页显示
        $page = $list->render();
        $this->assign('p_cate_id', $p_cate_id);
        $this->assign('cate_id', $cate_id);
        $this->assign("page", $page);
        $this->assign('list', $list);

        return $this->fetch();
    }

    public function listOrder()
    {
        $model = new GoodsModel();
        $status = parent::listOrders($model);
        if ($status) {
            $this->success("排序更新成功！");
        } else {
            $this->error("排序更新失败！");
        }
    }

    public function post()
    {
        $model = new GoodsModel();
        $goods_id = $this->request->param('goods_id');
        $info = $model->getInfo(['id' => $goods_id], 0, $goods_id);
        if ($this->request->isPost()) {
            try {
                Db::startTrans();

                $data = $this->request->param();
                // 编辑器返回绝对图片地址，数据库继续保存相对附件路径，避免环境域名变化后图片失效。
                $data['content'] = cmf_replace_content_file_url($data['content'] ?? '', true);
                $is_attribute = $this->request->param('is_attribute', 0);
                $attr_data = $this->request->param('attr_data', []);
                $skus = $this->request->param('skus', []);
                unset($data['attr_data'], $data['skus']);

                //分销价允许留空，留空视为未设置（0 = 使用商品价）
                if (isset($data['distribution_price']) && $data['distribution_price'] === '') {
                    $data['distribution_price'] = 0;
                }
                //多规格商品的分销价由规格聚合得出，避免前端残留值覆盖
                if (!empty($is_attribute)) {
                    unset($data['distribution_price']);
                }

                if (empty($data['thumb'])) {
                    throw new \Exception('请上传图片');
                }

                if (empty($goods_id)) {
                    $goods = $model->create($data);
                    $goods_id = $goods->id;
                } else {
                    $model->update($data, ['id' => $goods_id]);
                }

                $goodsSkuModel = new GoodsSkuModel();
                $attrModel = new AttrModel();
                $attrValueModel = new AttrValueModel();
                $skuAttrModel = new SkuAttrModel();

                $delete_where = [['goods_id', '=', $goods_id]];
                if (!empty($is_attribute)) {
                    //多规格
                    $goodsSkuModel->update(['status' => 0], $delete_where);
                    $attrModel->update(['status' => 0], $delete_where);
                    $attrValueModel->update(['status' => 0], $delete_where);
                    $skuAttrModel->update(['status' => 0], $delete_where);

                    if (empty($attr_data) || empty($skus)) {
                        throw new \Exception('请设置规格');
                    }

                    $attr_id_arr = [];
                    $uuid_to_name = [];
                    //属性
                    foreach ($attr_data as $attr_key => $attr_item) {
                        $map = [];
                        $map[] = ['attr_name', '=', $attr_item['title']];
                        $map[] = ['goods_id', '=', $goods_id];

                        $is_attr = $attrModel->where($map)->find();
                        if (empty($is_attr)) {
                            $attr_id = $attrModel->insertGetId([
                                'attr_name' => $attr_item['title'],
                                'status' => 1,
                                'goods_id' => $goods_id,
                                'create_time' => time(),
                                'list_order' => $attr_key
                            ]);
                        } else {
                            $attrModel->update(['status' => 1, 'list_order' => $attr_key], ['id' => $is_attr['id']]);
                            $attr_id = $is_attr['id'];
                        }
                        $attr_id_arr[] = $attr_id;
                        $attr_value_arr = $attr_item['child'];
                        foreach ($attr_value_arr as $attr_value_key => $attr_value_item) {
                            $uuid_to_name[$attr_value_item['id']] = $attr_value_item['title'];
                            $map = [];
                            $map[] = ['attr_id', '=', $attr_id];
                            $map[] = ['attr_value_name', '=', $attr_value_item['title']];
                            $is_attr_value = $attrValueModel->where($map)->find();
                            if (empty($is_attr_value)) {
                                $attrValueModel->create([
                                    'attr_id' => $attr_id,
                                    'attr_value_name' => $attr_value_item['title'],
                                    'status' => 1,
                                    'goods_id' => $goods_id,
                                    'create_time' => time(),
                                    'list_order' => $attr_value_key
                                ]);
                            } else {
                                $attrValueModel->update(['status' => 1, 'list_order' => $attr_value_key], ['id' => $is_attr_value['id']]);
                            }
                        }
                    }

                    //规格数据字段
                    $insert_field_arr = ['price', 'distribution_price', 'original_price', 'stock'];

                    //规格
                    foreach ($skus as $uuid_key => $sku_item) {
                        $uuid_key_arr = explode('-', $uuid_key);
                        $sku_name_arr = [];
                        foreach ($uuid_key_arr as $uuid_key_item) {
                            $sku_name_arr[] = $uuid_to_name[$uuid_key_item];
                        }
                        $sku_name = implode(';', $sku_name_arr); //遇见特殊规格，如规格里边有;，则替换其他特殊字符
                        $map = [];
                        $map[] = ['goods_id', '=', $goods_id];
                        $map[] = ['sku_name', '=', $sku_name];
                        $have_sku = $goodsSkuModel->where($map)->find();

                        $thumb = !empty($sku_item['image']) ? self::getImageFilepath($sku_item['image']) : null;
                        $up_data = [
                            'update_time' => time(),
                            'status' => 1,
                            'thumb' => $thumb
                        ];
                        foreach ($insert_field_arr as $insert_field) {
                            $field_value = $sku_item[$insert_field] ?? null;
                            //分销价允许留空，留空视为未设置（0 = 使用规格价）
                            if ($insert_field === 'distribution_price' && ($field_value === null || $field_value === '')) {
                                $field_value = 0;
                            }
                            $up_data[$insert_field] = $field_value;
                        }
                        if ($have_sku) {
                            $goodsSkuModel->update($up_data, ['id' => $have_sku['id']]);
                            $sku_id = $have_sku['id'];
                        } else {
                            $up_data['sku_name'] = $sku_name;
                            $up_data['goods_id'] = $goods_id;
                            $up_data['create_time'] = time();
                            $sku_id = $goodsSkuModel->insertGetId($up_data);
                        }
                        foreach ($sku_name_arr as $k => $sku_value_item) {
                            $map = [];
                            $map[] = ['goods_id', '=', $goods_id];
                            $map[] = ['attr_id', '=', $attr_id_arr[$k]];
                            $map[] = ['status', '=', 1];
                            $map[] = ['attr_value_name', '=', $sku_value_item];
                            $attr_value_id = $attrValueModel->where($map)->value('id');
                            $map = [];
                            $map[] = ['sku_id', '=', $sku_id];
                            $map[] = ['attr_id', '=', $attr_id_arr[$k]];
                            $map[] = ['attr_value_id', '=', $attr_value_id];

                            $have_sku_arr = $skuAttrModel->where($map)->find();
                            if (!empty($have_sku_arr)) {
                                $skuAttrModel->update(['status' => 1], ['id' => $have_sku_arr['id']]);
                            } else {
                                $skuAttrModel->create([
                                    'goods_id' => $goods_id,
                                    'sku_id' => $sku_id,
                                    'attr_id' => $attr_id_arr[$k],
                                    'attr_value_id' => $attr_value_id,
                                    'status' => 1,
                                    'create_time' => time(),
                                ]);
                            }
                        }
                        //最小金额 库存（商品级分销价取「已设置分销价的规格」最小值，全部未设置则为 0）
                        $min_price = $goodsSkuModel->where(['status' => 1, 'goods_id' => $goods_id])->min('price');
                        $total_stock = $goodsSkuModel->where(['status' => 1, 'goods_id' => $goods_id])->sum('stock');
                        $min_distribution_price = $goodsSkuModel->where(['status' => 1, 'goods_id' => $goods_id])->where('distribution_price', '>', 0)->min('distribution_price');
                        $model->update([
                            'stock' => $total_stock,
                            'price' => $min_price,
                            'distribution_price' => $min_distribution_price ?: 0,
                        ], ['id' => $goods_id]);
                    }

                    $delete_where[] = ['status', '=', 0];
                }

                if (!empty($is_attribute)) {
                    // 多规格模式下，清理被标记为 status=0 的旧数据
                    $goodsSkuModel->where($delete_where)->delete();
                    $attrModel->where($delete_where)->delete();
                    $attrValueModel->where($delete_where)->delete();
                    $skuAttrModel->where($delete_where)->delete();
                }

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            $this->success('保存成功');
        } else {
            $this->assign('goods_id', $goods_id);
            $this->assign('info', $info);

            $freightModel = new FreightModel();
            $freight_list = $freightModel->getInfo([]);
            $this->assign('freight_list', $freight_list);
            $this->assign('label_list', (new LabelModel())->where(['type' => 1])->order('id desc')->select()->toArray());
            return $this->fetch();
        }
    }

    //获取图片路径
    public static function getImageFilepath($image)
    {
        $parsedUrl = parse_url($image);
        $path = ltrim($parsedUrl['path'] ?? '', '/'); // 去掉开头的斜杠

        // 如果路径以 upload/ 开头，则去掉它
        if (strpos($path, 'upload/') === 0) {
            $path = substr($path, strlen('upload/'));
        }

        return $path;
    }

    //获取商品编辑数据
    public function getEditData()
    {
        $goods_id = $this->request->param('goods_id');

        $goodsSkuModel = new GoodsSkuModel();
        $goodsAttrModel = new AttrModel();
        $goodsAttrValueModel = new AttrValueModel();
        $goodsSkuAttrModel = new SkuAttrModel();
        $model = new GoodsModel();
        $info = $model->where(['id' => $goods_id])->find();
        $is_attribute = $info['is_attribute'] ?? 0;
        $filed_arr = ['image', 'price', 'distribution_price', 'original_price', 'stock'];
        $skuData = [];
        $attr_list = [];
        if ($is_attribute == 1) {
            $attr_list = $goodsAttrModel->field('id,attr_name title')->where(['status' => 1, 'goods_id' => $goods_id])->order('list_order')->select();

            foreach ($attr_list as &$item) {
                $item['child'] = $goodsAttrValueModel->field('id,attr_value_name title')->where(['attr_id' => $item['id'], 'status' => 1])->order('list_order')->select();
            }

            $sku_list = $goodsSkuModel->where(['goods_id' => $goods_id, 'status' => 1])->select();

            foreach ($sku_list as $value) {
                $value['image'] = $value['thumb'] ? cmf_get_asset_url($value['thumb']) : '';
                $map = [];
                $map[] = ['sku_id', '=', $value['id']];
                $map[] = ['status', '=', 1];
                $attr_value_id_arr = $goodsSkuAttrModel->where($map)->column('attr_value_id');
                $attr_value_id_str = implode('-', $attr_value_id_arr);
                foreach ($filed_arr as $field) {
                    $skuData['skus[' . $attr_value_id_str . '][' . $field . ']'] = $value[$field];
                }
            }

        } else {
            foreach ($filed_arr as $field) {
                $skuData[$field] = $info[$field] ?? null;
            }
        }

        $return['skuData'] = $skuData;
        $return['specData'] = $attr_list;
        $return['is_attribute'] = $is_attribute;
        $this->success('', '', $return);
    }

    public function uploadImage()
    {
        $uploader = new Upload();

        $result = $uploader->upload();

        if ($result === false) {
            $this->error($uploader->getError());
        } else {
            $result['url'] = cmf_get_asset_url($result['filepath']);
            $this->success('上传成功', '', $result);
        }
    }

    public function delete()
    {
        if ($this->request->isPost()) {
            $id = $this->request->param('id');

            $model = new GoodsModel();
            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('商品不存在');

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

        $model = new GoodsModel();
        $res = $model->update([$field => $value], ['id' => $id]);
        if ($res) {
            $this->success("设置成功！");
        } else {
            $this->error('设置失败');
        }
    }

    public function upManyGoods()
    {
        $model = new GoodsModel();
        $ids = $this->request->param('ids');
        $status = $this->request->param('status');

        $map = [];
        $map[] = ['id', 'in', $ids];
        $model->update(['status' => $status], $map);

        $this->success('操作成功');
    }

    public function deleteManyGoods()
    {
        $model = new GoodsModel();
        $ids = $this->request->param('ids');

        $model->destroy($ids);

        $this->success('操作成功');
    }

    public function getGoodsCategory()
    {
        $model = new CategoryModel();
        // 一次查出所有启用的分类，在内存中按 parent_id 分组
        $all = $model->field('cate_name name,id code,parent_id')->where('status', 1)->order('list_order,id desc')->select()->toArray();

        $children = [];
        foreach ($all as $item) {
            $children[$item['parent_id']][] = $item;
        }

        $list = [];
        foreach ($children[0] ?? [] as $item) {
            $item['childList'] = $children[$item['code']] ?? [];
            unset($item['parent_id']);
            $list[] = $item;
        }

        $this->success('获取成功', '', $list);
    }
}
