<template>
	<view class="container">
		<view class="u-main-bg white u-font-32 u-font-bold u-text-center" style="padding: 30rpx 30rpx 60rpx;">
			请核仔细对订单信息
		</view>
		<!-- 收货地址 -->
		<view class="u-flex u-type-white-bg u-p-30 u-row-between u-radius-10 u-rela" style="margin: -30rpx 30rpx 30rpx;" @click="address_show = true">
			<view class="u-flex u-flex-1">
				<image src="/static/images/address.png" class="u-w-48 u-h-48" mode=""></image>
				<view class="u-m-l-20 " v-if="address.id">
					<view class="u-font-28 u-font-bold">
						{{address.username }} {{address.phone }}
					</view>
					<view class="u-font-24 u-font-bold u-m-t-15">
						{{address.province}}{{address.city}}{{address.county}}{{address.address}}
					</view>
				</view>
				<view class="u-flex u-font-bold u-m-l-20" v-else>
					添加地址
				</view>
			</view>
			<u-icon name="arrow-right" size="30"></u-icon>
		</view>

		<view class="card-all" style="padding-top: 1rpx;">
			<view class="u-flex u-m-t-30" v-for="item in payInfo.goods_list" :key="item.id">
				<u-image width="140" height="140" border-radius="5" :src="item.image"></u-image>
				<view class="u-h-140 u-m-l-15 u-flex-c-c">
					<view class="u-font-28 u-font-bold u-line-1 u-w-430">{{item.goods_name}}</view>
					<view class="u-font-24 grey" v-if="item.sku_value">{{item.sku_value}}</view>
					<view class="u-flex u-row-between">
						<view class="u-font-36 u-main-c u-font-bold">¥{{item.one_price}}</view>
						<view class="u-font-24">X{{item.count}}</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 积分抵扣 -->
		<view class="card-all u-font-28">
			<view class="u-m-t-30 u-flex u-row-between" @click="coupon_show = true" v-if="payInfo.goods_amount > 0">
				<view class="u-flex">
					<image src="/static/images/youhuiquan.png" class="u-w-46 u-h-46 u-m-r-15" mode="aspectFill"></image>
					<text>优惠券</text>
				</view>
				<view class="u-flex">
					<text class="u-price-c u-font-bold">-￥{{payInfo.coupon_amount}}</text>
					<u-icon name="arrow-right" color="#999999" size="20"></u-icon>
				</view>
			</view>
			<view class="u-flex u-row-between u-m-t-30 u-p-t-30 u-border-top">
				<view>
					<view class="u-flex">
						<image src="/static/images/jifendikou.png" class="u-w-46 u-h-46 u-m-r-15" mode="aspectFill"></image>
						<text>积分抵扣</text>
					</view>
					<view class="u-font-24 u-price-c u-m-t-15" v-if="form.is_point">{{payInfo.deduct_point}}积分可抵扣{{payInfo.deduct_amount}}元</view>
				</view>
				<u-switch :value="form.is_point == 1 ? true : false" @change="togglePoints" active-color="#196758"></u-switch>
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
				<view>￥{{payInfo.goods_amount}}</view>
			</view>
			<view class="u-m-t-30 u-flex u-row-between">
				<view>积分抵扣</view>
				<view>￥{{payInfo.deduct_amount}}</view>
			</view>
			<view class="u-m-t-30 u-flex u-row-between">
				<view>优惠券</view>
				<view>￥{{payInfo.coupon_amount}}</view>
			</view>
		</view>


		<!-- 地址列表 -->
		<u-popup v-model="address_show" mode="bottom" border-radius="14" closeable>
			<view class="u-p-30">
				<view class="u-font-32 u-font-bold u-text-center u-p-b-30">收货信息</view>
				<scroll-view scroll-y="true" class="u-h-750" v-if="addressList.length">
					<view class="u-m-b-30 u-hui-bg u-radius-10  u-p-30" :style="{border:item.id == address.id ? '1rpx solid #00B68F' : ''}" v-for="item in addressList" :key="item.id"
						@click="changeAddress(item)">
						<view class="u-flex u-col-top u-font-24 u-hui">
							<view class="u-flex u-w-180 u-shrink-no">
								<u-icon name="account"></u-icon>
								<text class="u-m-l-10">收货人：</text>
							</view>
							<view>
								<text>{{item.username}}</text>
								<text>{{ item.phone }}</text>
							</view>
						</view>
						<view class="u-flex u-col-top u-font-24 u-hui u-m-t-30">
							<view class="u-flex u-w-180 u-shrink-no">
								<u-icon name="map"></u-icon>
								<text class="u-m-l-10">收货地址：</text>
							</view>
							<view>{{item.province}}{{item.city}}{{item.county}}{{item.address}}</view>
						</view>
					</view>
				</scroll-view>
				<view class="u-p-60 u-text-center u-font-bold grey" v-else>
					暂无地址
				</view>
				<view class="u-p-30">
					<u-button @click="$u.route({url:'/pages/address/address'})">添加收货信息</u-button>
				</view>
			</view>
		</u-popup>

		<!-- 选择优惠券 -->
		<u-popup v-model="coupon_show" mode="bottom" border-radius="14" closeable>
			<view class="u-p-30 u-font-36 u-font-bold u-text-center">优惠券</view>
			<view class="u-p-l-30">可使用的优惠券（共{{can_use_coupon.length}}张）</view>
			<scroll-view scroll-y="true" class="u-h-750" v-if="can_use_coupon.length">
				<view class="u-w-690 u-h-154 u-m-30 u-type-white-bg u-shadow u-radius-10 u-rela" v-for="item in can_use_coupon" :key="item.id">
					<!-- <image src="/static/images/coupon-bg.png" class="u-w-690 u-h-154 u-radius-10" mode="aspectFill"></image> -->
					<view class="u-w-690 u-h-154 u-flex u-row-between u-radius-10 u-p-30 u-abso u-abso-l-0 u-abso-t-0" style="background-color: #F6F9F8;">
						<view class="u-w-150 u-text-center">
							<view class="u-main-c u-font-bold">
								<text class="u-font-28">￥</text>
								<text class="u-font-64">{{item.amount}}</text>
							</view>
						</view>
						<view class="u-w-1 u-h-80 u-m-lr-30"></view>
						<view class="u-w-300">
							<view class="u-font-32 u-main-c">{{item.name}}</view>
							<!-- <view class="u-font-24 u-hui u-m-t-15" v-if="item.indate_cate == 1">领取后{{item.indate_day}}天有效</view> -->
							<view class="u-font-24 u-hui u-m-t-15">
								有效期至{{item.end_time }}</view>
						</view>
						<view class="u-w-130 u-text-right">
							<u-button size="mini" @click="curCoupon = item;coupon_show = false;pay(1)" v-if="curCoupon.id != item.id">立即使用</u-button>
							<u-icon name="checkbox-mark" color="#196758" v-else></u-icon>
						</view>
					</view>
				</view>
				<view class="u-w-690 u-h-154 u-m-30 u-type-white-bg u-shadow u-radius-10 u-rela" v-for="item in not_coupon_list" :key="item.id" style="filter: grayscale(100%);">
					<view class="u-w-690 u-h-154 u-flex u-row-between u-radius-10 u-p-30 u-abso u-abso-l-0 u-abso-t-0" style="background-color: #eeeeee;">
						<view class="u-w-150 u-text-center">
							<view class="u-main-c u-font-bold">
								<text class="u-font-28">￥</text>
								<text class="u-font-64">{{item.amount}}</text>
							</view>
						</view>
						<view class="u-w-1 u-h-80 u-m-lr-30"></view>
						<view class="u-w-300">
							<view class="u-font-32 u-main-c">{{item.name}}</view>
							<!-- <view class="u-font-24 u-hui u-m-t-15" v-if="item.indate_cate == 1">领取后{{item.indate_day}}天有效</view> -->
							<view class="u-font-24 u-hui u-m-t-15">
								满￥{{item.full_amount}}可用
							</view>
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

		<view class="submit-btn u-flex u-row-between u-p-30">
			<view class="u-font-36">
				<text class="u-font-26 grey">合计：</text>
				<text class="u-font-bold u-main-c">￥{{payInfo.amount}}</text>
			</view>
			<view>
				<u-button :custom-style="{width:'270rpx'}" @click="pay(0)">立即支付</u-button>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				payType: 1,
				curTab: 1,
				address: {},
				coupon_show: false,
				can_use_coupon: [],
				payInfo: {},
				payData: {},
				pay_type: 1,
				curCoupon: {},
				form: {
					is_point: 0,
					remark: '',
				},
				address_show: false,
				addressList: [],
				not_coupon_list: [],
			};
		},
		onShow() {
			this.pay(1)
			this.getDefaultAddress()
		},
		onLoad(op) {
			uni.$on('changeAddress', (res) => {
				console.log(res, 'res');
				this.address = res
			})
			uni.$on('changeShop', (res) => {
				console.log(res, 'res');
				this.shop_info = res
				this.pay(1)
			})
			this.payData = JSON.parse(op.payData)

		},
		computed: {
			allCount() {
				let num = 0
				this.payInfo.goods_list && this.payInfo.goods_list.forEach(item => {
					num = Number(item.count) + num
				})
				return num
			},
		},
		onUnload() {

		},
		methods: {
			cancelCoupon() {
				this.curCoupon = {}
				this.pay(true, true)
				this.coupon_show = false
			},
			// 获取能使用的优惠券
			async get_can_use_coupon() {
				try {
					let params = {
						price: this.payInfo.goods_amount
					}
					let res = await this.$u.api.get_can_use_coupon(params)
					this.can_use_coupon = res.data.list
					this.not_coupon_list = res.data.not_list
					if (!this.curCoupon.id && this.can_use_coupon.length) {
						this.curCoupon = this.can_use_coupon[0]
						this.pay(1, true)
					}

					// if (res.data.list.length) {
					// 	this.curCoupon = res.data.list[0]
					// 	this.pay(1)
					// }
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			togglePoints() {
				this.form.is_point = this.form.is_point == 1 ? 0 : 1
				this.pay(1)
			},

			changeAddress(item) {
				this.address = item
				this.pay(1)
			},
			// 添加商城订单
			async pay(isShow, isdefaultCoupon) {
				console.log("我执行了");
				if (!this.address.id && !isShow && this.curTab != 2) return this.$u.toast("请选择收货地址")
				try {
					let params = {}
					let key = 'create_shop_order'
					// 非购物车支付
					if (this.payData.goods_id) {
						params = {
							goods_id: this.payData.goods_id,
							sku_id: this.payData.sku_id,
							count: this.payData.count,
							address_id: this.address.id,
							sku_name: this.payData.sku_name,
							...this.form
						}
					} else {
						// 购物车支付
						params = {
							cart_id: this.payData.cart_id,
							address_id: this.address.id,
							...this.form
						}
					}
					if (this.curCoupon.id) params.coupon_id = this.curCoupon.id
					if (isShow) key = 'get_order_page'
					// params.use_point = this.use_point ? 1 : 0
					let res = await this.$u.api[key](params)
					if (isShow) {
						this.payInfo = res.data
						if (!isdefaultCoupon && res.data.amount > 0) this.get_can_use_coupon()
						return
					}
					if (res.data.amount <= 0) {
						this.$u.func.showToast("支付成功")
						setTimeout(() => {
							uni.redirectTo({
								url: `/pages/order/index`
							})
						}, 500)
						return
					}
					let payData = {
						order_num: res.data.order_num,
						pay_type: this.payType,
						type: res.data.type
					}
					let result = await this.$u.api.order_pay(payData)
					this.$u.func.wxappPay({
						payInfo: result.data.data,
						success: (e) => {
							this.$u.func.showToast("支付成功")
							setTimeout(() => {
								uni.redirectTo({
									url: `/pages/order/index`
								})
							}, 500)
						},
						fail: () => {
							this.$u.func.showToast("支付失败")
							setTimeout(() => {
								uni.redirectTo({
									url: `/pages/order/index`
								})
							}, 500)
						}
					})

				} catch (e) {
					this.$u.toast(e.msg)
					console.log(e);
				}
			},
			// 获取默认地址
			async getDefaultAddress() {
				try {
					this.address = {}
					let res = await this.$u.api.get_address_info()
					this.addressList = res.data
					if (this.address.id) return
					this.address = res.data.find(item => item.is_default == 1) || {}
					// this.pay(1)
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
		}
	}
</script>

<style lang="scss" scoped>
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
		background-color: #D2D2D2;
		border-radius: 10rpx 10rpx 0 0;
	}

	.active-tab {
		width: 345rpx;
		height: 80rpx;
		background-color: #6BC7B3;
		color: #ffffff;
		font-weight: bold;
	}
</style>