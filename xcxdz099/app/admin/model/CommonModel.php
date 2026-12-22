<?php
/**
 * Created by PhpStorm.
 * User: zhang
 * Date: 2021/9/25
 * Time: 16:25
 */

namespace app\admin\model;

use app\admin\enum\AccountLogEnum;
use cmf\lib\Storage;
use think\facade\Db;
use think\model;

class CommonModel extends model
{
    /**
     * 模型名称
     * @var string
     */
    protected $name = '';

    public static function getUserInfoByOpenid($openid)
    {
        if (empty($openid)) $openid = '123';

        $map = [];
        $map['openid'] = $openid;
        return self::getUserInfo($map);
    }

    public static function getUserInfoByPhone($phone)
    {
        if (empty($phone)) $phone = '123';

        $map = [];
        $map['phone'] = $phone;
        return self::getUserInfo($map);
    }

    public static function getUserInfoByToken($token)
    {
        if (empty($token)) $token = '123';

        $user_id = MemberTokenModel::where('token', $token)->value('user_id', 0);

        $map = [];
        $map['id'] = $user_id;
        return self::getUserInfo($map);
    }

    public static function getUserInfo($map)
    {
        $user_field = 'id,nickname,avatar,sn,real_name,phone,openid,sex,birthday,user_money,user_integral,first_leader,is_verify,is_distribution,is_activity_msg,is_new_user,create_time';
        $user_field_append = ['token', 'show_sex', 'team_count'];
        $user = MemberModel::where($map)->field($user_field)->append($user_field_append)->select()->toArray();
        $user_info = $user[0] ?? [];

        return $user_info;
    }

    /**
     * 获取字符串的图片
     */
    public static function getStringImageUrl($image_url)
    {
        if (!empty($image_url)) {
            if (is_array($image_url)) {
                $image_url_arr = [];
                foreach ($image_url as $key => $value) {
                    $image_url_arr[] = cmf_asset_relative_url($value);
                }

                $result = implode(',', $image_url_arr);
            } else {
                $that_image_url = $image_url;
                $decode_image_url = json_decode($image_url, true);
                if (empty($decode_image_url)) {
                    $result = $that_image_url;
                } else {
                    if (is_array($decode_image_url)) {
                        $result = implode(',', $decode_image_url);
                    } else {
                        $result = $decode_image_url;
                    }
                }
            }
        } else {
            $result = '';
        }
        return $result;
    }

    /**
     * 下载资源
     * @param $file_url
     * @param $save_to
     */
    static function downloadFile($file_url, $save_to)
    {
        $content = file_get_contents($file_url);
        file_put_contents($save_to, $content);
    }

    /**
     * 获取数组形式的的全路径图片
     */
    public static function getArrImageFullUrl($image_url): array
    {
        $show_image_url = [];
        if (!empty($image_url)) {
            $image_url_arr = explode(',', $image_url);
            foreach ($image_url_arr as $key => $value) {
                $show_image_url[] = cmf_get_asset_url($value);
            }
        }

        return $show_image_url;
    }

    /**
     * 获取一个的的全路径图片
     */
    public static function getOneImageFullUrl($image_url)
    {
        $show_image_url = '';
        if (!empty($image_url)) {
            $image_url_arr = explode(',', $image_url);
            $image_arr = [];
            foreach ($image_url_arr as $key => $value) {
                $image_arr[] = cmf_get_asset_url($value);
            }
            $show_image_url = $image_arr[0];
        }
        return $show_image_url;
    }

    /**
     * 获取编辑时的全路径和半路径
     * $num 1取一维
     */
    static function getEditImageUrl($image_path, $num = 0): array
    {
        $image_url_arr = [];
        if (!empty($image_path)) {
            if ($num == 1) {
                $image_url_arr['show_image'] = cmf_get_image_url($image_path);
                $image_url_arr['image'] = $image_path;
            } else {
                $image_url = explode(',', $image_path);

                foreach ($image_url as $key => $value) {
                    $image_url_arr[$key]['show_image'] = cmf_get_image_url($value);
                    $image_url_arr[$key]['image'] = $value;
                }
            }
        }
        return $image_url_arr;
    }

    /**
     * 生成随机字符串
     */
    public static function randomKeys($length): string
    {
        $pattern = '1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $maxIdx = strlen($pattern) - 1;
        $key = '';
        for ($i = 0; $i < $length; $i++) {
            $key .= $pattern[mt_rand(0, $maxIdx)];
        }
        return $key;
    }

