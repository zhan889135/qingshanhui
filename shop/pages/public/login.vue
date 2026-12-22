<template>
	<view>
		<view class="content">
			<u-avatar size="260" mode="square" :src="config.app_logo || '/static/logo.png'"></u-avatar>
			<view class="u-font-32 u-font-bold u-main-c u-m-t-30">{{ config.app_name}}</view>
		</view>

		<u-gap height="50"></u-gap>
		<view class=" u-p-60">如需正常使用小程序的功能，请点击下方授权登录按钮，打开授权弹窗，并点击允许。</view>

		<view class="u-m-lr-50">
			<u-button open-type="getPhoneNumber" @getphonenumber="getPhoneNumber">
				<u-icon name="phone" custom-prefix="custom-icon" color="#FFF" size="38"></u-icon>
				<text class="u-m-l-8">手机号快捷登录</text>
			</u-button>
		</view>

		<!-- 新用户首次登录完善资料 -->
		<u-popup v-model="infoShow" mode="bottom" border-radius="20" closeable :safe-area-inset-bottom="true" @close="finishLogin">
			<view class="info-popup">
				<view class="u-text-center u-font-32 u-font-bold u-p-t-30">完善信息</view>
				<view class="u-p-lr-30 u-hui">
					<!-- #ifdef MP -->
					<view class="u-flex u-row-between u-row-center u-p-tb-30 u-border-bottom">
						<view>头像</view>
						<button class="u-reset-button" open-type="chooseAvatar" @chooseavatar="chooseAvatar">
							<view class="u-flex u-row-center">
								<u-avatar :src="form.avatar" size="78"></u-avatar>
								<u-icon name="arrow-right" size="24" color="#666" class="u-m-l-15"></u-icon>
							</view>
						</button>
					</view>
					<!-- #endif -->
					<view class="u-flex u-row-between u-row-center u-p-tb-30 u-border-bottom">
						<view class="u-shrink-no">昵称</view>
						<view class="info-popup__value">
							<!-- #ifdef MP -->
							<u-input type="nickname" v-model="form.nickname" placeholder="请输入昵称" :clearable="false" input-align="right" />
							<!-- #endif -->
							<!-- #ifdef H5 -->
							<u-input type="text" v-model="form.nickname" placeholder="请输入昵称" :clearable="false" input-align="right" />
							<!-- #endif -->
						</view>
					</view>
					<view class="u-flex u-row-between u-row-center u-p-tb-30">
						<view class="u-shrink-no">姓　名</view>
						<view class="info-popup__value">
							<u-input v-model="form.real_name" placeholder="请输入姓名" :clearable="false" input-align="right" />
						</view>
					</view>
				</view>
				<view class="u-p-30">
					<u-button :loading="saving" @click="saveInfo">确认</u-button>
				</view>
			</view>
		</u-popup>
	</view>
</template>

