<template>
	<view class="container">
		<view class="u-m-t-30 u-type-white-bg u-p-30" v-for="item in goods_list" :key="item.id">
			<view class="u-flex u-p-b-30 u-border-bottom">
				<u-image width="72" height="72" border-radius="10" :src="item.image"></u-image>
				<view class="u-m-l-15 u-font-28 u-font-bold">
					{{item.goods_name}}
				</view>
			</view>
			<view class="u-flex  u-p-tb-15 u-font-34 u-row-between">
				<view class="u-flex">
					<view class="u-m-r-15">商品评价</view>
					<u-rate :count="5" active-color="#196758" size="50" v-model="item.point"></u-rate>
				</view>
				<view class="u-text-right">{{item.point}}分</view>
			</view>
			<view class="u-w-690 u-radius-10 u-p-20 u-m-t-30" style="background-color: #F5F5F5;">
				<u-input type="textarea" height="100" v-model="item.content" placeholder="请输入您的评价"></u-input>
				<u-upload :custom-btn="true" width="138" height="138" :action="uploadUrl" @on-success="uploadImages($event,'thumb',false,item)" :fileList="thumb"
					@on-remove="removeImages($event,'thumb',false,item)">
					<image slot="addBtn" src="/static/images/upload-img.png" class="u-w-138 u-h-138" mode="aspectFill">
					</image>
				</u-upload>

			</view>
		</view>

		<view class="submit-btn u-p-b">
			<u-button @click="add_comment_order">确认提交</u-button>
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
				info: {},
				goods_list: [],
			};
		},
		onLoad(op) {
			this.order_num = op.order_num
			this.get_order_info()
		},
		methods: {
			async add_comment_order() {
				try {
					let params = {
						order_num: this.order_num,
						detail_list: this.goods_list
					}
					let res = await this.$u.api.add_comment_order(params)
					this.$u.toast(res.msg)
					setTimeout(() => {
						uni.navigateBack()
					}, 1000)
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
			// 删除图
			removeImages(e, key, isOne, item) {
				if (isOne) {
					item[key] = ''
				} else {
					item[key].splice(e, 1)
				}
			},
			// 上传图
			uploadImages(e, key, isOne, item) {
				if (isOne) {
					item[key] = e.data.filepath
				} else {
					item[key].push(e.data.filepath)
				}
			},
			// 获取详情
			async get_order_info() {
				try {
					let params = {
						order_num: this.order_num
					}
					let res = await this.$u.api.get_order_info(params)
					this.info = res.data

					this.goods_list = res.data.goods_list.map(item => {
						return {
							image: item.image,
							goods_name: item.goods_name,
							goods_id: item.goods_id,
							point: 5,
							content: '',
							thumb: [],
							id: item.id,
						}
					})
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
</style>