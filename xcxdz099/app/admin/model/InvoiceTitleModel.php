<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class InvoiceTitleModel extends BaseModel
{
    //
    protected $name = 'invoice_title';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;
}
