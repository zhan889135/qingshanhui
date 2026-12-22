<template>
	<view class="container">
		<u-swiper :list="info.thumb" height='750' mode="number" @click="previewImage(info.thumb,$event)"></u-swiper>

		<view class="u-type-white-bg u-p-30 u-m-b-30">
			<view class="u-flex u-row-between">
				<view class="u-font-24 u-price-c">
					<text>价格</text>
					<text>￥</text>
					<text class="u-font-40 u-font-bold u-m-l-5">{{info.price}}</text>
					<text class="u-font-22 old-price grey u-m-l-10" v-if="info.original_price * 1">{{info.original_price}}</text>
				</view>
				<!-- <view class="u-font-24 grey">销量：{{info.show_sell_count}}</view> -->
			</view>
			<view class="u-font-32 u-font-bold u-m-t-20  u-white-space">
				{{info.goods_name}}
			</view>
			<view class="u-flex u-flex-wrap">
				<u-tag border-color="#1A6758" bg-color="#ffffff" color="#196758" :text="item" v-for="item,i in info.tags" :key="i" style="margin: 20rpx 20rpx 0 0;" size="mini"></u-tag>
			</view>
		</view>


		<u-cell-group style="margin-top: 30rpx;" v-if="info.sku && info.sku.sku_list">
			<u-cell-item :title="`共${ info.sku.sku_list.length }规格可选`" @click="selectAttrShow">
				<view class="u-font-28 u-hui u-m-r-30" slot="icon">规格</view>
			</u-cell-item>

		</u-cell-group>

		<view class="u-type-white-bg u-m-t-30 u-p-30" style="padding-bottom: 0rpx;" v-if="config.is_comment == 1">
			<view class="u-flex u-row-between" @click="$u.route(`/pages/shop/comment_list?id=${id}`)">
				<view class="u-font-30 u-font-bold">用户评价（{{commentList.length}}）</view>
				<view>
					<u-icon name="arrow-right" color="#777" size="18"></u-icon>
				</view>
			</view>
			<scroll-view scroll-x="true" class="u-flex  u-type-white-bg u-m-t-30" v-if="commentList[0]">
				<view class="u-flex">
					<view class=" u-shrink-no u-w-450 u-p-20 u-m-r-30" style="background-color: #F5F5F5;" v-for="item in commentList" :key="item.id">
						<view class="u-flex u-row-between">
							<view class="u-flex">
								<u-avatar size="40" :src="item.user_info.avatar"></u-avatar>
								<view class="u-font-22 u-font-bold u-m-l-15">{{item.user_info.nickname}}</view>
							</view>
							<view class="u-font-22 u-hui">{{item.create_time | date('yy-mm-dd')}}</view>
						</view>
						<!-- 	<view>
							<u-rate :count="5" :value="5" active-color="#FC8001" size="22"></u-rate>
						</view> -->
						<view class="u-line-2 u-font-24 grey u-m-t-5">
							{{item.content}}
						</view>
					</view>
				</view>

			</scroll-view>
		</view>

		<view class="u-m-t-30 u-type-white-bg u-p-30 u-w-750">
			<view class="u-flex u-row-center">
				<u-divider color="#196758">商品详情</u-divider>
			</view>
			<view class="u-w-690 u-m-t-30">
				<u-parse :html="$u.func.formatRichText(info.content)"></u-parse>
			</view>
		</view>

		<!-- 选择规格弹出层 -->
		<u-popup v-model="show" mode="bottom" border-radius="18" closeable>
			<view class="u-p-30">
				<view class="u-flex ">
					<image :src="attrData.thumb || info.thumb" mode="aspectFill" class="u-w-200 u-h-200 u-radius-5" @click="previewImage([attrData.thumb],0)">
					</image>
					<view class="popup-price u-h-200 u-flex-c-c u-m-l-20 u-w-400">
						<view class="u-font-32 u-width-100 u-line-2 u-font-bold">
							{{info.goods_name}}
						</view>
						<!-- <view class="u-font-26 u-hui">
							{{attrData.sku || '-'}}
						</view> -->
						<view class="u-font-32 u-main-c u-font-bold">
							￥{{attrData.price }}</view>
					</view>
				</view>
				<template v-if="info.sku && info.sku.attr_list">
					<view class="u-m-t-30 u-p-b-30 u-border-bottom " v-for="item in info.sku.attr_list" :key="item.id">
						<view class="u-m-r-20 u-font-bold u-m-t-15">{{item.name}}：</view>
						<view class="u-flex u-flex-wrap u-m-t-15">
							<view
								:style="{background:typeInfo[item.id] == child ? '#196758': '#fff',color:typeInfo[item.id] == child ? '#fff': '#999',border: typeInfo[item.id] == child ? '1rpx solid #196758' : '1rpx solid #999'}"
								class="u-radius-5 u-text-center" style="background-color: #f7f7f7;min-width: 100rpx;padding: 10rpx 30rpx;margin: 0 15rpx 15rpx 0;" v-for="child in item.item"
								:key="child" @click="selectType(item,child)">
								{{child}}
							</view>
						</view>
					</view>
				</template>
				<view class="u-flex u-p-tb-30 u-border-bottom u-row-between">
					<view class="u-m-r-20">
						<text class="u-font-bold">数量：</text>
						<text class="u-font-24 grey">库存：{{attrData.stock}}</text>
					</view>
					<u-number-box :min="1" v-model="number" :max="attrData.stock || info.stock || 99"></u-number-box>
				</view>
				<view class="u-m-t-30 u-flex u-row-between">
					<u-button @click="add_cart" type="warning" :custom-style="{width:'334rpx'}">加入购物车</u-button>
					<u-button @click="goPay()" :custom-style="{width:'334rpx'}">立即购买</u-button>
				</view>
			</view>
		</u-popup>


		<view class="submit-btn u-p-30 u-flex u-row-between u-type-white-bg">
			<view class="u-flex u-font-22">
				<view class="u-p-lr-15 u-text-center u-rela">
					<image src="/static/images/kefu.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view>客服</view>
					<button plain class="kefuBtn" open-type="contact"></button>
				</view>
				<view class="u-p-lr-15 u-text-center u-rela">
					<image src="/static/images/fenxiang.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view>分享</view>
					<button plain class="kefuBtn" open-type="share"></button>
				</view>
				<view class="u-p-lr-15 u-text-center u-rela" @click="goShopCar">
					<image src="/static/images/car3.png" class="u-w-48 u-h-48" mode="aspectFill"></image>
					<view>购物车</view>
				</view>
			</view>
			<!-- <u-button @click="selectAttrShow" :custom-style="{width:'320rpx'}">立即购买</u-button> -->
			<view class="u-radius-40 u-flex u-w-440">
				<view class="u-w-220 u-font-28 u-flex u-row-center white u-h-78" style="background: #FF8133;" @click="selectAttrShow">加入购物车
				</view>
				<view class="u-w-220 u-font-28 u-flex u-row-center white u-h-78 u-main-bg" @click="selectAttrShow">立即购买</view>
			</view>
		</view>


	</view>
