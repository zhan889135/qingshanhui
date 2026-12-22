<?php
declare (strict_types=1);

namespace app\admin\model;

use app\admin\traits\SoftDeleteTrait;

/**
 * @mixin \think\Model
 */
class OrderRefundModel extends BaseModel
{
    protected $name = 'shop_order_refund';
    use SoftDeleteTrait;
    protected $defaultSoftDelete = 0;

    protected $multiImageFields = ['refund_thumb'];

    // ===== 三种售后类型 =====
    public const TYPE_REFUND_ONLY   = 1;  // 仅退款
    public const TYPE_RETURN_REFUND = 2;  // 退货退款
    public const TYPE_EXCHANGE      = 3;  // 换货

    // ===== 售后状态码（cmf_shop_order_refund.status）=====
    public const STATUS_APPLYING         = 1;  // 售后中（用户提交，待商家处置）
    public const STATUS_REFUNDED         = 2;  // 退款成功
    public const STATUS_REFUSED          = 4;  // 已拒绝（用户在售后中申请时拒绝、或买家寄回后拒绝）
    public const STATUS_AGREE_RETURN     = 6;  // 同意退货（请买家寄回）
    public const STATUS_AGREE_EXCHANGE   = 7;  // 同意换货（请买家寄回）
    public const STATUS_BUYER_SHIPPED    = 8;  // 买家已发货（寄回原商品）
    public const STATUS_REFUSE_RETURN    = 10; // 拒绝退货（买家已发货但拒绝退款）
    public const STATUS_REFUSE_EXCHANGE  = 11; // 拒绝换货（买家已发货但拒绝换）
    public const STATUS_ADMIN_RECEIVED   = 12; // 确认收货（商家确认收到买家退回的货）
    public const STATUS_EXCHANGE_DONE    = 14; // 换货完成（商家已寄出新货）
    public const STATUS_CANCELLED        = 20; // 已取消（用户撤销）

    // ===== 动作 =====
    public const ACTION_APPROVE    = 'approve';     // 商家同意
    public const ACTION_REFUSE     = 'refuse';      // 商家拒绝
    public const ACTION_BUYER_SHIP = 'buyerShip';   // 买家已发货（寄回原商品）
    public const ACTION_SHIP_NEW   = 'shipNew';     // 商家寄出新货（仅 type=3）
    public const ACTION_CANCEL     = 'cancel';      // 用户撤销

    /**
     * 三类型售后状态机：纯函数，给出 (type, 当前状态, 动作) 应当抵达的下一个 status，
     * 非法跳转直接抛 InvalidArgumentException。
     *
     *  1 仅退款：
     *      1 → approve → 2     1 → refuse → 4     1 → cancel → 20
     *  2 退货退款：
     *      1 → approve → 6     1 → refuse → 4     1 → cancel → 20
     *      6 → buyerShip → 8
     *      8 → approve → 2     8 → refuse  → 10
     *  3 换货：
     *      1 → approve → 7     1 → refuse → 4     1 → cancel → 20
     *      7 → buyerShip → 8
     *      8 → approve → 12    8 → refuse  → 11
     *      12 → shipNew → 14
     */
    public static function nextStatus(int $type, int $curStatus, string $action): int
    {
        static $table = null;
        if ($table === null) {
            $table = [
                self::TYPE_REFUND_ONLY => [
                    self::STATUS_APPLYING => [
                        self::ACTION_APPROVE => self::STATUS_REFUNDED,
                        self::ACTION_REFUSE  => self::STATUS_REFUSED,
                        self::ACTION_CANCEL  => self::STATUS_CANCELLED,
                    ],
                ],
                self::TYPE_RETURN_REFUND => [
                    self::STATUS_APPLYING => [
                        self::ACTION_APPROVE => self::STATUS_AGREE_RETURN,
                        self::ACTION_REFUSE  => self::STATUS_REFUSED,
                        self::ACTION_CANCEL  => self::STATUS_CANCELLED,
                    ],
                    self::STATUS_AGREE_RETURN => [
                        self::ACTION_BUYER_SHIP => self::STATUS_BUYER_SHIPPED,
                    ],
                    self::STATUS_BUYER_SHIPPED => [
                        self::ACTION_APPROVE => self::STATUS_REFUNDED,
                        self::ACTION_REFUSE  => self::STATUS_REFUSE_RETURN,
                    ],
                ],
                self::TYPE_EXCHANGE => [
                    self::STATUS_APPLYING => [
                        self::ACTION_APPROVE => self::STATUS_AGREE_EXCHANGE,
                        self::ACTION_REFUSE  => self::STATUS_REFUSED,
                        self::ACTION_CANCEL  => self::STATUS_CANCELLED,
                    ],
                    self::STATUS_AGREE_EXCHANGE => [
                        self::ACTION_BUYER_SHIP => self::STATUS_BUYER_SHIPPED,
                    ],
                    self::STATUS_BUYER_SHIPPED => [
                        self::ACTION_APPROVE => self::STATUS_ADMIN_RECEIVED,
                        self::ACTION_REFUSE  => self::STATUS_REFUSE_EXCHANGE,
                    ],
                    self::STATUS_ADMIN_RECEIVED => [
                        self::ACTION_SHIP_NEW => self::STATUS_EXCHANGE_DONE,
                    ],
                ],
            ];
        }

        if (!isset($table[$type][$curStatus][$action])) {
            throw new \InvalidArgumentException(sprintf(
                '非法的售后状态变更: type=%d, from=%d, action=%s',
                $type, $curStatus, $action
            ));
        }
        return $table[$type][$curStatus][$action];
    }

