<template>
	<view class="container">
		<z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true" :auto="false" :auto-scroll-to-top-when-reload="false" :auto-clean-list-when-reload="false">
			<template slot="top">
				<view class="u-m-lr-30" @click="$u.route(`/pages/shop/goods-list`)">
					<!-- <u-search :show-action="false" height="64" placeholder="搜索商品" shape="square" bg-color="#F5F5F5" v-model="keyword" @search="$refs.paging.reload()"
						@clear="$refs.paging.reload()"></u-search> -->
					<u-search disabled :show-action="false" height="64" placeholder="搜索商品" shape="square" bg-color="#F5F5F5" v-model="keyword"></u-search>
				</view>
			</template>
			<scroll-view class=" u-w-200" scroll-y slot="left" style="height: 100%;background-color: #F5F5F5;">
				<view class="u-text-center u-p-tb-30 u-line-1 u-rela"
					:style="{color:curSort  == item.id ?' #1A6758' : '#000000',fontWeight:curSort  == item.id  ? 'bold' : '',fontsize:curSort  == item.id  ? '28rpx' : '26rpx',background:curSort  == item.id  ? '#fff' : '#F8F8F8'}"
					v-for="item in sortList" :key="item.id" @click="changeSort(item)">
					{{item.cate_name}}
					<view class="u-w-6 u-h-28 u-main-bg u-radius-40 u-abso u-abso-l-0" style="top: calc(50% - 14rpx);" v-if="curSort == item.id"></view>
				</view>
				<view class="u-h-200"></view>
			</scroll-view>
			<view class="u-type-white-bg u-w-550" style="padding: 30rpx 30rpx 0;">
				<u-swiper :list="bannerList" height="210" border-radius="10" @click="adLink($event,bannerList)" bg-color="rgba(0,0,0,0)"></u-swiper>
				<!-- 二级分类区域暂时注释，改为直接展示商品列表 -->
				<!-- <view class="u-flex u-flex-wrap">
					<view class="u-flex u-row-center u-m-t-30" style="width: 33%;" v-for="item in dataList" :key="item.id"
						@click="$u.route(`/pages/shop/goods-list?p_cate_id=${curSort}&cate_id=${item.id}&title=${item.cate_name}`)">
						<view class="u-w-138">
							<u-image width="138" height="138" :src="item.image"></u-image>
							<view class="u-m-t-15 u-text-center u-font-26 u-font-bold u-line-1">
								{{item.cate_name}}
							</view>
						</view>
					</view>
				</view> -->
				<view class="u-flex u-row-between u-flex-wrap">
					<view class="u-w-235 u-m-t-20 u-type-white-bg u-radius-10" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/shop/goods-detail?id=${item.id}`)">
						<u-image width="235" height="235" border-radius="10" :src="item.image"></u-image>
						<view class="u-p-15">
							<view class="u-font-26 u-font-bold u-line-1">{{item.goods_name}}</view>
							<view class="u-flex u-m-t-10 u-line-1">
								<u-tag border-color="#1A6758" bg-color="#ffffff" color="#1A6758" size="mini" :text="tag" class="u-m-r-15" v-for="(tag,i) in item.tags" :key="i"></u-tag>
							</view>
							<view class="u-flex u-row-between u-m-t-10">
								<view>
									<text class="u-font-24 u-price-c u-font-bold">￥{{item.price}}</text>
									<text class="u-font-20 old-price grey u-m-l-5" v-if="item.original_price * 1">{{item.original_price}}</text>
								</view>

								<image src="/static/images/car1.png" class="u-w-36 u-h-36" mode="aspectFill"></image>
							</view>
						</view>
					</view>
				</view>
			</view>
		</z-paging>
		<image src="/static/images/car2.png" class="u-w-100 u-h-100" mode="aspectFill" style="position: fixed;right: 30rpx;bottom: 200rpx;" @click="goCar"></image>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				bannerList: [],
				dataList: [],
				curSort: '',
				categoryRequestId: 0,
				sortList: [],
				info: {},
				keyword: '',
				// sortListChild: [],
				// curSortChild: '',
			};
		},
		onLoad() {
			uni.$on('reloadGoods', () => {
				this.$refs.paging.reload()
				this.getUserInfo()
			})
		},
		onShow() {
			// 商城是常驻标签页，每次显示时按当前账户重新获取可见分类和轮播。
			const categoryId = uni.getStorageSync('p_cate_id')
			if (categoryId) uni.removeStorageSync('p_cate_id')
			this.get_category(categoryId)
			this.getBannerList()
			if (this.isLogin) this.getUserInfo()
		},
		methods: {
			goCar() {
				if (!this.$u.func.checkLogin()) return
				uni.navigateTo({
					url: '/pages/shop/car'
				})
			},
			// 一级分类点击（左侧竖排）
			changeSort(item) {
				this.curSort = item.id;
				this.$refs.paging.reload();
			},
			// 二级分类点击（顶部横向滚动）
			// changeSecondSort(item) {
			// 	this.curSortChild = item.id;
			// 	this.$refs.paging.reload();
			// },
			async getUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo()
					this.$u.vuex('userInfo', res.data)

				} catch (e) {
					this.$u.vuex('userInfo', {})
					this.$u.vuex('isLogin', false)
				}
			},

			// changeSort(item) {
			// 	this.curSort = item.id;
			// 	this.supplier = item.supplier || ''
			// 	this.$refs.paging.reload()
			// 	this.$u.vuex('curCate', '')
			// },
			async getBannerList() {
				try {
					let params = {
						slide_id: 2
					}
					let res = await this.$u.api.find_slide(params)
					this.bannerList = res.data
				} catch (e) {
					console.log(e)
				}
			},
			adLink(e, list) {
				let data = list[e];
				if (!data.url) return
				const categoryPage = '/pages/shop/index';
				if (data.url.indexOf(categoryPage + '?p_cate_id=') === 0) {
					this.get_category(data.url.split('p_cate_id=')[1]);
					return;
				}
				uni.navigateTo({
					url: data.url,
					fail() {
						uni.switchTab({
							url: data.url
						})
					}
				})
			},
			// 获取商品分类
			async get_category(pid) {
				// 丢弃较慢的旧请求，避免覆盖轮播指定的分类。
				const requestId = ++this.categoryRequestId
				try {
					const res = await this.$u.api.get_category()
					if (requestId !== this.categoryRequestId) return
					this.sortList = res.data
					const target = this.sortList.find(item => item.id == pid)
					if (pid && !target) {
						uni.showToast({ title: '轮播关联的商品分类不可用', icon: 'none' })
					}
					// 返回商城时保留可见分类及滚动位置。原分类失效才重选。
					if (!target && this.sortList.some(item => item.id == this.curSort)) return
					const selected = target || this.sortList[0]
					this.dataList = []
					this.curSort = selected ? selected.id : ''
					this.$refs.paging.reload()
				} catch (e) {
					console.log(e);
				}
			},
			// 获取商品列表（右侧直接展示商品列表）
			async queryList(page) {
				// 无可见分类时禁止向列表接口发送空分类条件。
				if (!this.curSort) {
					this.$refs.paging.complete([])
					return
				}
				try {
					let params = {
						page,
						p_cate_id: this.curSort,
						keyword: this.keyword
					}
					let res = await this.$u.api.get_goods_list(params)
					if (params.p_cate_id !== this.curSort) return
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
		}
	}
</script>

<style lang="scss" scoped>
	.container {
		min-height: 100vh;
		background: white;
	}
</style>
