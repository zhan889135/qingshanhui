<template>
	<view class="container u-p-30">
		<view class="u-p-lr-30 u-type-white-bg u-m-b-20 u-radius-5">
			<u-form :model="formData" ref="uForm" label-width="150rpx">
				<u-form-item label="姓名" prop="username" label-position="top">
					<u-input v-model="formData.username" />
				</u-form-item>
				<u-form-item label="手机号码" prop="phone" label-position="top">
					<u-input v-model="formData.phone" />
				</u-form-item>
				<u-form-item prop="fullAddress" label="所在地区" label-position="top">
					<u-input type="select" :select-open="areaShow" placeholder="请选择" @click="areaShow = true" :value="formData.fullAddress" />
				</u-form-item>
				<u-form-item label="详细地址" prop="address" label-position="top">
					<u-input type="textarea" height="10rpx" v-model="formData.address" />
				</u-form-item>
			</u-form>
		</view>
		<u-cell-group>
			<u-cell-item bg-color="white" title="设置默认地址" :title-style="{ fontSize: '28rpx', fontWeight: '500', color: '#191919' }" :arrow="false">
				<u-switch slot="right-icon" :loading="false" active-color="#008276" inactive-color="#fff" size="40" :value="!!formData.is_default" @change="changeDefault"></u-switch>
			</u-cell-item>
		</u-cell-group>

		<view class="u-p-30 u-flex u-row-between u-w-690">
			<u-button :custom-style="{width:'300rpx'}" type="warning" @click="chooseAddress()">导入微信地址</u-button>
			<u-button @click="saveAddress" :custom-style="{width:'300rpx'}">{{id ? '确认编辑' : '确认添加'}}</u-button>

		</view>
		<view v-if="formData.id" class="u-p-b"><u-button @click="deleteAddress" :custom-style="{border:'1rpx solid #999'}" type="info">删除</u-button></view>
		<!-- 		<view class="u-m-t-30" v-if="type == 'edit'">
			<u-button type="success" size="default" @click="deleteAddress" shape="circle"
				:custom-style="{background:'#fff',width:'690rpx',color:'#333'}">删除</u-button>
		</view> -->


		<!-- 		<u-picker mode="region" :safeAreaInsetBottom="true" @confirm="selectAddress" v-model="areaShow"
			:area-code="formData.areaNumber"></u-picker> -->

		<u-select v-model="areaShow" mode="mutil-column-auto" :list="list" child-name="children" @confirm="selectAddress"></u-select>

		<u-modal v-model="show" content="确定删除该地址吗？" show-confirm-button show-cancel-button @confirm="fixDelAddress"></u-modal>



	</view>
</template>

