<template>
  <view class="container">
    <u-navbar
      :is-back="true"
      title="每日签到"
      title-color="#ffffff"
      back-icon-color="#ffffff"
      :background="{ background: '#1A6758' }"
      :border-bottom="false"
    ></u-navbar>

    <view class="huangli">
      <view class="huangli-top">
        <view class="huangli-solar">{{ dayInfo.solarText }}</view>
        <view class="huangli-lunar">
          <view class="huangli-arrow" @click="changeDay(-1)">
            <u-icon name="arrow-left" color="#B5382C" size="44"></u-icon>
          </view>
          <view class="huangli-lunar-text">{{ dayInfo.lunarText }}</view>
          <view class="huangli-arrow" @click="changeDay(1)">
            <u-icon name="arrow-right" color="#B5382C" size="44"></u-icon>
          </view>
        </view>
        <view class="huangli-ganzhi">
          {{ dayInfo.ganZhiText }} 【属{{ dayInfo.shengXiao }}】
          {{ dayInfo.weekText }} 第 {{ dayInfo.weekOfYear }} 周
        </view>
      </view>

      <view class="huangli-line"></view>

      <view class="yiji">
        <view class="yiji-row">
          <view class="yiji-tag yiji-tag--yi">宜</view>
          <view class="yiji-text yiji-text--yi">{{
            dayInfo.yiList.join(" ")
          }}</view>
        </view>
        <view class="yiji-row">
          <view class="yiji-tag yiji-tag--ji">忌</view>
          <view class="yiji-text yiji-text--ji">{{
            dayInfo.jiList.join(" ")
          }}</view>
        </view>
      </view>

      <view class="huangli-line"></view>

      <view class="triple">
        <view class="triple-item">
          <view class="triple-label">五行</view>
          <view class="triple-value">{{ dayInfo.wuXing }}</view>
        </view>
        <view class="triple-item">
          <view class="triple-label">冲煞</view>
          <view class="triple-value">{{ dayInfo.chongSha }}</view>
        </view>
        <view class="triple-item">
          <view class="triple-label">值神</view>
          <view class="triple-value">{{ dayInfo.zhiShen }}</view>
        </view>
      </view>

      <view class="huangli-line"></view>

      <view class="detail">
        <view class="detail-side">
          <view class="detail-vertical">
            <view v-for="(item, index) in zhiXingTitleChars" :key="index">{{
              item
            }}</view>
          </view>
          <view class="detail-side-value">
            <view v-for="(item, index) in zhiXingValueChars" :key="index">{{
              item
            }}</view>
          </view>
        </view>
        <view class="detail-main">
          <view class="detail-cell">
            <view class="detail-cell-title">吉神宜趋</view>
            <view class="detail-cell-text">{{
              dayInfo.jiShenList.join(" ")
            }}</view>
          </view>
          <view class="detail-cell">
            <view class="detail-cell-title">今日胎神</view>
            <view class="detail-cell-text">{{ dayInfo.taiShen }}</view>
          </view>
          <view class="detail-cell">
            <view class="detail-cell-title">凶神宜忌</view>
            <view class="detail-cell-text">{{
              dayInfo.xiongShaList.join(" ")
            }}</view>
          </view>
        </view>
        <view class="detail-side detail-side--right">
          <view class="detail-vertical">
            <view v-for="(item, index) in xiuTitleChars" :key="index">{{
              item
            }}</view>
          </view>
          <view class="detail-side-value">
            <view v-for="(item, index) in xiuValueChars" :key="index">{{
              item
            }}</view>
          </view>
        </view>
      </view>

      <view class="pengzu">
        <view class="pengzu-title">彭祖百忌</view>
        <view class="pengzu-body">
          <view class="pengzu-text">{{ dayInfo.pengZuGan }}</view>
          <view class="pengzu-text">{{ dayInfo.pengZuZhi }}</view>
        </view>
      </view>
    </view>
    <view
      class="u-font-28 u-main-c u-m-t-15 u-text-center u-p-b-30"
      @click="$u.route(`/pages/users/sign-history`)"
    >
      <text class="u-m-r-10">查看签到日历</text>
      <u-icon name="arrow-right" size="24"></u-icon>
    </view>
    <view class="u-h-200"></view>
    <view class="submit-btn u-p-b">
      <u-button @click="add_sign" :disabled="userInfo.today_signed == 1">
        {{ userInfo.today_signed == 1 ? "今日已签到" : "今日签到" }}
      </u-button>
    </view>
  </view>
</template>

<script>
const { getHuangli } = require("@/utils/huangli.js");

