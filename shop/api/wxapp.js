const wxapp = {
	// 小程序授权登录
	wxappLogin: (params = {}) => uni.$u.post('/Index/wxappLogin', params),
	// 小程序授权手机号登录
	decryptPhone: (params = {}) => uni.$u.post('/wxapp/public/wx_app_phone', params),

	// 公众号获取签名
	getSignPackage: (params = {}) => uni.$u.post('/WechatScript/getSignPackage', params),

	// 配置信息
	findSetting: (params = {}) => uni.$u.post('/wxapp/public/find_setting', params),

	// 获取用户信息
	getUserInfo: (params = {}) => uni.$u.post('/wxapp/user/get_user_info', params),
	// 更新用户信息
	updateMember: (params = {}) => uni.$u.post('/wxapp/user/update_user', params),
	// 获取小程序二维码 
	wx_qrcode: (params = {}) => uni.$u.post('/wxapp/public/wx_qrcode', params),
	// 账户流水 
	get_account_log: (params = {}) => uni.$u.post('/wxapp/user/get_account_log', params),
	// 我的优惠券 
	my_coupon: (params = {}) => uni.$u.post('/wxapp/order/my_coupon', params),
	// 积分兑换记录 
	exchange_record: (params = {}) => uni.$u.post('/wxapp/order/exchange_record', params),
	// 获取我的团队 
	get_team_list: (params = {}) => uni.$u.post('/wxapp/user/get_team_list', params),
	// 获取团队订单记录 
	get_team_order: (params = {}) => uni.$u.post('/wxapp/user/get_team_order', params),
}
export default wxapp