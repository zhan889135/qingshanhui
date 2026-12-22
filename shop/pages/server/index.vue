<template>
  <view class="container">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true">
      <u-navbar
        :is-back="true"
        title="服务"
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
        @click="$u.route(`/pages/server/list`)"
      >
        <u-search
          :show-action="false"
          shape="square"
          bg-color="#ffffff"
          placeholder="搜索服务"
          height="64"
          disabled
        ></u-search>
      </view>
      <view
        class="u-p-t-30 u-rela"
        style="
          background: linear-gradient(0deg, #ffffff 0%, #f5f5f5 100%);
          border-radius: 20rpx 20rpx 0rpx 0rpx;
        "
      >
        <view class="u-m-lr-30">
          <u-swiper
            :list="bannerList"
            height="346"
            border-radius="20"
            @click="adLink($event, bannerList)"
            bg-color="rgba(0,0,0,0)"
          ></u-swiper>
        </view>
      </view>
      <view class="card-all u-flex u-flex-wrap" style="padding-top: 0">
        <view
          class="u-text-center u-p-t-30"
          style="width: 25%"
          v-for="item in cateList"
          :key="item.id"
          @click="
            $u.route(`/pages/server/list?cate_id=${item.id}&title=${item.name}`)
          "
        >
          <image
            src="/static/images/haowushangcheng.png"
            class="u-w-70 u-h-70"
            mode="aspectFill"
            :src="item.image"
          ></image>
          <view class="u-font-26 u-font-bold">{{ item.name }}</view>
        </view>
      </view>
      <view class="u-flex u-row-center">
        <u-divider color="#196758">热门服务</u-divider>
      </view>
      <view
        class="card-all u-flex"
        v-for="item in dataList"
        :key="item.id"
        @click="$u.route(`/pages/server/detail?id=${item.id}`)"
      >
        <u-image
          width="180"
          height="180"
          border-radius="10"
          :src="item.image"
        ></u-image>
        <view class="u-m-l-15 u-h-180 u-flex-c-c u-w-450">
          <view class="u-font-28 u-font-bold u-line-1">{{ item.name }}</view>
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
          <view class="u-flex u-row-between">
            <!-- <view class="u-font-28 u-price-c u-font-bold">￥{{item.price}}<text>/人</text></view> -->
            <view
              class="u-font-28 u-price-c u-font-bold"
              v-if="item.pay_type != 2"
              >￥{{ item.price }}
              <text
                class="u-font-22 old-price grey u-m-l-10"
                v-if="item.original_price * 1"
                >{{ item.original_price }}</text
              >
            </view>
            <view
              class="u-font-28 u-price-c u-font-bold"
              v-if="item.pay_type == 2"
              >{{ item.point }}积分
            </view>
            <u-button
              size="mini"
              shape="square"
              @click="$u.route(`/pages/server/detail?id=${item.id}`)"
              >立即下单</u-button
            >
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script>
export default {
  data() {
    return {
      bannerList: [],
      cateList: [],
      dataList: [],
    };
  },
  onLoad() {
    this.get_category_service();
    this.getBannerList(3);
  },
  methods: {
    async queryList(page) {
      try {
        let params = {
          page,
          is_hot: 1,
        };
        let res = await this.$u.api.get_list_service(params);
        this.$refs.paging.complete(res.data.data);
      } catch (e) {
        console.log(e);
        this.$refs.paging.complete([]);
      }
    },
    // 获取服务分类
    async get_category_service() {
      try {
        let params = {};
        let res = await this.$u.api.get_category_service(params);
        this.cateList = res.data;
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    async getBannerList(slide_id) {
      try {
        let params = {
          slide_id,
        };
        let res = await this.$u.api.find_slide(params);
        this.bannerList = res.data;
      } catch (e) {
        console.log(e);
      }
    },
    adLink(e, list) {
      let data = list[e];
      if (!data.url) return;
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
</style>