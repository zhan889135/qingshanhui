<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="card-all u-main-bg white u-flex u-row-between" v-if="!user_id">
				<view class="u-w-300 u-text-center">
					<view class="u-font-36 u-font-bold">{{userInfo.team_count}}</view>
					<view class="u-font-26 u-m-t-15">团队人数</view>
				</view>
				<view class="u-w-1 u-h-80 u-type-white-bg"></view>
				<view class="u-w-300 u-text-center">
					<view class="u-font-36 u-font-bold">{{userInfo.user_money}}</view>
					<view class="u-font-26 u-m-t-15">累计佣金</view>
				</view>
			</view>

			<view class="card-all" v-for="item in dataList" :key="item.id">
				<view class="u-flex u-row-between u-font-24">
					<view class="u-w-400 u-flex">
						<u-avatar size="86" :src="item.avatar"></u-avatar>
						<view class="u-m-l-15 u-h-86 u-flex-c-c">
							<view class=" u-font-bold">{{item.nickname}}</view>
							<view class="grey">{{item.phone}}</view>
						</view>
					</view>
					<view class=" u-text-right">
						<view>消费金额：{{item.total_order_amount}}</view>
						<view class="grey u-m-t-15">{{item.create_time | date('yy-mm-dd hh:MM')}}</view>
					</view>
				</view>
				<view class=" u-flex u-row-between u-main-c u-m-t-30 u-border-top" v-if="!user_id">
					<view class="u-w-300 u-text-center u-p-t-30" @click="$u.route(`/pages/users/team-order?user_id=${item.id}`)">订单记录</view>
					<view class="u-w-1 u-h-40 u-hui-bg"></view>
					<view class="u-w-300 u-text-center u-p-t-30" @click="$u.route(`/pages/users/my-team?user_id=${item.id}`)">推广记录</view>
				</view>
			</view>
		</z-paging>

	</view>
</template>

<script>
	export default {
		data() {
			return {
				user_id: '',
				dataList: [],
			};
		},
		onLoad(op) {
			if (op.user_id) this.user_id = op.user_id
		},
		methods: {
			async queryList(page) {
				try {
					let params = {
						page,
						user_id: this.user_id
					}
					let res = await this.$u.api.get_team_list(params)
					this.$refs.paging.complete(res.data.list.data);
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