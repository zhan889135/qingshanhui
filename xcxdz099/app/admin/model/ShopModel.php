<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class ShopModel extends BaseModel
{
    //
    protected $name = 'shop';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['logo'];
    protected $multiImageFields = ['thumb'];

    public $status_list = [
        0 => '待审核',
        1 => '通过',
        2 => '驳回',
    ];

    public function getStatusDescAttr($value, $data)
    {
        return $this->status_list[$data['status']] ?? '';
    }
}
