<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class InvoiceModel extends BaseModel
{
    protected $name = 'invoice';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $singleImageFields = ['invoice_url'];

    public function getStatusDescAttr($value, $data)
    {
        $arr = [1 => '未开票', 2 => '已开票'];
        return $arr[$data['status']];
    }
}
