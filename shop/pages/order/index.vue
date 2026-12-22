<template>
	<view class="container">
		<!-- :auto-scroll-to-top-when-reload="false" :auto-clean-list-when-reload="false" -->
		<z-paging ref='paging' v-model='dataList' @query='queryList' :fixed='true' :auto-scroll-to-top-when-reload="false" :auto-clean-list-when-reload="false">
			<view slot="top">
				<u-navbar :is-back="true" title="" title-color="rgba(0,0,0,0)" :background="{background:'#fff'}" :border-bottom="false" slot="top">
					<view class="u-flex" style="padding: 30rpx 0 30rpx 100rpx;">
						<view class="u-flex u-radius-40" style="background-color: #F5F5F5;">
							<view :class="{'default-tab':1,'active-tab':curTab == 1}" @click="changeTab(1)">
								订单
							</view>
							<view :class="{'default-tab':1,'active-tab':curTab == 2}" @click="changeTab(2)">
								售后
							</view>
						</view>
					</view>
				</u-navbar>
				<u-tabs :list="tabList" :is-scroll="true" :current="current" @change="tabChange" active-color="#196758" font-size="26"></u-tabs>
			</view>

			<view class="card-all" @click="goDetail(item)" v-for="item in dataList" :key="item.id">
				<view class="u-flex u-row-between u-p-b-30 u-border-bottom">
					<view class="u-font-24 u-font-bold u-flex">
						<text>{{item.order_num}}</text>
					</view>
					<view class="u-font-24 u-main-c">{{item.status_desc}}</view>
				</view>
				<view class="u-flex u-col-top u-m-t-30" v-for="goods in item.goods_list" :key="goods.id">
					<u-image :src="goods.image" mode="aspectFill" width="140" height="140" border-radius="10" class="u-shrink-no">
					</u-image>
					<view class="u-m-l-20 u-w-470 u-flex-c-c u-h-140 ">
						<view class="u-flex u-row-between">
							<view class="u-font-26 u-font-bold u-flex u-row-between  u-line-1" :style="{width:goods.refund_status ? '280rpx' : '400rpx'}">
								{{goods.goods_name}}
							</view>
							<view class="u-font-22 u-hui" v-if="goods.status">{{goods.status_text}}
							</view>
						</view>
						<text class=" u-font-22 u-hui">{{goods.sku_value || ''}}</text>

						<view class="u-font-26  u-flex u-row-between u-width-100">
							<view class="u-font-bold">￥{{goods.one_price}}</view>
							<text class="u-font-22 grey">x{{goods.count}}</text>
							<!-- <u-button type="info" size="mini" :custom-style="{color:'#999',border:'1rpx solid #999'}"
								@click="$u.route(`pages/order/refund?order_num=${item.order_num}&goodsId=${goods.id}`)" v-if="item.pay_time && isShop == 0">售后管理</u-button> -->
						</view>
					</view>
				</view>
				<view class="u-p-t-30 u-border-top  u-m-t-30 u-text-right">
					<text class="u-font-24 u-m-r-15">共{{getCount(item)}}件商品</text>
					<text class="u-font-24 grey">合计：</text>
					<text class="u-font-24 u-main-c">￥</text>
					<text class="u-font-32 u-main-c u-font-bold">{{item.amount || item.refund_amount}}</text>
				</view>
				<view class="u-m-t-30 u-text-right" v-if="(item.status == 1 ||  item.status == 2 ||  item.status == 4  ||  item.status == 6) && curTab == 1">

					<u-button plain size="mini" v-if="item.status == 1 || item.status == 2" :custom-style="{'margin-left': '30rpx'}" @click="cancel_order(item,'确认取消订单吗？')">取消订单</u-button>
					<u-button size="mini" :custom-style="{'margin-left': '30rpx'}" @click="pay(item)" v-if="item.status == 1">立即付款</u-button>
					<u-button size="mini" :custom-style="{'margin-left': '30rpx'}" @click="$u.route(`/pages/order/detail?order_num=${item.order_num}&refundShow=1`)" v-if="(item.status == 4 )"
						plain>申请售后</u-button>
					<u-button size="mini" :custom-style="{'margin-left': '30rpx'}" v-if="item.status == 4" @click="confirm_order(item)">确认收货</u-button>
					<!-- <u-button size="mini" :custom-style="{'margin-left': '30rpx'}" v-if="item.status == 4" @click="goDetail(item)">核销码</u-button> -->
					<u-button size="mini" :custom-style="{'margin-left': '30rpx'}" @click="$u.route(`/pages/order/evaluation?order_num=${item.order_num}`)"
						v-if="item.status == 6 && config.is_comment == 1">商品评价</u-button>
				</view>
			</view>
		</z-paging>
		<!-- 		<u-mask :show="codeShow">
			<view class="u-w-560 u-h-700 u-rela" style="margin: 200rpx auto 30rpx;">
				<view class="u-w-560 u-h-700 u-abso u-abso-l-0 u-abso-t-0 u-text-center u-type-white-bg u-radius-10">
					<view class="u-p-30 u-text-center u-font-24 u-font-bold u-main-c" v-if="curItem.shop_info">
						{{curItem.shop_info.name}}
					</view>
					<image :src="curItem.cav_qr_code" class="u-w-400 u-h-400 u-m-b-30" show-menu-by-longpress></image>
					<view class="u-font-24 u-hui">请将二维码出示给工作人员</view>
					<view class="u-p-lr-60 u-m-t-20">
						<u-button @click="saveImg(curItem.cav_qr_code)">保存图片</u-button>
					</view>
				</view>
			</view>
			<view class="u-text-center" @click="codeShow = false">
				<image src="/static/images/close.png" class="u-w-80 u-h-80"></image>
			</view>
		</u-mask> -->
	</view>
