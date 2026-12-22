<?php

namespace app\admin\traits;

/**
 * 预配置的软删除 Trait
 *
 * 将原来每个模型 4 行样板代码压缩为 1 行：
 *
 *   use \app\admin\traits\SoftDeleteTrait;
 *
 * ⚠️ 各模型仍需 inline 声明 $defaultSoftDelete = 0（think\Model 已声明
 *    该属性为 protected，Trait 无法覆盖）。若省略，默认 null 会导致查询
 *    条件变为 delete_time IS NULL 而非 = 0，与列默认值不匹配。
 *
 * 完整示例：
 *   use \app\admin\traits\SoftDeleteTrait;
 *
 *   class SomeModel extends Model
 *   {
 *       use SoftDeleteTrait;
 *       protected $defaultSoftDelete = 0;
 *       protected $name = 'some_table';
 *   }
 */
trait SoftDeleteTrait
{
    use \think\model\concern\SoftDelete;

    protected $deleteTime = 'delete_time';
}
