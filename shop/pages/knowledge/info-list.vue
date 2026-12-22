<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-rela u-p-30 u-type-white-bg u-w-750" slot="top">
				<u-search :show-action="false" shape="square" bg-color="#f5f5f5" placeholder="关键字搜索" height="64" v-model="keyword" @search="$refs.paging.reload()"
					@clear="$refs.paging.reload()"></u-search>
			</view>

			<view class="u-p-30  u-type-white-bg">
				<view class="u-m-b-30 u-radius-10 u-hui-bg u-p-30 u-flex" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/public/content?id=${item.id}&isInfo=1`)">
					<u-image width="230" height="150" border-radius="10" :src="item.image"></u-image>
					<view class="u-m-l-15 u-h-150 u-flex-c-c">
						<view class="u-font-28 u-font-bold u-line-2">{{item.title}}</view>
						<view class="u-font-24 grey">发布时间：{{item.create_time | date('yy-mm-dd')}}</view>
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
				keyword: '',
				dataList: [],

			};
		},
		onLoad() {




		},
		methods: {

			async queryList(page) {
				try {
					let params = {
						page,
						keyword: this.keyword
					}
					let res = await this.$u.api.get_article_list(params)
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