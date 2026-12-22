<template>
	<view class="container">
		<u-navbar :is-back="true" back-icon-color="#000000" title="意见反馈" title-color="rgba(0,0,0,1)" :background="{background:'rgba(0,0,0,0)'}" :border-bottom="false">
		</u-navbar>
		<image v-if="imgUrl" :src="imgUrl + '20260826/d9892c3dd3afb25af604471a4349de69.png?watermark'" class="u-w-750 u-abso u-abso-t-0 u-abso-l-0" style="height: 100vh;vertical-align: middle;"
			mode="aspectFill"></image>
		<view class="u-rela u-p-t-60">
			<view class="u-p-lr-30 u-radius-10 u-type-white-bg u-m-30">
				<u-input height="94" placeholder="请输入您的联系方式" v-model="form.phone"></u-input>
			</view>
			<view class="u-p-20 u-radius-10 u-type-white-bg u-m-30">
				<u-input placeholder="您的感受很重要，展开写写吧" type="textarea" height="300" v-model="form.content"></u-input>
				<u-upload :custom-btn="true" width="180" height="180" :action="uploadUrl" @on-success="uploadImages($event,'thumb',false)" :fileList="thumb"
					@on-remove="removeImages($event,'thumb',false)" max-count="9">
					<image slot="addBtn" src="/static/images/upload-img2.png" class="u-w-180 u-h-180" mode="aspectFill">
					</image>
				</u-upload>

			</view>
		</view>
		<view class="submit-btn u-p-30">
			<u-button @click="submit_feedback">确认提交</u-button>
		</view>
	</view>
</template>

<script>
	import {
		uploadUrl
	} from '@/common/settings';
	export default {
		data() {
			return {
				uploadUrl,
				form: {
					phone: '',
					content: '',
					thumb: []
				},
				thumb: [],
			};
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

			async submit_feedback() {
				try {
					let reg = /^1(3[0-9]|4[01456879]|5[0-35-9]|6[2567]|7[0-8]|8[0-9]|9[0-35-9])\d{8}$/
					if (!reg.test(this.form.phone)) return this.$u.toast('请输入正确的手机号')
					if (!this.form.content) return this.$u.toast("请输入内容")
					let params = {
						...this.form
					}
					let res = await this.$u.api.submit_feedback(params)
					this.$u.toast(res.msg)
					this.form.phone = ''
					this.form.content = ''
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg)
				}
			},
		}
	}
</script>

<style lang="scss" scoped>

</style>