    /**
     * 计算 (curStatus, action, type) 触发的「是否要真正退款给用户」的状态子集：
     *   type=1 status=1 approve → 2 (退)
     *   type=2 status=8 approve → 2 (退)
     * 其余 approve 都不是「立刻打款」，只是改状态等买家发货。
     */
    public static function actionIssuesRefund(int $type, int $curStatus, string $action): bool
    {
        return $action === self::ACTION_APPROVE
            && in_array(
                [$type, $curStatus],
                [[self::TYPE_REFUND_ONLY,   self::STATUS_APPLYING],
                 [self::TYPE_RETURN_REFUND, self::STATUS_BUYER_SHIPPED]],
                true
            );
    }

    public $status_list = [
        1 => [
            'status' => [1],
            'name' => '售后中',
            'color' => 'layui-bg-red'
        ],
        2 => [
            'status' => [2, 6, 7, 8, 12, 14],
            'name' => '已通过',
            'color' => 'layui-bg-cyan'
        ],
        3 => [
            'status' => [4, 10, 11],
            'name' => '已拒绝',
            'color' => 'layui-bg-blue'
        ],
        4 => [
            // 历史笔误：原值 [12] 把「确认收货」误进了「已取消」tab。
            // 数据库里已取消实际是 status=20（见 thinkcmf.sql 的 status 注释）。
            'status' => [20],
            'name' => '已取消',
            'color' => 'layui-bg-green'
        ],
    ];

    public $status_desc_list = [
        1 => [
            'status' => 1,
            'name' => '售后中',
            'color' => 'layui-bg-red'
        ],
        2 => [
            'status' => 2,
            'name' => '退款成功',
            'color' => 'layui-bg-cyan'
        ],
        3 => [
            'status' => 4,
            'name' => '已拒绝',
            'color' => 'layui-bg-blue'
        ],
        4 => [
            'status' => 6,
            'name' => '同意退货',
            'color' => 'layui-bg-green'
        ],
        5 => [
            'status' => 7,
            'name' => '同意换货',
            'color' => 'layui-bg-green'
        ],
        6 => [
            'status' => 8,
            'name' => '买家已发货',
            'color' => 'layui-bg-orange'
        ],
        7 => [
            'status' => 10,
            'name' => '拒绝退款',
            'color' => 'layui-bg-gray'
        ],
        8 => [
            'status' => 11,
            'name' => '拒绝换货',
            'color' => 'layui-bg-gray'
        ],
        9 => [
            'status' => 12,
            'name' => '确认收货',
            'color' => 'layui-bg-green'
        ],
        10 => [
            'status' => 14,
            'name' => '换货完成',
            'color' => 'layui-bg-cyan'
        ],
        11 => [
            'status' => 20,
            'name' => '已取消',
            'color' => 'layui-bg-red'
        ]
    ];

    public function getStatusDescAttr($value, $data)
    {
        $status_desc = '';
        foreach ($this->status_desc_list as $key => $val) {
            if ($val['status'] == $data['status']) {
                $status_desc = $val['name'];
            }
        }
        return $status_desc;
    }

    public function getGoodsListAttr($value, $data)
    {
        // 优先命中 OrderRefundModel::preloadRelations 预加载的明细缓存。
        // 否则回退到原来的 per-row 查询（向后兼容）。
        if (!empty($data['detail_id']) && isset(static::$preloadedDetails[$data['detail_id']])) {
            return [static::$preloadedDetails[$data['detail_id']]];
        }
        return OrderDetailModel::where(['id' => $data['detail_id']])->select()->toArray();
    }