<script>
	import { uploadUrl } from '@/common/settings';
	export default {
		data() {
			return {
				code: '',
				// 完善资料弹框
				infoShow: false,
				saving: false,
				uploadUrl,
				form: {
					avatar: '',
					nickname: '',
					real_name: ''
				},
				// 头像上传后的文件路径
				filepath: ''
			}
		},
		onLoad() {
			this.getCode(); //获取code
		},
		methods: {
			//获取code
			async getCode() {
				const code = await this.getLoginCode();
				this.code = code;
			},
			// // 小程序登录——验证是否同意隐私协议
			// handleLogin(e){
			// 	wx.getPrivacySetting({
			// 		success: res => {
			// 			if (res.needAuthorization) {
			// 				// 需要弹出隐私协议
			// 				wx.requirePrivacyAuthorize({
			// 					success: () => {
			// 						this.getPhoneNumber(e); // 用户同意授权 继续小程序逻辑	
			// 					},
			// 					fail: () => {}, // 用户拒绝授权
			// 					complete: () => {}
			// 				})
			// 			} else {
			// 				// 用户已经同意过隐私协议，所以不需要再弹出隐私协议，也能调用隐私接口
			// 				this.getPhoneNumber(e)
			// 			}
			// 		},
			// 		fail: () => {},
			// 		complete: () => {}
			// 	})
			// },
			// 获取新的微信登录凭证，再提交本次手机号授权结果。
			async mobileLogin(phoneAuthorization) {
				uni.showLoading({
					title: '登录中...'
				});
				try {
					// 旧版加密数据必须与页面预取的登录凭证配对。
					const code = phoneAuthorization.phone_code ? await this.getLoginCode() : this.code;
					if (!code) {
						this.$u.toast('获取微信登录凭证失败，请重新授权');
						return;
					}
					const vcode = uni.getStorageSync('vcode');
					const loginInfo = Object.assign({ code, parent_id: vcode, vcode }, phoneAuthorization);
					const res = await this.$u.api.decryptPhone(loginInfo);
					this.$u.vuex('userInfo', res.data);
					this.$u.vuex('isLogin', true);
					uni.removeStorageSync('vcode');
					this.checkUserInfo();
				} catch (error) {
					const response = error && error.data ? error.data : error;
					this.$u.toast(response && response.msg ? response.msg : '登录失败，请重试');
					if (!phoneAuthorization.phone_code) this.getCode();
				} finally {
					uni.hideLoading();
				}
			},
			// 新版优先提交手机号授权码，兼容仍返回 encryptedData 和 iv 的客户端。
			getPhoneNumber(e) {
				const detail = e.detail || {};
				if (detail.errMsg !== 'getPhoneNumber:ok') {
					this.$u.toast('请点击允许授权');
					return;
				}
				if (detail.code) {
					this.mobileLogin({ phone_code: detail.code });
				} else if (detail.encryptedData && detail.iv) {
					this.mobileLogin({ encrypted_data: detail.encryptedData, iv: detail.iv });
				} else {
					this.$u.toast('微信未返回手机号授权凭证，请重试');
				}
			},
			//登录成功提示并返回
			finishLogin() {
				this.$u.func.showToast({
					title: '登录成功',
					icon: 'success',
					back: true
				})
			},
			//新用户（资料为空）首次登录后引导完善资料
			async checkUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo();
					const info = res.data || {};
					this.$u.vuex('userInfo', info);
					if (!info.real_name) {
						this.form = {
							avatar: info.avatar || '',
							nickname: info.nickname || '',
							real_name: info.real_name || ''
						};
						this.filepath = '';
						this.infoShow = true;
					} else {
						this.finishLogin();
					}
				} catch (e) {
					console.log(e);
					this.finishLogin();
				}
			},
			//选择头像
			chooseAvatar(e) {
				// #ifdef MP
				const avatarUrl = e.detail.avatarUrl;
				if (!avatarUrl) return;
				this.form.avatar = avatarUrl;
				uni.uploadFile({
					url: this.uploadUrl,
					filePath: avatarUrl,
					name: 'file',
					header: {
						token: this.userInfo.token
					},
					success: (uploadFileRes) => {
						let res = JSON.parse(uploadFileRes.data);
						this.filepath = res.data.filepath;
						if (res.data.url) this.form.avatar = res.data.url;
					},
					fail: (err) => {
						console.log(err);
						this.$u.toast('头像上传失败');
					}
				});
				// #endif
			},
			//保存完善资料
			async saveInfo() {
				if (!this.form.nickname) return this.$u.toast('请输入昵称');
				if (!this.form.real_name) return this.$u.toast('请输入姓名');
				let params = {
					nickname: this.form.nickname,
					real_name: this.form.real_name
				};
				if (this.filepath) params.avatar = this.filepath;
				this.saving = true;
				try {
					await this.$u.api.updateMember(params);
					this.$u.vuex('userInfo', {
						...this.userInfo,
						...params,
						avatar: this.form.avatar || this.userInfo.avatar
					});
					this.infoShow = false;
				} catch (e) {
					console.log(e);
					this.$u.toast(e?.msg || '保存失败');
				}
				this.saving = false;
			},
			// 微信登录成功时返回临时凭证，失败时由调用方显示提示。
			getLoginCode() {
				return new Promise(resolve => {
					uni.login({
						provider: 'weixin',
						success: res => resolve(res.code || ''),
						fail: () => resolve('')
					});
				});
			}
		}
	}
</script>

<style lang="scss">
	.content {
		display: flex;
		flex-direction: column;
		align-items: center;
		margin: 150rpx auto 30rpx;
		text-align: center;
	}

	.info-popup {
		background: #ffffff;

		&__value {
			flex: 1;
			margin-left: 30rpx;
		}
	}
</style>
