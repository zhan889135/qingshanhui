<template>
	<view class="container">


		<view class="card-all" v-if="dataList.length">
			<view class="u-flex" v-if="myShop.id">
				<image :src="myShop.logo" class="u-w-70 u-h-70 u-radius-o" mode="aspectFill"></image>
				<view class="u-font-26 u-font-bold u-m-l-15">{{myShop.shop_name}}</view>
			</view>
			<view class="u-flex u-m-t-30 u-p-b-30 u-border-bottom" v-for="item in dataList" :key="item.id">
				<u-icon name="checkmark-circle-fill" size="42" :color="isSelect(item,selectGoods) ? '#1A6758' : '#eeeeee'" @click="changeSelect(item)"></u-icon>
				<view class="u-m-l-15 u-flex u-col-top">
					<u-image width="140" height="140" border-radius="10" :src="item.image" @click="changeSelect(item)"></u-image>
					<view class="u-w-400 u-h-140 u-flex-c-c u-m-l-15">
						<view class="u-flex u-row-between">
							<view class="u-font-28 u-font-bold u-line-2 u-w-350">{{item.goods_name}}</view>
							<u-icon name="trash" size="32" @click="delCar(item)"></u-icon>
						</view>

						<view class="u-font-22 u-hui u-m-t-15">{{item.sku_value || ''}}</view>
						<view class="u-flex u-row-between u-m-t-15">
							<view class="u-font-bold u-price-c">
								<text class="u-font-20">￥</text>
								<text class="u-font-32">{{item.price}}</text>
							</view>
							<view class="u-m-t-15">
								<u-number-box min="1" v-model="item.count" disabled-input size="24" input-width="60" @minus="set_cart($event,item,item.count)"
									@plus="set_cart($event,item)"></u-number-box>
							</view>

							<!-- <view class="u-flex u-row-between">
								<image src="/static/images/jian.png" class="u-w-50 u-h-50" @click.stop="changeCart(item,false)"></image>
								<view class="u-w-60 u-font-24 u-text-center">{{item.count}}</view>
								<image src="/static/images/jia.png" class="u-w-50 u-h-50" @click.stop="changeCart(item,true)"></image>
							</view> -->
						</view>
					</view>
				</view>
			</view>
		</view>

		<view class="u-abso-center" style="top: 200rpx;" v-if="dataList.length == 0">
			<u-empty text="暂无数据" mode="car"></u-empty>
		</view>



		<view class="submit-btn u-p-30 u-flex u-row-between u-type-white-bg">
			<view class="u-flex u-font-24" @click="allSelect">
				<u-icon name="checkmark-circle-fill" size="42" :color="isAllSelect ? '#1A6758' : '#eeeeee'"></u-icon>
				<text class="u-m-l-15">全选</text>
			</view>
			<view class="orange u-p-lr-15" @click="delCar" v-if="selectGoods.length">删除</view>
			<view class="u-flex">
				<view class="u-m-r-30">
					<text class="u-font-24 u-font-bold">￥</text>
					<text class="u-font-38 u-font-bold">{{allPrice}}</text>
				</view>
				<u-button :custom-style="{width:'240rpx'}" @click="goPay">结算</u-button>
			</view>
		</view>

	</view>
</template>

