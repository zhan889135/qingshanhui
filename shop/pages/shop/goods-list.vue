<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' bg-color="#F5F5F5" @query='queryList' :fixed='true'>
			<view class="u-w-750 u-type-white-bg" slot="top">
				<view class="u-p-lr-30">
					<u-search shape="square" placeholder="搜索商品" :show-action="false" height="70" v-model="keyword" @search="$refs.paging.reload()" @clear="$refs.paging.reload()"></u-search>
				</view>
				<!-- <u-tabs :list="tabList" :is-scroll="true" :current="current" @change="tabChange" active-color="#1A6758" font-size="26" name="cate_name" bg-color="rgba(0,0,0,0)"></u-tabs> -->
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
			<view class="u-flex u-row-between u-flex-wrap u-m-lr-30">
				<view class="u-w-334 u-radius-10 u-type-white-bg u-m-t-30" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/shop/goods-detail?id=${item.id}`)">
					<u-image width="334" height="334" :src="item.image"></u-image>
					<view class="u-p-15">
						<view class="u-font-30 u-font-bold u-line-1">{{item.goods_name}}</view>
						<view class="u-flex u-m-t-15 u-line-1">
							<u-tag border-color="#1A6758" bg-color="#ffffff" color="#1A6758" size="mini" :text="tag" class="u-m-r-15" v-for="tag,i in item.tags" :key="i"></u-tag>
						</view>
						<view class="u-flex u-row-between u-m-t-15">
							<view class="u-font-30 u-price-c u-font-bold">
								<text class="u-font-24">价格</text>
								<text>￥{{item.price}}</text>
								<text class="u-font-22 old-price grey u-m-l-10" v-if="item.original_price * 1">{{item.original_price}}</text>
							</view>
							<image src="/static/images/car1.png" class="u-w-40 u-h-40" mode="aspectFill"></image>
						</view>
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
				p_cate_id: '',
				cate_id: '',
				keyword: '',
				sort: '',
				order: 'desc',
			}
		},

		onLoad(op) {
			if (op.cate_id) {
				this.p_cate_id = op.p_cate_id
				this.cate_id = op.cate_id
				uni.setNavigationBarTitle({
					title: op.title
				})
			}
			this.get_category()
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
						p_cate_id: this.p_cate_id,
						cate_id: this.cate_id,
						keyword: this.keyword,
						sort: this.sort
					}
					if (this.sort == 'price') params.order = this.order
					let res = await this.$u.api.get_goods_list(params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
			// 获取商品分类
			async get_category() {
				try {
					let params = {}
					let res = await this.$u.api.get_category(params)
					this.tabList = res.data
					this.tabList.unshift({
						cate_name: '全部',
						id: ''
					})
					if (this.p_cate_id) this.current = this.tabList.findIndex(item => item.id == this.p_cate_id)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			tabChange(e) {
				this.current = e
				this.p_cate_id = this.tabList[e].id
				this.$refs.paging.reload()
			},
		}
	}
</script>

<style lang="scss" scoped>

</style>