<template>
	<view class="container">
		<template v-if="config.is_audit != 1">
			<!-- <z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'> -->
			<view class="u-rela u-p-30 u-type-white-bg u-w-750">
				<u-search :show-action="false" shape="square" bg-color="#f5f5f5" placeholder="关键字搜索" height="64" disabled @click="$u.route(`/pages/knowledge/info-list`)"></u-search>
				<view class="u-m-t-30">
					<u-swiper :list="bannerList" height="340" border-radius="20" @click="adLink($event,bannerList)" bg-color="rgba(0,0,0,0)"></u-swiper>
				</view>
				<view class="u-m-t-30 u-flex u-row-between" @click="$u.route(`/pages/knowledge/video-list`)">
					<view class="u-flex">
						<image src="/static/images/remenjingxuan.png" class="u-w-32 u-h-32" mode="aspectFill"></image>
						<view class="u-font-28 u-font-bold u-m-l-15">视频</view>
					</view>
					<view class="u-flex u-font-24 grey">
						<view>查看更多</view>
						<u-icon name="arrow-right"></u-icon>
					</view>
				</view>
				<view class="u-m-t-30">
					<scroll-view scroll-x="true">
						<view class="u-flex">
							<view class="u-w-334 u-rela u-m-r-30" v-for="item in video_list" :key="item.id" @click="$u.route(`/pages/knowledge/video-detail?id=${item.id}`)">
								<view class="u-w-334 u-h-200 u-rela u-radius-10">
									<image :src="item.image" class="u-w-334 u-h-200" mode="aspectFill"></image>
									<image src="/static/images/play.png" class="u-w-46 u-h-46 u-abso-center" mode="aspectFill"></image>
								</view>
								<view class="u-m-t-15 u-font-24 u-font-bold">
									{{item.title}}
								</view>
							</view>
						</view>
					</scroll-view>
				</view>
			</view>

			<view class="u-p-30 u-m-t-30 u-type-white-bg">
				<view class="u-flex u-row-between" @click="$u.route(`/pages/knowledge/info-list`)">
					<view class="u-flex">
						<image src="/static/images/zuixinfabu.png" class="u-w-32 u-h-32" mode="aspectFill"></image>
						<view class="u-font-28 u-font-bold u-m-l-15">最新发布</view>
					</view>
					<view class="u-flex u-font-24 grey">
						<view>查看更多</view>
						<u-icon name="arrow-right"></u-icon>
					</view>
				</view>

				<view class="u-m-t-30 u-radius-10 u-hui-bg u-p-30 u-flex" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/public/content?id=${item.id}&isInfo=1`)">
					<u-image width="230" height="150" border-radius="10" :src="item.image"></u-image>
					<view class="u-m-l-15 u-h-150 u-flex-c-c">
						<view class="u-font-28 u-font-bold u-line-2">{{item.title}}</view>
						<view class="u-font-24 grey">发布时间：{{item.create_time | date('yy-mm-dd')}}</view>
					</view>
				</view>
			</view>
		</template>

		<!-- </z-paging> -->


	</view>
</template>

<script>
	export default {
		data() {
			return {
				bannerList: [],
				dataList: [],
				video_list: [],
				content: '',
			};
		},
		onLoad() {
			this.getBannerList(5)
			this.get_video_list()
			// this.find_agreement_list()
			this.get_article_list()
		},
		methods: {
			async get_article_list() {
				try {
					let params = {
						page_size: 3
					}
					let res = await this.$u.api.get_article_list(params)
					this.dataList = res.data.data
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// async find_agreement_list() {
			// 	try {
			// 		let params = {
			// 			id: 2,
			// 		};
			// 		let res = await this.$u.api.get_agreement(params);
			// 		this.content = res.data.content;
			// 	} catch (e) {
			// 		console.log(e);
			// 		this.$u.toast(e.msg);
			// 	}
			// },
			// 获取视频列表
			async get_video_list() {
				try {
					let params = {}
					let res = await this.$u.api.get_video_list(params)
					this.video_list = res.data.data
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// async queryList(page) {
			// 	try {
			// 		let params = {
			// 			page
			// 		}
			// 		let res = await this.$u.api.get_article_list(params)
			// 		this.$refs.paging.complete(res.data.data);
			// 	} catch (e) {
			// 		console.log(e);
			// 		this.$refs.paging.complete([]);
			// 	}
			// },
			async getBannerList(slide_id) {
				try {
					let params = {
						slide_id
					}
					let res = await this.$u.api.find_slide(params)
					this.bannerList = res.data

				} catch (e) {
					console.log(e);
				}
			},
			adLink(e, list) {
				let data = list[e];
				if (!data.url) return
				uni.navigateTo({
					url: data.url,
					fail() {
						uni.switchTab({
							url: data.url
						})
					}
				})
			},
		}
	}
</script>

<style lang="scss" scoped>

</style>