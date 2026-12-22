<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\model\CommonModel;
use app\admin\model\GiftLogModel;
use app\admin\model\SignModel;
use think\facade\Db;
use think\facade\Log;

/**
 * 小程序签到
 *
 * 签到积分奖励在后台 AppInfo 签到设置 tab 内配置（set_config）：
 *   sign_point         每日签到积分
 *   sign_bonus{1,2,3}_day/point  连续签到 3 档奖励（达到第3档后循环执行奖励）
 */
class SignController extends AuthController
{
    /**
     * @OA\Get(
     *     tags={"签到"},
     *     summary="签到信息（年月筛选，默认当月）",
     *     path="/wxapp/sign/sign_info",
     *     @OA\Parameter(name="year", in="query", description="年(默认当前年)", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="month", in="query", description="月(默认当前月)", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function sign_info()
    {
        $this->checkAuth();
        $year = (int)$this->request->param('year', date('Y'));
        $month = (int)$this->request->param('month', date('n'));

        $month_start = mktime(0, 0, 0, $month, 1, $year);
        $days_in_month = date('t', $month_start);
        $month_end = $month_start + $days_in_month * 86400;

        $model = new SignModel();

        //当月签到日期集合
        $signed = $model->where(['user_id' => $this->user_id])
            ->where('sign_date', '>=', $month_start)
            ->where('sign_date', '<', $month_end)
            ->column('sign_date');
        $signed_set = array_flip($signed);

        $days = [];
        for ($d = 1; $d <= $days_in_month; $d++) {
            $day_ts = $month_start + ($d - 1) * 86400;
            $days[] = [
                'day'     => $d,
                'is_sign' => isset($signed_set[$day_ts]) ? 1 : 0,
            ];
        }

        //累计签到天数
        $total_days = $model->where(['user_id' => $this->user_id])->count();

        //连续签到天数：取最近一次签到（今日或昨日）的连续值，达到第3档后已循环
        $continuous_days = 0;
        $today_ts = strtotime(date('Y-m-d'));
        $yesterday_ts = strtotime('-1 day', $today_ts);
        $last = $model->where(['user_id' => $this->user_id])->order('sign_date desc')->find();
        if (!empty($last) && in_array($last['sign_date'], [$today_ts, $yesterday_ts], true)) {
            $continuous_days = (int)$last['consecutive'];
        }

        $config = $this->signConfig();

        $data = [
            'year'            => $year,
            'month'           => $month,
            'days'            => $days,
            'total_days'      => $total_days,
            'continuous_days' => $continuous_days,
            'today_signed'    => isset($signed_set[$today_ts]) ? 1 : 0,
            'sign_point'      => $config['sign_point'],
            'bonus'           => $config['bonus'],
        ];

        $this->success('获取成功', $data);
    }

    /**
     * @OA\Post(
     *     tags={"签到"},
     *     summary="签到（每日签到积分 + 连续签到档位奖励）",
     *     path="/wxapp/sign/sign",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function sign()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $model = new SignModel();

            $today_ts = strtotime(date('Y-m-d'));
            $yesterday_ts = strtotime('-1 day', $today_ts);

            //今日是否已签到
            $today_info = $model->where(['user_id' => $this->user_id, 'sign_date' => $today_ts])->find();
            if (!empty($today_info)) {
                $this->error('今日已签到');
            }

            //取最近一次签到
            $last = $model->where(['user_id' => $this->user_id])->order('sign_date desc')->find();

            //计算连续签到天数（达到第3档天数后循环，重新从1开始）
            $config = $this->signConfig();
            if (empty($last)) {
                $consecutive = 1;
            } elseif ($last['sign_date'] == $yesterday_ts) {
                $last_bonus_day = (int)$config['bonus'][2]['day'];
                $consecutive = $last['consecutive'] >= $last_bonus_day ? 1 : $last['consecutive'] + 1;
            } else {
                $consecutive = 1;
            }

            //奖励计算：每日基础积分 + 连续签到档位奖励
            $sign_point = $config['sign_point'];
            $bonus = 0;
            foreach ($config['bonus'] as $b) {
                if ($consecutive == (int)$b['day']) {
                    $bonus = (int)$b['point'];
                    break;
                }
            }
            $total_point = round($sign_point + $bonus);

            try {
                Db::startTrans();

                $res = $model->create([
                    'user_id'     => $this->user_id,
                    'sign_date'   => $today_ts,
                    'consecutive' => $consecutive,
                    'point'       => $total_point,
                ]);
                if (!$res) throw new \Exception('签到失败');

                //发放积分（唯一索引 user_id+sign_date 防并发重复签到）
                CommonModel::accountLogAdd($this->user_id, AccountLogEnum::INTEGRAL_INC_SIGN, AccountLogEnum::INC, $total_point);

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }

            //累计签到达标自动赠送优惠券（失败不阻断签到）
            try {
                (new GiftLogModel())->checkSignGift($this->user_id);
            } catch (\Throwable $e) {
                Log::write('签到达标赠送优惠券异常: ' . $e->getMessage(), 'gift');
            }

            $this->success("签到成功，获得{$total_point}积分，明日别忘了来签到哦", [
                'consecutive' => $consecutive,
                'sign_point'  => $sign_point,
                'bonus'       => $bonus,
                'point'       => $total_point,
            ]);
        } else {
            $this->error('非法操作');
        }
    }

    /**
     * 签到配置：每日基础积分 + 3档连续奖励
     */
    private function signConfig(): array
    {
        $set_config = cmf_get_option('set_config');

        $sign_point = (int)($set_config['sign_point'] ?? 5);

        $bonus = [
            ['day' => (int)($set_config['sign_bonus1_day'] ?? 3),  'point' => (int)($set_config['sign_bonus1_point'] ?? 10)],
            ['day' => (int)($set_config['sign_bonus2_day'] ?? 7),  'point' => (int)($set_config['sign_bonus2_point'] ?? 30)],
            ['day' => (int)($set_config['sign_bonus3_day'] ?? 30), 'point' => (int)($set_config['sign_bonus3_point'] ?? 100)],
        ];

        return ['sign_point' => $sign_point, 'bonus' => $bonus];
    }
}
