const shop = {
	// 获取商品分类 
	get_category: (params = {}) => uni.$u.post('/wxapp/goods/get_category', params),
	// 获取商品列表 
	get_goods_list: (params = {}) => uni.$u.post('/wxapp/goods/get_goods_list', params),
	// 获取商品详情 
	get_goods_info: (params = {}) => uni.$u.post('/wxapp/goods/get_goods_info', params),
	// 获取评价列表 
	get_comment_list: (params = {}) => uni.$u.post('/wxapp/goods/get_comment_list', params),
	// 加入购物车 
	add_cart: (params = {}) => uni.$u.post('/wxapp/goods/add_cart', params),
	// 我的购物车 
	my_shop_cart: (params = {}) => uni.$u.post('/wxapp/goods/my_shop_cart', params),
	// 操作购物车  
	set_cart: (params = {}) => uni.$u.post('/wxapp/goods/set_cart', params),
}
export default shop