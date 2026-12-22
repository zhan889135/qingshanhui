<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-type-white-bg u-p-30" slot="top">
				<u-search shape="square" placeholder="搜索活动" :show-action="false" height="70" v-model="keyword" @search="$refs.paging.reload()" @clear="$refs.paging.reload()"></u-search>
			</view>

			<view class="u-flex u-row-between u-flex-wrap u-m-lr-30">
				<view class="u-m-t-30 u-w-334 u-radius-10 u-type-white-bg" v-for="item in dataList" :key="item.id" @click="$u.route(`/pages/activity/detail?id=${item.id}`)">
					<u-image width="334" height="334" :src="item.image"></u-image>
					<view class="u-p-15">
						<view class="u-font-28 u-font-bold u-line-1">{{item.name}}</view>
						<view class="u-flex u-m-t-15 u-line-1">
							<u-tag border-color="#1A6758" bg-color="#ffffff" color="#1A6758" size="mini" :text="tag" class="u-m-r-15" v-for="tag,i in item.tags" :key="i"></u-tag>
						</view>
						<view class="u-font-32 u-price-c u-font-bold u-m-t-15">￥{{item.price}}<text>/人</text></view>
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
				cate_id: '',
				dataList: [],
				keyword: '',
			};
		},
		onLoad(op) {
			if (op.cate_id) {
				this.cate_id = op.cate_id
				uni.setNavigationBarTitle({
					title: op.title
				})
			}
		},
		methods: {
			async queryList(page) {
				try {
					let params = {
						page,
						keyword: this.keyword,
						cate_id: this.cate_id
					}
					let res = await this.$u.api.get_list_activity(params)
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