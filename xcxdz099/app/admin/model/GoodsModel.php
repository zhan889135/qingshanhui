<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class GoodsModel extends BaseModel
{
    //
    protected $name = 'shop_goods';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['image', 'video'];
    protected $multiImageFields = ['thumb'];

    /**
     * 是否分销员（cmf_member.is_distribution = 1）
     */
    public static function isDistributor($user_info): bool
    {
        return !empty($user_info['is_distribution']) && $user_info['is_distribution'] == 1;
    }

    /**
     * 解析商品/规格对当前用户的实际价格
     * 分销员且配置了分销价（>0）时取分销价，否则取商品原价
     *
     * @param mixed $price              商品(sku)原价
     * @param mixed $distribution_price 分销员价格，0 或空表示未设置
     * @param int   $is_distribution    当前用户是否分销员
     * @return string 保留两位小数的金额字符串，与数据库 decimal 字段输出格式一致
     */
    public static function resolvePrice($price, $distribution_price = 0, $is_distribution = 0): string
    {
        $value = (!empty($is_distribution) && (float)$distribution_price > 0) ? $distribution_price : $price;
        return number_format((float)$value, 2, '.', '');
    }

    public function getInfo($map, $page_size = 10, $id = 0, $field = '*', $list_order = 'list_order,id desc', $is_wxapp = 0, $is_distribution = 0)
    {
        $query = $this->alias('a')
            ->field($field)
            ->where($map)
            ->order($list_order)
            ->append(['cate_info']);

        $list = $page_size == -1 || !empty($id) ? $query->select() : $query->paginate($page_size);
        foreach ($list as &$item) {
            if ($is_wxapp) {
                //前端
                $item['show_sell_count'] = $item['sell_count'] + $item['show_sell_count'];
                unset($item['sell_count']);

                //分销员查看分销价，小程序端展示字段统一仍为 price
                if ($is_distribution) {
                    $item['price'] = self::resolvePrice($item['price'] ?? 0, $item['distribution_price'] ?? 0, 1);
                }

                if (!empty($item['is_attribute'])) {
                    $item['sku'] = self::getSku($item['id'], $is_distribution);
                } else {
                    $item['sku'] = [];
                }

                $item['content'] = cmf_replace_content_file_url(htmlspecialchars_decode($item['content'] ?? ''));
            } else {
                //后台
                $item['show_thumb'] = is_array($item['thumb']) ? implode(',', $item['thumb'] ?? []) : '';
                // 数据库存相对图片路径，进入 UEditor 前补齐可访问地址，避免浏览器相对当前后台路由解析。
                $item['show_content'] = cmf_replace_content_file_url(htmlspecialchars_decode($item['content'] ?? ''));
            }
        }
        return $id ? $list[0] ?? [] : $list;
    }

    public static function getSku($goods_id, $is_distribution = 0): array
    {
        //获取sku
        $map = [];
        $map[] = ['goods_id', '=', $goods_id];
        $map[] = ['status', '=', 1];
        $skuModel = new GoodsSkuModel();
        $goods_sku = $skuModel
            ->field('id sku_id,goods_id,price,distribution_price,stock,sell_count,thumb')
            ->where($map)->select();

        if (!$goods_sku->isEmpty()) {
            //取sku
            $skuAttrModel = new SkuAttrModel();
            $attrModel = new AttrModel();
            $attrValueModel = new AttrValueModel();

            $map = [];
            $map[] = ['goods_id', '=', $goods_id];
            $map[] = ['status', '=', 1];
            $attr_list = $attrModel->field('id,attr_name name')->where($map)->order('list_order')->select();

            foreach ($attr_list as &$attr_item) {
                $map = [];
                $map[] = ['goods_id', '=', $goods_id];
                $map[] = ['status', '=', 1];
                $map[] = ['attr_id', '=', $attr_item['id']];
                $attr_item['item'] = $attrValueModel->where($map)->order('list_order')->column('attr_value_name');
            }
            foreach ($goods_sku as &$item) {
                $sku_value_arr = $skuAttrModel->getSkuNameValue($item['sku_id']);
                $item['sku_name'] = $sku_value_arr['sku_name'];
                $item['sku_name_value'] = $sku_value_arr['sku_name_value'];
                //分销员查看分销价，小程序端展示字段统一仍为 price
                if ($is_distribution) {
                    $item['price'] = self::resolvePrice($item['price'] ?? 0, $item['distribution_price'] ?? 0, 1);
                }
            }
            $data['sku_list'] = $goods_sku;
            $data['attr_list'] = $attr_list;
        } else {
            $data['sku_list'] = [];
            $data['attr_list'] = [];
        }
        return $data;
    }

    public function getCateInfoAttr($value, $data)
    {
        $info = [];
        $info['p_cate_name'] = CategoryModel::where(['id' => $data['p_cate_id'] ?? 0])->value('cate_name', '');
        $info['cate_name'] = CategoryModel::where(['id' => $data['cate_id'] ?? 0])->value('cate_name', '');
        return $info;
    }

    public function getTagsAttr($value, $data)
    {
        return !empty($value) ? explode(',', $value) : [];
    }

    public function setTagsAttr($value, $data)
    {
        return !empty($value) ? implode(',', $value) : '';
    }
}
