<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="card-all u-flex" v-for="item in dataList" :key="item.id">
				<u-image src="/static/images/yhq.png" width="140" height="140" border-radius="10"></u-image>
				<view class="u-m-l-15 u-h-140 u-flex-c-c u-w-500">
					<view class="u-font-28 u-font-bold">{{item.name}}</view>
					<view class="u-flex u-row-between">
						<view class="u-font-30 u-price-c u-font-bold">{{item.point}}积分</view>
						<veiw class="u-hui">x1</veiw>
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
			async queryList(page) {
				try {
					let params = {
						page
					}
					let res = await this.$u.api.exchange_record(params)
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