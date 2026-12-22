<template>
	<view class="container">
		<z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true">
			<view class="u-type-white-bg">
				<video :src="info.video" class="u-w-750" autoplay></video>
				<view class="u-p-30">
					<view class="u-font-28 u-font-bold">{{ info.title }}</view>
					<view class="u-m-t-30 u-font-24 u-white-space">
						{{ info.intro }}
					</view>
				</view>
			</view>
			<view class="u-p-30 u-type-white-bg u-m-t-30">
				<text class="u-font-26 u-font-bold" style="border-bottom: 10rpx solid #1a6758">其它视频</text>
				<view class="u-flex u-flex-wrap u-row-between u-m-t-30">
					<view class="u-w-334 u-rela u-m-b-30" v-for="item in dataList" :key="item.id" @click="changeVideo(item)">
						<view class="u-w-334 u-h-200 u-rela u-radius-10">
							<image :src="item.image" class="u-w-334 u-h-200" mode="aspectFill"></image>
							<image src="/static/images/play.png" class="u-w-46 u-h-46 u-abso-center" mode="aspectFill"></image>
						</view>
						<view class="u-m-t-15 u-font-24 u-font-bold">
							{{ item.title }}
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
				id: "",
				info: {},
				dataList: [],
				viewLogTimer: null,
			};
		},
		onLoad(op) {
			this.id = op.id;
			this.get_video_info();
			this.viewLogTimer = setInterval(() => {
				this.update_view_log();
			}, 5000);
		},
		onUnload() {
			if (this.viewLogTimer) {
				clearInterval(this.viewLogTimer);
				this.viewLogTimer = null;
			}
		},
		methods: {
			async update_view_log() {
				try {
					await this.$u.api.update_view_log({
						parent_id: this.id,
						type: 2
					});
				} catch (e) {
					console.log(e);
				}
			},
			changeVideo(item) {
				uni.redirectTo({
					url: `/pages/knowledge/video-detail?id=${item.id}`,
				});
			},
			async get_video_info() {
				try {
					let params = {
						id: this.id,
					};
					let res = await this.$u.api.get_video_info(params);
					this.info = res.data;
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg);
				}
			},
			async queryList(page) {
				try {
					let params = {
						page,
						keyword: this.keyword,
					};
					let res = await this.$u.api.get_video_list(params);
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
		},
	};
</script>

<style lang="scss" scoped>
</style>