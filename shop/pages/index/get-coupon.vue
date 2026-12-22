<template>
	<view class="container">
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true'>
			<view class="u-m-30 u-radius-10" v-for="item in dataList" :key="item.id">
				<view class=" u-flex u-row-between u-type-white-bg" style="padding: 30rpx;">
					<view class="u-w-150 u-text-center u-main-c">
						<view class=" u-font-bold">
							<!-- 折扣券显示折扣，其余显示金额 -->
							<block v-if="item.coupon_type == 2">
								<text class="u-font-60">{{ discountValue(item) }}</text>
								<text class="u-font-34">折</text>
							</block>
							<block v-else>
								<text class="u-font-34">￥</text>
								<text class="u-font-60">{{item.amount}}</text>
							</block>
						</view>
						<view class="u-font-22">满{{item.full_amount}}可用</view>
					</view>
					<view class="u-w-1 u-h-64 u-hui-bg u-m-lr-30"></view>
					<view class="u-w-400">
						<view class="u-font-30 u-font-bold">{{item.name}}</view>
						<view class="u-font-22 grey u-m-t-15">{{item.start_time}}~{{item.end_time}}可用</view>
					</view>
					<u-button :disabled="item.select >= item.limit" size="mini" @click="select_coupon(item)">立即领取</u-button>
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
				showIds: [],
				get_type: 1,
			};
		},
		onLoad(op) {
			if (op.get_type) this.get_type = op.get_type
			if (op.cate_id) this.cate_id = op.cate_id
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

			async select_coupon(item) {
				if (!this.$u.func.checkLogin()) return;
				try {
					let params = {
						id: item.id
					}
					let res = await this.$u.api.select_coupon(params)
					this.$u.toast(res.msg)
					setTimeout(() => {
						this.$refs.paging.reload()
					}, 1000)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			async queryList(page) {
				try {
					let params = {
						page,
						get_type: this.get_type,
						cate_id: this.cate_id
					}
					let res = await this.$u.api.get_coupon_list(params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},
			// 判断多选是否选中
			is_select_more_list(e, list) {
				return list.some(item => item == e)
			},
			// 类型 多选  
			select_more_list(e, list, key) {
				if (this.is_select_more_list(e, list)) {
					this[key] = list.filter(item => item != e)
				} else {
					list.push(e)
				}
			},

		}
	}
</script>

<style lang="scss" scoped>

</style>