    /**
     * 生成二维码
     */
    public static function getCodeQrImg($scene): string
    {
        require_once root_path() . 'vendor/phpqrcode/phpqrcode.php';

        // 动态二维码与普通附件共用项目专属目录前缀。
        $uploadPrefix = trim((string)env('UPLOAD_PATH_PREFIX', 'qingshanhui'), '/\\');
        if ($uploadPrefix === '') {
            $uploadPrefix = 'qingshanhui';
        }
        $relativeDirectory = $uploadPrefix . '/qr_code/' . date('Ymd');
        $dir = WEB_ROOT . 'upload/' . $relativeDirectory;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = time() . rand(1000, 9999);

        $outfile = $dir . '/' . $filename . '.png';
        $QRcode = new \QRcode();

        //生成png图片
        $QRcode->png($scene, $outfile, 'L', 10, 1, false, 0xFFFFFF, 0x000000);

        $file_path = $relativeDirectory . '/' . $filename . '.png';
        $upload_path = $dir . '/' . $filename . '.png';

        $storage = cmf_get_option('storage');
        $storageType = $storage['type'] ?? 'Local';
        $storageConfig = $storage['storages'][$storageType] ?? [];
        $storageDriver = new Storage($storageType, $storageConfig);
        $storageDriver->upload($file_path, $upload_path);

        // 本地驱动直接保留 public/upload 中的文件，云驱动已复制后可删除临时源文件。
        if ($storageType !== 'Local' && is_file($upload_path)) {
            unlink($upload_path);
        }

        return $file_path;
    }

    /**
     * 阿里云上传文件
     */
    public static function uploadAliOss($local_file_path, $ali_file_path)
    {
        $storage = cmf_get_option('storage');
        $storage = new Storage($storage['type'], $storage['storages'][$storage['type']]);
        $storage->upload($ali_file_path, $local_file_path);

        return true;
    }

    /**
     * 添加总订单
     */
    public static function addOrderLogPay($order_num, $amount, $type = 1, $pay_type = 0)
    {
        $orderModel = new OrderLogModel();
        $data = [];
        $data['type'] = $type;
        $data['order_num'] = $order_num;
        $data['amount'] = $amount;
        $data['pay_type'] = $pay_type;
        $data['create_time'] = time();
        return $orderModel->insertGetId($data);
    }

    /**
     * @notes 添加账户流水记录
     * @param $userId //会员ID
     * @param $changeType //变动类型(需在AccountLogEnum预先定义好)
     * @param $action //变动动作(AccountLogEnum中有定义好常量 1-减少 2-增加)
     * @param $changeAmount //变动数量
     * @param string $associationSn //关联单号(例如：订单号、充值单号、提现单号等)
     * @param string $remark //备注
     * @param array $feature //预留字段，方便存更多其它信息
     * @throws \Exception
     * @author Tab
     * @date 2021/8/4 9:58
     */
    public static function accountLogAdd($userId, $changeType, $action, $changeAmount, $associationSn = '', $remark = '', $feature = [])
    {
        try {
            Db::startTrans();

            // 必须用 SELECT ... FOR UPDATE 锁住用户行：
            // 这是 read-modify-write — 同一用户并发提交时若不在事务里取行锁，
            // 会出现「读到旧值 → 计算 → 各自 UPDATE 覆盖」的丢失更新，最终只有最后一次的 $user->save() 落库。
            // 加锁后，并发的同类调用会在此 SELECT 处阻塞，直到本事务 COMMIT，确保 left_amount 严格链式累加。
            $user = MemberModel::where('id', $userId)->lock(true)->find();
            if (empty($user)) {
                throw new \Exception('查询用户失败');
            }

            $changeObject = AccountLogEnum::getChangeObject($changeType);
            if(!$changeObject) {
                throw new \Exception('获取类型失败');
            }

            //添加删除
            $operationAmount = $action == 1 ? -$changeAmount : $changeAmount;

            $fieldMap = [
                AccountLogEnum::BW => 'user_earnings',
                AccountLogEnum::BNW => 'user_money',
                AccountLogEnum::GROWTH => 'user_growth',
                AccountLogEnum::INTEGRAL => 'user_integral',
            ];

            $field = $fieldMap[$changeObject] ?? null;
            if ($field === null) {
                throw new \Exception('未知账户变动对象: ' . var_export($changeObject, true));
            }

            $left_amount = round($user->$field + $operationAmount, 2);
            $user->$field = $left_amount;
            $user->save();

            $accountLog = new AccountLog();
            $data = [
                'sn' => generate_sn($accountLog, 'sn'),
                'user_id' => $userId,
                'change_object' => $changeObject,
                'change_type' => $changeType,
                'action' => $action,
                'left_amount' => $left_amount,
                'change_amount' => $changeAmount,
                'association_sn' => $associationSn,
                'remark' => $remark,
                'feature' => $feature ? json_encode($feature, JSON_UNESCAPED_UNICODE) : '',
            ];

            $res = $accountLog->create($data);
            if (!$res) {
                throw new \Exception('记录操作失败');
            }

            Db::commit();

            return true;
        } catch(\Exception $e) {
            Db::rollback();

            throw new \Exception($e->getMessage());
        }
    }
}
