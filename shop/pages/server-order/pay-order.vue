<template>
	<view class="container">
		<view class="card-all u-flex" v-if="payInfo.info">
			<u-image width="140" height="140" border-radius="10" :src="payInfo.info.image"></u-image>
			<view class="u-m-l-20">
				<view class="u-font-28 u-font-bold">{{ payInfo.info.name }}</view>

				<view class="u-font-26 u-price-c u-font-bold u-m-t-20" v-if="payData.pageType == 1 && payInfo.info.pay_type == 2">{{ payInfo.info.point }}积分<text>/人</text></view>
				<view class="u-font-26 u-price-c u-font-bold u-m-t-20" v-else>￥{{ payInfo.info.price }}<text>/人</text></view>
			</view>
		</view>

		<!-- 预约信息 -->
		<view class="card-p-lr" v-for="(item, i) in userList" :key="item.id">
			<view class="u-flex u-row-between u-m-b-30 u-p-t-30">
				<view class="section-title">预约信息</view>
				<view class="u-font-28 u-price-c" @click="delUser(i)" v-if="i > 0">-删除</view>
			</view>
			<view class="form-item">
				<u-icon name="account" color="#999999" size="28"></u-icon>
				<text class="form-label">姓名</text>
				<view class="form-content">
					<input type="text" class="form-input" placeholder="请输入姓名" v-model="item.username" />
					<view class="gender-group">
						<view class="gender-item" :class="{ active: item.sex == '1' }" @click="selectGender('1', item)">
							<u-icon name="checkmark-circle-fill" :color="item.sex == '1' ? '#1A6758' : '#CCCCCC'" :size="36"></u-icon>
							<text>先生</text>
						</view>
						<view class="gender-item" :class="{ active: item.sex == '2' }" @click="selectGender('2', item)">
							<u-icon name="checkmark-circle-fill" :color="item.sex == '2' ? '#1A6758' : '#CCCCCC'" :size="36"></u-icon>
							<text>女士</text>
						</view>
					</view>
				</view>
			</view>
			<view class="form-item">
				<u-icon name="phone" color="#999999" size="28"></u-icon>
				<text class="form-label">电话</text>
				<input type="number" class="form-input" placeholder="请输入电话" v-model="item.phone" />
			</view>
		</view>

		<view class="u-flex u-row-center u-m-30">
			<u-button plain @click="addUser" :custom-style="{ width: '374rpx', background: '#f5f5f5' }">+添加用户信息</u-button>
		</view>

		<view class="card-all u-font-28 u-flex u-row-between" v-if="payData.pageType == 1 && payInfo.info.pay_type == 3">
			<view class="u-flex">
				<image src="/static/images/jifendikou.png" class="u-w-46 u-h-46 u-m-r-15" mode="aspectFill"></image>
				<view>积分兑换</view>
			</view>
			<u-switch :value="!!form.is_point_pay" active-color="#196758" @change="change_point_pay"></u-switch>
		</view>

		<!-- 积分抵扣 -->
		<view class="card-all u-font-28" v-if="form.is_point_pay == 0 &&  payInfo.total_amount > 0">
			<view class="u-flex u-row-between" @click="coupon_show = true">
				<view class="u-flex">
					<image src="/static/images/youhuiquan.png" class="u-w-46 u-h-46 u-m-r-15" mode="aspectFill"></image>
					<text>优惠券</text>
				</view>
				<view class="u-flex">
					<text class="u-price-c u-font-bold">-￥{{ payInfo.coupon_amount }}</text>
					<u-icon name="arrow-right" color="#999999" size="20"></u-icon>
				</view>
			</view>
			<view class="u-flex u-row-between u-border-top" v-if="payData.pageType == 2" :style="{
          paddingTop: payData.pageType == 2 ? '30rpx' : '0',
          marginTop: payData.pageType == 2 ? '30rpx' : '0',
        }">
				<view>
					<view class="u-flex">
						<image src="/static/images/jifendikou.png" class="u-w-46 u-h-46 u-m-r-15" mode="aspectFill"></image>
						<text>积分抵扣</text>
					</view>
					<view class="u-font-24 u-price-c u-m-t-15" v-if="form.is_point">{{ payInfo.deduct_point }}积分可抵扣{{
              payInfo.deduct_amount
            }}元</view>
				</view>
				<u-switch :value="form.is_point == 1 ? true : false" @change="togglePoints" active-color="#1A6758"></u-switch>
			</view>
		</view>

		<!-- 备注 -->
		<!-- 	<view class="card-all u-flex u-row-between u-p-lr-30">
			<text class="u-font-28 u-font-bold">备注</text>
			<u-input input-align="right" height="100" v-model="form.remark"></u-input>
		</view> -->
		<view class="card-all u-font-28 u-font-bold">
			<view class="u-p-b-30 u-border-bottom">价格明细</view>
			<view class="u-m-t-30 u-flex u-row-between">
				<view>商品总价</view>
				<view>￥{{ payInfo.total_amount }}</view>
			</view>
			<view class="u-m-t-30 u-flex u-row-between" v-if="payData.pageType == 2">
				<view>积分抵扣</view>
				<view>-￥{{ payInfo.deduct_amount }}</view>
			</view>
			<view class="u-m-t-30 u-flex u-row-between">
				<view>优惠券</view>
				<view>-￥{{ payInfo.coupon_amount }}</view>
			</view>
		</view>

		<!-- 选择优惠券 -->
		<u-popup v-model="coupon_show" mode="bottom" border-radius="14" closeable>
			<view class="u-p-30 u-font-36 u-font-bold u-text-center">优惠券</view>
			<view class="u-p-l-30">可使用的优惠券（共{{ can_use_coupon.length }}张）</view>
			<scroll-view scroll-y="true" class="u-h-750" v-if="can_use_coupon.length">
				<view class="u-w-690 u-h-154 u-m-30 u-type-white-bg u-shadow u-radius-10 u-rela" v-for="item in can_use_coupon" :key="item.id">
					<!-- <image src="/static/images/coupon-bg.png" class="u-w-690 u-h-154 u-radius-10" mode="aspectFill"></image> -->
					<view class="u-w-690 u-h-154 u-flex u-row-between u-radius-10 u-p-30 u-abso u-abso-l-0 u-abso-t-0" style="background-color: #f6f9f8">
						<view class="u-w-150 u-text-center">
							<view class="u-main-c u-font-bold">
								<text class="u-font-28">￥</text>
								<text class="u-font-64">{{ item.amount }}</text>
							</view>
						</view>
						<view class="u-w-1 u-h-80 u-m-lr-30"></view>
						<view class="u-w-300">
							<view class="u-font-36 u-main-c">{{ item.name }}</view>
							<!-- <view class="u-font-24 u-hui u-m-t-15" v-if="item.indate_cate == 1">领取后{{item.indate_day}}天有效</view> -->
							<view class="u-font-24 u-hui u-m-t-15">
								有效期至{{ item.end_time }}</view>
						</view>
						<view>

						</view>
						<view class="u-w-130 u-text-right">
							<u-button size="mini" @click="
							  curCoupon = item;
							  coupon_show = false;
							  pay(1);
							" v-if="curCoupon.id != item.id">立即使用</u-button>
							<u-icon name="checkbox-mark" color="#196758" v-else></u-icon>
						</view>
					</view>
				</view>
				<view class="u-w-690 u-h-154 u-m-30 u-type-white-bg u-shadow u-radius-10 u-rela" v-for="item in not_coupon_list" :key="item.id" style="filter: grayscale(100%)">
					<view class="u-w-690 u-h-154 u-flex u-row-between u-radius-10 u-p-30 u-abso u-abso-l-0 u-abso-t-0" style="background-color: #eeeeee">
						<view class="u-w-150 u-text-center">
							<view class="u-main-c u-font-bold">
								<text class="u-font-28">￥</text>
								<text class="u-font-64">{{ item.amount }}</text>
							</view>
						</view>
						<view class="u-w-1 u-h-80 u-m-lr-30"></view>
						<view class="u-w-300">
							<view class="u-font-32 u-main-c">{{ item.name }}</view>
							<!-- <view class="u-font-24 u-hui u-m-t-15" v-if="item.indate_cate == 1">领取后{{item.indate_day}}天有效</view> -->
							<view class="u-font-24 u-hui u-m-t-15">
								满￥{{ item.full_amount }}可用</view>
						</view>
						<view class="u-w-120"></view>
					</view>
				</view>
				<view class="u-p-30 u-flex u-row-center" v-if="can_use_coupon.length == 0">
					<u-empty text="暂无可使用优惠券" mode="coupon"></u-empty>
				</view>
			</scroll-view>
			<view class="u-p-30" v-if="curCoupon.id">
				<u-button @click="cancelCoupon" plain>取消使用优惠券</u-button>
			</view>
			<view class="u-h-60"></view>
		</u-popup>

		<view class="submit-btn u-flex u-row-between u-p-30 u-type-white-bg">
			<view class="u-font-36">
				<text class="u-font-26 grey">合计：</text>
				<text class="u-font-bold u-main-c" v-if="form.is_point_pay == 0">￥{{ payInfo.amount }}</text>
				<text class="u-font-bold u-main-c" v-if="form.is_point_pay == 1">￥{{ payInfo.deduct_point }}积分</text>
			</view>
			<view>
				<u-button :custom-style="{ width: '270rpx' }" @click="pay(0)" v-if="payData.pageType == 2 || payInfo.info.pay_type == 1">立即支付</u-button>
				<u-button :custom-style="{ width: '270rpx' }" @click="pay(0)" v-if="payData.pageType == 1 && payInfo.info.pay_type == 2">积分抵扣</u-button>
				<u-button :custom-style="{ width: '270rpx' }" @click="pay(0)" v-if="payData.pageType == 1 && payInfo.info.pay_type == 3">立即支付</u-button>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				payType: 1,
				coupon_show: false,
				can_use_coupon: [],
				payInfo: {},
				payData: {}, //pageType = 2 是活动订单
				pay_type: 1,
				curCoupon: {},

				form: {
					is_point: 0,
					remark: "",
					is_point_pay: 0,
				},
				userList: [{
					username: "",
					sex: 1,
					phone: "",
					id: 1,
				}, ],
				not_coupon_list: [],
			};
		},
		onShow() {
			this.pay(1);
		},
		onLoad(op) {
			this.payData = JSON.parse(op.payData);
			// 仅在服务订单首次进入时预填首位预约人，重新计价时保留手动修改。
			if (this.payData.pageType == 1) {
				const profile = this.userInfo || {};
				const realName = String(profile.real_name || "").trim();
				this.userList[0].username = realName || String(profile.nickname || "").trim();
				this.userList[0].phone = String(profile.phone || "").trim();
			}
		},
		// watch: {
		// 	userList: {
		// 		deep: true,
		// 		handler() {
		// 			this.pay(1);
		// 		}
		// 	}
		// },
		onUnload() {},
		methods: {
			cancelCoupon() {
				this.curCoupon = {}
				this.pay(true, true)
				this.coupon_show = false
			},
			change_point_pay() {
				this.form.is_point_pay = this.form.is_point_pay == 1 ? 0 : 1;
				this.curCoupon = {};
				this.pay(1);
			},
			// 添加订单 isShow是否是查看  isdefaultCoupon是否使用优惠券再获取价格
			async pay(isShow, isdefaultCoupon) {
				if (!isShow) {
					for (let i = 0; i < this.userList.length; i++) {
						for (let key in this.userList[i]) {
							if (!this.userList[i][key])
								return this.$u.toast("请完善预约人信息");
						}
					}
					const keys = this.userList.map((u) => `${u.username}|${u.phone}`);
					const dup = keys.find((k, idx) => keys.indexOf(k) !== idx);
					if (dup) {
						return this.$u.toast("预约信息重复");
					}
				}
				try {
					let params = {
						parent_id: this.payData.parent_id,
						order_user: this.userList,
						...this.form,
					};
					let key = "create_order_service";
					// pageType = 2 是活动订单
					if (this.payData.pageType == 2) key = "create_order_activity";
					if (this.curCoupon.id) params.coupon_id = this.curCoupon.id;
					if (isShow) {
						key = "get_order_page_service";
						if (this.payData.pageType == 2) key = "get_order_page_activity";
					}
					// params.use_point = this.use_point ? 1 : 0
					let res = await this.$u.api[key](params);
					if (isShow) {
						this.payInfo = res.data;
						if (!isdefaultCoupon && res.data.amount > 0) this.get_can_use_coupon()
						if (this.payInfo.info.pay_type == 2 && this.form.is_point_pay == 0) {
							this.form.is_point_pay = 1;
							this.pay(1);
						}
						return;
					}

					if (res.data.amount <= 0) {
						this.$u.func.showToast("支付成功");
						if (this.payData.pageType == 2) {
							wx.requestSubscribeMessage({
								tmplIds: ["Z80ZvQOOBmQMNleaGg0TEpFqgRPdvhoqiYZOx2AWy5M"],
								complete: (e) => {
									console.log(e);
									setTimeout(() => {
										uni.redirectTo({
											url: `/pages/server-order/index?pageType=${this.payData.pageType}`,
										});
									}, 500);
								},
								success: () => {
									this.updateMember();
								},
							});
						} else {
							setTimeout(() => {
								uni.redirectTo({
									url: `/pages/server-order/index?pageType=${this.payData.pageType}`,
								});
							}, 500);
						}
						return;
					}
					let payData = {
						order_num: res.data.order_num,
						pay_type: this.payType,
						type: res.data.type,
					};
					let result = await this.$u.api.order_pay(payData);
					this.$u.func.wxappPay({
						payInfo: result.data.data,
						success: (e) => {
							this.$u.func.showToast("支付成功");
							if (this.payData.pageType == 2) {
								wx.requestSubscribeMessage({
									tmplIds: ["Z80ZvQOOBmQMNleaGg0TEpFqgRPdvhoqiYZOx2AWy5M"],
									complete: (e) => {
										console.log(e);
										setTimeout(() => {
											uni.redirectTo({
												url: `/pages/server-order/index?pageType=${this.payData.pageType}`,
											});
										}, 500);
									},
									success: () => {
										this.updateMember();
									},
								});
							} else {
								setTimeout(() => {
									uni.redirectTo({
										url: `/pages/server-order/index?pageType=${this.payData.pageType}`,
									});
								}, 500);
							}
						},
						fail: () => {
							this.$u.func.showToast("支付失败");
							// if (this.payData.pageType == 2) {
							// 	wx.requestSubscribeMessage({
							// 		tmplIds: ['Z80ZvQOOBmQMNleaGg0TEpFqgRPdvhoqiYZOx2AWy5M'],
							// 		complete: () => {
							// 			setTimeout(() => {
							// 				uni.redirectTo({
							// 					url: `/pages/server-order/index?pageType=${this.payData.pageType}`
							// 				})
							// 			}, 500)
							// 		},
							// 		success: () => {
							// 			this.updateMember()
							// 		}
							// 	})
							// }
							setTimeout(() => {
								uni.redirectTo({
									url: `/pages/server-order/index?pageType=${this.payData.pageType}`,
								});
							}, 500);
						},
					});
				} catch (e) {
					this.$u.toast(e.msg);
					console.log(e);
				}
			},
			// 订阅成功保存信息
			async updateMember() {
				try {
					let params = {
						is_activity_msg: 1,
					};
					let res = await this.$u.api.updateMember(params);
				} catch (e) {
					console.log(e);
				}
			},
			// 获取能使用的优惠券
			async get_can_use_coupon() {
				try {
					let params = {
						price: this.payInfo.total_amount,
						type: this.payData.pageType == 2 ? 5 : 4,
					};
					let res = await this.$u.api.get_can_use_coupon(params);
					this.can_use_coupon = res.data.list;
					this.not_coupon_list = res.data.not_list;
					if (!this.curCoupon.id && this.can_use_coupon.length) {
						this.curCoupon = this.can_use_coupon[0]
						this.pay(1, true)
					}
					// if (res.data.list.length) {
					// 	this.curCoupon = res.data.list[0]
					// 	this.pay(1)
					// }

				} catch (e) {
					this.$u.toast(e.msg);
				}
			},
			selectGender(sex, item) {
				this.$set(item, "sex", sex);
			},
			uuidV4() {
				return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
					const r = (Math.random() * 16) | 0;
					const v = c === "x" ? r : (r & 0x3) | 0x8;
					return v.toString(16);
				});
			},
			delUser(index) {
				this.userList.splice(index, 1);
				this.pay(1);
			},
			addUser() {
				this.userList.push({
					username: "",
					sex: 1,
					phone: "",
					id: this.uuidV4(),
				});
				this.pay(1);
			},
			togglePoints() {
				this.form.is_point = this.form.is_point == 1 ? 0 : 1;
				this.pay(1);
			},
		},
	};