</template>

<script>
	export default {
		data() {
			return {

				info: {},

				id: '',
				show: false,
				typeInfo: {},
				number: 1,
				commentList: []
			};
		},
		onLoad(op) {

			this.id = op.id
			this.get_goods_info()
			this.get_comment_list()
		},
		onHide() {
			this.show = false
		},
		onShareAppMessage() {
			return {
				imageUrl: this.info.image,
				title: this.info.goods_name
			}
		},
		computed: {
			// 计算规格数据
			attrData() {
				if (this.info.sku && this.info.sku.sku_list) {
					let str = ''
					for (let key in this.typeInfo) {
						str += this.typeInfo[key] + ';'
					}
					str = str.slice(0, str.length - 1);
					let obj = this.info.sku.sku_list.find(item => item.sku_name == str) || this.info
					return obj
				} else {
					return this.info
				}
			}
		},
		methods: {
			// 获取商品评价
			async get_comment_list() {
				try {
					let params = {
						goods_id: this.id
					}
					let res = await this.$u.api.get_comment_list(params)
					this.commentList = res.data.data
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			previewImage(urls, current) {
				uni.previewImage({
					urls,
					current,
					fail(e) {
						console.log(e);
					}
				})
			},
			goShopCar() {
				if (!this.$u.func.checkLogin()) return
				uni.navigateTo({
					url: '/pages/shop/car'
				})
			},
			// 前往购买
			goPay(type) {
				if (!this.$u.func.checkLogin()) return
				if (this.info.stock <= 0) return this.$u.toast("库存不足")
				let data = {
					goods_id: this.id,
					sku_id: this.attrData?.sku_id,
					count: this.number,
				}
				uni.navigateTo({
					url: `/pages/order/pay-order?payData=${JSON.stringify(data)}`
				})
			},
			// 加入购物车
			async add_cart() {
				try {
					if (!this.$u.func.checkLogin()) return
					let params = {
						goods_id: this.id,
						sku_id: this.attrData?.sku_id,
						count: this.number
					}
					let res = await this.$u.api.add_cart(params)
					this.$u.toast(res.msg)
					this.show = false
					setTimeout(() => {
						this.get_goods_info()
					}, 500)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 选择规格
			selectType(item, child) {
				console.log(item, child)
				this.$set(this.typeInfo, item.id, child)
			},
			// 打开选择规格的对话框
			selectAttrShow() {
				// if (this.info.sku && this.info.sku.attr_list && this.info.sku.attr_list.length <= 0) {
				// 	this.show = true
				// 	return
				// }
				this.typeInfo = {}
				if (this.info.sku && this.info.sku.attr_list && this.info.sku.attr_list[0]) {
					this.info.sku.attr_list.forEach(attr => {
						this.$set(this.typeInfo, attr.id, attr.item[0])
					})
				}
				this.show = true
			},
			// 获取详情
			async get_goods_info() {
				try {
					let params = {
						id: this.id,
					}
					let res = await this.$u.api.get_goods_info(params)
					console.log(res);
					this.info = res.data
				} catch (e) {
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

	.share,
	.kefuBtn {
		position: absolute;
		width: 100%;
		height: 100%;
		top: 0;
		left: 0;
		border-color: rgba(0, 0, 0, 0);
	}


	// ::v-deep .u-icon-plus {
	// 	width: 90rpx !important;
	// }

	// ::v-deep .u-icon-minus {
	// 	width: 90rpx !important;
	// }
</style>