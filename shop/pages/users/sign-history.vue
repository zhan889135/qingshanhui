<template>
	<view class="container">
		<u-navbar :is-back="true" back-icon-color="#000000" title="每日签到" title-color="rgba(0,0,0,1)" :background="{ background: 'rgba(0,0,0,0)' }" :border-bottom="false">
		</u-navbar>
		<image v-if="imgUrl" :src="imgUrl + '20260826/d9892c3dd3afb25af604471a4349de69.png?watermark'" class="u-w-750 u-abso u-abso-t-0 u-abso-l-0" style="height: 100vh; vertical-align: middle"
			mode="aspectFill"></image>
		<view class="u-rela">
			<view class="u-flex u-row-between u-p-lr-30">
				<view class="u-w-350">
					<view class="u-font-38 u-font-bold">连续签到 赠送积分</view>
					<view class="u-font-24 u-price-c u-font-bold u-m-t-30" style="
              padding: 10rpx 30rpx;
              background: #ffffff;
              display: inline-block;
            ">连续签到{{ info.continuous_days }}天</view>
				</view>
				<image src="/static/images/sign-bg.png" class="u-w-356 u-h-356" mode="aspectFill"></image>
			</view>

			<view class="card-all rili" style="margin-top: -30rpx">
				<view class="rili-header u-flex u-row-between u-row-center">
					<view class="rili-month">{{ displayYear }}年{{
              displayMonth < 10 ? "0" + displayMonth : displayMonth
            }}月</view>
					<view class="u-flex">
						<view class="rili-button" @click="changeMonth(-1)">
							<u-icon name="arrow-left"></u-icon>
						</view>
						<view class="u-w-30"></view>
						<view class="rili-button" @click="changeMonth(1)">
							<u-icon name="arrow-right"></u-icon>
						</view>
					</view>
				</view>
				<view class="rili-week u-flex u-row-between">
					<view class="rili-week-item">周一</view>
					<view class="rili-week-item">周二</view>
					<view class="rili-week-item">周三</view>
					<view class="rili-week-item">周四</view>
					<view class="rili-week-item">周五</view>
					<view class="rili-week-item">周六</view>
					<view class="rili-week-item">周日</view>
				</view>
				<view class="rili-days">
					<view v-for="(day, index) in calendarDays" :key="index" class="rili-day">
						<view v-if="day && isSigned(day)" class="u-w-100 u-h-50 u-flex u-row-center">
							<u-icon name="checkmark-circle-fill" color="#01B690" size="50"></u-icon>
						</view>
						<view v-if="day && !isSigned(day)" class="u-w-100 u-h-50 u-flex u-row-center">{{ day }}</view>
					</view>
				</view>
			</view>

			<view class="card-all">
				<view class="u-font-30 u-font-bold">签到规则</view>
				<view class="u-m-t-30">
					<u-parse :html="$u.func.formatRichText(content)"></u-parse>
				</view>
			</view>
			<view class="u-h-200"></view>
			<view class="submit-btn u-p-b">
				<u-button @click="add_sign" :disabled="userInfo.today_signed == 1">{{userInfo.today_signed == 1 ? '今日已签到' : `今日签到`}}</u-button>
			</view>
		</view>
	</view>
</template>

