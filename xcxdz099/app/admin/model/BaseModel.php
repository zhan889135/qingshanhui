<?php

namespace app\admin\model;

use think\helper\Str;
use think\Model;

/**
 * 基类模型：通过声明式字段数组自动处理获取器/修改器，消除重复代码
 *
 * 子类只需声明以下数组属性，无需再写 getXxxAttr / setXxxAttr 方法：
 *
 *   protected $singleImageFields = ['image', 'avatar', 'logo'];
 *   protected $multiImageFields  = ['thumb', 'lounge_image'];
 *   protected $timeFields        = ['start_time' => 'Y-m-d', 'end_time' => 'Y-m-d'];
 *
 * ⚠️ 如果子类显式定义了某个字段的 getter/setter 方法，本类的动态解析不会覆盖它。
 *    method_exists 检查返回 true 时完全走原有方法。
 */
class BaseModel extends Model
{
    /**
     * 单图片字段列表（存储相对路径，自动转为完整URL）
     * 子类覆盖：protected $singleImageFields = ['image', 'avatar'];
     * @var string[]
     */
    protected $singleImageFields = [];

    /**
     * 多图片字段列表（逗号分隔存储，自动转为数组）
     * 子类覆盖：protected $multiImageFields = ['thumb'];
     * @var string[]
     */
    protected $multiImageFields = [];

    /**
     * 时间戳字段映射（int 时间戳 ↔ date 字符串）
     * 子类覆盖：protected $timeFields = ['start_time' => 'Y-m-d', 'transfer_time' => 'Y-m-d H:i'];
     * @var array<string, string>
     */
    protected $timeFields = [];

    /**
     * 获取器：处理数据对象的值
     *
     * 优先查找子类显式定义的 getXxxAttr 方法（如 getStatusDescAttr），
     * 未找到时根据声明数组自动处理图片 URL 转换和时间戳格式化。
     *
     * ⚠️ 不将转换后的值写回 $this->data / $this->get，
     * 避免「缓存 → 下次访问再次转换」的双重处理。
     *
     * @access public
     * @param  string $name 字段名称
     * @return mixed
     */
    public function getAttr(string $name)
    {
        // 子类有显式 getter（如 getStatusDescAttr）→ 完全交由父类
        $method = 'get' . Str::studly($name) . 'Attr';
        if (method_exists($this, $method)) {
            return parent::getAttr($name);
        }

        $value = parent::getAttr($name);
        $fieldName = $this->getRealFieldName($name);

        if ($value !== '' && $value !== null && in_array($fieldName, $this->singleImageFields, true)) {
            $value = cmf_get_asset_url($value);
        } elseif ($value !== '' && $value !== null && in_array($fieldName, $this->multiImageFields, true)) {
            $value = CommonModel::getArrImageFullUrl($value);
        } elseif (array_key_exists($fieldName, $this->timeFields)) {
            $value = !empty($value) ? date($this->timeFields[$fieldName], is_numeric($value) ? (int)$value : strtotime($value)) : '';
        }

        return $value;
    }

    /**
     * 修改器：写入数据库前转换数据
     *
     * 优先查找子类显式定义的 setXxxAttr 方法，
     * 未找到时根据声明数组自动处理图片 URL 相对化和时间戳转换。
     *
     * @access public
     * @param  string $name  字段名称
     * @param  mixed  $value 字段值
     * @param  array  $data  当前数据
     * @return void
     */
    public function setAttr(string $name, $value, array $data = []): void
    {
        // 子类有显式 setter → 完全交由父类
        $method = 'set' . Str::studly($name) . 'Attr';
        if (method_exists($this, $method)) {
            parent::setAttr($name, $value, $data);
            return;
        }

        $fieldName = $this->getRealFieldName($name);

        if (in_array($fieldName, $this->singleImageFields, true)) {
            $value = cmf_asset_relative_url($value);
        } elseif (in_array($fieldName, $this->multiImageFields, true)) {
            $value = CommonModel::getStringImageUrl($value);
        } elseif (array_key_exists($fieldName, $this->timeFields)) {
            $value = !empty($value) ? (is_numeric($value) ? (int)$value : strtotime($value)) : 0;
        }

        parent::setAttr($name, $value, $data);
    }
}
