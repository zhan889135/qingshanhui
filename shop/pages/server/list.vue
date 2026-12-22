<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' bg-color="#F5F5F5" @query='queryList' :fixed='true'>
			<view class="u-w-750 u-type-white-bg" slot="top">
				<view class="u-p-lr-30">
					<u-search shape="square" placeholder="搜索商品" :show-action="false" height="70" v-model="keyword" @search="$refs.paging.reload()" @clear="$refs.paging.reload()"></u-search>
				</view>
				<view class="u-flex u-m-t-30 u-row-between u-font-26 u-m-30">
					<view :style="{color:sort == ''? '#1A6758' : '#666666'}" @click="changeOrder('')">综合排序</view>
					<view :style="{color:sort == 'sales'? '#1A6758' : '#666666'}" @click="changeOrder('sales')">销量</view>
					<view :style="{color:sort == 'new'? '#1A6758' : '#666666'}" @click="changeOrder('new')">新品</view>
					<view class="u-flex" :style="{color:(sort == 'price')? '#1A6758' : '#666666'}" @click="changeOrder('price')">
						<text>价格</text>
						<image src="/static/images/paixu1.png" class="u-w-20 u-h-20 u-m-l-10" mode="aspectFill" v-if="order == 'desc' && sort == 'price'"></image>
						<image src="/static/images/paixu2.png" class="u-w-20 u-h-20 u-m-l-10" mode="aspectFill" v-else-if="order == 'asc' && sort == 'price'"></image>
						<image src="/static/images/paixu.png" class="u-w-20 u-h-20 u-m-l-10" mode="aspectFill" v-else></image>
					</view>
				</view>
			</view>
			<view class="card-all u-flex" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/server/detail?id=${item.id}`)">
				<u-image width="180" height="180" border-radius="10" :src="item.image"></u-image>
				<view class="u-m-l-15 u-h-180 u-flex-c-c u-w-450">
					<view class="u-font-28 u-font-bold u-line-1">{{item.name}}</view>
					<view class="u-flex u-m-t-15 u-line-1">
						<u-tag border-color="#1A6758" bg-color="#ffffff" color="#1A6758" size="mini" :text="tag" class="u-m-r-15" v-for="tag,i in item.tag" :key="i"></u-tag>
					</view>
					<view class="u-flex u-row-between">
						<!-- <view class="u-font-28 u-price-c u-font-bold">￥{{item.price}}<text>/人</text></view> -->
						<view class="u-font-28 u-price-c u-font-bold " v-if="item.pay_type != 2">￥{{ item.price }}</view>
						<view class="u-font-28 u-price-c u-font-bold " v-if="item.pay_type == 2">{{ item.point }}积分</view>
						<u-button size="mini" shape="square" @click="$u.route(`/pages/server/detail?id=${item.id}`)">立即下单</u-button>
					</view>
				</view>
			</view>
		</z-paging>

	</view>
</template>

<script>
	export default {
		data() {
			return {
				tabList: [],
				current: 0,
				status: '',
				dataList: [],
				cate_id: '',
				keyword: '',
				sort: '',
				order: 'desc',
			}
		},

		onLoad(op) {
			if (op.cate_id) {
				this.cate_id = op.cate_id
				uni.setNavigationBarTitle({
					title: op.title
				})
			}
			// this.get_category()
		},
		methods: {
			changeOrder(sort) {
				this.sort = sort
				if (sort == 'price') {
					this.order = (this.order == 'desc') ? 'asc' : 'desc'
				}
				this.$refs.paging.reload()
			},
			// 获取商品列表
			async queryList(page) {
				try {
					let params = {
						page,
						cate_id: this.cate_id,
						keyword: this.keyword,
						sort: this.sort
					}
					let res = await this.$u.api.get_list_service(params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
			// 获取商品分类
			// async get_category() {
			// 	try {
			// 		let params = {}
			// 		let res = await this.$u.api.get_category(params)
			// 		this.tabList = res.data
			// 		this.tabList.unshift({
			// 			cate_name: '全部',
			// 			id: ''
			// 		})
			// 		if (this.cate_id) this.current = this.tabList.findIndex(item => item.id == this.cate_id)
			// 	} catch (e) {
			// 		console.log(e);
			// 		this.$u.toast(e.msg)
			// 	}
			// },
			// tabChange(e) {
			// 	this.current = e
			// 	this.cate_id = this.tabList[e].id
			// 	this.$refs.paging.reload()
			// },
		}
	}
</script>

<style lang="scss" scoped>

</style>