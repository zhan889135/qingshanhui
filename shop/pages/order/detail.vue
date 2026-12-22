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
				<image src="/static/images/order-status-2.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的订单已提交，等待配送中</view>
				</view>
			</view>
			<view v-if="info.status== 4" class="u-flex">
				<image src="/static/images/order-status-3.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的快递正在路上，请注意查收</view>
				</view>
			</view>
			<view v-if="info.status == 6 " class="u-flex">
				<image src="/static/images/order-status-4.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的快递已签收，期待你的评价</view>
				</view>
			</view>
			<view v-if="info.status == 8" class="u-flex">
				<image src="/static/images/order-status-5.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的快递已签收，欢迎再次使用</view>
				</view>
			</view>
			<view v-if="info.status == 10 || info.status == 12" class="u-flex">
				<image src="/static/images/order-status-6.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
				<view class="u-m-l-15 u-h-70 u-flex-c-c">
					<view class="u-font-24 u-font-bold">{{info.status_desc}}</view>
					<view class="u-font-20 grey">您的订单已取消，欢迎再次使用</view>
				</view>
			</view>
		</view>



		<!-- 收货地址 -->
		<view class="u-type-white-bg  u-p-30 u-rela u-m-tb-30">
			<view class=" u-font-bold u-font-30 ">
				{{info.username }} {{info.user_phone}}
			</view>
			<view class="u-font-26 u-m-t-15 u-hui">
				{{info.user_address}}
			</view>
			<image src="/static/images/address-line.png" class="u-h-4 u-w-750 u-abso u-abso-l-0 u-abso-b-0" mode="aspectFill">
			</image>
		</view>


		<!-- 商品信息 -->
		<view class="u-p-30 u-type-white-bg" style="padding-top: 0;">
			<view class="u-flex u-col-top u-m-t-30" v-for="goods in info.goods_list" :key="goods.id">
				<u-image :src="goods.image" mode="aspectFill" width="140" height="140" border-radius="10" class="u-shrink-no">
				</u-image>
				<view class="u-m-l-20 u-w-500 u-flex-c-c u-h-140 ">
					<view class="u-flex u-row-between">
						<view class="u-font-26 u-font-bold u-flex u-row-between  u-line-1" :style="{width:goods.refund_status_desc ? '280rpx' : '400rpx'}">
							{{goods.goods_name}}
						</view>
						<view class="u-font-22 u-hui" v-if="goods.refund_status_desc">{{goods.refund_status_desc}}
						</view>
					</view>
					<text class=" u-font-22 u-hui">{{goods.sku_value || ''}}</text>
					<!-- <text class="u-font-22 grey">x{{goods.count}}</text> -->
					<view class="u-font-26  u-flex u-row-between u-width-100">
						<view class="u-font-bold">￥{{goods.one_price}}</view>
						<text class="u-font-22 grey">x{{goods.count}}</text>
						<!-- <u-button type="info" size="mini" :custom-style="{color:'#999',border:'1rpx solid #999'}"
							@click="$u.route(`pages/order/refund?order_num=${item.order_num}&goodsId=${goods.id}`)" v-if="item.pay_time && isShop == 0">售后管理</u-button> -->
					</view>
				</view>
			</view>
		</view>


		<!-- 物流信息 -->
		<!-- 	<view class="u-m-tb-30 u-type-white-bg u-p-30 u-flex u-row-between" v-if="info.express_num" @click="expressShow = true">
			<view class="u-flex">
				<image src="/static/images/wuliu.png" class="u-w-48 u-h-48 u-m-r-15" mode="aspectFill"></image>
				<view class="u-font-28 u-font-bold">{{info.express}} {{info.express_num}}</view>
			</view>
			<u-icon name="arrow-right"></u-icon>
		</view> -->

		<!-- 订单信息 -->
		<view class="u-type-white-bg u-p-30 u-type-white-bg u-font-28 u-m-t-30">
			<view class="u-flex u-row-between" @click="isShow = !isShow">
				<view>订单明细</view>
				<u-icon name="arrow-down" v-if="!isShow"></u-icon>
				<u-icon name="arrow-up" v-if="isShow"></u-icon>
			</view>
			<view v-if="isShow">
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
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						优惠券
					</view>
					<view class="u-font-bold">-￥{{info.coupon_amount}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						积分抵扣
					</view>
					<view class="u-font-bold">-￥{{info.deduct_amount}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30">
					<view class="u-hui">
						实际支付
					</view>
					<view class="u-font-bold">￥{{info.amount}}</view>
				</view>

				<view class="u-flex u-row-between u-m-t-30" v-if="info.pay_type_name">
					<view class="u-hui">
						支付方式
					</view>
					<view class="u-font-bold">{{info.pay_type_name}}</view>
				</view>
				<view class="u-flex u-row-between u-m-t-30" v-if="info.exp_name">
					<view class="u-hui">
						物流信息
					</view>
					<view class="u-font-bold">{{info.exp_name}}-{{info.exp_num}}</view>
				</view>
			</view>
		</view>

		<u-gap height="180"></u-gap>

		<!-- 物流信息 -->
		<u-popup v-model="expressShow" mode="bottom" border-radius="14" closeable>
			<view class="u-p-30" style="height: 1000rpx;overflow: scroll;" v-if="expressInfo">
				<view class="u-p-b-30 u-font-32 u-font-bold">物流信息</view>
				<view class="u-flex u-row-between u-p-b-30 u-m-b-30 u-border-bottom">
					<view class="u-flex">
						<u-icon name="car" size="35" class="u-m-r-30"></u-icon>
						<view class="u-font-28">
							<text class="u-main-c">{{info.exp_name}}：</text>
							<text>{{info.exp_num}}</text>
						</view>
					</view>
					<view class="u-w-80    u-text-center u-main-c" @click="copyOrderNum(info.exp_num)">复制
					</view>
				</view>
				<u-time-line>
					<u-time-line-item v-for="item,i in expressInfo" :key="item.id">
						<!-- 此处没有自定义左边的内容，会默认显示一个点 -->
						<template v-slot:content>
							<view :class="{'u-main-c':item.status == '签收'}">
								<view class="u-order-desc">{{item.status}}</view>
								<view class="u-order-time">{{item.time}}</view>
							</view>
						</template>
					</u-time-line-item>
				</u-time-line>
			</view>
		</u-popup>
		<!-- 商品评价 -->
		<u-popup v-model="show" mode="bottom" border-radius="15" closeable>
			<view class="u-p-30">
				<view class="u-font-28 u-font-bold u-p-b-30  u-text-center">
					商品评价
				</view>
				<view class="u-flex  u-p-tb-15 u-font-34 u-row-between">
					<view class="u-flex">
						<view class="u-m-r-15">商品评价</view>
						<u-rate :count="5" active-color="#196758" size="50" v-model="form.point"></u-rate>
					</view>
					<view class="u-text-right">{{form.point}}分</view>
				</view>
				<view class="u-w-690 u-radius-10 u-p-20 u-m-t-30" style="background-color: #F5F5F5;">
					<u-input type="textarea" height="100" v-model="form.content" placeholder="请输入您的评价"></u-input>
					<u-upload :custom-btn="true" width="138" height="138" :action="uploadUrl" @on-success="uploadImages($event,'thumb')" :fileList="thumb" @on-remove="removeImages($event,'thumb')">
						<image slot="addBtn" src="/static/images/upload-img.png" class="u-w-138 u-h-138" mode="aspectFill">
						</image>
					</u-upload>

				</view>
				<view class="u-p-30">
					<u-button @click="add_comment">确认评价</u-button>
				</view>
			</view>
		</u-popup>

		<!-- 退款弹框 -->
		<u-popup mode="bottom" border-radius="20" closeable v-model="refundShow">
			<view class="u-p-30">
				<view class="u-font-30 u-font-bold u-p-b-30 u-text-center u-border-bottom">请选择商品</view>
				<scroll-view scroll-y="true" class="u-h-750">
					<view class="u-m-t-30 u-flex u-p-b-30 u-border-bottom" v-for="item in info.goods_list" :key="item.id" @click="changeSelect(item)">
						<u-icon name="checkmark-circle-fill" size="40" :color="isSelect(item,selectGoods) ? '#196758' : '#eeeeee'"></u-icon>
						<view class="u-m-l-15 u-flex">
							<view class="u-w-150 u-h-150 u-rela">
								<u-image width="150" height="150" :src="item.image" border-radius="10"></u-image>
								<view v-if="item.refund_status_desc" class="u-abso u-abso-t-0 u-abso-l-0 u-zindex-9 white u-w-100 u-text-center u-p-tb-5 u-font-20" style="background-color: #FFA200;">
									{{item.refund_status_desc}}
								</view>
							</view>
							<view class="u-h-150 u-w-400 u-flex-c-c u-m-l-15">
								<view class="u-font-30 u-font-bold u-line-2">{{item.goods_name}}</view>
								<view class="u-font-22 grey">{{item.sku_value || ''}}</view>
								<view class="u-flex u-row-between">
									<view class=" u-font-bold">
										<text class="u-font-20">￥</text>
										<text class="u-font-32">{{item.one_price}}</text>
									</view>
									<view class="u-font-24 u-hui">x{{item.count}}</view>
								</view>
							</view>
						</view>
					</view>
				</scroll-view>
				<view class="u-p-30">
					<u-button @click="confirmRefund">确认申请</u-button>
				</view>
			</view>
		</u-popup>

		<template v-if="!isWriteOff && info.user_id == userInfo.id">
			<view class="submit-btn u-p-30 u-text-right" v-if="info.status != 1">
				<u-button :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini" plain v-if="info.status == 2 || (info.status == 4)" @click="cancel_order(info,'取消订单')">取消订单</u-button>
				<u-button :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini" v-if="(info.status == 4 )" @click="refundShow = true" plain>申请售后</u-button>
				<u-button :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini" v-if="info.status == 4" @click="confirm_order(info)">确认收货</u-button>
				<u-button @click="$u.route(`/pages/order/evaluation?order_num=${info.order_num}`)" :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini"
					v-if="info.status == 6 && config.is_comment == 1">商品评价</u-button>

			</view>
			<view class="submit-btn u-p-30 u-flex u-row-between" v-if="info.status == 1">
				<view>
					<text class="u-font-24 grey">合计：</text>
					<text class="u-font-36 u-price-c u-font-bold">￥{{info.amount}}</text>
				</view>
				<view>
					<u-button :custom-style="{width:'400rpx'}" @click="pay(info)">立即支付</u-button>
				</view>
			</view>
		</template>
		<!-- 	<view class="submit-btn u-p-b" v-if="isWriteOff == 1 && info.status == 4">
			<u-button @click="order_complete_order">确认核销</u-button>
		</view> -->
	</view>
</template>

<script>
	import {
		uploadUrl
	} from "@/common/settings.js"

	export default {
		data() {
			return {
				order_num: '',
				info: {},
				expressShow: false,
				show: false,
				expressInfo: {},
				isShow: true,
				form: {
					point: 5,
					content: '',
					thumb: []
				},
				thumb: [],
				uploadUrl,
				// payPopupoShow: false,
				payType: 2,
				payShow: false,
				shop_info: {},
				// logisticsShow: false,
				// codeShow: false,
				// completeShow: false,
				// deliver_images: [],
				isWriteOff: 0,
				refundShow: false,
				selectGoods: [],
			}
		},
		onLoad(op) {
			this.order_num = op.order_num

			if (op.commentShow) this.show = true
			// if (op.logisticsShow) this.logisticsShow = true
			if (op.refundShow) this.refundShow = true
			if (op.isWriteOff) this.isWriteOff = 1

		},
		onShow() {
			this.get_order_info()
		},
		methods: {
			async order_complete_order() {
				try {
					let params = {
						order_num: this.order_num
					}
					let res = await this.$u.api.order_complete_order(params)
					this.$u.toast(res.msg)
					uni.$emit('reload')
					setTimeout(() => {
						uni.navigateBack()
					}, 1000)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			endTime() {
				setTimeout(() => {
					this.get_order_info()
				}, 5000)
			},
			// 申请售后
			confirmRefund() {
				if (this.selectGoods.length == 0) return this.$u.toast('请选择商品')

				uni.navigateTo({
					url: `/pages/order/refund?id=${this.selectGoods[0].id}&order_num=${this.order_num}`,
					success: () => {
						this.refundShow = false
						this.selectGoods = []
					}
				})
			},
			// 选择退款商品
			changeSelect(item) {
				if (item.refund_status_desc) return this.$u.toast("此商品在售后中")
				this.selectGoods = [item]
				// if (this.isSelect(item, this.selectGoods)) {
				// 	this.selectGoods = this.selectGoods.filter(e => e.id != item.id)
				// } else {
				// 	this.selectGoods.push({
				// 		id: item.id,
				// 	})
				// }
			},
			// 判断当前是否选中
			isSelect(item, list = []) {
				let is = list.some(e => e.id == item.id)
				return is
			},
			previewImage(urls, current) {
				uni.previewImage({
					urls,
					current
				})
			},
			closeLogisticsVue() {
				this.logisticsShow = false
			},
			openLocation(item) {
				uni.openLocation({
					latitude: Number(item.lat),
					longitude: Number(item.lng),
					name: item.name
				})
			},
			makePhoneCall(phoneNumber) {
				uni.makePhoneCall({
					phoneNumber
				})
			},
			// 确认支付
			async pay(item) {
				try {
					let params = {
						order_num: item.order_num,
						type: 1
					}
					let result = await this.$u.api.order_pay(params)
					this.$u.func.wxappPay({
						payInfo: result.data.data,
						success: (e) => {
							this.payShow = false
							this.$u.func.showToast("支付成功")
							setTimeout(() => {
								this.get_order_info()
							}, 500)
						},
						fail: () => {
							this.$u.func.showToast("支付失败")
						}
					})

				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 商品评价
			async add_comment() {
				try {
					let params = JSON.parse(JSON.stringify(this.form))
					// params.thumb = this.form.thumb.join(',')
					params.order_num = this.order_num
					let res = await this.$u.api.add_comment_order(params)
					this.$u.toast(res.msg)
					this.show = false
					setTimeout(() => {
						this.get_order_info()
					}, 500)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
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
			// 获取物流信息
			async get_order_express() {
				try {
					let params = {
						order_num: this.info.order_num,
						// exp_num: this.info.num
					}
					let res = await this.$u.api.get_order_express(params)
					this.expressInfo = res.data
					// this.show = true
				} catch (e) {
					console.log(e);
					// this.$u.toast(e.msg)
				}
			},
			gps(item) {
				uni.openLocation({
					latitude: Number(item.lat),
					longitude: Number(item.lng),
					name: item.shop_address + item.address,
					success: function() {
						console.log('success');
					}
				});
			},
			// 取消订单
			cancel_order(item, text) {
				uni.showModal({
					title: "提示",
					content: `确认${text}吗`,
					success: async (res) => {
						if (res.confirm) {
							try {
								let res = await this.$u.api.cancel_order({
									order_num: item.order_num,
								})
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.get_order_info()
								}, 500)
							} catch (e) {
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			confirm_order(item) {
				uni.showModal({
					title: "提示",
					content: "确认收到货了吗",
					success: async (res) => {
						if (res.confirm) {
							try {
								let res = await this.$u.api.confirm_order({
									order_num: item.order_num,
								})
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.get_order_info()
								}, 500)
							} catch (e) {
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			copyOrderNum(num) {
				uni.setClipboardData({
					data: num
				})
			},
			// 获取详情 
			async get_order_info() {
				try {
					let params = {
						order_num: this.order_num
					}
					let res = await this.$u.api.get_order_info(params)
					this.info = res.data
					// this.shop_info = res.data.shop_info
					// if (this.info.express_num) {
					// 	this.get_order_express()
					// }
				} catch (e) {
					console.log(e);
				}
			},
		}
	}
</script>

<style lang="scss" scoped>
	.line {
		width: 110rpx;
		height: 14rpx;
		background: #FFA700;
		opacity: 0.2;
		margin-top: -15rpx;
	}
</style>