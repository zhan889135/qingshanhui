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
        <view class="u-font-24 u-price-c" v-if="info.pay_type != 2">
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
        <view class="u-font-24 u-price-c" v-if="info.pay_type == 2">
          <text>价格</text>
          <text class="u-font-40 u-font-bold u-m-l-5">{{ info.point }}</text>
          <text>积分</text>
          <text>/人</text>
        </view>
      </view>
      <view class="u-font-32 u-font-bold u-m-t-20 u-white-space">
        {{ info.name }}
      </view>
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
    </view>

    <view
      class="u-type-white-bg u-m-t-30 u-p-30"
      style="padding-bottom: 0rpx"
      v-if="config.is_comment == 1"
    >
      <view
        class="u-flex u-row-between"
        @click="$u.route(`/pages/server/comment_list?id=${id}`)"
      >
        <view class="u-font-30 u-font-bold"
          >用户评价（{{ info.comment_list.length }}）</view
        >
        <view>
          <u-icon name="arrow-right" color="#777" size="18"></u-icon>
        </view>
      </view>
      <scroll-view
        scroll-x="true"
        class="u-flex u-type-white-bg u-m-t-30"
        v-if="info.comment_list[0]"
      >
        <view class="u-flex">
          <view
            class="u-shrink-no u-w-450 u-p-20 u-m-r-30"
            style="background-color: #f5f5f5"
            v-for="item in info.comment_list"
            :key="item.id"
          >
            <view class="u-flex u-row-between">
              <view class="u-flex">
                <u-avatar size="40" :src="item.user_info.avatar"></u-avatar>
                <view class="u-font-22 u-font-bold u-m-l-15">{{
                  item.user_info.nickname
                }}</view>
              </view>
              <view class="u-font-22 u-hui">{{
                item.create_time | date("yy-mm-dd")
              }}</view>
            </view>
            <!-- 	<view>
							<u-rate :count="5" :value="5" active-color="#FC8001" size="22"></u-rate>
						</view> -->
            <view class="u-line-2 u-font-24 grey u-m-t-5">
              {{ item.comment }}
            </view>
          </view>
        </view>
      </scroll-view>
    </view>

    <view class="u-m-t-30 u-type-white-bg u-p-30 u-w-750">
      <view class="u-flex u-row-center">
        <u-divider color="#196758">服务详情</u-divider>
      </view>
      <view class="u-w-690 u-m-t-30">
        <u-parse :html="$u.func.formatRichText(info.content)"></u-parse>
      </view>
    </view>

    <view class="submit-btn u-p-30 u-flex u-row-between u-type-white-bg">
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
      <u-button @click="goPay" :custom-style="{ width: '480rpx' }"
        >立即下单</u-button
      >
      <!-- 	<view class="u-radius-40 u-flex u-w-540">
				<view class="u-w-270 u-font-28 u-flex u-row-center white u-h-78" style="background: #FF8133;" @click="selectAttrShow">加入购物车
				</view>
				<view class="u-w-270 u-font-28 u-flex u-row-center white u-h-78 u-main-bg" @click="selectAttrShow">立即购买</view>
			</view> -->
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
    this.id = op.id;
    this.get_info_service();
    // this.get_comment_list()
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
    // 获取商品评价
    // async get_comment_list() {
    // 	try {
    // 		let params = {
    // 			goods_id: this.id
    // 		}
    // 		let res = await this.$u.api.get_comment_list(params)
    // 		this.commentList = res.data.data
    // 	} catch (e) {
    // 		console.log(e);
    // 		this.$u.toast(e.msg)
    // 	}
    // },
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
        pageType: 1,
      };
      uni.navigateTo({
        url: `/pages/server-order/pay-order?payData=${JSON.stringify(data)}`,
      });
    },

    // 获取详情
    async get_info_service() {
      try {
        let params = {
          id: this.id,
        };
        let res = await this.$u.api.get_info_service(params);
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
  padding-bottom: 150rpx;
}

.share,
.kefuBtn {
  position: absolute;
  width: 100%;
  height: 100%;
  top: 0;
  left: 0;
  border-color: rgba(0, 0, 0, 0);
}

// ::v-deep .u-icon-plus {
// 	width: 90rpx !important;
// }

// ::v-deep .u-icon-minus {
// 	width: 90rpx !important;
// }
</style>