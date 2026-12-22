<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class MemberModel extends BaseModel
{
    protected $name = 'member';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['avatar'];

    public function getTokenAttr($value, $data)
    {
        return MemberTokenModel::getMemberTokenAttr($data['id']);
    }

    public function getShowSexAttr($value, $data)
    {
        $arr = [0 => '未知', 1 => '男', 2 => '女',];
        return $arr[$data['sex']] ?? '';
    }

    public function getLevelNameAttr($value, $data)
    {
        if (empty($data['level_id']) || $data['member_time'] < time()) return '';

        return MemberLevelModel::where('id', $data['level_id'])->value('name', '');
    }

    public function getTeamCountAttr($value, $data)
    {
        return $this->where(['first_leader' => $data['id']])->count();
    }

    public function getFirstLeaderInfoAttr($value, $data)
    {
        return $this->where(['id' => $data['first_leader']])->field('id,nickname,phone')->find();
    }

    public function getTotalOrderAmountAttr($value, $data)
    {
        $shop = OrderModel::where(['user_id' => $data['id']])->where('status', 'in', [2, 4, 6, 8])->sum('amount');
        $service = ServiceOrderModel::where(['user_id' => $data['id']])->where('status', 'in', [2, 4, 6, 8])->sum('amount');
        $activity = ActivityOrderModel::where(['user_id' => $data['id']])->where('status', 'in', [2, 4, 6, 8])->sum('amount');
        return round($shop + $service + $activity, 2);
    }

}
