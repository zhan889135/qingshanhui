<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\enum\WithdrawEnum;
use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class WithdrawModel extends BaseModel
{
    //
    protected $name = 'withdraw';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['transfer_voucher'];
    protected $timeFields = ['transfer_time' => 'Y-m-d H:i'];

    /**
     * @notes 类型获取器
     * @param $value
     * @param $data
     * @return string|string[]
     * @author Tab
     * @date 2021/8/6 18:48
     */
    public function getTypeDescAttr($value, $data)
    {
        return WithdrawEnum::getTypeDesc($data['type']);
    }

    /**
     * @notes 状态获取器
     * @param $value
     * @return string|string[]
     * @author Tab
     * @date 2021/8/6 18:51
     */
    public function getStatusDescAttr($value, $data)
    {
        return WithdrawEnum::getStatusDesc($data['status']);
    }

    public function getInfo($map, $id = 0, $field = 'a.*', $page_size = 10, $list_order = 'a.id desc')
    {
        $list = $this->alias('a')
            ->field($field . ',b.nickname,b.phone,b.real_name')
            ->leftjoin('member b', 'a.user_id = b.id')
            ->where($map)
            ->order($list_order)
            ->append(['status_desc', 'type_desc'])
            ->paginate($page_size);

        foreach ($list as &$item) {
            $item['param'] = json_decode($item['param'], true);
        }
        return $id ? $list[0] ?? [] : $list;
    }
}
