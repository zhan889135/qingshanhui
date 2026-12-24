<template>
  <view class="container">
    <z-paging
      ref="paging"
      v-model="dataList"
      @query="queryList"
      :fixed="true"
      :refresher-enabled="true"
      @refresherTouchend="refresherTouchend"
    >
      <u-navbar
        :is-back="false"
        title="首页"
        title-color="rgba(0,0,0,1)"
        :background="{ background: 'rgba(0,0,0,0)' }"
        :border-bottom="false"
      >
      </u-navbar>
      <image
        v-if="imgUrl"
        :src="
          imgUrl + '20260826/3f5908189be181cb09e2d0a13c7e4739.png?watermark'
        "
        class="u-w-750 u-h-380 u-abso u-abso-l-0 u-abso-t-0"
        mode="aspectFill"
      ></image>
      <view
        class="u-rela u-w-690"
        style="margin: 0rpx 30rpx 30rpx"
        @click="$u.route(`/pages/shop/goods-list`)"
      >
        <u-search
          :show-action="false"
          shape="square"
          bg-color="#ffffff"
          placeholder="搜索商品"
          height="64"
          disabled
        ></u-search>
      </view>
      <view class="u-m-lr-30">
        <u-swiper
          :list="bannerList"
          height="346"
          border-radius="20"
          @click="adLink($event, bannerList)"
          bg-color="rgba(0,0,0,0)"
        ></u-swiper>
      </view>
      <!-- <view class="card-all u-flex u-row-between">
				<view class="u-text-center" style="width: 25%" @click="$u.route({ type: 'switchTab', url: '/pages/shop/index' })">
					<image src="/static/images/haowushangcheng.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
					<view class="u-font-26 u-font-bold">乐购汇</view>
				</view>
				<view class="u-text-center" style="width: 25%" @click="$u.route({ type: 'switchTab', url: '/pages/server/index' })">
					<image src="/static/images/jingxuanfuwu.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
					<view class="u-font-26 u-font-bold">健康汇</view>
				</view>
				<view class="u-text-center" style="width: 25%" @click="$u.route({ type: 'switchTab', url: '/pages/activity/index' })">
					<image src="/static/images/remenhuodong.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
					<view class="u-font-26 u-font-bold">游乐汇</view>
				</view>
				<view class="u-text-center" style="width: 25%" @click="$u.route(`/pages/knowledge/index`)" v-if="config.is_audit != 1">
					<image src="/static/images/zhishikepu.png" class="u-w-70 u-h-70" mode="aspectFill"></image>
					<view class="u-font-26 u-font-bold">享老汇</view>
				</view>
			</view> -->
      <view class="card-all u-flex u-flex-wrap" style="padding-top: 1rpx">
        <view
          class="u-text-center u-m-t-30"
          style="width: 25%"
          v-for="item in menuList"
          :key="item.id"
          @click="goMenu(item)"
        >
          <image
            :src="item.icon"
            class="u-w-70 u-h-70"
            mode="aspectFill"
          ></image>
          <view class="u-font-26 u-font-bold">{{ item.name }}</view>
        </view>
      </view>
      <view class="u-w-690 u-h-200 u-rela">
        <image
          v-if="imgUrl2"
          :src="`${imgUrl2}qindao-banner.png`"
          class="u-w-690 u-h-200 u-m-lr-30"
          mode="aspectFill"
          @click="goOutPage(`/pages/users/sign`)"
        ></image>
        <view class="u-abso u-abso-t-130 u-abso-l-80">
          <u-button
            size="mini"
            :custom-style="{ width: '160rpx', height: '55rpx' }"
            @click="goOutPage(`/pages/users/sign`)"
            >{{
              userInfo.today_signed == 1 ? "今日已签到" : "立即签到"
            }}</u-button
          >
        </view>
      </view>

      <!-- <view class="u-m-lr-30 u-m-b-30" @click="openCouponPopup">
				<view class="card-all u-flex u-row-between u-row-center">
					<view class="u-flex u-row-center">
						<u-icon name="red-packet-fill" color="#FF4D4D" size="40"></u-icon>
						<text class="u-font-28 u-font-bold u-m-l-15">领券中心</text>
					</view>
					<u-icon name="arrow-right" color="#999999" size="32"></u-icon>
				</view>
			</view> -->
      <view v-for="item in navsSort" :key="item.id">
        <view class="u-w-690" style="margin: 30rpx 30rpx 0" v-if="item.id == 1">
          <image
            src="/static/images/remenhaowu.png"
            class="u-w-690 u-h-85"
            mode="aspectFill"
            style="vertical-align: middle"
            @click="$u.route({ type: 'switchTab', url: '/pages/shop/index' })"
          >
          </image>
          <view
            class="u-p-lr-30 u-type-white-bg"
            style="border-radius: 0 0 20rpx 20rpx"
          >
            <view
              class="u-p-tb-30 u-border-bottom u-flex"
              v-for="item in goods_list"
              :key="item.id"
              @click="$u.route(`/pages/shop/goods-detail?id=${item.id}`)"
            >
              <u-image
                width="160"
                height="160"
                border-radius="10"
                :src="item.image"
              ></u-image>
              <view class="u-m-l-20 u-h-160 u-flex-c-c">
                <view class="u-font-28 u-font-bold u-w-450 u-line-1">{{
                  item.goods_name
                }}</view>
                <view class="u-font-26 grey">
                  <text>销量：{{ item.show_sell_count }}</text>
                  <!-- <text class="u-m-l-30">好评率：95%</text> -->
                </view>
                <view class="u-flex u-row-between">
                  <view class="u-price-c u-font-bold">
                    <text>￥</text>
                    <text>{{ item.price }}</text>
                    <text
                      class="u-font-22 old-price grey u-m-l-10"
                      v-if="item.original_price * 1"
                      >{{ item.original_price }}</text
                    >
                  </view>
                  <image
                    src="/static/images/car.png"
                    class="u-w-44 u-h-44"
                    mode="aspectFill"
                  ></image>
                </view>
              </view>
            </view>
          </view>
        </view>
        <view class="u-w-690" style="margin: 30rpx 30rpx 0" v-if="item.id == 2">
          <image
            src="/static/images/jingxuanfuwu2.png"
            class="u-w-690 u-h-85"
            mode="aspectFill"
            style="vertical-align: middle"
            @click="$u.route({ type: 'switchTab', url: '/pages/server/index' })"
          >
          </image>
          <scroll-view scroll-x="true">
            <view
              class="u-flex u-p-20 u-type-white-bg"
              style="border-radius: 0 0 20rpx 20rpx"
            >
              <view
                class="u-flex u-w-204 u-m-r-30"
                v-for="item in list_service"
                :key="item.id"
                @click="$u.route(`/pages/server/detail?id=${item.id}`)"
              >
                <view class="u-w-204">
                  <u-image
                    width="204"
                    height="204"
                    border-radius="10"
                    :src="item.image"
                  ></u-image>
                  <view class="u-line-1 u-font-28 u-font-bold">{{
                    item.name
                  }}</view>
                  <view
                    class="u-font-32 u-price-c u-font-bold u-m-t-15"
                    v-if="item.pay_type != 2"
                    >￥{{ item.price }}
                    <text
                      class="u-font-22 old-price grey u-m-l-10"
                      v-if="item.original_price * 1"
                      >{{ item.original_price }}</text
                    >
                  </view>
                  <view
                    class="u-font-32 u-price-c u-font-bold u-m-t-15"
                    v-if="item.pay_type == 2"
                    >{{ item.point }}积分
                  </view>
                </view>
              </view>
            </view>
          </scroll-view>
        </view>
      </view>

      <view class="u-m-30">
        <u-divider color="#1A6758" bg-color="#f5f5f5">活动推荐</u-divider>
        <view class="u-flex u-row-between u-flex-wrap">
          <view
            class="u-m-t-30 u-w-334 u-radius-10 u-type-white-bg"
            v-for="item in dataList"
            :key="item.id"
            @click="$u.route(`/pages/activity/detail?id=${item.id}`)"
          >
            <u-image width="334" height="334" :src="item.image"></u-image>
            <view class="u-p-15">
              <view class="u-font-28 u-font-bold u-line-1">{{
                item.name
              }}</view>
              <view class="u-flex u-m-t-15 u-line-1">
                <u-tag
                  border-color="#1A6758"
                  bg-color="#ffffff"
                  color="#1A6758"
                  size="mini"
                  :text="tag"
                  class="u-m-r-15"
                  v-for="(tag, i) in item.tags"
                  :key="i"
                ></u-tag>
              </view>
              <view class="u-font-32 u-price-c u-font-bold u-m-t-15"
                >￥{{ item.price }}
                <text
                  class="u-font-22 old-price grey u-m-l-10"
                  v-if="item.original_price * 1"
                  >{{ item.original_price }}</text
                >
              </view>
            </view>
          </view>
        </view>
      </view>
    </z-paging>

    <!-- 		<u-popup v-model="couponPopupShow" mode="bottom" border-radius="20" :mask-close-able="true" :safe-area-inset-bottom="true">
			<view class="coupon-popup">
				<view class="u-flex u-row-between u-row-center u-p-30">
					<view class="u-font-32 u-font-bold">新人优惠券</view>
					<u-icon name="close" color="#999999" size="36" @click="couponPopupShow = false"></u-icon>
				</view>
				<scroll-view scroll-y class="coupon-list">
					<view v-for="item in new_coupon_list" :key="item.id" class="u-w-690 u-h-150 u-rela u-m-30" @click="receiveCoupon(item)">
						<image src="/static/images/coupon-bg.png" class="u-w-690 u-h-150" mode=""></image>
						<view class="u-w-690 u-h-150 u-abso u-abso-l-0 u-abso-t-0 u-flex">
							<view class="u-w-150 u-text-center u-main-c">
								<view class="u-font-bold">
									<block v-if="item.coupon_type == 2">
										<text class="u-font-60">{{ discountValue(item) }}</text>
										<text class="u-font-24">折</text>
									</block>
									<block v-else>
										<text class="u-font-24">￥</text>
										<text class="u-font-60">{{ item.amount }}</text>
									</block>
								</view>
							</view>
							<view class="u-w-550 u-p-lr-30 u-flex u-row-between u-main-c">
								<view>
									<view class="u-font-30 u-main-c u-font-bold u-line-1">{{
                    item.name
                  }}</view>
									<view class="u-font-24 u-hui u-m-t-10">满{{ item.full_amount }}可用</view>
									<view class="u-font-24 u-hui u-m-t-10">
										<text>{{ item.start_time }}~{{ item.end_time }}</text>
									</view>
								</view>
								<u-button size="mini" :disabled="item.select == 1" @click="select_coupon(item)">{{
                  item.is_receive == 1 ? "已领取" : "立即领取"
                }}</u-button>
							</view>
						</view>
					</view>
					<view v-if="!new_coupon_list.length" class="u-p-60 u-text-center u-hui">暂无可领取的优惠券</view>
				</scroll-view>
			</view>
		</u-popup> -->

    <u-mask :show="signShow">
      <view class="u-abso-center u-w-520">
        <view class="u-rela">
          <image
            v-if="imgUrl2"
            :src="`${imgUrl2}qiandaotankuang.png`"
            class="u-w-520 u-h-640"
            mode="aspectFill"
            @click="goOutPage(`/pages/users/sign`)"
          ></image>
          <view
            class="u-abso u-abso-l-0 u-abso-b-50 u-w-520 u-flex u-row-center"
          >
            <u-button
              :custom-style="{ width: '270rpx' }"
              @click="goOutPage(`/pages/users/sign`)"
              >前往签到</u-button
            >
          </view>
        </view>

        <view class="u-m-t-30 u-text-center" @click="signShow = false">
          <image
            src="/static/images/close.png"
            class="u-w-80 u-h-80"
            mode="aspectFill"
          ></image>
        </view>
      </view>
    </u-mask>
    <u-mask :show="couponPopupShow">
      <view class="u-abso-center u-w-600">
        <view class="u-rela">
          <image
            v-if="imgUrl2"
            :src="`${imgUrl2}xinrenyouhuiquantankuang.png`"
            class="u-w-600 u-h-750"
            mode="aspectFill"
            @click="handleCouponClick"
          ></image>
          <view
            class="u-w-600 u-abso u-abso-l-0 u-abso-t-310 u-text-center"
            @click="handleCouponClick"
          >
            <image
              :src="config.coupon_img"
              class="u-w-450 u-h-270"
              mode="aspectFill"
            ></image>
            <image
              src="/static/images/lijilingqu.png"
              class="u-w-400 u-h-80 u-m-t-30"
              mode="aspectFill"
            ></image>
          </view>
        </view>

        <view class="u-m-t-30 u-text-center" @click="couponPopupShow = false">
          <image
            src="/static/images/close.png"
            class="u-w-80 u-h-80"
            mode="aspectFill"
          ></image>
        </view>
      </view>
    </u-mask>
  </view>
