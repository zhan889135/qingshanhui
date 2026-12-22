<template>
	<view class="container ">
		<view class="u-width-100 u-flex u-row-center" v-if="addressList.length == 0">
			<view class=" u-width-100 u-text-center" style="padding-top: 200rpx;">
				<image src="/static/images/address.png" class="u-w-480 u-h-480" mode=""></image>
			</view>
		</view>
		<view v-else>
			<view class="u-type-white-bg u-p-30 u-radius-10 u-m-t-30" v-for="item in addressList" :key="item.id" @click="fixAddress(item)">
				<view>
					<view class="u-flex u-row-between">
						<view class="u-flex  u-font-26 u-font-bold u-m-b-20">
							<u-tag v-if="item.is_default" text="默认" size="mini" bg-color="#008276" border-color="#008276" color="#fff"></u-tag>
							<view class="u-main-color u-m-lr-15">{{item.username}}</view>
							<view class="u-tips-color">{{ item.phone }}</view>
						</view>
						<view class="u-flex u-hui u-font-24 ">
							<view class="u-flex " @click.stop="goAddOrEditAddress(item)">
								<u-icon name="edit-pen"></u-icon>
								<text class="u-p-lr-15">编辑</text>
							</view>
							<view class="u-flex u-m-l-30 " @click.stop="openDelAddress(item)">
								<u-icon name="trash"></u-icon>
								<text class="u-p-lr-15">删除</text>
							</view>
						</view>
					</view>

					<view class="u-flex">
						<view class="u-font-24 u-main-color u-m-l-10 u-w-450">
							{{item.province}}{{item.city}}{{item.county}} {{item.address}}
						</view>
					</view>
				</view>
				<!-- 	<view class="u-w-60 u-text-center" @click.stop="goAddOrEditAddress(item)">
						<u-icon name="edit-pen" class="u-type-info"></u-icon>
					</view> -->

				<!-- 				<view class="u-flex u-row-between u-col-center u-m-t-30">
					<view class="u-flex u-col-center">
						<view @click.stop="setDefault(item)">
							<u-checkbox :value="item.is_default == 1" shape="circle"
								active-color="#FF8801"></u-checkbox>
						</view>
						<text class="u-font-22 u-tips-color u-m-l-15">默认地址</text>
					</view>
					<view class="grey u-font-24" @click.stop="openDelAddress(item)">删除</view>
				</view> -->
			</view>
		</view>

		<u-gap height="200"></u-gap>
		<view class="submit-btn" style="padding: 30rpx 60rpx;">
			<u-button shape="circle" @click="goAddOrEditAddress" size="default">添加新地址</u-button>
		</view>
		<u-modal v-model="show" content="确定删除该地址吗？" show-confirm-button show-cancel-button @confirm="fixDelAddress"></u-modal>
	</view>
</template>

<script>
	export default {
		data() {
			return {
				addressList: [],
				selectType: '',
				show: false,
				type: "",
				currentAddress: {}
			};
		},
		onLoad(options) {

		},
		onShow() {
			this.getAddress()
		},
		methods: {

			// 选择地址
			fixAddress(item) {
				// this.$u.vuex('curAddress', item)
				uni.$emit('changeAddress', item)
				uni.navigateBack()
			},
			// 删除地址
			openDelAddress(item) {
				this.type = 'delete'
				this.currentAddress = item
				this.show = true
			},
			// 确认删除
			async fixDelAddress() {
				let obj = {
					...this.currentAddress
				}
				obj.type = this.type
				try {
					let res = await this.$u.api.editAddress(obj)
					if (res.code == 1) {
						console.log(res);
						this.getAddress()
						this.$u.func.showToast(res.msg)
					}
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
			// 设为默认
			async setDefault(item) {
				let obj = {
					...item
				}
				obj.type = 'default'
				try {
					let res = await this.$u.api.editAddress(obj)
					if (res.code == 1) {
						// console.log(res);
						this.find_address_list()
						this.$u.func.showToast(res.msg)
					}
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
			// 获取地址列表
			async getAddress() {
				try {
					let res = await this.$u.api.get_address_info()
					if (res.code == 1) {
						console.log(res);
						this.address = res.data
						if (res.data) {
							this.addressList = res.data
						}
					}
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
			// 去编辑页面
			goAddOrEditAddress(item) {
				if (item && item.id) {
					uni.navigateTo({
						url: `/pages/address/add-address/add-address?id=${item.id}`
					});
				} else {
					uni.navigateTo({
						url: `/pages/address/add-address/add-address`
					});
				}

			},
			// 隐藏手机号
			phoneNumShow(phone) {
				return phone?.substring(0, 3) + '****' + phone?.substring(7)
			},
		}
	};
</script>

<style lang="scss" scoped>
	.container {
		// padding: 0 30rpx;

		.submit-btn {
			background: #fff;
		}
	}

	.u-abso-position {
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%);
	}
</style>
