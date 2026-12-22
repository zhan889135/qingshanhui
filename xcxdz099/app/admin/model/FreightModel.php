<?php
// +----------------------------------------------------------------------
// | ThinkCMF [ WE CAN DO IT MORE SIMPLE ]
// +----------------------------------------------------------------------
// | Copyright (c) 2013-present http://www.thinkcmf.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 小夏 < 449134904@qq.com>
// +----------------------------------------------------------------------
namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

class FreightModel extends BaseModel
{
    /**
     * 模型名称
     * @var string
     */
    protected $name = 'freight';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    public function getInfo($map, $page_size = 10, $id = 0, $field = 'a.*', $list_order = 'a.id desc')
    {
        $query = $this->alias('a')
            ->field($field)
            ->where($map)->order($list_order);

        $list = $page_size == -1 || !empty($id) ? $query->select() : $query->paginate($page_size);

        return $id ? $list[0] ?? [] : $list;
    }


}
