<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="card-all u-main-bg u-p-30 white u-flex u-row-between u-font-bold" slot="top">
				<view>
					<view class="u-flex">
						<view class="u-font-32 u-m-r-15">账户积分</view>
						<u-button size="mini" @click="$u.route(`/pages/knowledge/index`)">获取积分</u-button>
						<!-- <view class="u-main-c u-font-24 u-radius-40 u-type-white-bg" style="padding: 8rpx 20rpx;" @click="$u.route(`/pages/knowledge/index`)">获取积分</view> -->
					</view>

					<view class="u-font-42 u-m-t-15">{{userInfo.user_integral}}</view>
				</view>
				<view class="u-main-c u-font-24 u-radius-40 u-type-white-bg" style="padding: 8rpx 20rpx;" @click="$u.route(`/pages/users/points-shop`)">积分商城</view>
			</view>

			<view class="card-p-lr u-font-24">
				<view class="u-p-tb-30 u-flex u-row-between u-border-bottom" v-for="item in dataList" :key="item.id">
					<view class="u-w-500">
						<view class="u-font-bold">{{item.type_desc}}
							<text v-if="item.association_sn">-{{item.association_sn}}</text>
						</view>
						<view class="grey u-m-10">{{item.create_time | date('yy-mm-dd hh:MM')}}</view>
					</view>
					<view class="u-font-30 u-font-bold">{{item.change_amount_desc}}</view>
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
			async queryList(page) {
				try {
					let params = {
						page
					}
					let res = await this.$u.api.get_account_log(params)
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