    public function getUserInfoAttr($value, $data)
    {
        if (empty($data['user_id'])) return [];

        if (!empty(static::$preloadedUsers[$data['user_id']])) {
            return static::$preloadedUsers[$data['user_id']];
        }
        return MemberModel::field('id,nickname,avatar,phone')->where(['id' => $data['user_id']])->find();
    }

    /**
     * 预加载缓存：detail_id => 单条明细（getGoodsListAttr 仍返回 1 元素数组以兼容模板）
     *            user_id   => 会员信息
     * 每次进入 preloadRelations() 都先清空再批量回填，避免 FPM 共享 worker 跨请求污染。
     */
    protected static $preloadedDetails = [];
    protected static $preloadedUsers   = [];

    public static function preloadRelations($rows): void
    {
        static::clearPreloadedRelations();

        if ($rows instanceof self) {
            $list = [$rows];
        } elseif ($rows instanceof \think\Paginator) {
            $items = $rows->items();
            $list = $items instanceof \think\Collection ? $items->toArray() : (array)$items;
        } elseif ($rows instanceof \think\Collection) {
            $list = $rows->isEmpty() ? [] : $rows->toArray();
        } elseif (is_array($rows)) {
            $list = $rows;
        } else {
            return;
        }

        $detailIds = [];
        $userIds   = [];
        foreach ($list as $r) {
            $rowData = is_array($r) ? $r : (array)$r;
            if (!empty($rowData['detail_id'])) $detailIds[$rowData['detail_id']] = true;
            if (!empty($rowData['user_id']))   $userIds[$rowData['user_id']] = true;
        }
        $detailIds = array_keys($detailIds);
        $userIds   = array_keys($userIds);
        if (empty($detailIds) && empty($userIds)) return;

        if (!empty($detailIds)) {
            $details = OrderDetailModel::whereIn('id', $detailIds)->select()->toArray();
            foreach ($details as $d) {
                static::$preloadedDetails[$d['id']] = $d;
            }
        }
        if (!empty($userIds)) {
            $users = MemberModel::whereIn('id', $userIds)
                ->field('id,nickname,avatar,phone')->select()->toArray();
            foreach ($users as $u) {
                static::$preloadedUsers[$u['id']] = $u;
            }
        }
    }

    public static function clearPreloadedRelations(): void
    {
        static::$preloadedDetails = [];
        static::$preloadedUsers   = [];
    }

    /**
     * 售后服务中（用户没撤销也没走完）的 status 集合。
     * 这类 status 出现任意一条，cmf_shop_order.refund_status 就应为 1。
     */
    public const IN_PROGRESS_STATUSES = [
        self::STATUS_APPLYING,         // 1: 售后中
        self::STATUS_AGREE_RETURN,     // 6: 同意退货
        self::STATUS_AGREE_EXCHANGE,   // 7: 同意换货
        self::STATUS_BUYER_SHIPPED,    // 8: 买家已发货
        self::STATUS_ADMIN_RECEIVED,   // 12: 确认收货
    ];

    /**
     * 根据 cmf_shop_order_refund 当前 status 分布重算 cmf_shop_order.refund_status，
     * 并把结果写回订单。状态机的所有过渡（同意、拒绝、买家发货、用户撤销、商家发货）
     * 都应在事务里调用本方法。
     *
     *   - 任意「进行中」status → order.refund_status = 1 (售后中)
     *   - 否则若存在已退款 (status=2)：
     *       - 全部明细都已退款 → 2 (已退款，订单关闭由调用方决定)
     *       - 部分明细退款 → 4 (部分退款)
     *   - 否则 → 0 (无售后)
     *
     * 注意：使用 ->lock(true) 强制 current read，避免 REPEATABLE READ 事务里
     * 看不到本事务刚刚 UPDATE 的最新值。
     */
    public static function refreshOrderRefundStatus(string $orderNum): int
    {
        // 走 cmf_shop_order_refund 的索引 idx_order_num（schema 已加）。
        // ->lock(true) 同时强行读最新版本，避免 MVCC 看不到本次 UPDATE。
        $refundStatuses = self::where(['order_num' => $orderNum])->lock(true)->column('status');

        $hasInProgress = false;
        $refundedCount = 0;
        foreach ($refundStatuses as $s) {
            $s = (int)$s;
            if (in_array($s, self::IN_PROGRESS_STATUSES, true)) {
                $hasInProgress = true;
            }
            if ($s === self::STATUS_REFUNDED) {
                $refundedCount++;
            }
        }

        if ($hasInProgress) {
            return 1;
        }
        if ($refundedCount > 0) {
            $detailCount = OrderDetailModel::where(['order_num' => $orderNum])->count();
            return $refundedCount >= $detailCount ? 2 : 4;
        }
        return 0;
    }
}
