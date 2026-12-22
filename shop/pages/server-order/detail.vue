<template>
	<view class="container">
		<view class="u-type-white-bg u-p-30">
			<view v-if="info.status == 1 " class="u-flex">
				<image src="/static/images/order-status-1.png" class="u-w-70 u-h-70" mode=""></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<!-- <view class="u-font-20 grey">请于<u-count-down separator="zh" :timestamp="info.left_pay_time" font-size="20" color="#FF7E13" separator-size="20" separator-color="#FF7E13"
							:show-hours="false" @end="endTime"></u-count-down>内付款，超时订单将自动关闭</view> -->
					<view class="u-font-20 grey">等待买家付款</view>
				</view>
			</view>
			<view v-if="info.status == 2" class="u-flex">
				<image src="/static/images/order-status-7.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">订单已支付，等待服务中</view>
				</view>
			</view>
			<view v-if="info.status == 6 || info.status == 4" class="u-flex">
				<image src="/static/images/order-status-5.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">订单已完成，欢迎再次使用</view>
				</view>
			</view>
			<view v-if="info.status == 10" class="u-flex">
				<image src="/static/images/order-status-6.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的订单已取消，欢迎再次使用</view>
				</view>
			</view>
		</view>
		<view class="card-all  u-flex u-w-750" style="margin: 30rpx 0 0;">
			<u-image width="166" height="166" border-radius="10" :src="info.image"></u-image>
			<view class="u-m-l-20 u-h-166 u-flex-c-c">
				<view class="u-font-28 u-font-bold">{{info.name}}</view>
				<view class="u-font-bold u-font-26" v-if="!(pageType == 1 && Number(info.total_amount) <= 0)">￥{{info.total_amount}}</view>
				<view class="u-font-bold u-font-26" v-else>{{info.deduct_point}}积分</view>
			</view>
		</view>

		<view class="u-p-30 u-type-white-bg u-m-t-30 u-text-center" v-if="!isWriteOff && info.status == 2 && info.user_id == userInfo.id">
			<view class="u-font-28 u-font-bold">请向工作人员出示核销码</view>
			<view class="u-m-t-30 u-flex u-row-center">
				<view class="u-w-320 u-h-320 u-main-bg">
					<u-image width="320" height="320" :src="info.qr_code"></u-image>
				</view>
			</view>
		</view>

		<view class="u-p-30 u-type-white-bg u-font-28 u-font-bold">
			<view class="u-flex u-row-between" @click="isShow = !isShow">
				<view>预约信息</view>
				<view>
					<u-icon name="arrow-down" v-if="isShow"></u-icon>
					<u-icon name="arrow-up" v-else></u-icon>
				</view>
			</view>
			<template v-if="isShow">
				<view class="u-m-t-30 u-p-t-30 u-border-top" v-for="item in info.order_user" :key="item.id">
					<view class="u-flex u-row-between">
						<view>预约人</view>
						<view>{{item.username}}</view>
					</view>
					<view class="u-flex u-row-between u-m-t-30">
						<view>电话</view>
						<view>{{item.phone}}</view>
					</view>
				</view>
			</template>
		</view>

		<view class="u-type-white-bg u-p-30 u-type-white-bg u-font-28 u-font-bold u-m-t-30" v-if="info.verify_user_info.nickname">
			<view class="u-font-28 u-font-bold">
				核销员
			</view>
			<view class="u-m-t-30 u-flex">
				<u-avatar :src="info.verify_user_info.avatar" size="80"></u-avatar>
				<view class="u-m-l-15 u-h-80 u-flex-c-c">
					<view>{{info.verify_user_info.nickname}}</view>
					<view class="u-font-24">{{info.verify_user_info.phone}}</view>
				</view>
			</view>
		</view>


		<!-- 订单信息 -->
		<view class="u-type-white-bg u-p-30 u-type-white-bg u-font-28 u-font-bold u-m-t-30">
			<view class="u-flex u-row-between" @click="isShow2 = !isShow2">
				<view>订单明细</view>
				<u-icon name="arrow-down" v-if="isShow2"></u-icon>
				<u-icon name="arrow-up" v-if="!isShow2"></u-icon>
			</view>
			<view v-if="isShow2">
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						订单编号
					</view>
					<view class="u-font-bold">{{info.order_num}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						下单时间
					</view>
					<view class="u-font-bold">{{info.create_time | date('yy.mm.dd hh:MM')}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30" v-if="!(pageType == 1 && Number(info.amount) <= 0)">
					<view class="u-hui">
						优惠券
					</view>
					<view class="u-font-bold">-￥{{info.coupon_amount}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30" v-if="!(pageType == 1 && Number(info.amount) <= 0)">
					<view class="u-hui">
						积分抵扣
					</view>
					<view class="u-font-bold">-￥{{info.deduct_amount}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						实际支付
					</view>
					<view class="u-font-bold" v-if="!(pageType == 1 && Number(info.amount) <= 0)">￥{{info.amount}}</view>
					<view class="u-font-bold" v-else>{{info.deduct_point}}积分</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30">

					<view class="u-font-bold">{{info.verify_user_info.nickname}}</view>
				</view>


			</view>
		</view>



		<!-- 商品评价 -->
		<u-popup v-model="commentShow" mode="bottom" border-radius="15" closeable>
			<view class="u-p-30">
				<view class="u-font-28 u-font-bold u-p-b-30  u-text-center">
					商品评价
				</view>
				<view class="u-flex  u-p-tb-15 u-font-34 u-row-between">
					<view class="u-flex">
						<view class="u-m-r-15">商品评价</view>
						<u-rate :count="5" active-color="#196758" size="50" v-model="form.comment_point"></u-rate>
					</view>
					<view class="u-text-right">{{form.comment_point}}分</view>
				</view>
				<view class="u-w-690 u-radius-10 u-p-20 u-m-t-30" style="background-color: #F5F5F5;">
					<u-input type="textarea" height="100" v-model="form.comment" placeholder="请输入您的评价"></u-input>
					<u-upload :custom-btn="true" width="138" height="138" :action="uploadUrl" @on-success="uploadImages($event,'comment_thumb',false)" :fileList="comment_thumb"
						@on-remove="removeImages($event,'comment_thumb',false)">
						<image slot="addBtn" src="/static/images/upload-img.png" class="u-w-138 u-h-138" mode="aspectFill">
						</image>
					</u-upload>

				</view>
				<view class="u-p-30">
					<u-button @click="order_comment_service">确认评价</u-button>
				</view>
			</view>
		</u-popup>

		<template v-if="!isWriteOff && info.user_id == userInfo.id">
			<view class="submit-btn u-p-30 u-type-white-bg u-text-right" v-if="info.status == 2 || (pageType == 1 && info.status == 4)">
				<u-button size="mini" shape="square" :custom-style="{width:'120rpx',marginLeft:'30rpx'}" type="info" @click="cancel_order(info)" v-if="info.status == 2 ">取消订单</u-button>
				<u-button size="mini" shape="square" :custom-style="{width:'120rpx',marginLeft:'30rpx'}" @click="commentShow = true"
					v-if="pageType == 1 && info.status == 4 && config.is_comment == 1">评价订单</u-button>
			</view>
			<view class="submit-btn u-p-30 u-type-white-bg u-flex u-row-between" v-if="info.status == 1">
				<view class="u-font-24 grey">
					<text>合计:</text>
					<text class="u-font-32 u-price-c u-font-bold">￥{{info.amount}}</text>
				</view>
				<u-button :custom-style="{width:'276rpx'}" @click="pay(info)">立即支付</u-button>
			</view>
		</template>
		<view class="submit-btn u-p-30" v-if="isWriteOff == 1 && info.status == 2">
			<u-button @click="verify_order">确认核销</u-button>
		</view>
	</view>
</template>

<script>
	import {
		uploadUrl
	} from "@/common/settings.js"
	export default {
		data() {
			return {
				uploadUrl,
				order_num: '',
				isShow: true,
				isShow2: true,
				isWriteOff: 0,
				pageType: 1, //1是服务 2是活动
				info: {},
				form: {
					comment: '',
					comment_point: 5,
					comment_thumb: [],
				},
				comment_thumb: [],
				commentShow: false,
			};
		},
		onLoad(op) {
			if (op.isWriteOff) this.isWriteOff = op.isWriteOff
			this.order_num = op.order_num
			this.pageType = op.pageType
			this.order_info()
		},
		methods: {
			// 删除图
			removeImages(e, key, isOne) {
				if (isOne) {
					this.form[key] = ''
				} else {
					this.form[key].splice(e, 1)
				}
			},
			// 上传图
			uploadImages(e, key, isOne) {
				if (isOne) {
					this.form[key] = e.data.filepath
				} else {
					this.form[key].push(e.data.filepath)
				}
			},
			// 评价服务订单
			async order_comment_service() {
				try {
					let params = {
						...this.form,
						order_num: this.order_num
					}
					let res = await this.$u.api.order_comment_service(params)
					this.$u.toast(res.msg)
					setTimeout(() => {
						this.order_info()
					}, 1000)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 核销订单
			async verify_order() {
				try {
					let params = {
						order_num: this.order_num
					}
					let key = 'verify_order_service'
					if (this.pageType == 2) key = 'verify_order_activity'
					let res = await this.$u.api[key](params)
					this.$u.toast(res.msg)
					setTimeout(() => {
						this.order_info()
					}, 1000)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 支付
			async pay(item) {
				try {
					let res = await this.$u.api.order_pay({
						order_num: item.order_num,
						type: this.pageType == 1 ? 5 : 4
					})
					this.$u.func.wxappPay({
						payInfo: res.data.data,
						success: (e) => {
							this.$u.func.showToast("支付成功")
							setTimeout(() => {
								this.order_info()
							}, 1000)
						},
						fail: () => {
							this.$u.func.showToast("支付失败")
							setTimeout(() => {
								this.order_info()
							}, 1000)
						}
					})
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			async cancel_order(item) {
				uni.showModal({
					title: '提示',
					content: `确认取消订单吗？`,
					success: async (e) => {
						if (e.confirm) {
							try {
								let params = {
									order_num: item.order_num
								}
								let key = 'cancel_order_service'
								if (this.pageType == 2) key = 'cancel_order_activity'
								let res = await this.$u.api[key](params)
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.order_info()
								}, 1000)
							} catch (e) {
								console.log(e);
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			async order_info() {
				try {
					let params = {
						order_num: this.order_num
					}
					let key = 'order_info_service'
					if (this.pageType == 2) key = 'order_info_activity'
					let res = await this.$u.api[key](params)
					this.info = res.data
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
		}
	}
</script>

<style lang="scss" scoped>
	.container {
		padding-bottom: 150rpx;
	}
</style>