<?php
declare (strict_types=1);

namespace app\admin\model;

/**
 * 标签设置
 * type: 1商品 2服务 3活动
 */
class LabelModel extends BaseModel
{
    protected $name = 'xc_label';

    protected $autoWriteTimestamp = true;
}
