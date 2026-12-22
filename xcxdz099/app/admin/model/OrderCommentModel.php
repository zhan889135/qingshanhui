<?php
declare (strict_types = 1);

namespace app\admin\model;

/**
 * @mixin \think\Model
 */
class OrderCommentModel extends BaseModel
{
    protected $name = 'shop_comment';
    protected $multiImageFields = ['thumb'];

    public function getUserInfoAttr($value, $data)
    {
        if (empty($data['user_id'])) return [];

        return MemberModel::field('id,nickname,avatar,phone')->where(['id' => $data['user_id']])->find();
    }
}