</template>

<script>
export default {
  data() {
    return {
      bannerList: [],
      goods_list: [],
      list_service: [],
      dataList: [],
      navsSort: [],
      new_coupon_list: [],
      couponPopupShow: false,
      newcomerCoupons: [],
      couponInited: false,
      lastLogin: false,
      signShow: false,
      menuList: [],
    };
  },

  onLoad(op) {
    if (op.scene) {
      uni.setStorageSync("vcode", op.scene);
    }
    this.getBannerList(1);
    this.get_goods_list();
    this.get_list_service();
    this.get_navs(1);
    this.get_navs(2);
    if (this.isLogin) {
      this.openSignShow();
    } else {
      this.signShow = true;
    }
  },
  // onHide() {
  // 	this.signShow = false
  // },
  async onShow() {
    if (this.isLogin) {
      await this.getUserInfo();
      this.hideCouponBanner();
    }
    // 首次进入或从登录页返回后，重新判断新人券领取资格
    if (!this.couponInited || this.isLogin !== this.lastLogin) {
      this.couponInited = true;
      this.lastLogin = this.isLogin;
      this.checkNewcomerCoupon();
    }
  },
  methods: {
    goMenu(item) {
      uni.navigateTo({
        url: item.href,
        fail() {
          uni.switchTab({
            url: item.href,
          });
        },
      });
    },
    refresherTouchend() {
      this.get_goods_list();
      this.get_list_service();
      this.get_navs();
    },
    async openSignShow() {
      try {
        let res = await this.$u.api.getUserInfo();
        // 新人券弹窗优先展示
        if (this.couponPopupShow) return;
        if (res.data.today_signed != 1) this.signShow = true;
      } catch (e) {
        console.log(e);
      }
    },
    async select_coupon(item) {
      try {
        let params = {
          id: item.id,
        };
        let res = await this.$u.api.select_coupon(params);
        this.$u.toast(res.msg);
        setTimeout(() => {
          this.get_coupon_list();
        }, 500);
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    // 获取新人优惠券
    async get_coupon_list() {
      try {
        let params = {
          page_size: 50,
          get_type: 3,
        };
        let res = await this.$u.api.get_coupon_list(params);
        this.new_coupon_list = res.data.data;
      } catch (e) {
        console.log(e);
        // this.$u.toast(e.msg);
      }
    },
    // 判断新人券领取资格：接口只返回待领取的券，有值即可领取
    async checkNewcomerCoupon() {
      if (!this.isLogin) {
        this.signShow = false;
        this.couponPopupShow = true;
        return;
      }
      try {
        let res = await this.$u.api.newcomer_coupon_list();
        this.newcomerCoupons = res.data?.list || [];
        this.couponPopupShow = this.newcomerCoupons.length > 0;
        if (this.couponPopupShow) this.signShow = false;
      } catch (e) {
        console.log(e);
        this.couponPopupShow = false;
      }
    },
    // 点击弹窗：未登录去登录，已登录一键领取
    handleCouponClick() {
      if (!this.isLogin) {
        uni.navigateTo({
          url: "/pages/public/login",
        });
        return;
      }
      this.receiveAllCoupon();
    },
    // 一键领取全部新人优惠券
    async receiveAllCoupon() {
      try {
        let res = await this.$u.api.newcomer_coupon_receive_all();
        this.$u.toast(res.msg || "领取成功");
        this.newcomerCoupons = [];
        this.couponPopupShow = false;
        this.getUserInfo();
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "领取失败");
      }
    },
    async get_navs(nav_id) {
      try {
        let params = {
          nav_id,
        };
        let res = await this.$u.api.get_navs(params);
        if (nav_id == 1) this.navsSort = res.data;
        if (nav_id == 2) this.menuList = res.data;
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    openCouponPopup() {
      if (!this.$u.func.checkLogin()) return;
      this.couponPopupShow = true;
    },
    // 折扣券的折扣值，如 7 => 7折、8.5 => 8.5折
    discountValue(item) {
      const discount = Number(item.discount);
      if (discount) return discount;
      // 兜底从后端描述里取（如 "7折" / "满10元享7折"）
      const match = String(item.amount_desc || "").match(/[\d.]+/);
      return match ? Number(match[0]) : "";
    },
    async receiveCoupon(item) {
      if (item.select == 1) return;
      try {
        let res = await this.$u.api.select_coupon({
          coupon_id: item.id,
        });
        this.$u.toast(res.msg || "领取成功");
        this.$set(this.new_coupon_list, this.new_coupon_list.indexOf(item), {
          ...item,
          select: 1,
        });
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "领取失败");
      }
    },
    // 获取活动列表
    async queryList(page) {
      try {
        let params = {
          page,
          is_hot: 1,
        };
        let res = await this.$u.api.get_list_activity(params);
        this.$refs.paging.complete(res.data.data);
      } catch (e) {
        console.log(e);
        this.$refs.paging.complete([]);
      }
    },
    // 获取服务列表
    async get_list_service() {
      try {
        let params = {
          is_hot: 1,
        };
        let res = await this.$u.api.get_list_service(params);
        this.list_service = res.data.data;
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    // 获取商品列表
    async get_goods_list() {
      try {
        let params = {
          is_hot: 1,
        };
        let res = await this.$u.api.get_goods_list(params);
        this.goods_list = res.data.data;
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    async getUserInfo() {
      try {
        let res = await this.$u.api.getUserInfo();
        this.$u.vuex("userInfo", res.data);
        this.get_coupon_list();
        if (res.data.today_signed == 1) this.signShow = false;
      } catch (e) {
        console.log(e);
        this.$u.vuex("userInfo", {});
        this.$u.vuex("isLogin", false);
      }
    },
    goOutPage(url) {
      if (!this.$u.func.checkLogin()) return;
      uni.navigateTo({
        url,
      });
    },
    async hideCouponBanner() {
      try {
        let params = {};
        let res = await this.$u.api.get_coupon_list(params);
        let isHide = false;
        if (res.data.total == 0) {
          isHide = true;
        } else {
          let is = res.data.data.some((item) => item.select < item.limit);
          isHide = !isHide;
        }
        console.log(isHide, "isHideisHide");
        if (isHide) {
          this.bannerList = this.bannerList.filter(
            (item) => item.url != `/pages/index/get-coupon`
          );
        }
      } catch (e) {
        console.log(e);
        // this.$u.toast(e.msg)
      }
    },
    async getBannerList(slide_id) {
      try {
        let params = {
          slide_id,
        };
        let res = await this.$u.api.find_slide(params);
        if (slide_id == 1) this.bannerList = res.data;
        // this.hideCouponBanner()
      } catch (e) {
        console.log(e);
      }
    },
    adLink(e, list) {
      let data = list[e];
      if (!data.url) return;
      console.log(data);
      // 商品分类轮播先保存分类编号，商城 tab 显示时再加载对应商品。
      const categoryPage = '/pages/shop/index';
      if (data.url.indexOf(categoryPage + '?p_cate_id=') === 0) {
        const categoryId = data.url.split('p_cate_id=')[1];
        uni.setStorageSync('p_cate_id', categoryId);
        uni.switchTab({
          url: categoryPage,
        });
        return;
      }

      uni.navigateTo({
        url: data.url,
        fail() {
          uni.switchTab({
            url: data.url,
          });
        },
      });
    },
  },
};
</script>

<style lang="scss" scoped>
.coupon-popup {
  background: #ffffff;
  border-radius: 20rpx 20rpx 0 0;
}

.coupon-list {
  max-height: 60vh;
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
