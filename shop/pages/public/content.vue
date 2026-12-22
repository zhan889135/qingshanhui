<template>
	<view class="container">
		<u-parse :html="$u.func.formatRichText(info.content)"></u-parse>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				id: "",
				info: {},
				viewLogTimer: null,
			};
		},
		onLoad(op) {
			this.id = op.id;
			if (op.isInfo) {
				this.get_article_info();
				this.viewLogTimer = setInterval(() => {
					this.update_view_log();
				}, 5000);
			} else {
				this.find_agreement_list();
			}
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
						type: 1
					});
				} catch (e) {
					console.log(e);
				}
			},
			// 获取文章详情
			async get_article_info() {
				try {
					let params = {
						id: this.id,
					};
					let res = await this.$u.api.get_article_info(params);
					this.info = res.data;
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg);
				}
			},
			async find_agreement_list() {
				try {
					let params = {
						id: this.id,
					};
					let res = await this.$u.api.get_agreement(params);
					this.info = res.data;
					uni.setNavigationBarTitle({
						title: res.data.title,
					});
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg);
				}
			},
		},
	};
</script>

<style lang="scss" scoped>
	.container {
		min-height: 100vh;
		background-color: white;
		padding: 30rpx 30rpx 150rpx;
	}
</style>