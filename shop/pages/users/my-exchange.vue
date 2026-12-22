<template>
  <view class="container">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="true">
      <view class="u-type-white-bg" slot="top">
        <u-tabs
          :list="tabList"
          :is-scroll="false"
          :current="current"
          @change="tabChange"
          active-color="#1A6758"
          font-size="28"
        ></u-tabs>
      </view>
      <view
        class="card-all shadow"
        v-for="item in dataList"
        :key="item.id"
        @click="openDetail(item)"
      >
        <view class="u-flex u-row-between u-row-center">
          <view class="u-flex u-row-center">
            <u-image
              :src="item.target_image"
              width="120"
              height="120"
              border-radius="10"
              class="u-shrink-no"
            ></u-image>
            <view class="u-w-340 u-m-l-20">
              <view class="u-font-28 u-font-bold u-line-1">{{
                item.name
              }}</view>
              <view class="u-font-24 u-hui u-m-t-10 u-line-1"
                >{{ item.type_desc }}：{{ item.target_name }}</view
              >
              <view class="u-font-22 grey u-m-t-10"
                >{{ item.start_time }}~{{ item.end_time }}</view
              >
            </view>
          </view>
          <view class="u-font-24 u-main-c">{{ item.status_desc }}</view>
        </view>
        <view class="u-flex u-row-right u-m-t-20" v-if="item.status == 0">
          <u-button
            size="mini"
            type="info"
            v-if="isDistribution && item.can_give == 1"
            @click.stop="openGive(item)"
            >赠送</u-button
          >
          <view class="u-m-l-20">
            <u-button size="mini" @click.stop="openUse(item)">使用</u-button>
          </view>
        </view>
      </view>
    </z-paging>

    <!-- 兑换券详情 -->
    <u-popup v-model="detailShow" mode="center" width="620" border-radius="20">
      <view class="u-p-30" v-if="detail.id">
        <view class="u-font-32 u-font-bold u-text-center">{{
          detail.name
        }}</view>
        <view class="u-flex u-m-t-30">
          <u-image
            :src="detail.target_image"
            width="160"
            height="160"
            border-radius="10"
            class="u-shrink-no"
          ></u-image>
          <view class="u-m-l-20 u-h-160 u-flex-c-c">
            <view class="u-font-26 u-font-bold u-line-1">{{
              detail.target_name
            }}</view>
            <view class="u-font-24 u-hui"
              >适用类型：{{ detail.type_desc }}</view
            >
            <view class="u-font-24 u-hui"
              >有效期：{{ detail.start_time }}~{{ detail.end_time }}</view
            >
            <view class="u-font-24 u-hui"
              >状　态：{{ detail.status_desc }}</view
            >
          </view>
        </view>
        <view class="u-font-24 u-hui u-m-t-30" v-if="detail.order_num"
          >关联订单：{{ detail.order_num }}</view
        >
      </view>
    </u-popup>

    <!-- 使用兑换券 -->
    <u-popup
      v-model="useShow"
      mode="bottom"
      border-radius="20"
      :safe-area-inset-bottom="true"
    >
      <view class="use-popup">
        <view class="u-flex u-row-between u-row-center u-p-30">
          <view class="u-font-32 u-font-bold">使用兑换券</view>
          <u-icon
            name="close"
            color="#999999"
            size="36"
            @click="useShow = false"
          ></u-icon>
        </view>
        <scroll-view scroll-y class="use-popup__body">
          <!-- 兑换对象信息 -->
          <view class="use-popup__head u-flex u-m-30">
            <image
              :src="targetImage"
              class="u-w-200 u-h-200 u-radius-5"
              mode="aspectFill"
            ></image>
            <view class="u-m-l-20 u-h-200 u-flex-c-c u-w-400">
              <view class="u-font-28 u-font-bold u-line-2">{{
                targetTitle
              }}</view>
              <view
                class="u-font-32 u-price-c u-font-bold u-m-t-20"
                v-if="targetPrice"
              >
                ￥{{ targetPrice }}
              </view>
            </view>
          </view>
          <!-- 商品券 -->
          <block v-if="isGoodsCoupon">
            <!-- <view class="form-row">
              <view class="form-row__label">收货方式</view>
              <view class="u-flex">
                <view
                  class="form-tab"
                  :class="{ 'form-tab--active': useForm.take_type == 1 }"
                  @click="useForm.take_type = 1"
                  >配送</view
                >
                <view
                  class="form-tab u-m-l-20"
                  :class="{ 'form-tab--active': useForm.take_type == 2 }"
                  @click="useForm.take_type = 2"
                  >自提</view
                >
              </view>
            </view> -->
            <view
              class="form-row"
              v-if="useForm.take_type == 1"
              @click="chooseAddress"
            >
              <view class="form-row__label">收货地址</view>
              <view class="form-row__value u-text-right" v-if="address.id">
                <view> {{ address.username }} {{ address.phone }}</view>
                <view class="u-m-t-15">
                  {{ address.province }}{{ address.city }}{{ address.county
                  }}{{ address.address }}
                </view>
              </view>
              <view class="form-row__value grey" v-else>请选择收货地址</view>
            </view>
            <view class="form-row" v-for="attr in attrList" :key="attr.id">
              <view class="form-row__label">{{ attr.name }}</view>
              <view class="u-flex u-flex-wrap">
                <view
                  class="form-tab form-tab--wrap"
                  v-for="child in attr.item"
                  :key="child"
                  :class="{ 'form-tab--active': typeInfo[attr.id] == child }"
                  @click="selectAttr(attr, child)"
                  >{{ child }}</view
                >
              </view>
            </view>
            <view class="form-row">
              <view class="form-row__label">备注</view>
              <view class="form-row__value">
                <u-input
                  v-model="useForm.remark"
                  placeholder="选填"
                  :border="false"
                  input-align="right"
                ></u-input>
              </view>
            </view>
          </block>
          <!-- 服务券 / 活动券 -->
          <block v-else>
            <view class="form-row">
              <view class="form-row__label">姓　名</view>
              <view class="form-row__value">
                <u-input
                  v-model="useForm.username"
                  placeholder="请输入预约人姓名"
                  :border="false"
                ></u-input>
              </view>
            </view>
            <view class="form-row">
              <view class="form-row__label">性　别</view>
              <view class="u-flex">
                <view
                  class="form-tab"
                  :class="{ 'form-tab--active': useForm.sex == 1 }"
                  @click="useForm.sex = 1"
                  >男</view
                >
                <view
                  class="form-tab u-m-l-20"
                  :class="{ 'form-tab--active': useForm.sex == 2 }"
                  @click="useForm.sex = 2"
                  >女</view
                >
              </view>
            </view>
            <view class="form-row">
              <view class="form-row__label">手机号</view>
              <view class="form-row__value">
                <u-input
                  v-model="useForm.phone"
                  type="number"
                  placeholder="请输入手机号"
                  :border="false"
                ></u-input>
              </view>
            </view>
          </block>
        </scroll-view>
        <view class="u-p-30 u-flex u-row-between">
          <u-button
            type="info"
            :custom-style="{ width: '320rpx' }"
            @click="openRich"
            >查看详情</u-button
          >
          <u-button :custom-style="{ width: '320rpx' }" @click="confirmUse"
            >确认兑换</u-button
          >
        </view>
      </view>
    </u-popup>

    <!-- 兑换对象详情（富文本） -->
    <u-popup
      v-model="richShow"
      mode="center"
      width="650"
      border-radius="20"
      closeable="true"
    >
      <view class="rich-popup">
        <view class="u-font-30 u-font-bold u-text-center u-p-30">{{
          targetTitle
        }}</view>
        <scroll-view scroll-y class="rich-popup__body">
          <view class="u-p-lr-30 u-p-b-30">
            <u-parse :html="$u.func.formatRichText(targetContent)"></u-parse>
          </view>
        </scroll-view>
      </view>
    </u-popup>

    <!-- 赠送下级 -->
    <u-popup
      v-model="giveShow"
      mode="bottom"
      border-radius="20"
      :safe-area-inset-bottom="true"
    >
      <view class="give-popup">
        <view class="u-flex u-row-between u-row-center u-p-30">
          <view class="u-font-32 u-font-bold">赠送下级</view>
          <u-icon
            name="close"
            color="#999999"
            size="36"
            @click="giveShow = false"
          ></u-icon>
        </view>
        <view class="u-p-lr-30 u-p-b-30">
          <u-search
            v-model="keyword"
            placeholder="搜索昵称/手机号"
            :show-action="false"
            @change="searchMember"
          ></u-search>
        </view>
        <scroll-view scroll-y class="give-popup__list">
          <view
            class="u-flex u-row-between u-row-center u-p-30 u-border-bottom"
            v-for="item in memberList"
            :key="item.id"
            @click="selectedMember = item"
          >
            <view class="u-flex u-row-center">
              <u-avatar :src="item.avatar" :size="80"></u-avatar>
              <view class="u-m-l-20">
                <view class="u-font-28 u-font-bold">{{ item.nickname }}</view>
                <view class="u-font-24 u-hui u-m-t-10">{{ item.phone }}</view>
              </view>
            </view>
            <u-icon
              :name="
                selectedMember.id == item.id
                  ? 'checkmark-circle-fill'
                  : 'circle'
              "
              :color="selectedMember.id == item.id ? '#1A6758' : '#cccccc'"
              size="40"
            ></u-icon>
          </view>
          <view v-if="!memberList.length" class="u-p-60 u-text-center u-hui"
            >暂无可赠送的下级</view
          >
        </scroll-view>
        <view class="u-p-30">
          <u-button :disabled="!selectedMember.id" @click="sendCoupon"
            >确认赠送</u-button
          >
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script>
export default {
  data() {
    return {
      dataList: [],
      tabList: [
        { name: "未使用", status: 0 },
        { name: "已兑换", status: 1 },
        { name: "已过期", status: 2 },
      ],
      current: 0,
      detailShow: false,
      detail: {},
      useShow: false,
      useCoupon: {},
      useForm: {
        type: 0,
        take_type: 1,
        remark: "",
        username: "",
        sex: 1,
        phone: "",
      },
      // 商品券对应的商品详情（判断是否多规格）
      goodsInfo: {},
      // 服务/活动兑换对象详情
      targetInfo: {},
      // 富文本详情弹框
      richShow: false,
      // 从订单列表返回时是否需要刷新
      needReload: false,
      // 已选规格 { 规格ID: 规格值 }
      typeInfo: {},
      address: {},
      giveShow: false,
      giveCoupon: {},
      keyword: "",
      searchTimer: null,
      memberList: [],
      selectedMember: {},
    };
  },
  computed: {
    // 分销员可赠送兑换券
    isDistribution() {
      return this.userInfo?.is_distribution == 1;
    },
    // 商品的规格属性列表（空数组即单规格）
    attrList() {
      const sku = this.goodsInfo.sku;
      return (sku && sku.attr_list) || [];
    },
    // 按已选规格匹配出对应的 sku
    attrData() {
      const sku = this.goodsInfo.sku;
      if (sku && sku.sku_list) {
        let str = "";
        for (let key in this.typeInfo) {
          str += this.typeInfo[key] + ";";
        }
        str = str.slice(0, str.length - 1);
        return (
          sku.sku_list.find((item) => item.sku_name == str) || this.goodsInfo
        );
      }
      return this.goodsInfo;
    },
    // 是否商品券
    isGoodsCoupon() {
      return this.useCoupon?.type_desc === "商品" || this.useCoupon?.type == 1;
    },
    // 兑换对象封面图
    targetImage() {
      if (this.isGoodsCoupon) {
        const thumb = this.goodsInfo.thumb;
        return (
          this.attrData.thumb ||
          (Array.isArray(thumb) ? thumb[0] : thumb) ||
          this.goodsInfo.image ||
          ""
        );
      }
      return this.targetInfo.image || "";
    },
    // 兑换对象名称
    targetTitle() {
      return this.isGoodsCoupon
        ? this.goodsInfo.goods_name || ""
        : this.targetInfo.name || "";
    },
    // 兑换对象价格
    targetPrice() {
      return this.isGoodsCoupon ? this.attrData.price : this.targetInfo.price;
    },
    // 兑换对象富文本详情
    targetContent() {
      return this.isGoodsCoupon
        ? this.goodsInfo.content || ""
        : this.targetInfo.content || "";
    },
    // 兑换成功后的订单列表页
    orderListPage() {
      const desc = this.useCoupon?.type_desc || "";
      if (desc === "服务" || this.useCoupon?.type == 4)
        return "/pages/server-order/index?pageType=1";
      if (desc === "活动" || this.useCoupon?.type == 5)
        return "/pages/server-order/index?pageType=2";
      return "/pages/order/index";
    },
  },
  onLoad() {
    uni.$on("changeAddress", this.onAddressChange);
  },
  onShow() {
    if (this.needReload) {
      this.needReload = false;
      this.$refs.paging.reload();
    }
  },
  onUnload() {
    uni.$off("changeAddress", this.onAddressChange);
    clearTimeout(this.searchTimer);
  },
  methods: {
    // 切换状态筛选
    tabChange(e) {
      this.current = e;
      this.$refs.paging.reload();
    },
    async queryList(page) {
      try {
        let res = await this.$u.api.exchange_my_list({
          page,
          status: this.tabList[this.current].status,
        });
        this.$refs.paging.complete(res.data.data);
      } catch (e) {
        console.log(e);
        this.$refs.paging.complete([]);
      }
    },
    // 兑换券详情
    async openDetail(item) {
      try {
        let res = await this.$u.api.exchange_detail({
          id: item.id,
        });
        this.detail = res.data;
        this.detailShow = true;
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取详情失败");
      }
    },
    // 使用兑换券
    async openUse(item) {
      try {
        let res = await this.$u.api.exchange_detail({
          id: item.id,
        });
        const data = res.data || {};
        this.useCoupon = data;
        this.goodsInfo = {};
        this.targetInfo = {};
        this.typeInfo = {};
        this.address = {};
        this.useForm = {
          type: data.type,
          take_type: 1,
          remark: "",
          username: "",
          sex: 1,
          phone: "",
        };
        this.useShow = true;
        // 拉取兑换对象详情（商品判断规格，服务/活动取封面和富文本）
        this.getTargetInfo(data);
        // 商品券默认带出收货地址
        if (this.isGoodsCoupon) this.getDefaultAddress();
        // 服务/活动券默认带出用户姓名和手机号
        if (!this.isGoodsCoupon) this.fillUserInfo();
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取详情失败");
      }
    },
    // 按兑换券类型拉对应详情
    getTargetInfo(data) {
      if (!data.target_id) return;
      const desc = data.type_desc || "";
      if (desc === "商品" || data.type == 1) {
        this.getGoodsInfo(data.target_id);
      } else if (desc === "服务" || data.type == 4) {
        this.getServiceInfo(data.target_id);
      } else if (desc === "活动" || data.type == 5) {
        this.getActivityInfo(data.target_id);
      }
    },
    // 服务详情
    async getServiceInfo(id) {
      try {
        let res = await this.$u.api.get_info_service({
          id,
        });
        this.targetInfo = res.data || {};
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取服务信息失败");
      }
    },
    // 活动详情
    async getActivityInfo(id) {
      try {
        let res = await this.$u.api.get_info_activity({
          id,
        });
        this.targetInfo = res.data || {};
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取活动信息失败");
      }
    },
    // 查看兑换对象详情
    openRich() {
      this.richShow = true;
    },
    // 获取商品详情，用于判断规格
    async getGoodsInfo(goodsId) {
      try {
        let res = await this.$u.api.get_goods_info({
          id: goodsId,
        });
        this.goodsInfo = res.data || {};
        // 默认选中每个规格的第一项
        const attrList =
          (this.goodsInfo.sku && this.goodsInfo.sku.attr_list) || [];
        let typeInfo = {};
        attrList.forEach((attr) => {
          typeInfo[attr.id] = (attr.item && attr.item[0]) || "";
        });
        this.typeInfo = typeInfo;
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取商品信息失败");
      }
    },
    // 选择规格
    selectAttr(attr, child) {
      this.$set(this.typeInfo, attr.id, child);
    },
    chooseAddress() {
      uni.navigateTo({
        url: "/pages/address/address",
      });
    },
    onAddressChange(item) {
      this.address = item || {};
    },
    // 获取默认收货地址
    async getDefaultAddress() {
      try {
        let res = await this.$u.api.get_address_info();
        const list = Array.isArray(res.data) ? res.data : [];
        if (!list.length) return;
        this.address = list.find((item) => item.is_default == 1) || list[0];
      } catch (e) {
        console.log(e);
      }
    },
    // 自动带出用户姓名和手机号（姓名为空时取昵称）
    async fillUserInfo() {
      try {
        let res = await this.$u.api.getUserInfo();
        const info = res.data || {};
        this.$u.vuex("userInfo", info);
        this.useForm.username = info.real_name || info.nickname || "";
        this.useForm.phone = info.phone || "";
      } catch (e) {
        console.log(e);
      }
    },
    // 确认兑换
    async confirmUse() {
      const form = this.useForm;
      let params = {
        id: this.useCoupon.id,
      };
      if (this.isGoodsCoupon) {
        if (form.take_type == 1 && !this.address.id)
          return this.$u.toast("请选择收货地址");
        params.take_type = form.take_type;
        if (form.take_type == 1) params.address_id = this.address.id;
        // 多规格商品需要传规格ID
        if (this.attrList.length) {
          if (!this.attrData.sku_id) return this.$u.toast("请选择商品规格");
          params.sku_id = this.attrData.sku_id;
        }
        if (form.remark) params.remark = form.remark;
      } else {
        if (!form.username) return this.$u.toast("请输入预约人姓名");
        if (!form.phone) return this.$u.toast("请输入手机号");
        params.order_user = [
          {
            username: form.username,
            sex: form.sex,
            phone: form.phone,
          },
        ];
      }
      try {
        let res = await this.$u.api.exchange_use(params);
        this.$u.toast(res.msg || "兑换成功");
        this.useShow = false;
        // 返回本页时刷新列表，同时跳到对应订单列表
        this.needReload = true;
        setTimeout(() => {
          uni.navigateTo({
            url: this.orderListPage,
          });
        }, 800);
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "兑换失败");
      }
    },
    // 打开赠送弹框
    openGive(item) {
      clearTimeout(this.searchTimer);
      this.giveCoupon = item;
      this.keyword = "";
      this.selectedMember = {};
      this.memberList = [];
      this.giveShow = true;
      this.getMemberList();
    },
    // 关键字搜索（昵称/手机号）
    searchMember() {
      clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => {
        this.selectedMember = {};
        this.getMemberList();
      }, 300);
    },
    // 可赠送的下级
    async getMemberList() {
      try {
        let res = await this.$u.api.exchange_sub_member_list({
          keyword: this.keyword,
          page_size: 50,
        });
        this.memberList = res.data?.data || [];
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "获取下级用户失败");
      }
    },
    // 赠送
    async sendCoupon() {
      if (!this.selectedMember.id) return;
      try {
        let res = await this.$u.api.exchange_send({
          id: this.giveCoupon.id,
          user_id: this.selectedMember.id,
        });
        this.$u.toast(res.msg || "赠送成功");
        this.giveShow = false;
        this.$refs.paging.reload();
      } catch (e) {
        console.log(e);
        this.$u.toast(e?.msg || "赠送失败");
      }
    },
  },
};
</script>