<script>
	export default {
		data() {
			const now = new Date();
			return {
				now,
				displayYear: now.getFullYear(),
				displayMonth: now.getMonth() + 1,
				dateList: [],
				set_point: {},
				info: {},
				content: "",
			};
		},
		onLoad() {
			this.find_agreement_list();
			this.sign_info();
		},
		computed: {
			signedDaySet() {
				const set = new Set();
				this.dateList.forEach((item) => {
					if (item?.is_sign != 1 && item?.is_sign !== "1") return;
					// 优先使用 day 字段（纯数字）
					if (item.day !== undefined && item.day !== null) {
						set.add(Number(item.day));
						return;
					}
					// 兼容有完整日期字符串的情况
					const dateStr = item.date || item.sign_date || item.month_date || "";
					const match = String(dateStr).match(/(\d{4})-(\d{2})-(\d{2})/);
					if (!match) return;
					const year = Number(match[1]);
					const month = Number(match[2]);
					const day = Number(match[3]);
					if (year === this.displayYear && month === this.displayMonth) {
						set.add(day);
					}
				});
				return set;
			},
			calendarDays() {
				const firstWeekDay = new Date(
					this.displayYear,
					this.displayMonth - 1,
					1
				).getDay();
				const startOffset = (firstWeekDay + 6) % 7;
				const totalDays = new Date(
					this.displayYear,
					this.displayMonth,
					0
				).getDate();
				const days = [];
				for (let i = 0; i < startOffset; i++) {
					days.push(null);
				}
				for (let day = 1; day <= totalDays; day++) {
					days.push(day);
				}
				while (days.length % 7 !== 0) {
					days.push(null);
				}
				return days;
			},
		},
		methods: {
			async find_agreement_list() {
				try {
					let params = {
						id: 1,
					};
					let res = await this.$u.api.get_agreement(params);
					this.content = res.data.content;
				} catch (e) {
					console.log(e);
					this.$u.toast(e.msg);
				}
			},
			async findSetting() {
				try {
					let res = await this.$u.api.findSetting({
						name: "set_point",
					});
					this.set_point = res.data;
				} catch (e) {
					console.log(e);
				}
			},
			async add_sign() {
				wx.requestSubscribeMessage({
					tmplIds: ['wDnczjYzv29rYl3J7I-mMo450aKm3InMs5PCAX9yeH0'],
					complete: async () => {
						try {
							let params = {};
							let res = await this.$u.api.sign(params);
							this.$u.toast(res.msg);
							setTimeout(() => {
								this.getUserInfo();
								this.sign_info();
							}, 1000);
						} catch (e) {
							console.log(e);
							this.$u.toast(e.msg);
						}
					},
					success: () => {
						this.updateMember()
					}
				})


			},
			// 订阅成功保存信息
			async updateMember() {
				try {
					let params = {
						is_sign_msg: 1
					}
					let res = await this.$u.api.updateMember(params)
				} catch (e) {
					console.log(e);
				}
			},
			async getUserInfo() {
				try {
					let res = await this.$u.api.getUserInfo();
					this.$u.vuex("userInfo", res.data);
				} catch (e) {
					this.$u.vuex("userInfo", {});
					this.$u.vuex("isLogin", false);
				}
			},
			// 获取一个月的签到记录
			async sign_info() {
				try {
					const params = {
						year: this.displayYear,
						month: this.displayMonth,
						// month: `${this.displayYear}-${String(this.displayMonth).padStart(
						//       2,
						//       "0"
						//     )}-01`,
					};
					const res = await this.$u.api.sign_info(params);
					this.dateList = Array.isArray(res.data.days) ? res.data.days : [];
					this.info = res.data;
				} catch (e) {
					console.log(e);
					this.$u.toast(e?.msg || "获取签到记录失败");
				}
			},
			async changeMonth(step) {
				const date = new Date(this.displayYear, this.displayMonth - 1 + step, 1);
				this.displayYear = date.getFullYear();
				this.displayMonth = date.getMonth() + 1;
				await this.sign_info();
			},
			isToday(day) {
				return (
					day !== null &&
					this.displayYear === this.now.getFullYear() &&
					this.displayMonth === this.now.getMonth() + 1 &&
					day === this.now.getDate()
				);
			},
			isSigned(day) {
				return day !== null && this.signedDaySet.has(day);
			},
			getSignDay(item) {
				if (!item) return null;
				if (item.day !== undefined && item.day !== null) return Number(item.day);
				const dateStr = item.date || item.sign_date || item.month_date || "";
				const match = String(dateStr).match(/(\d{4})-(\d{2})-(\d{2})/);
				return match ? Number(match[3]) : null;
			},
		},
	};
</script>

<style lang="scss" scoped>
	.container {
		min-height: 100vh;
		background: #d8fef9;
	}

	.rili {
		padding: 30rpx;
		background: #ffffff;
		border-radius: 40rpx;
		margin: 30rpx 30rpx 0;
	}

	.rili-header {
		padding-bottom: 20rpx;
		border-bottom: 1rpx solid rgba(0, 0, 0, 0.08);
	}

	.rili-button {
		width: 60rpx;
		height: 60rpx;
		line-height: 60rpx;
		border-radius: 999rpx;
		// background: #f3fcfa;
		color: #000000;
		font-size: 38rpx;
		text-align: center;
		user-select: none;
	}

	.rili-month {
		font-size: 32rpx;
		font-weight: 700;
		color: #333333;
	}

	.rili-week {
		margin-top: 24rpx;
		padding-bottom: 20rpx;
	}

	.rili-week-item {
		width: 100rpx;
		font-size: 24rpx;
		color: #999999;
		text-align: center;
	}

	.rili-days {
		display: flex;
		flex-wrap: wrap;
	}

	.rili-day {
		width: calc(100% / 7);
		height: 100rpx;
		padding: 10rpx 0;
		box-sizing: border-box;
	}

	.rili-day-empty {
		background: transparent;
	}

	.rili-day-content {
		width: 100%;
		height: 100%;
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
	}

	.rili-day-number {
		width: 70rpx;
		height: 70rpx;
		line-height: 70rpx;
		border-radius: 999rpx;
		font-size: 28rpx;
		font-weight: 600;
		color: #333333;
	}

	.rili-day-today .rili-day-number {
		background: #d6fff4;
		color: #00a873;
	}

	.rili-day-signed .rili-day-number {
		background: #f3fcfa;
		color: #00a873;
	}

	.rili-day-label {
		margin-top: 10rpx;
		font-size: 22rpx;
		color: #00a873;
	}
</style>