const order = {
	// 编辑地址 
	post_address_data: (params = {}) => uni.$u.post('/wxapp/order/post_address_data', params),
	// 获取地址信息 
	get_address_info: (params = {}) => uni.$u.post('/wxapp/order/get_address_info', params),
	// 获取省市区 
	get_area: (params = {}) => uni.$u.post('/wxapp/public/get_area', params),
	// 获取商城订单支付信息
	get_order_page: (params = {}) => uni.$u.post('/wxapp/order/get_order_page', params),
	// 创建商城订单 
	create_shop_order: (params = {}) => uni.$u.post('/wxapp/order/create_shop_order', params),
	// 获取能使用的优惠券
	get_can_use_coupon: (params = {}) => uni.$u.post('/wxapp/order/get_can_use_coupon', params),
	// 支付 
	order_pay: (params = {}) => uni.$u.post('/wxapp/pay/order_pay', params),
	// 获取我的订单 
	get_order_list: (params = {}) => uni.$u.post('/wxapp/order/get_order_list', params),
	// 获取订单详情 
	get_order_info: (params = {}) => uni.$u.post('/wxapp/order/get_order_info', params),
	// 取消订单  
	cancel_order: (params = {}) => uni.$u.post('/wxapp/order/cancel_order', params),
	// 确认收获 
	confirm_order: (params = {}) => uni.$u.post('/wxapp/order/confirm_order', params),
	// 订单物流详情 
	get_order_express: (params = {}) => uni.$u.post('/wxapp/order/get_order_express', params),
	// 评价订单 
	add_comment_order: (params = {}) => uni.$u.post('/wxapp/order/order_comment', params),
	// 获取售后订单详情 
	refund_order_info: (params = {}) => uni.$u.post('/wxapp/order/refund_order_info', params),
	// 获取快递公司列表 
	get_express_list: (params = {}) => uni.$u.post('/wxapp/order/get_express_list', params),
	// 换货上传物流信息 
	order_refund_express: (params = {}) => uni.$u.post('/wxapp/order/order_refund_express', params),
	// 获取售后订单列表 
	refund_order_list: (params = {}) => uni.$u.post('/wxapp/order/refund_order_list', params),

}
export default order