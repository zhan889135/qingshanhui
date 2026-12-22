<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * 视频设置
 */
class VideoModel extends BaseModel
{
    protected $name = 'xc_video';
    use SoftDeleteTrait;

    protected $defaultSoftDelete = 0;
    protected $autoWriteTimestamp = true;
    protected $singleImageFields = ['image'];

    public $status_list = [
        1 => ['status' => 1, 'name' => '显示', 'color' => 'layui-bg-green'],
        2 => ['status' => 2, 'name' => '隐藏', 'color' => 'layui-bg-gray'],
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

    /**
     * 视频地址：数据库存相对路径，读取时转完整 URL（与图片字段同模式）
     */
    public function getVideoAttr($value, $data)
    {
        return $value ? cmf_get_asset_url($value) : '';
    }

    public function setVideoAttr($value)
    {
        return $value ? cmf_asset_relative_url($value) : '';
    }
}
