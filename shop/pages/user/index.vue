<template>
	<view class="container">
		<u-navbar :is-back="false" title="我的" title-color="rgba(0,0,0,1)" :background="{background:'rgba(0,0,0,0)'}" :border-bottom="false">
		</u-navbar>
		<image v-if="imgUrl" :src="imgUrl + '20260826/3f5908189be181cb09e2d0a13c7e4739.png?watermark'" class="u-w-750 u-h-380 u-abso u-abso-l-0 u-abso-t-0" mode="aspectFill"></image>
		<view class="u-flex u-row-between u-p-lr-30 u-rela u-main-c" @click="goOutPage(`/pages/user/info`)">
			<view class="u-flex">
				<u-avatar :src="userInfo.avatar || '/static/missing-face.png'" size="128"></u-avatar>
				<view class="u-m-l-20">
					<view class="  u-font-28 u-font-bold">
						{{userInfo.nickname || '点击登录'}}
					</view>
					<view class="u-m-t-15 u-font-24" v-if="isLogin">{{userInfo.phone}}</view>
				</view>

			</view>
			<view class="u-main-c u-font-24" style="padding: 5rpx 20rpx;">
				<text class="u-m-r-15">个人信息</text>
				<u-icon name="edit-pen"></u-icon>
			</view>
		</view>
		<view class="card-all u-rela u-flex u-row-between">
			<view class="u-w-200 u-text-center" @click="goOutPage(`/pages/order/index`)">
				<image src="/static/images/shangchengdingdan.png" class="u-w-80 u-h-80" mode="aspectFill"></image>
				<view class="u-font-26 u-font-bold u-m-t-10">商城订单</view>
			</view>
			<view class="u-w-200 u-text-center" @click="goOutPage(`/pages/server-order/index?pageType=1`)">
				<image src="/static/images/fuwudingdan.png" class="u-w-80 u-h-80" mode="aspectFill"></image>
				<view class="u-font-26 u-font-bold u-m-t-10">服务订单</view>
			</view>
			<view class="u-w-200 u-text-center" @click="goOutPage(`/pages/server-order/index?pageType=2`)">
				<image src="/static/images/huodongdingdan.png" class="u-w-80 u-h-80" mode="aspectFill"></image>
				<view class="u-font-26 u-font-bold u-m-t-10">活动订单</view>
			</view>
		</view>

		<view class="card-all u-font-bold" v-if="userInfo.is_distribution == 1">
			<view class="u-font-28 ">团队管理</view>
			<view class="u-flex u-flex-wrap">
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/Invitation-code`)">
					<image src="/static/images/yaoqinghaoyou.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">邀请好友</view>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/my-team`)">
					<image src="/static/images/wodetuandui.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">我的团队</view>
				</view>
			</view>
		</view>
		<view class="card-all u-font-bold">
			<view class="u-font-28 ">常用功能</view>
			<view class="u-flex u-flex-wrap">
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/my-points`)">
					<image src="/static/images/jifenmingxi.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">积分明细</view>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/address/address`)">
					<image src="/static/images/dizhiguanli.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">地址管理</view>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/my-coupon`)">
					<image src="/static/images/youhuiquan2.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">优惠券</view>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/my-exchange`)">
					<image src="/static/images/youhuiquan.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">兑换券</view>
				</view>
				<view class="u-m-t-30 u-text-center u-rela" style="width: 25%;">
					<image src="/static/images/lianxiwomen.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">联系我们</view>
					<button open-type="contact" class="kefuBtn" plain></button>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/feedback`)">
					<image src="/static/images/yijianfankui.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">意见反馈</view>
				</view>
			</view>
		</view>
		<view class="card-all u-font-bold" v-if="userInfo.is_verify == 1">
			<view class="u-font-28 ">核销管理</view>
			<view class="u-flex u-flex-wrap">
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="scanCode">
					<image src="/static/images/saomahexiao.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">扫码核销</view>
				</view>
				<view class="u-m-t-30 u-text-center" style="width: 25%;" @click="goOutPage(`/pages/users/write-off-history`)">
					<image src="/static/images/hexiaojilu.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view class="u-font-24">核销记录</view>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		data() {
			return {};
		},
		onLoad() {},
		onShow() {
			if (this.isLogin) {
				this.getUserInfo();
			}
		},

		methods: {
			scanCode() {
				uni.scanCode({
					success: (e) => {
						console.log(e.result);
						if (!e.result) return
						let arr = e.result.split('_')
						if (arr[1] != 1 && arr[1] != 2) return this.$u.toast("二维码错误")
						uni.navigateTo({
							url: `/pages/server-order/detail?order_num=${arr[0]}&pageType=${arr[1]}&isWriteOff=1`
						})
					}
				})
			},
			// 退出登录
			outLogin() {
				this.$u.toast("退出登录成功");
				setTimeout(() => {
					this.$u.vuex("userInfo", {});
					this.$u.vuex("isLogin", false);
					uni.clearStorage();
					uni.navigateTo({
						url: "/pages/public/login",
					});
				}, 500);
			},
			async getUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo();
					this.$u.vuex("userInfo", res.data);
				} catch (e) {
					console.log(e);
					this.$u.vuex("userInfo", {});
					this.$u.vuex("isLogin", false);
				}
			},
			goOutPage(url) {
				if (!this.$u.func.checkLogin()) return;
				uni.navigateTo({
					url,
				});
			},
		},
	};
</script>

<style lang="scss" scoped>
	.container {
		padding-bottom: 130rpx;
	}
</style>