<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-flex u-row-between u-m-30 u-type-white-bg u-radius-5" slot="top">
				<view :class="{'default-item':1,'active-item':pageType == item.pageType}" v-for="item in tabList" :key="item.pageType" @click="changeTab(item)">
					{{item.name}}
				</view>
			</view>
			<view class="card-all" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/server-order/detail?order_num=${item.order_num}&pageType=${pageType}&isWriteOff=1`)">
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
		</z-paging>

	</view>
</template>

<script>
	export default {
		data() {
			return {
				pageType: 1,
				tabList: [{
					name: '服务订单',
					pageType: 1
				}, {
					name: '活动订单',
					pageType: 2
				}],
				dataList: [],
			};
		},
		methods: {
			async queryList(page) {
				try {
					let params = {
						page,
						status: this.status,
						type: 2
					}
					let key = 'my_order_list_service'
					if (this.pageType == 2) key = 'my_order_list_activity'
					let res = await this.$u.api[key](params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
			changeTab(e) {
				this.pageType = e.pageType
				this.$refs.paging.reload()
			},
		}
	}
</script>

<style lang="scss" scoped>
	.default-item {
		width: 345rpx;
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