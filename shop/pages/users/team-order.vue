<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-flex u-row-between u-m-30 u-type-white-bg u-radius-5" slot="top">
				<view :class="{'default-item':1,'active-item':type == item.type}" v-for="item in tabList" :key="item.type" @click="changeTab(item)">
					{{item.name}}
				</view>
			</view>
			<template v-if="type == 1">
				<!-- @click="$u.route(`/pages/order/detail?order_num=${item.order_num}`)" -->
				<view class="card-all" v-for="item in dataList" :key="item.id">
					<view class="u-flex u-row-between u-p-b-30 u-border-bottom">
						<view class="u-font-24 u-font-bold u-flex">
							<text>{{item.order_num}}</text>
						</view>
						<view class="u-font-24 u-main-c">{{item.status_desc}}</view>
					</view>
					<view class="u-flex u-col-top u-m-t-30" v-for="goods in item.goods_list" :key="goods.id">
						<u-image :src="goods.image" mode="aspectFill" width="140" height="140" border-radius="10" class="u-shrink-no">
						</u-image>
						<view class="u-m-l-20 u-w-470 u-flex-c-c u-h-140 ">
							<view class="u-flex u-row-between">
								<view class="u-font-26 u-font-bold u-flex u-row-between  u-line-1" :style="{width:goods.refund_status ? '280rpx' : '400rpx'}">
									{{goods.goods_name}}
								</view>
								<view class="u-font-22 u-hui" v-if="goods.status">{{goods.status_text}}
								</view>
							</view>
							<text class=" u-font-22 u-hui">{{goods.sku_value || ''}}</text>

							<view class="u-font-26  u-flex u-row-between u-width-100">
								<view class="u-font-bold">￥{{goods.one_price}}</view>
								<text class="u-font-22 grey">x{{goods.count}}</text>
								<!-- <u-button type="info" size="mini" :custom-style="{color:'#999',border:'1rpx solid #999'}"
									@click="$u.route(`pages/order/refund?order_num=${item.order_num}&goodsId=${goods.id}`)" v-if="item.pay_time && isShop == 0">售后管理</u-button> -->
							</view>
						</view>
					</view>
					<view class="u-p-t-30 u-border-top  u-m-t-30 u-text-right">
						<text class="u-font-24 u-m-r-15">共{{getCount(item)}}件商品</text>
						<text class="u-font-24 grey">合计：</text>
						<text class="u-font-24 u-main-c">￥</text>
						<text class="u-font-32 u-main-c u-font-bold">{{item.amount || item.refund_amount}}</text>
					</view>
				</view>
			</template>
			<template v-if="type == 2 || type == 3">
				<!--  @click="$u.route(`/pages/server-order/detail?order_num=${item.order_num}&pageType=${type-1}`)" -->
				<view class="card-all" v-for="item in dataList" :key="item.id">
					<view class="u-flex u-row-between u-font-24">
						<view class=" u-font-bold">{{item.order_num}}</view>
						<view :class="{'u-main-c':item.status <= 2,'u-hui':item.status > 2}">{{item.status_desc}}</view>
					</view>
					<view class="u-flex u-m-t-30">
						<u-image width="140" height="140" border-radius="10" :src="item.image"></u-image>
						<view class="u-h-140 u-m-l-15 u-flex-c-c u-w-480">
							<view class="u-font-28 u-font-bold">{{item.name}}</view>
							<view class="u-flex u-font-24 u-main-c">
								<u-icon name="account" size="26"></u-icon>
								<text class="u-m-l-15 ">{{item.order_user_count}}人</text>
							</view>
						</view>
					</view>
					<view class="u-m-t-30 u-p-t-30 u-border-top u-text-right u-font-24">
						<text>合计：</text>
						<text class="u-font-32 u-price-c">￥{{item.amount}}</text>
					</view>
				</view>
			</template>
		</z-paging>

	</view>
</template>

<script>
	export default {
		data() {
			return {
				type: 1,
				tabList: [{
					name: '商城订单',
					type: 1
				}, {
					name: '服务订单',
					type: 2
				}, {
					name: '活动订单',
					type: 3
				}],
				user_id: '',
				dataList: [],
			};
		},
		onLoad(op) {
			this.user_id = op.user_id
		},
		methods: {
			getCount(item) {
				let num = 0
				item.goods_list.forEach(e => {
					num += e.count
				})
				return num
			},
			async queryList(page) {
				try {
					let params = {
						page,
						user_id: this.user_id,
						type: this.type
					}
					let key = 'get_team_order'
					// if (this.type == 1) key = 'get_order_list'
					// if (this.type == 2) key = 'my_order_list_service'
					// if (this.type == 3) key = 'my_order_list_activity'
					let res = await this.$u.api[key](params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
			changeTab(e) {
				this.type = e.type
				this.$refs.paging.reload()
			},
		}
	}
</script>

<style lang="scss" scoped>
	.default-item {
		width: 230rpx;
		height: 88rpx;
		border-radius: 10rpx;
		font-size: 32rpx;
		display: flex;
		align-items: center;
		justify-content: center;
	}

	.active-item {
		background: #1A6758;
		color: #ffffff;
	}
</style>