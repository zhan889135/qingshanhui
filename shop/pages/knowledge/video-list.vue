<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-rela u-p-30 u-type-white-bg u-w-750" slot="top">
				<u-search :show-action="false" shape="square" bg-color="#f5f5f5" placeholder="关键字搜索" height="64" v-model="keyword" @search="$refs.paging.reload()"
					@clear="$refs.paging.reload()"></u-search>
			</view>

			<view class="u-flex u-flex-wrap u-row-between u-m-30">
				<view class="u-w-334 u-rela u-m-b-30" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/knowledge/video-detail?id=${item.id}`)">
					<view class="u-w-334 u-h-200 u-rela u-radius-10">
						<image :src="item.image" class="u-w-334 u-h-200" mode="aspectFill"></image>
						<image src="/static/images/play.png" class="u-w-46 u-h-46 u-abso-center" mode="aspectFill"></image>
					</view>
					<view class="u-m-t-15 u-font-24 u-font-bold">
						{{item.title}}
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
				keyword: '',
			};
		},
		methods: {
			async queryList(page) {
				try {
					let params = {
						page,
						keyword: this.keyword
					}
					let res = await this.$u.api.get_video_list(params)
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
		background: white;
	}
</style>