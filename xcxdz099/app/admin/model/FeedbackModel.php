<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * 意见反馈
 */
class FeedbackModel extends BaseModel
{
    protected $name = 'xc_feedback';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $autoWriteTimestamp = true;
    protected $multiImageFields = ['thumb'];

    public $status_list = [
        1 => ['status' => 1, 'name' => '未处理', 'color' => 'layui-bg-red'],
        2 => ['status' => 2, 'name' => '已处理', 'color' => 'layui-bg-green'],
    ];

    public function getStatusDescAttr($value, $data)
    {
        foreach ($this->status_list as $val) {
            if ($val['status'] == $data['status']) {
                return $val['name'];
            }
        }
        return '';
    }

    public function getStatusColorAttr($value, $data)
    {
        foreach ($this->status_list as $val) {
            if ($val['status'] == $data['status']) {
                return $val['color'];
            }
        }
        return '';
    }
}