<style lang="scss" scoped>
.container {
  min-height: 100vh;
  background-color: #f5f5f5;
}

.use-popup {
  background: #ffffff;
  border-radius: 20rpx 20rpx 0 0;

  &__head {
    align-items: center;
    padding-bottom: 24rpx;
    border-bottom: 1rpx solid #f2f2f2;
  }

  &__body {
    max-height: 60vh;
  }
}

.rich-popup {
  background: #ffffff;
  border-radius: 20rpx;

  &__body {
    max-height: 60vh;
  }
}

.give-popup {
  background: #ffffff;
  border-radius: 20rpx 20rpx 0 0;

  &__list {
    max-height: 750rpx;
  }
}

.form-row {
  display: flex;
  align-items: center;
  padding: 24rpx 30rpx;
  border-top: 1rpx solid #f2f2f2;

  &__label {
    width: 160rpx;
    flex-shrink: 0;
    font-size: 28rpx;
    color: #333333;
  }

  &__value {
    flex: 1;
    font-size: 28rpx;
    color: #333333;
  }
}

.form-tab {
  padding: 8rpx 30rpx;
  font-size: 26rpx;
  color: #666666;
  border: 1rpx solid #e5e5e5;
  border-radius: 8rpx;

  &--active {
    color: #1a6758;
    border-color: #1a6758;
    background: rgba(26, 103, 88, 0.08);
  }

  &--wrap {
    margin: 0 20rpx 10rpx 0;
  }
}
</style>
