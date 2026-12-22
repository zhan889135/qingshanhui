<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * 预约商品（活动/服务）抽象基类
 *
 * 图片 / 时间字段转换由 BaseModel 声明数组自动接管，控制器无需手动处理：
 *   singleImageFields=['image']   单图: cmf_get_asset_url / cmf_asset_relative_url
 *   multiImageFields=['thumb']    多图: getArrImageFullUrl / getStringImageUrl
 */
abstract class ReserveProductModel extends BaseModel
{
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $autoWriteTimestamp = true;
    protected $singleImageFields = ['image'];
    protected $multiImageFields = ['thumb'];

    /**
     * 是否分销员（cmf_member.is_distribution = 1）
     */
    public static function isDistributor($user_info): bool
    {
        return !empty($user_info['is_distribution']) && $user_info['is_distribution'] == 1;
    }

    /**
     * 解析活动/服务对当前用户的实际价格
     * 分销员且配置了分销价（>0）时取分销价，否则取原价
     *
     * @param mixed $price              原价
     * @param mixed $distribution_price 分销员价格，0 或空表示未设置
     * @param int   $is_distribution    当前用户是否分销员
     * @return string 保留两位小数的金额字符串，与数据库 decimal 字段输出格式一致
     */
    public static function resolvePrice($price, $distribution_price = 0, $is_distribution = 0): string
    {
        $value = (!empty($is_distribution) && (float)$distribution_price > 0) ? $distribution_price : $price;
        return number_format((float)$value, 2, '.', '');
    }

    /**
     * 统一查询：$page_size=-1 或 $id>0 返回 select()（详情/全部），否则 paginate($page_size)
     *
     * @param int $is_distribution 当前用户是否分销员，仅 $is_wxapp=1 时生效，
     *                             生效时把 price 覆写为分销价（字段名不变，小程序端无需改动）
     */
    public function getInfo($map, $page_size = 10, $id = 0, $field = '*', $list_order = 'list_order,id desc', $is_wxapp = 0, $is_distribution = 0)
    {
        $query = $this->alias('a')
            ->field($field)
            ->where($map)
            ->order($list_order)
            ->append(['cate_info', 'remaining_time']);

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

                $item['content'] = cmf_replace_content_file_url(htmlspecialchars_decode($item['content'] ?? ''));
            } else {
                //后台
                $item['show_thumb'] = is_array($item['thumb']) ? implode(',', $item['thumb'] ?? []) : '';
                $item['show_content'] = htmlspecialchars_decode($item['content'] ?? '');
            }
        }
        return $id ? $list[0] ?? [] : $list;
    }

    public function getCateInfoAttr($value, $data)
    {
        $info = [];
        $info['cate_name'] = OtherCategoryModel::where(['id' => $data['cate_id'] ?? 0])->value('name', '');
        return $info;
    }

    public function getShowContentAttr($value, $data)
    {
        return htmlspecialchars_decode($data['content'] ?? '');
    }

    public function incSellCount($id, $count)
    {
        return $this->where(['id' => $id])->inc('sell_count', $count)->update();
    }

    public function decSellCount($id, $count)
    {
        return $this->where(['id' => $id])->dec('sell_count', $count)->update();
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