<script>
	export default {
		data() {
			return {
				dataList: [],
				selectGoods: [],
				myShop: {},
			};
		},
		onShow() {
			this.myShop = uni.getStorageSync('myShop') || {}
			this.queryList()
			if (this.isLogin) this.getUserInfo()
		},
		onLoad() {
			uni.$on('reload', () => {
				this.$refs.paging.reload()
			})
			// uni.$on('reloadGoods', () => {

			// })
		},
		computed: {
			isAllSelect() {
				return this.dataList.length == this.selectGoods.length
			},
			allPrice() {
				let price = 0
				this.selectGoods.forEach(item => {
					// price += item.price * item.count
					let obj = this.dataList.find(e => e.id == item.id)
					price += obj.price * obj.count
				})
				return price.toFixed(2)
			},
		},
		methods: {
			// 前往购买
			// goPay(type) {
			// 	if (!this.$u.func.checkLogin()) return
			// 	if (this.attrData.stock <= 0) return this.$u.toast("库存不足")
			// 	let data = {
			// 		goods_id: this.info.id,
			// 		sku_id: this.attrData?.sku_id,
			// 		count: this.number,
			// 	}
			// 	uni.navigateTo({
			// 		url: `/pages/order/pay-order?payData=${JSON.stringify(data)}`
			// 	})
			// },
			async changeCart(item, is) {
				let count = item.count
				let index = this.dataList.findIndex(ele => ele.id == item.id)
				if (count == 1 && !is) {
					uni.showModal({
						title: '提示',
						content: '确认删除选中的商品吗？',
						success: async (e) => {
							if (e.confirm) {
								try {
									let params = {
										id: item.id,
										delete: 1
									}
									let res = await this.$u.api.set_cart(params)
									this.queryList()
									this.getUserInfo()
									uni.$emit('reloadGoods')
								} catch (e) {
									console.log(e);
									this.$u.toast(e.msg)
								}
							} else {
								let index = this.dataList.findIndex(ele => ele.id == item.id)
								let obj = JSON.parse(JSON.stringify(item))
								obj.count = 1
								this.$set(this.dataList, index, obj)
							}
						}
					})
					return
				}
				if (is) count++
				if (!is) count--
				try {
					let params = {
						id: item.id,
						count: count
					}
					let res = await this.$u.api.set_cart(params)
					// this.queryList()
					this.$set(item, 'count', count)
					uni.$emit('reloadGoods')
					this.getUserInfo()
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},

			// 操作购物车
			async set_cart(e, item, count2) {
				console.log(item, e, count2);
				if (!this.$u.func.checkLogin()) return
				let count = e.value
				if (!count) {
					uni.showModal({
						title: '提示',
						content: '确认删除选中的商品吗？',
						success: async (e) => {
							if (e.confirm) {
								try {
									let params = {
										id: item.id,
										delete: 1
									}
									let res = await this.$u.api.set_cart(params)
									if (!count) this.queryList()
									this.getUserInfo()
									uni.$emit('reloadGoods')
								} catch (e) {
									console.log(e);
									this.$u.toast(e.msg)
								}
							} else {
								let index = this.dataList.findIndex(ele => ele.id == item.id)
								let obj = JSON.parse(JSON.stringify(item))
								obj.count = 1
								this.$set(this.dataList, index, obj)
							}
						}
					})
					return
				}
				try {
					let params = {
						id: item.id,
					}
					if (count > 0) params.count = count
					if (!count) params.delete = 1
					console.log(params);
					// return
					let res = await this.$u.api.set_cart(params)
					if (!count) this.queryList()
					uni.$emit('reloadGoods')
					this.getUserInfo()
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			async getUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo()
					this.$u.vuex('userInfo', res.data)
				} catch (e) {
					this.$u.vuex('userInfo', {})
					this.$u.vuex('isLogin', false)
				}
			},
			goPay() {
				if (!this.$u.func.checkLogin()) return
				if (this.selectGoods.length == 0) return this.$u.toast("请选择商品")
				let payData = {
					cart_id: this.selectGoods.map(item => item.id)
				}
				uni.navigateTo({
					url: `/pages/order/pay-order?payData=${JSON.stringify(payData)}`
				})
			},

			// 删除购物车
			async delCar(item) {
				if (this.selectGoods.length == 0 && !item) return this.$u.toast("请选择商品")
				uni.showModal({
					title: '提示',
					content: '确认删除吗？',
					success: async (e) => {
						if (e.confirm) {
							try {

								let params = {
									id: item ? [item.id] : this.selectGoods.map(item => item.id),
									delete: 1
								}
								let res = await this.$u.api.set_cart(params)
								this.queryList()
								uni.$emit('reloadGoods')
								setTimeout(() => {
									this.queryList()
									this.getUserInfo()
								}, 500)
							} catch (e) {
								console.log(e);
								this.$u.toast(e.msg)
							}
						}
					}
				})

			},
			// 全选群不选
			allSelect() {

				if (!this.isAllSelect) {
					this.selectGoods = []
					this.selectGoods = this.dataList.map(item => {
						return {
							id: item.id,
							// price: item.price,
							// count: item.count
						}
					})
				} else {
					this.selectGoods = []
				}
			},
			// 选择购物车
			changeSelect(item) {
				if (this.isSelect(item, this.selectGoods)) {
					this.selectGoods = this.selectGoods.filter(e => e.id != item.id)
				} else {
					this.selectGoods.push({
						id: item.id,
						// price: item.price,
						// count: item.count
					})
				}
			},
			// 判断当前是否选中
			isSelect(item, list = []) {
				let is = list.some(e => e.id == item.id)
				return is
			},

			async queryList(page) {
				try {
					let params = {
						page
					}
					let res = await this.$u.api.my_shop_cart(params)
					this.dataList = res.data
					this.selectGoods = this.dataList.filter(item => item.check)
				} catch (e) {
					console.log(e);
				}
			},
		}
	}
</script>

<style lang="scss" scoped>
	.container {
		padding-bottom: 350rpx;
	}
</style>