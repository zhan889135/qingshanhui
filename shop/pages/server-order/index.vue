<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true' :auto-scroll-to-top-when-reload="false" :auto-clean-list-when-reload="false">
			<view slot="top">
				<u-tabs :list="tabList" :is-scroll="false" :current="current" @change="tabChange" active-color="#1A6758" font-size="26"></u-tabs>
			</view>
			<view class="card-all" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/server-order/detail?order_num=${item.order_num}&pageType=${pageType}`)">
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
					<text class="u-font-32 u-price-c" v-if="pageType == 1 && Number(item.amount) <= 0">{{item.deduct_point}}积分</text>
					<text class="u-font-32 u-price-c" v-else>￥{{item.amount}}</text>
				</view>
				<view class="u-m-t-30   u-text-right" v-if="item.status == 1 || item.status == 2">
					<u-button size="mini" :custom-style="{width:'120rpx',marginLeft:'30rpx'}" type="info" v-if="item.status == 1 ||item.status == 2" @click="cancel_order(item)">取消订单</u-button>
					<u-button size="mini" :custom-style="{width:'120rpx',marginLeft:'30rpx'}" v-if="item.status == 1" @click="pay(item)">立即支付</u-button>
					<u-button size="mini" :custom-style="{width:'120rpx',marginLeft:'30rpx'}" @click="$u.route(`/pages/server-order/detail?order_num=${item.order_num}&pageType=${pageType}`)"
						v-if="item.status == 2">核销码</u-button>
				</view>
			</view>
		</z-paging>

	</view>
</template>

<script>
	export default {
		data() {
			return {

				tabList: [{
						name: '全部',
						status: ''
					},
					{
						name: '待付款',
						status: 1
					},
					{
						name: '待核销',
						status: 2
					},
					{
						name: '已完成',
						status: 6
					},
					{
						name: '已取消',
						status: 10
					},
				],
				current: 0,
				status: '',
				dataList: [],
				pageType: 1, //1是服务 2是活动
			};
		},
		onLoad(op) {
			this.pageType = op.pageType || 1
			if (op.pageType == 2) {
				uni.setNavigationBarTitle({
					title: '活动订单'
				})
			}
		},
		methods: {
			// 支付
			async pay(item) {
				try {
					let res = await this.$u.api.order_pay({
						order_num: item.order_num,
						type: this.pageType == 1 ? 5 : 4
					})
					this.$u.func.wxappPay({
						payInfo: res.data.data,
						success: (e) => {
							this.$u.func.showToast("支付成功")
							setTimeout(() => {
								this.$refs.paging.reload()
							}, 1000)
						},
						fail: () => {
							this.$u.func.showToast("支付失败")
							setTimeout(() => {
								this.$refs.paging.reload()
							}, 1000)
						}
					})
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			async cancel_order(item) {
				uni.showModal({
					title: '提示',
					content: `确认取消订单吗？`,
					success: async (e) => {
						if (e.confirm) {
							try {
								let params = {
									order_num: item.order_num
								}
								let key = 'cancel_order_service'
								if (this.pageType == 2) key = 'cancel_order_activity'
								let res = await this.$u.api[key](params)
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.$refs.paging.reload()
								}, 1000)
							} catch (e) {
								console.log(e);
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			tabChange(e) {
				this.current = e
				this.status = this.tabList[e].status
				this.$refs.paging.reload()
			},

			async queryList(page) {
				try {
					let params = {
						page,
						status: this.status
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
		}
	}
</script>

<style lang="scss" scoped>
	.default-tab {
		width: 150rpx;
		height: 60rpx;
		font-size: 24rpx;
		color: #333333;
		position: relative;
		display: flex;
		align-items: center;
		justify-content: center;
		background: #F5F5F5;

		.line {
			display: none;
		}
	}

	.active-tab {
		font-size: 24rpx;
		color: #fff;
		background: #6BC7B3;
		border-radius: 40rpx;
	}
</style>