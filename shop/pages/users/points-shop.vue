<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="card-all u-main-bg u-p-30 white  u-font-bold" slot="top">
				<view class="u-flex u-row-between">
					<view class="u-flex u-w-450">
						<u-avatar size="88" :src="userInfo.avatar"></u-avatar>
						<view class="u-font-32 u-font-bold u-m-l-15">{{userInfo.nickname}}</view>
					</view>
					<view class="u-main-c u-font-24 u-radius-40 u-type-white-bg" style="padding: 8rpx 20rpx;" @click="$u.route(`/pages/users/exchange-history`)">兑换记录</view>
				</view>
				<view class=" u-m-t-30 u-flex u-row-between">
					<view class="u-w-300 u-text-center" @click="$u.route(`/pages/users/my-points`)">
						<view class="u-font-24 u-font-bold">积分<u-icon name="arrow-right"></u-icon> </view>
						<view class="u-font-32 u-m-t-15">{{userInfo.user_integral}}</view>
					</view>
					<view class="u-w-1 u-h-80 u-type-white-bg"></view>
					<view class="u-w-300 u-text-center" @click="$u.route(`/pages/users/my-coupon`)">
						<view class="u-font-24 u-font-bold">优惠券<u-icon name="arrow-right"></u-icon></view>
						<view class="u-font-32 u-m-t-15">{{userInfo.coupon_count}}</view>
					</view>
				</view>
			</view>

			<view class="u-flex u-row-between u-flex-wrap u-m-30">
				<view class="u-w-334 u-m-b-30 u-type-white-bg u-radius-10" v-for="item in dataList" :key="item.id">
					<u-image width="334" height="334" src="/static/images/yhq.png"></u-image>
					<view class="u-p-15">
						<view class="u-font-28 u-font-bold u-line-1">{{item.name}}</view>
						<view class="u-m-t-15 u-font-22 u-hui">
							{{item.start_time}}至{{item.end_time}}
						</view>
						<view class="u-font-22 u-m-t-15">
							<text class="u-m-r-15">{{item.type_desc}}</text>
							<text class="orange">满￥{{item.full_amount}}减￥{{item.amount}}
							</text>
						</view>
						<view class="u-m-t-15 u-flex u-row-between">
							<view class="u-font-28 u-price-c u-font-bold">
								{{item.point}}积分
							</view>
							<u-button size="mini" @click="select_coupon(item)">兑换</u-button>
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
				dataList: [],
			};
		},
		methods: {
			select_coupon(item) {
				uni.showModal({
					title: '温馨提示',
					content: `确认兑换 ${item.name} 优惠券吗?`,
					success: async (e) => {
						if (e.confirm) {
							try {
								let params = {
									id: item.id
								}
								let res = await this.$u.api.select_coupon(params)
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.getUserInfo()
								}, 1000)
							} catch (e) {
								console.log(e);
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			async getUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo();
					this.$u.vuex("userInfo", res.data);
				} catch (e) {
					console.log(e);
					this.$u.vuex("userInfo", {});
					this.$u.vuex("isLogin", false);
				}
			},
			async queryList(page) {
				try {
					let params = {
						page,
						get_type: 2
					}
					let res = await this.$u.api.get_coupon_list(params)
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

</style>