<script>
	export default {
		data() {
			return {
				areaShow: false,
				// 所需参数
				formData: {
					username: '',
					phone: '',
					address: '',
					province: '',
					city: "",
					county: "",
					fullAddress: "",
					is_default: true,
					id: '',
					province_code: '',
					city_code: '',
					county_code: '',
					zip_code: ''
				},

				// 表单验证
				rules: {
					username: [{
						required: true,
						message: '请输入收货人',
						trigger: ['change', 'blur']
					}],
					phone: [{
							required: true,
							message: '请输入手机号',
							trigger: ['change', 'blur']
						},
						{
							pattern: /^1(3[0-9]|4[01456879]|5[0-35-9]|6[2567]|7[0-8]|8[0-9]|9[0-35-9])\d{8}$/,
							message: '请输入正确的手机号',
							trigger: ['change', 'blur']
						}
					],
					fullAddress: [{
						required: true,
						message: '请选择地址',
						trigger: ['change', 'blur']
					}],
					address: [{
						required: true,
						message: '请输入详细地址',
						trigger: ['change', 'blur']
					}]
				},
				id: '',
				type: "edit",
				show: false,
				list: []
			};
		},
		onLoad(options) {
			if (options.id) {
				this.id = options.id
				this.formData.id = options.id
				this.getAddressDetail(options.id)
			} else {
				this.type = 'add'
			}
			this.getArea()

		},
		onReady() {
			this.$refs.uForm.setRules(this.rules)
		},

		methods: {


			// 调用原生地址API
			chooseAddress() {
				uni.chooseAddress({
					success: res => {
						console.log('微信地址原始数据', res)
						// 自动填充表单
						this.formData.username = res.userName
						this.formData.phone = res.telNumber
						this.formData.province = res.provinceName
						this.formData.city = res.cityName
						this.formData.county = res.countyName
						// 拼接省-市-区
						this.formData.fullAddress = `${res.provinceName} ${res.cityName} ${res.countyName}`
						this.formData.address = res.detailInfo
						uni.showToast({
							title: '地址导入成功'
						})
					},
					fail: err => {
						console.error('获取地址失败', err)
						// 用户手动关闭地址选择弹窗，不提示错误
						if (!err.errMsg.includes('cancel')) {
							uni.showToast({
								title: '导入失败，请重试',
								icon: 'none'
							})
						}
					}
				})
			},
			changeDefault(e) {
				console.log(e);
				this.$set(this.formData, 'is_default', e ? 0 : 1)
			},
			// 获取省市区
			async getArea() {
				try {
					let res = await this.$u.api.get_area()
					console.log(res);
					this.list = res.data
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
			// 获取地址详情
			getAddressDetail(id) {
				this.$u.api.get_address_info({
					id
				}).then(res => {

					let {
						username,
						is_default,
						phone,
						province,
						city,
						county,
						address,
						lat,
						lng,
						province_code,
						city_code,
						county_code,
						full_address,
						zip_code
					} = res.data
					this.formData.province = province
					this.formData.city = city
					this.formData.county = county
					this.formData.fullAddress = province + city + county
					this.formData.username = username
					this.formData.is_default = is_default
					this.formData.address = address
					this.formData.phone = phone
					this.formData.lat = lat
					this.formData.lng = lng
					this.formData.province_code = province_code
					this.formData.city_code = city_code
					this.formData.county_code = county_code
					this.formData.zip_code = zip_code

				}).catch(err => {
					this.$u.func.showToast({
						title: err.msg,
						icon: 'none',
						back: false
					})
				})
			},
			// 添加或修改地址
			async addOrEditAddress() {
				let obj = {
					...this.formData
				}
				obj.type = this.type
				try {
					let res = await this.$u.api.post_address_data(obj)
					this.$u.toast(res.msg)
					setTimeout(() => {
						uni.navigateBack()
					}, 500)
				} catch (e) {
					//TODO handle the exception
					console.log(e);
				}
			},
			// 删除地址
			deleteAddress() {
				this.type = 'delete'
				this.show = true
			},
			// 确认删除地址
			fixDelAddress() {
				this.addOrEditAddress()
			},
			// 选择地址
			selectAddress(e) {
				console.log(e);
				this.formData.fullAddress = `${e[0].label}${e[1].label}${e[2].label}`

				this.formData.province = e[0].label
				this.formData.city = e[1].label
				this.formData.county = e[2].label
				this.formData.province_code = e[0].value
				this.formData.city_code = e[1].value
				this.formData.county_code = e[2].value
				// this.formData.fullAddress = `${e.province.label}${e.city.label}${e.area.label}`
				// this.formData.province = e.province.label
				// this.formData.city = e.city.label
				// this.formData.county = e.area.label
			},
			// 保存地址
			saveAddress() {
				let {
					openid
				} = this.userInfo
				this.$refs.uForm.validate(flag => {
					if (flag) {
						this.addOrEditAddress({
							username: this.formData.username,
							phone: this.formData.phone,
							address: this.formData.address,
							province: this.formData.province,
							city: this.formData.city,
							county: this.formData.county,
							id: this.formData.id,
							is_default: this.formData.is_default ? 1 : 0
						})
					}
				})
			},
			phoneNumShow(phone) {
				return phone?.substring(0, 3) + '****' + phone?.substring(7)
			},
		}
	};
</script>

<style lang="scss" scoped>
	.container {}



	::v-deep.u-field.data-v-1c764f86 {
		padding: 20rpx 0;
	}
</style>