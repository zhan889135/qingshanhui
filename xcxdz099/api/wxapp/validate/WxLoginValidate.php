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
namespace api\wxapp\validate;

use think\Validate;

/**
 * 校验小程序手机号登录请求，兼容旧版加密数据和新版手机号授权码。
 */
class WxLoginValidate extends Validate
{
    protected $rule = [
        'code' => 'require|credentialText',
        'phone_code' => 'require|credentialText|max:256',
        'encrypted_data' => 'require|credentialText',
        'iv' => 'require|credentialText',
    ];

    protected $message = [
        'code.require'           => '缺少参数code!',
        'phone_code.require'     => '缺少手机号授权码',
        'phone_code.max'         => '手机号授权码格式错误',
        'encrypted_data.require' => '缺少参数encrypted_data!',
        'iv.require'             => '缺少参数iv!',
    ];

    protected $scene = [
        'legacy' => ['code', 'encrypted_data', 'iv'],
        'phoneCode' => ['code', 'phone_code'],
    ];

    /**
     * 授权字段必须是字符串，防止数组或数字进入微信 SDK。
     */
    protected function credentialText($value, $rule, $data, $field)
    {
        return is_string($value) ? true : $field . ' 格式错误';
    }
}
