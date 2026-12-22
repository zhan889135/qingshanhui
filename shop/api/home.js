const home = {
	// 获取轮播图 
	find_slide: (params = {}) => uni.$u.post('/wxapp/public/find_slide', params),
	// 获取协议
	get_agreement: (params = {}) => uni.$u.post('/wxapp/public/get_agreement', params),
	// 签到信息
	sign_info: (params = {}) => uni.$u.post('/wxapp/sign/sign_info', params),
	// 签到  
	sign: (params = {}) => uni.$u.post('/wxapp/sign/sign', params),
	// 获取优惠券;列表 
	get_coupon_list: (params = {}) => uni.$u.post('/wxapp/order/get_coupon_list', params),
	// 领取兑换优惠券 
	select_coupon: (params = {}) => uni.$u.post('/wxapp/order/select_coupon', params),
	// 新人优惠券（只返回待领取的）
	newcomer_coupon_list: (params = {}) => uni.$u.post('/wxapp/order/newcomer_coupon_list', params),
	// 一键领取全部新人优惠券
	newcomer_coupon_receive_all: (params = {}) => uni.$u.post('/wxapp/order/newcomer_coupon_receive_all', params),
	// 意见反馈 
	submit_feedback: (params = {}) => uni.$u.post('/wxapp/feedback/submit_feedback', params),
	// 获取文章列表 
	get_article_list: (params = {}) => uni.$u.post('/wxapp/user/get_article_list', params),
	// 文章详情 
	get_article_info: (params = {}) => uni.$u.post('/wxapp/user/get_article_info', params),
	// 获取视频列表 
	get_video_list: (params = {}) => uni.$u.post('/wxapp/video/get_video_list', params),
	// 获取视频详情 
	get_video_info: (params = {}) => uni.$u.post('/wxapp/video/get_video_info', params),



	/* 
	 服务相关
	 */
	// 获取服务分类 
	get_category_service: (params = {}) => uni.$u.post('/wxapp/service/get_category', params),
	// 获取服务列表
	get_list_service: (params = {}) => uni.$u.post('/wxapp/service/get_list', params),
	// 获取服务详情 
	get_info_service: (params = {}) => uni.$u.post('/wxapp/service/get_info', params),
	// 服务下单金额计算
	get_order_page_service: (params = {}) => uni.$u.post('/wxapp/service/get_order_page', params),
	// 创建服务订单 
	create_order_service: (params = {}) => uni.$u.post('/wxapp/service/create_order', params),
	// 我的服务订单 
	my_order_list_service: (params = {}) => uni.$u.post('/wxapp/service/my_order_list', params),
	// 服务订单详情  
	order_info_service: (params = {}) => uni.$u.post('/wxapp/service/order_info', params),
	// 取消服务订单  
	cancel_order_service: (params = {}) => uni.$u.post('/wxapp/service/cancel_order', params),
	// 评价服务订单 
	order_comment_service: (params = {}) => uni.$u.post('/wxapp/service/order_comment', params),
	//服务核销订单  
	verify_order_service: (params = {}) => uni.$u.post('/wxapp/service/verify_order', params),
	// 记录浏览时长
	update_view_log: (params = {}) => uni.$u.post('/wxapp/video/update_view_log', params),
	// 获取首页排序导航 
	get_navs: (params = {}) => uni.$u.post('/wxapp/public/get_navs', params),
	/* 
	 活动相关
	 */
	// 获取活动分类 
	get_category_activity: (params = {}) => uni.$u.post('/wxapp/activity/get_category', params),
	// 获取活动列表 
	get_list_activity: (params = {}) => uni.$u.post('/wxapp/activity/get_list', params),
	// 获取活动详情 
	get_info_activity: (params = {}) => uni.$u.post('/wxapp/activity/get_info', params),
	// 活动下单金额计算 
	get_order_page_activity: (params = {}) => uni.$u.post('/wxapp/activity/get_order_page', params),
	// 创建活动订单 get_order_page
	create_order_activity: (params = {}) => uni.$u.post('/wxapp/activity/create_order', params),
	// 我的活动订单 
	my_order_list_activity: (params = {}) => uni.$u.post('/wxapp/activity/my_order_list', params),
	// 活动订单详情 
	order_info_activity: (params = {}) => uni.$u.post('/wxapp/activity/order_info', params),
	// 取消活动订单
	cancel_order_activity: (params = {}) => uni.$u.post('/wxapp/activity/cancel_order', params),
	//活动核销订单 
	verify_order_activity: (params = {}) => uni.$u.post('/wxapp/activity/verify_order', params),
}
export default home