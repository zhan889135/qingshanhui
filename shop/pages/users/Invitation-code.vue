<template>
	<view class="container" :style="themeStyle">
		<view class="u-m-30">
			<u-image width="690" height="1100" :src="posterUrl" show-menu-by-longpress></u-image>
		</view>
		<!-- <view style="position: absolute;top: 500rpx;left: 219rpx;"></view> -->
		<view class="u-m-30" style="position: fixed; left: 9999rpx; top: 9999rpx">
			<l-painter css="background-color: white;width:692rpx;height:1100rpx;" @success="drawSuccess" ref="poster" isCanvasToTempFilePath pathType="url" v-if="code">
				<l-painter-view css="position: relative;">
					<l-painter-image css="width:690rpx;height:1100rpx;;" :src="`${imgUrl}20260826/94f99a50041d9c66d6489b31aa855dbb.png?watermark`" mode="aspectFill"></l-painter-image>
					<l-painter-image css="width:312rpx;height:312rpx;position: absolute;top: 500rpx;left: 190rpx;" :src="code" mode="aspectFill"></l-painter-image>
				</l-painter-view>
			</l-painter>
		</view>
		<!-- 	<view class="u-m-30 u-font-28 u-font-bold u-text-center">
			长按图片保存到本地
		</view> -->
		<view class=" submit-btn u-p-30">
			<u-button @click="saveImg">保存图片</u-button>
		</view>
	</view>
</template>

<script>
	import {
		uploadUrl
	} from "@/common/settings";
	export default {
		data() {
			return {
				uploadUrl,
				posterUrl: "",

				// qr_code: '',
				info: {},

				code: "",
			};
		},
		onLoad(op) {
			this.wx_qrcode();
		},
		methods: {
			drawSuccess(e) {
				// console.log('图片路径', e);
				this.posterUrl = e;
			},
			// 获取小程序二维码
			async wx_qrcode() {
				try {
					let params = {
						type: 'trial',
						scene: this.userInfo.id
					};
					let res = await this.$u.api.wx_qrcode(params);
					this.code = res.data;
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg);
				}
			},
			// 下载海报
			saveImg() {
				// console.log(this.posterUrl.substring(5));
				// return
				uni.uploadFile({
					url: uploadUrl, // 上传的服务器地址
					filePath: this.posterUrl, // 临时文件路径
					name: "file", // 上传文件的字段名
					filetype: "image",
					success: function(res) {
						console.log(res, "成功");
						let url = JSON.parse(res.data).data.url;
						console.log(url, "url");
						uni.downloadFile({
							url,
							success: (res) => {
								if (res.statusCode === 200) {
									//鉴权
									uni.authorize({
										scope: "scope.writePhotosAlbum",
										success: () => {
											//保存图片到相册
											uni.saveImageToPhotosAlbum({
												filePath: res.tempFilePath,
												success: () => {
													uni.showToast({
														title: "保存成功",
													});
												},
												fail: (err) => {
													//取消不为错，h5端可能有这个问题
													if (err.errMsg.includes("fail cancel")) {
														uni.hideLoading();
														return;
													}
													uni.showToast({
														title: "保存失败",
														icon: "error",
													});
												},
											});
										},
										fail: () => {
											// 鉴权失败手动打开
											uni.hideLoading();
											uni.showModal({
												title: "提示",
												content: "需要保存图片权限，请在设置中打开",
												showCancel: false,
												success: uni.openSetting,
											});
										},
									});
								}
							},
							fail: (err) => {
								uni.showModal({
									content: JSON.stringify(err),
								});
								// 地址有误处理
								uni.showToast({
									title: "图片解析失败",
									icon: "error",
								});
							},
						});
					},
					fail: function(error) {
						console.log(error);
						// 处理上传失败的情况
					},
				});
			},
		},
	};
</script>

<style lang="scss" scoped>
	// Input 文本颜色样式
	:deep(.u-input__input) {
		color: var(--main-my-text-color, #ffffff);
	}

	// Search 文本颜色样式
	:deep(.u-search__content) {
		color: var(--main-my-text-color, #ffffff);
	}

	// Input placeholder 颜色样式
	:deep(.u-input__placeholder) {
		color: var(--main-my-text-color3, #999999);
	}

	// Search placeholder 颜色样式
	:deep(.u-search__placeholder) {
		color: var(--main-my-text-color3, #999999);
	}
</style>