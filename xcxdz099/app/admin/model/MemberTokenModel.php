<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class MemberTokenModel extends BaseModel
{
    //
    protected $name = 'member_token';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    public static function getMemberTokenAttr($uid)
    {
        $is = self::where(['user_id' => $uid])->find();
        if (empty($is)) {
            $token = generate_token();
            self::create(['user_id' => $uid, 'token' => $token]);
        } else {
            $token = $is['token'];
        }
        return $token;
    }
}
