<template>
  <view class="container">
    <u-swiper
      :list="info.thumb"
      height="750"
      mode="number"
      @click="previewImage(info.thumb, $event)"
    ></u-swiper>

    <view class="u-type-white-bg u-p-30 u-m-b-30">
      <view class="u-flex u-row-between">
        <view class="u-font-24 u-price-c">
          <text>价格</text>
          <text>￥</text>
          <text class="u-font-40 u-font-bold u-m-l-5">{{ info.price }}</text>
          <text>/人</text>
          <text
            v-if="info.original_price * 1"
            class="u-font-22 old-price grey u-m-l-10"
            >￥{{ info.original_price }}</text
          >
        </view>
        <!-- <view class="u-font-24 grey">销量：{{info.show_sell_count}}</view> -->
      </view>
      <view class="u-font-32 u-font-bold u-m-t-20 u-white-space">
        {{ info.name }}
      </view>
      <view class="u-m-t-20">
        报名时间：<text class="u-font-24 u-hui"
          >{{ info.apply_start_time }} ~ {{ info.apply_end_time }}</text
        >
      </view>
      <view class="u-m-t-20">
        活动时间：<text class="u-font-24 u-hui"
          >{{ info.start_time }} ~ {{ info.end_time }}</text
        >
      </view>
      <!-- 	<view class="u-m-t-20">
				距离报名结束: <u-count-down bg-color="#1A6758" height="40" color="#ffffff" font-size="26" :timestamp="info.remaining_apply_time" @end="end"></u-count-down>
			</view> -->
      <view class="u-flex u-flex-wrap">
        <u-tag
          border-color="#1A6758"
          bg-color="#ffffff"
          color="#196758"
          :text="item"
          v-for="(item, i) in info.tags"
          :key="i"
          style="margin: 20rpx 20rpx 0 0"
          size="mini"
        ></u-tag>
      </view>
      <view class="contact-info u-m-t-30">
        <view
          class="u-flex u-row-between"
          @click="$u.func.playPhone(info.phone)"
        >
          <view class="contact-item u-w-550">
            <u-icon name="phone" color="#666666" size="28"></u-icon>
            <text class="contact-text">{{ info.phone }}</text>
          </view>
          <image
            src="/static/images/dianhua.png"
            class="u-w-92 u-h-38"
            mode="aspectFill"
          ></image>
        </view>
        <view class="u-flex u-row-between u-m-t-30" @click="$u.func.gps(info)">
          <view class="contact-item u-w-550">
            <u-icon name="map" color="#666666" size="28"></u-icon>
            <text class="contact-text u-line-1">{{ info.address }}</text>
          </view>
          <image
            src="/static/images/ditu.png"
            class="u-w-92 u-h-38"
            mode="aspectFill"
          ></image>
        </view>
      </view>
      <view class="u-m-t-30">
        <u-icon name="man-add" color="#666666" size="28"></u-icon>
        <text>报名人数:{{ info.apply_count }}/{{ info.apply_limit }}</text>
      </view>
    </view>

    <view class="u-m-t-30 u-type-white-bg u-p-30 u-w-750">
      <view class="u-flex u-row-center">
        <u-divider color="#196758">详情介绍</u-divider>
      </view>
      <view class="u-w-690 u-m-t-30">
        <u-parse :html="$u.func.formatRichText(info.content)"></u-parse>
      </view>
    </view>

    <view class="submit-btn">
      <view
        class="u-p-30 u-flex u-font-28"
        style="background: #fff0ef"
        v-if="info.remaining_apply_time > 0"
      >
        <view>距报名截止时间：</view>
        <u-count-down
          :timestamp="info.remaining_apply_time"
          separator="cn"
          separator-size="22"
          separator-color="#000000"
          bg-color="#F0392C"
          color="#ffffff"
          height="42"
          font-size="24"
          @end="end"
        ></u-count-down>
      </view>
      <view class="u-flex u-row-between u-type-white-bg u-p-30">
        <view class="u-flex u-font-24">
          <view class="u-p-lr-20 u-text-center u-rela">
            <image
              src="/static/images/kefu.png"
              class="u-w-48 u-h-48"
              mode="aspectFill"
            ></image>
            <view>客服</view>
            <button plain class="kefuBtn" open-type="contact"></button>
          </view>
          <view class="u-p-lr-20 u-text-center u-rela">
            <image
              src="/static/images/fenxiang.png"
              class="u-w-48 u-h-48"
              mode="aspectFill"
            ></image>
            <view>分享</view>
            <button plain class="kefuBtn" open-type="share"></button>
          </view>
        </view>
        <u-button
          @click="goPay"
          :custom-style="{ width: '480rpx' }"
          :disabled="
            info.remaining_apply_time <= 0 ||
            info.apply_count >= info.apply_limit
          "
        >
          <text v-if="info.remaining_apply_time <= 0">报名已截止</text>
          <text v-else-if="info.apply_count >= info.apply_limit"
            >活动已报满</text
          >
          <text v-else>立即下单</text>
        </u-button>
      </view>
    </view>
  </view>
</template>

<script>
export default {
  data() {
    return {
      info: {},
      id: "",
      show: false,
      commentList: [],
    };
  },
  onLoad(op) {
    this.id = op.id || 2;
    this.get_info_activity();
  },
  onHide() {
    this.show = false;
  },
  onShareAppMessage() {
    return {
      imageUrl: this.info.image,
      title: this.info.name,
    };
  },

  methods: {
    end() {
      setTimeout(() => {
        this.get_info_activity();
      }, 3000);
    },
    previewImage(urls, current) {
      uni.previewImage({
        urls,
        current,
        fail(e) {
          console.log(e);
        },
      });
    },

    // 前往购买
    goPay(type) {
      if (!this.$u.func.checkLogin()) return;
      let data = {
        parent_id: this.id,
        pageType: 2,
      };
      uni.navigateTo({
        url: `/pages/server-order/pay-order?payData=${JSON.stringify(data)}`,
      });
    },

    // 获取详情
    async get_info_activity() {
      try {
        let params = {
          id: this.id,
        };
        let res = await this.$u.api.get_info_activity(params);
        console.log(res);
        this.info = res.data;
      } catch (e) {
        console.log(e);
      }
    },
  },
};
</script>

<style lang="scss" scoped>
.container {
  padding-bottom: 280rpx;
}

// ::v-deep .u-icon-plus {
// 	width: 90rpx !important;
// }

// ::v-deep .u-icon-minus {
// 	width: 90rpx !important;
// }
</style>