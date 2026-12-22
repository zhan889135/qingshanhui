const exchange = {
	// 我的兑换券
	exchange_my_list: (params = {}) => uni.$u.post('/wxapp/exchange/my_list', params),
	// 兑换券详情（含可兑换对象信息）
	exchange_detail: (params = {}) => uni.$u.post('/wxapp/exchange/detail', params),
	// 使用兑换券兑换（生成0元订单，兑换后不可取消/退款）
	exchange_use: (params = {}) => uni.$u.post('/wxapp/exchange/use', params),
	// 可转赠的下级普通用户（分销员）
	exchange_sub_member_list: (params = {}) => uni.$u.post('/wxapp/exchange/sub_member_list', params),
	// 转赠兑换券给名下普通用户（分销员）
	exchange_send: (params = {}) => uni.$u.post('/wxapp/exchange/send', params),
}
export default exchange
