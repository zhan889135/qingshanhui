<template>
	<view class="container">
		<view class="u-type-white-bg u-p-30 u-m-b-30" v-if="refund_info.status">
			<view class="u-flex">
				<image src="/static/images/tuikuanzhong.png" class="u-w-70 u-h-70" mode="aspectFill" v-if="refund_info.status != 4 && refund_info.status != 11 && refund_info.status != 10"></image>
				<image src="/static/images/tuikuanchenggong.png" class="u-w-70 u-h-70" mode="aspectFill" v-if="refund_info.status == 4"></image>
				<image src="/static/images/tuikuanshibai.png" class="u-w-70 u-h-70" mode="aspectFill" v-if="refund_info.status == 11"></image>
				<view class="u-m-l-15 ">
					<view class="u-font-24 u-font-bold">{{refund_info.status_desc}}</view>
					<view class="u-m-t-5 u-font-24 u-price-c" v-if="refund_info.status == 4 || refund_info.status == 10">拒绝理由：{{refund_info.refuse_reason}}</view>
				</view>
			</view>
		</view>

		<!-- 商品详情部分 -->
		<view class="u-w-750 u-radius-10 u-type-white-bg u-p-30">
			<view class="u-flex u-col-top">
				<image :src="info.image" mode="aspectFill" class="u-w-140 u-h-140 u-shrink-no u-radius-5">
				</image>
				<view class="u-m-l-20 u-w-540 u-flex-c-c u-h-140 ">
					<view class="u-font-26 u-font-bold u-flex u-row-between u-width-100">
						{{info.goods_name}}
					</view>
					<view class="u-font-24 grey">{{info.sku_value || ''}}</view>
					<view class="u-font-26 u-font-bold u-flex u-row-between u-width-100">
						<view>
							<text class="u-font-32">￥{{info.one_price}}</text>
						</view>
						<view class="u-font-22 u-hui">x{{info.count}}</view>
					</view>
				</view>
			</view>
		</view>


		<view class="u-w-750 u-m-t-30 u-type-white-bg u-radius-10 u-p-30">
			<view class="u-font-28  u-flex u-row-between" @click="(!refund_info.status) ? typeShow = true : ''">
				<view class="u-flex">
					<view class="u-font-bold u-w-180 u-hui">售后类型</view>
					<text class="">{{isSelectName(form.refund_type,typeList) || '请选择'}}</text>
				</view>
				<view class="u-flex u-font-26 grey" v-if="!refund_info.id">
					<u-icon name="arrow-right"></u-icon>
				</view>
			</view>

			<view class="u-font-28  u-m-t-30 u-p-t-30 u-border-top u-flex u-row-between" @click="(!refund_info.status) ? show = true: ''">
				<view class="u-flex">
					<view class="u-font-bold u-w-180 u-hui">售后原因</view>
					<view class="u-m-r-15">{{ form.refund_reason || '请选择'}}</view>
				</view>
				<view class="u-flex grey u-font-26" v-if="!refund_info.id">
					<u-icon name="arrow-right"></u-icon>
				</view>
			</view>
			<view class="u-font-28 u-m-t-30 u-p-t-30 u-border-top u-flex u-flex u-row-between"
				v-if="form.refund_type == 3 && !refund_info.exchange_sku_name && (goodsInfo.sku && goodsInfo.sku.attr_list)" @click="selectAttrShow">
				<view class="u-flex">
					<view class="u-w-180 u-hui u-font-bold">换货商品</view>
					<view v-if="attrData.sku_name">{{form.exchange_sku_id ? attrData.sku_name : '请选择'}}</view>
					<view v-if="!attrData.sku_name">{{info.goods_name}}</view>
				</view>
				<view class="u-flex grey u-font-26">
					<u-icon name="arrow-right"></u-icon>
				</view>
			</view>
			<view class="u-font-28 u-m-t-30 u-p-t-30 u-border-top u-flex u-flex " v-if="(refund_info.type == 3 && refund_info.exchange_sku_name) || !(goodsInfo.sku && goodsInfo.sku.attr_list)">
				<view class="u-flex">
					<view class="u-w-180 u-hui u-font-bold">换货商品</view>
					<view>{{refund_info.exchange_sku_name || info.goods_name}}</view>
				</view>

			</view>
		</view>

		<view class="u-w-750 u-type-white-bg u-p-30 u-m-t-30">
			<view class="u-font-28">退款说明</view>
			<view class="u-radius-8 u-p-30 u-m-tb-30" style="background-color: #F6F6F6;box-sizing: border-box;">
				<u-input v-model="form.refund_desc" type="textarea" height="150" placeholder="补充描述有助于商家更好的处理售后问题" />
			</view>
			<view class="u-font-28">退款凭证(最多5张)</view>
			<view class="u-m-tb-30" v-if="!refund_info.status">
				<u-upload :custom-btn="true" max-count="5" width="130" height="130" :action="uploadUrl" @on-remove="removeImages($event,'refund_thumb',false)"
					@on-success="uploadImages($event,'refund_thumb',false)" :file-list="refund_thumb">
					<image slot="addBtn" src="/static/images/upload-img2.png" class="u-w-130 u-h-130" mode="">
					</image>
				</u-upload>
			</view>

			<view class="u-m-tb-30 u-flex u-flex-wrap" v-else>
				<image v-for="item,index in refund_info.refund_thumb" :src="item" :key="index" @click="previewImage(refund_info.refund_thumb,index)" class="u-w-130 u-h-130 u-m-15 u-radius-5"
					mode="aspectFill">
				</image>
			</view>
		</view>

		<view class="u-p-30 u-type-white-bg u-font-28 u-m-tb-30" v-if="info.refund_exp_num">
			<view class="u-flex">
				<view class="u-w-180">快递公司</view>
				<view>{{info.refund_exp_com}}</view>
			</view>
			<view class="u-flex u-m-t-30">
				<view class="u-w-180">快递单号</view>
				<view>{{info.refund_exp_num}}</view>
			</view>
		</view>

		<!-- 选择退款原因 -->
		<u-popup v-model="show" mode="bottom" border-radius="14" closeable>
			<view class="u-font-32 u-text-center u-p-t-30 u-text-center">售后原因</view>
			<view class="u-p-30 u-m-b-60">
				<view v-for="item,i in config.refund_desc" :key="i" class="u-p-tb-20 u-flex u-row-between " @click="form.refund_reason = item;show = false">
					<view class="u-w-600">{{item}}</view>
				</view>
			</view>
		</u-popup>

		<view class="u-p-30 u-m-t-30 u-type-white-bg" v-if="form.refund_type != 1">
			<view class="u-font-bold u-font-30 u-m-b-30 u-p-b-30 u-border-bottom">商家信息</view>
			<view class="u-font-26 u-m-b-20">联系方式：{{config.refund_username}} {{config.refund_phone}}</view>
			<view class="u-font-26 u-m-b-20">商家地址：{{config.refund_address}}</view>
		</view>
		<view class="u-p-30 u-m-t-30 u-type-white-bg" v-if="refund_info.exp_num">
			<view class="u-font-bold u-font-30 u-m-b-30 u-p-b-30 u-border-bottom">售后物流</view>
			<view class="u-font-26 u-m-b-20">快递公司：{{refund_info.exp_name}}</view>
			<view class="u-font-26 u-m-b-20">快递单号：{{refund_info.exp_num}}</view>
		</view>


		<!-- 填写物流信息 -->
		<u-popup v-model="expressShow" mode="bottom" border-radius="14" closeable>
			<view class="u-p-30">
				<view class="u-font-bold u-font-30 u-m-b-30 u-text-center">填写物流信息</view>
				<view class="u-m-b-20">快递公司</view>
				<view class="u-radius-5 u-p-lr-30 u-m-b-30" style="background-color: #F5F5F5;">
					<u-input type="select" height="100" placeholder="请选择快递公司" :value="refund_express_form.refund_exp_name" @click="expShow = true"></u-input>
				</view>
				<view class="u-m-b-20">快递单号</view>
				<view class="u-radius-5 u-p-lr-30" style="background-color: #F5F5F5;">
					<u-input type="text" height="100" placeholder="请输入快递单号" v-model="refund_express_form.refund_exp_num"></u-input>
				</view>
				<view class="u-font-24 u-main-c u-m-tb-30">请仔细确认物流编号，避免出现错误</view>
				<view class="u-m-tb-30">
					<u-button @click="order_refund_express">上传物流信息</u-button>
				</view>
			</view>
		</u-popup>
		<!-- 选择规格弹出层 -->
		<u-popup v-model="goodsShow" mode="bottom" border-radius="18" closeable>
			<view class="u-p-30">
				<view class="u-font-32 u-price-c u-font-bold u-m-b-30" v-if="Number(attrData.price) != Number(info.one_price)">仅支持换同等价格的商品</view>
				<view class="u-font-32  u-font-bold u-m-b-30" v-else>选择换货商品</view>
				<view class="u-flex ">
					<image :src="attrData.sku_name ? attrData.thumb : goodsInfo.image" mode="aspectFill" class="u-w-200 u-h-200 u-radius-5">
					</image>
					<view class="popup-price u-h-200 u-flex-c-c u-m-l-20 u-w-400">
						<view class="u-font-32 u-width-100 u-line-2 u-font-bold">
							{{goodsInfo.goods_name}}
						</view>
						<!-- <view class="u-font-26 u-hui">
							{{attrData.sku || '-'}}
						</view> -->
						<view class="u-font-32 u-main-c u-font-bold">
							￥{{attrData.price }}</view>
					</view>
				</view>
				<template v-if="goodsInfo.sku && goodsInfo.sku.attr_list">
					<view class="u-m-t-30 u-p-b-30 u-border-bottom " v-for="item in goodsInfo.sku.attr_list" :key="item.id">
						<view class="u-m-r-20 u-font-bold u-m-t-15">{{item.name}}：</view>
						<view class="u-flex u-flex-wrap u-m-t-15">
							<view
								:style="{background:typeInfo[item.id] == child ? '#196758': (isBan(item,child) ? '#dadada' : '#ffffff'),color:typeInfo[item.id] == child ? '#fff': '#999',border: typeInfo[item.id] == child ? '1rpx solid #196758' : '1rpx solid #999',}"
								class="u-radius-5 u-text-center" style="background-color: #f7f7f7;min-width: 100rpx;padding: 10rpx 30rpx;margin: 0 15rpx 15rpx 0;" v-for="child in item.item"
								:key="child" @click="selectType(item,child)">
								{{child}}
							</view>
						</view>
					</view>
				</template>

				<view class="u-p-30">
					<u-button :disabled="Number(attrData.price) != Number(info.one_price)" @click="form.exchange_sku_id = attrData.sku_id;goodsShow = false">确认提交</u-button>
				</view>
			</view>
		</u-popup>
		<u-select v-model="expShow" mode="single-column" :list="express_list" @confirm="confirmExp" label-name="name" z-index="99999"></u-select>
		<u-select v-model="typeShow" label-name="name" value-name="id" @confirm="fixConfirm($event,'refund_type',typeList)" :list="typeList"></u-select>
		<!--  提交售后-->
		<view class="submit-btn u-type-white-bg" style="z-index: 9999;padding: 30rpx 60rpx;" v-if="refund_info.status == 7 || refund_info.status == 6 || !refund_info.status">
			<u-button @click="cancel_order" v-if="!refund_info.status">确认提交</u-button>
			<u-button @click="expressShow = true" v-if="refund_info.status == 7 || refund_info.status == 6">上传物流信息</u-button>
		</view>
		<view class="submit-btn u-p-30 u-type-white-bg u-text-right" v-else>
			<u-button @click="playPhone(config.refund_phone)" :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini" plain>联系商家</u-button>
			<u-button open-type="contact" :custom-style="{'margin-left':'30rpx',width:'150rpx'}" size="mini">平台客服</u-button>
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
				show: false,
				typeList: [{
						name: "仅退款",
						type: 1,
						id: 1
					},
					{
						name: "退货退款",
						type: 2,
						id: 2
					},
					{
						name: "换货",
						type: 3,
						id: 3
					}
				],
				form: {
					refund_type: 3,
					refund_reason: '',
					refund_desc: '',
					refund_thumb: [],
					exchange_sku_id: '',
				},
				refund_thumb: [],
				typeShow: false,
				express_list: [],
				refund_express_form: {
					refund_exp_name: "",
					refund_exp_num: ""
				},
				expressShow: false,
				expShow: false,
				isAdmin: 0, //是否管理端进入
				id: '',
				info: {},
				goodsShow: false,
				goodsInfo: {},
				typeInfo: {},
				refund_info: {},
			};
		},
		onLoad(op) {
			this.id = op.id
			// this.refund_order_info()
			// this.get_express_list()
			if (op.order_num) {
				this.order_num = op.order_num
				this.get_order_info()
			} else {
				this.refund_order_info()
				this.get_express_list()
			}

		},
		computed: {
			// 计算规格数据
			attrData() {
				if (this.goodsInfo.sku && this.goodsInfo.sku.sku_list) {
					let str = ''
					for (let key in this.typeInfo) {
						str += this.typeInfo[key] + ';'
					}
					str = str.slice(0, str.length - 1);
					// console.log(str, 'strstrstrstrstrstr');
					let obj = this.goodsInfo.sku.sku_list.find(item => item.sku_name == str) || this.goodsInfo
					return obj
				} else {
					return this.goodsInfo
				}

			}
		},
		methods: {
			isBan(item, child) {
				if (Object.keys(this.typeInfo).length < this.goodsInfo.sku.attr_list.length - 1) return false
				let typeInfo = JSON.parse(JSON.stringify(this.typeInfo))
				typeInfo[item.id] = child
				let str = ''
				for (let key in typeInfo) {
					str += typeInfo[key] + ';'
				}
				str = str.slice(0, str.length - 1);
				console.log(str, 'strstrstrstrstrstr');
				let skuObj = this.goodsInfo.sku.sku_list.find(item => item.sku_name == str) || {}
				console.log(skuObj.sku, skuObj.stock, 'skuObj');
				return Number(skuObj.price) != Number(this.info.one_price)
			},
			playPhone(phoneNumber) {
				uni.makePhoneCall({
					phoneNumber
				})
			},
			// 获取售后订单详情
			async refund_order_info() {
				try {
					let params = {
						detail_id: this.id
					}
					let res = await this.$u.api.refund_order_info(params)
					this.refund_info = res.data
					this.info = res.data.goods_list[0]
					for (let key in this.form) {
						if (res.data[key]) this.form[key] = res.data[key]
					}
					this.form.refund_type = res.data.type
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 打开选择规格的对话框
			selectAttrShow() {
				this.goodsShow = true
				return
				// if (this.attrData.sku_name) return this.goodsShow = true
				// this.typeInfo = {}
				// if (this.goodsInfo.sku && this.goodsInfo.sku.attr_list && this.goodsInfo.sku.attr_list[0]) {
				// 	this.goodsInfo.sku.attr_list.forEach(attr => {
				// 		this.$set(this.typeInfo, attr.id, attr.item[0])
				// 	})
				// }
				// this.goodsShow = true
			},
			// 获取详情
			async get_goods_info(id) {
				try {
					let params = {
						id,
					}
					let res = await this.$u.api.get_goods_info(params)
					console.log(res);
					this.goodsInfo = res.data

				} catch (e) {
					console.log(e);
				}
			},
			// 选择规格
			selectType(item, child) {
				if (this.isBan(item, child)) return
				console.log(item, child)
				this.$set(this.typeInfo, item.id, child)
			},
			// 获取详情
			async get_order_info() {
				try {
					let params = {
						order_num: this.order_num
					}
					let res = await this.$u.api.get_order_info(params)
					// this.info = res.data
					this.info = res.data.goods_list.find(item => item.id == this.id)
					this.get_goods_info(this.info.goods_id)
					if (this.goodsInfo.status) {
						this.refund_order_info()
					}
				} catch (e) {
					console.log(e);
				}
			},
			copyOrderNum(data) {
				uni.setClipboardData({
					data
				})
			},
			// 用户退货物流信息
			async order_refund_express() {
				try {
					if (!this.refund_express_form.refund_exp_name) return this.$u.toast("请选择物流公司")
					if (!this.refund_express_form.refund_exp_num) return this.$u.toast("请输入快递单号")
					let params = JSON.parse(JSON.stringify(this.refund_express_form))
					params.detail_id = this.id
					params.order_num = this.refund_info.order_num
					let res = await this.$u.api.order_refund_express(params)
					this.$u.toast(res.msg)
					this.expressShow = false
					setTimeout(() => {
						this.refund_order_info()
					}, 500)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 选择快递
			confirmExp(e) {
				this.refund_express_form.refund_exp_name = e[0].label
			},
			// 获取快递公司列表
			async get_express_list() {
				try {
					let res = await this.$u.api.get_express_list()
					this.express_list = res.data
				} catch (e) {
					console.log(e);
				}
			},
			// 申请售后
			async cancel_order() {
				try {
					if (!this.form.refund_reason) return this.$u.toast("请选择退款原因")
					let params = JSON.parse(JSON.stringify(this.form))
					params.detail_id = this.id
					params.order_num = this.order_num
					console.log(params);
					let res = await this.$u.api.cancel_order(params)
					this.$u.toast(res.msg)
					setTimeout(() => {
						this.refund_order_info()
					}, 500)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 计算选择数据䣌名称
			isSelectName(id, list) {
				let obj = list.find(ele => {
					if (ele.id == id) {
						return ele
					}
				}) || {}
				return obj.name || obj.label
			},
			// 选择
			fixConfirm(e, key, list) {
				console.log(e);
				this.form[key] = e[0].value
				console.log(this.form);
			},
			previewImage(urls, current) {
				uni.previewImage({
					urls,
					current
				})
			},
			// 删除图
			removeImages(e, key, isOne) {
				console.log(e);
				if (isOne) {
					this.form[key] = ''
					this[key] = []
					return
				}
				this.form[key].splice(e, 1)
				this[key].splice(e, 1)
			},
			// 上传图
			uploadImages(e, key, isOne) {
				if (isOne) {
					this.form[key] = e.data.filepath
					return
				}
				this.form[key].push(e.data.filepath)
			},
		}
	}
</script>

<style lang="scss" scoped>
	.container {
		padding-bottom: 150rpx;
	}
</style>