export default {
  data() {
    const now = new Date();
    return {
      // 当前展示日期的黄历数据，默认今天
      dayInfo: getHuangli(now.getFullYear(), now.getMonth() + 1, now.getDate()),
    };
  },
  computed: {
    zhiXingTitleChars() {
      return "建除十二神".split("");
    },
    zhiXingValueChars() {
      return (this.dayInfo.zhiXing || "").split("");
    },
    xiuTitleChars() {
      return "二十八星宿".split("");
    },
    xiuValueChars() {
      return (this.dayInfo.xiu || "").split("");
    },
  },
  methods: {
    // 左右切换日期
    changeDay(step) {
      const date = new Date(
        this.dayInfo.year,
        this.dayInfo.month - 1,
        this.dayInfo.day + step
      );
      this.dayInfo = getHuangli(
        date.getFullYear(),
        date.getMonth() + 1,
        date.getDate()
      );
    },
    async add_sign() {
      wx.requestSubscribeMessage({
        tmplIds: ["wDnczjYzv29rYl3J7I-mMo450aKm3InMs5PCAX9yeH0"],
        complete: async () => {
          try {
            let params = {};
            let res = await this.$u.api.sign(params);
            this.$u.toast(res.msg);
            setTimeout(() => {
              this.getUserInfo();
            }, 1000);
          } catch (e) {
            console.log(e);
            this.$u.toast(e.msg);
          }
        },
        success: () => {
          this.updateMember();
        },
      });
    },
    // 订阅成功保存信息
    async updateMember() {
      try {
        let params = {
          is_sign_msg: 1,
        };
        let res = await this.$u.api.updateMember(params);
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
  },
};
</script>

<style lang="scss" scoped>
.container {
  min-height: 100vh;
  background: #f5f5f5;
}

.huangli {
  background: #ffffff;
  padding-bottom: 30rpx;

  &-top {
    padding: 30rpx;
    text-align: center;
  }

  &-solar {
    font-size: 30rpx;
    color: #666666;
  }

  &-lunar {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 10rpx;
  }

  &-lunar-text {
    margin: 0 40rpx;
    font-size: 96rpx;
    line-height: 1.2;
    letter-spacing: 8rpx;
    color: #b5382c;
  }

  &-arrow {
    padding: 20rpx;
  }

  &-ganzhi {
    margin-top: 10rpx;
    font-size: 28rpx;
    color: #333333;
  }

  &-line {
    height: 1rpx;
    background: #eeeeee;
  }
}

.yiji {
  padding: 24rpx 30rpx;

  &-row {
    display: flex;
    align-items: flex-start;

    & + & {
      margin-top: 20rpx;
    }
  }

  &-tag {
    width: 44rpx;
    height: 44rpx;
    line-height: 44rpx;
    flex-shrink: 0;
    text-align: center;
    font-size: 26rpx;
    color: #ffffff;
    border-radius: 8rpx;

    &--yi {
      background: #b5382c;
    }

    &--ji {
      background: #1a6758;
    }
  }

  &-text {
    flex: 1;
    margin-left: 20rpx;
    font-size: 28rpx;
    line-height: 1.7;

    &--yi {
      color: #b5382c;
    }

    &--ji {
      color: #1a6758;
    }
  }
}

.triple {
  display: flex;
  padding: 24rpx 0;

  &-item {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26rpx;

    & + & {
      border-left: 1rpx solid #eeeeee;
    }
  }

  &-label {
    color: #c8622a;
  }

  &-value {
    margin-left: 12rpx;
    color: #333333;
  }
}

.detail {
  display: flex;
  margin: 0 30rpx;
  border: 1rpx solid #eeeeee;
  border-bottom: none;

  &-side {
    width: 80rpx;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    padding: 16rpx 0;
    border-right: 1rpx solid #eeeeee;

    &--right {
      border-right: none;
      border-left: 1rpx solid #eeeeee;
    }
  }

  &-vertical {
    display: flex;
    flex-direction: column;
    align-items: center;
    font-size: 22rpx;
    line-height: 1.5;
    color: #c8622a;
  }

  &-side-value {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-top: 12rpx;
    font-size: 24rpx;
    line-height: 1.5;
    color: #333333;
  }

  &-main {
    flex: 1;
    display: flex;
  }

  &-cell {
    flex: 1;
    padding: 16rpx 8rpx;
    text-align: center;

    & + & {
      border-left: 1rpx solid #eeeeee;
    }

    &-title {
      font-size: 24rpx;
      color: #c8622a;
    }

    &-text {
      margin-top: 8rpx;
      font-size: 22rpx;
      line-height: 1.6;
      color: #333333;
    }
  }
}

.pengzu {
  margin: 0 30rpx;
  border: 1rpx solid #eeeeee;

  &-title {
    padding-top: 16rpx;
    text-align: center;
    font-size: 26rpx;
    color: #c8622a;
  }

  &-body {
    display: flex;
    padding: 12rpx 0 20rpx;
  }

  &-text {
    flex: 1;
    text-align: center;
    font-size: 24rpx;
    line-height: 1.6;
    color: #333333;
  }
}

.submit-btn {
  padding: 20rpx 30rpx;
  background: #f5f5f5;
}
</style>
