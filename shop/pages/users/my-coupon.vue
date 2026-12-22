<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view v-for="item in dataList" :key="item.id">
				<view class="u-w-690 u-h-150  u-rela u-m-30" v-if="item.used == 0">
					<image src="/static/images/coupon-bg.png" class="u-w-690 u-h-150" mode=""></image>
					<view class="u-w-690 u-h-150 u-abso u-abso-l-0 u-abso-t-0 u-flex">
						<view class="u-w-150 u-text-center u-main-c">
							<view class=" u-font-bold">
								<!-- 折扣券显示折扣，其余显示金额 -->
								<block v-if="item.coupon_type == 2">
									<text class="u-font-60">{{ discountValue(item) }}</text>
									<text class="u-font-24">折</text>
								</block>
								<block v-else>
									<text class="u-font-24">￥</text>
									<text class="u-font-60">{{item.amount}}</text>
								</block>
							</view>

						</view>
						<view class="u-w-550 u-p-lr-30 u-flex u-row-between u-main-c">
							<view>
								<view class="u-font-30 u-main-c u-font-bold">满{{item.full_amount}}可用
									<text class="u-font-24 u-m-l-15">[{{item.type_desc}}]</text>
								</view>
								<view class="u-font-24 u-hui u-m-t-10">
									<text>{{item.start_time}}~{{item.end_time}}</text>
								</view>
							</view>
							<u-button size="mini" @click="goPage(item)">立即使用</u-button>
						</view>
					</view>
				</view>
				<view class="u-w-690 u-h-150  u-rela u-m-30" v-else>
					<image src="/static/images/coupon-bg3.png" class="u-w-690 u-h-150" mode=""></image>
					<view class="u-w-690 u-h-150 u-abso u-abso-l-0 u-abso-t-0 u-flex">
						<view class="u-w-150 u-text-center" style="color: #808080;">
							<view class=" u-font-bold">
								<!-- 折扣券显示折扣，其余显示金额 -->
								<block v-if="item.coupon_type == 2">
									<text class="u-font-60">{{ discountValue(item) }}</text>
									<text class="u-font-24">折</text>
								</block>
								<block v-else>
									<text class="u-font-24">￥</text>
									<text class="u-font-60">{{item.amount}}</text>
								</block>
							</view>

						</view>
						<view class="u-w-550 u-p-lr-30 u-flex u-row-between" style="color: #808080;">
							<view>
								<view class="u-font-30 u-font-bold u-w-280 u-line-2">满{{item.full_amount}}可用
								</view>
								<view class="u-font-22 grey u-m-t-15">
									<text>{{item.start_time}}~{{item.end_time}}</text>
								</view>
							</view>
							<image src="/static/images/yishiyong.png" class="u-w-80 u-h-80" v-if="item.used == 1" mode="aspectFill"></image>
							<image src="/static/images/yiguoqi.png" class="u-w-80 u-h-80" v-if="item.used == 2" mode="aspectFill">
							</image>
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
				status: '',
				codeShow: false,
				curItem: {}
			};
		},
		methods: {
			// 折扣券的折扣值，如 7 => 7折、8.5 => 8.5折
			discountValue(item) {
				const discount = Number(item.discount);
				if (discount) return discount;
				// 兜底从后端描述里取（如 "7折" / "满10元享7折"）
				const match = String(item.amount_desc || "").match(/[\d.]+/);
				return match ? Number(match[0]) : "";
			},
			goPage(item) {
				let url = ``
				if (item.type == 1) url = `/pages/index/index`
				if (item.type == 2) url = `/pages/shop/goods-list`
				if (item.type == 4) url = `/pages/server/index`
				if (item.type == 5) url = `/pages/activity/index`
				uni.navigateTo({
					url,
					fail() {
						uni.switchTab({
							url
						})
					}
				})
			},
			async queryList(page) {
				try {
					let res = await this.$u.api.my_coupon({
						page,
						used: this.status
					})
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
		background-color: white;
	}
</style>