</script>

<style lang="scss" scoped>
	.section-title {
		font-size: 30rpx;
		font-weight: bold;
		color: #333333;
	}

	.section-header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		margin-bottom: 30rpx;
	}

	.more-link {
		display: flex;
		align-items: center;
		font-size: 24rpx;
		color: #999999;
	}

	.form-item {
		display: flex;
		align-items: center;
		padding: 24rpx 0;
		border-bottom: 1rpx solid #eeeeee;

		&:last-child {
			border-bottom: none;
		}
	}

	.form-label {
		font-size: 28rpx;
		color: #333333;
		width: 100rpx;
		margin-left: 12rpx;
	}

	.form-content {
		flex: 1;
		display: flex;
		align-items: center;
		justify-content: space-between;
	}

	.form-input {
		flex: 1;
		font-size: 28rpx;
		color: #333333;
		// text-align: right;
	}

	.gender-group {
		display: flex;
		margin-left: 30rpx;
	}

	.gender-item {
		display: flex;
		align-items: center;
		margin-left: 24rpx;
		font-size: 26rpx;
		color: #999999;

		&.active {
			color: #1a6758;
		}
	}

	.container {
		padding-bottom: 150rpx;
	}

	.default-tab {
		width: 330rpx;
		height: 60rpx;
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 28rpx;
		color: #333333;
		background-color: #d2d2d2;
		border-radius: 10rpx 10rpx 0 0;
	}

	.active-tab {
		width: 345rpx;
		height: 80rpx;
		background-color: #1a6758;
		color: #ffffff;
		font-weight: bold;
	}
</style>
