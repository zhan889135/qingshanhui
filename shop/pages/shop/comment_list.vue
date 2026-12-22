<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList'>

			<view class="u-m-30 u-p-b-30 u-border-bottom" v-for="item,i in dataList" :key="i">
				<view class="u-flex u-row-between">
					<view class="u-flex">
						<u-avatar size="77" :src="item.user_info.avatar"></u-avatar>
						<view class="u-h-77 u-flex-c-c u-m-l-15">
							<view class="u-font-30 u-font-bold">{{item.user_info.nickname}}</view>
							<view class="u-font-22 u-hui">{{item.create_time | date('yy-mm-dd')}}</view>
						</view>
					</view>
					<u-rate :count="5" :value="item.point" active-color="#FD6600" size="28" disabled></u-rate>
				</view>
				<view class=" u-font-26 u-m-t-20" style="padding-left: 92rpx;">
					{{item.content}}
				</view>
				<view class="  u-m-t-20 u-flex u-flex-wrap" v-if="item.thumb && item.thumb[0]" style="padding-left: 92rpx;">
					<view class=" u-m-b-20" style="width: 33%;" v-for="img,index in item.thumb" :key="index" @click="previewImage(item.thumb,index)">
						<!-- <u-image :src="img" width="150" height="150" border-radius="10"></u-image> -->
						<image :src="img" mode="aspectFill" class="u-w-180 u-h-180 u-radius-5"></image>
					</view>
				</view>
			</view>

		</z-paging>

		<!-- 		<view class="u-m-t-80 u-p-t-80 u-flex u-row-center" v-else>
			<u-empty text="暂无评论" mode="list"></u-empty>
		</view> -->
	</view>
</template>

<script>
	export default {
		data() {
			return {

				info: {},

				id: '',
				dataList: []
			};
		},
		onLoad(op) {
			this.id = op.id
		},

		methods: {
			previewImage(urls, current) {
				console.log(urls);
				console.log(current);
				uni.previewImage({
					urls,
					current
				})
			},
			async queryList(page) {
				try {
					let params = {
						page,
						goods_id: this.id
					}
					let res = await this.$u.api.get_comment_list(params)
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
		// padding-bottom: 130rpx;
		min-height: 100vh;
		background-color: white;
	}
</style>