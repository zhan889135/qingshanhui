<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 活动设置
 */
class ActivityModel extends ReserveProductModel
{
    protected $name = 'xc_activity';

    protected $timeFields = [
        'start_time' => 'Y-m-d H:i',
        'end_time' => 'Y-m-d H:i',
        'apply_start_time' => 'Y-m-d H:i',
        'apply_end_time' => 'Y-m-d H:i',
    ];

    public function getRemainingTimeAttr($value, $data)
    {
        return !empty($data['end_time']) && $data['end_time'] > time() ? ($data['end_time'] - time()) : 0;
    }
}