</template>

<script>
	export default {
		data() {
			return {
				curTab: 1,
				tabList: [{
						name: '全部',
						status: ''
					},
					{
						name: '待付款',
						status: 1
					},
					{
						name: '待发货',
						status: 2
					},
					{
						name: '待收货',
						status: 4
					},
					// {
					// 	name: '待评价',
					// 	status: 6
					// },
					{
						name: '已完成',
						status: 8
					},
					{
						name: '已取消',
						status: 10
					}
				],
				current: 0,
				status: '',
				dataList: [],
				codeShow: false,
				curItem: {},
				isShop: 0
			}
		},

		onLoad(op) {


		},
		onShow() {
			this.$nextTick(() => {
				this.$refs.paging.reload()
			})
		},
		methods: {
			changeTab(type) {
				this.curTab = type
				if (this.curTab == 1) {
					this.tabList = [{
							name: '全部',
							status: ''
						},
						{
							name: '待付款',
							status: 1
						},
						{
							name: '待发货',
							status: 2
						},
						{
							name: '待收货',
							status: 4
						},
						{
							name: '待评价',
							status: 6
						},
						{
							name: '已完成',
							status: 8
						},
						{
							name: '已取消',
							status: 10
						}
					]
				} else {
					this.tabList = [{
							name: '全部',
							status: ''
						},
						{
							name: '售后中',
							status: 1
						},
						{
							name: '已通过',
							status: 2
						},
						{
							name: '已拒绝',
							status: 4
						},
						{
							name: '已取消',
							status: 12
						}
					]
				}
				this.$refs.paging.reload()
			},
			openLocation(item) {
				uni.openLocation({
					latitude: Number(item.lat),
					longitude: Number(item.lng),
					name: item.name
				})
			},
			getCount(item) {
				let num = 0
				item.goods_list.forEach(e => {
					num += e.count
				})
				return num
			},

			// 支付
			async pay(item) {
				try {
					let res = await this.$u.api.order_pay({
						order_num: item.order_num,
						type: 1
					})
					this.$u.func.wxappPay({
						payInfo: res.data.data,
						success: (e) => {
							this.$u.func.showToast("支付成功")
							setTimeout(() => {
								this.$refs.paging.reload()
							}, 500)
						},
						fail: () => {
							this.$u.func.showToast("支付失败")
							setTimeout(() => {
								this.$refs.paging.reload()
							}, 500)
						}
					})
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},

			goDetail(item) {
				if (this.curTab == 1) this.$u.route(`/pages/order/detail?order_num=${item.order_num}`)
				if (this.curTab == 2) this.$u.route(`/pages/order/refund?id=${item.detail_id}`)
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
									this.$refs.paging.reload()
								}, 500)
							} catch (e) {
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			async cancel_order(item, content) {
				uni.showModal({
					title: '提示',
					content,
					success: async (res) => {
						if (res.confirm) {
							try {
								let params = {
									order_num: item.order_num
								}
								let res = await this.$u.api.cancel_order(params)
								this.$u.toast(res.msg)
								setTimeout(() => {
									this.$refs.paging.reload()
								}, 500)
							} catch (e) {
								console.log(e);
								this.$u.toast(e.msg)
							}
						}
					}
				})
			},
			// 获取我的订单
			async queryList(page) {
				try {
					let params = {
						page,
						status: this.status
					}
					let key = 'get_order_list'
					if (this.curTab == 2) key = 'refund_order_list'
					let res = await this.$u.api[key](params)
					this.$refs.paging.complete(res.data.data);
				} catch (e) {
					console.log(e);
					this.$refs.paging.complete([]);
				}
			},

			tabChange(e) {
				this.current = e
				this.status = this.tabList[e].status
				this.$refs.paging.reload()
			},
		}
	}
</script>

<style lang="scss" scoped>
	.default-tab {
		width: 188rpx;
		height: 66rpx;
		font-size: 30rpx;
		color: #333333;
		position: relative;
		display: flex;
		align-items: center;
		justify-content: center;
		background: #F5F5F5;

		.line {
			display: none;
		}
	}

	.active-tab {
		font-size: 30rpx;
		color: #fff;
		background: #196758;
		border-radius: 40rpx;
	}
</style>