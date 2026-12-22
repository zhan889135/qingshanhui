<template>
	<view class="container">
		<z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true" :auto="false" :auto-scroll-to-top-when-reload="false" :auto-clean-list-when-reload="false" :default-page-size="100">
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
				<view class="u-flex u-flex-wrap">
					<view class="u-flex u-row-center u-m-t-30" style="width: 33%;" v-for="item in dataList" :key="item.id"
						@click="$u.route(`/pages/shop/goods-list?p_cate_id=${curSort}&cate_id=${item.id}&title=${item.cate_name}`)">
						<view class="u-w-138">
							<u-image width="138" height="138" :src="item.image"></u-image>
							<view class="u-m-t-15 u-text-center u-font-26 u-font-bold u-line-1">
								{{item.cate_name}}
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
				sortList: [],
				info: {},
				keyword: '',
				// sortListChild: [],
				// curSortChild: '',
			};
		},
		onLoad() {
			this.get_category()
			this.getBannerList()
			// uni.$on('changeSort', (res) => {
			// 	this.curSort = res.id
			// 	this.$refs.paging.reload()
			// })
			uni.$on('reloadGoods', () => {
				this.$refs.paging.reload()
				this.getUserInfo()
			})
		},
		onShow() {
			let p_cate_id = uni.getStorageSync('p_cate_id') || ''
			if (p_cate_id) {
				this.curSort = p_cate_id
				this.get_category(p_cate_id)
				this.$refs.paging.reload()
			}
			if (this.isLogin) this.getUserInfo()
		},
		onHide() {
			uni.removeStorageSync('p_cate_id')
		},

		methods: {
			goCar() {
				if (!this.$u.func.checkLogin()) return
				uni.navigateTo({
					url: '/pages/shop/car'
				})
			},
			// 一级分类点击（左侧竖排或弹窗）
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
				try {
					let params = {}
					let res = await this.$u.api.get_category(params)
					this.sortList = res.data
					// this.sortListChild = res.data[0]?.children || []
					// this.sortList.unshift({
					// 	id: 0,
					// 	cate_name: '全部'
					// })
					this.curSort = res.data[0].id
					this.$refs.paging.reload()
				} catch (e) {
					console.log(e);
				}
			},
			// 获取商品列表
			async queryList(page, page_size) {
				try {
					let params = {
						page,
						page_size,
						parent_id: this.curSort
					}
					let res = await this.$u.api.get_category(params)
					this.$refs.paging.complete(res.data);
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