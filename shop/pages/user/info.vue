<template>
  <view>
    <view class="card-p-lr u-hui">
      <view class="u-flex u-row-between u-p-tb-30 u-border-bottom">
        <view>头像</view>

        <!-- #ifdef MP -->
        <view class="u-flex">
          <button
            class="u-reset-button"
            open-type="chooseAvatar"
            @chooseavatar="chooseAvatar"
          >
            <u-avatar :src="userInfo.avatar"></u-avatar>
          </button>
          <u-icon name="arrow-right" size="24" color="#666"></u-icon>
        </view>
        <!-- #endif -->
        <!-- #ifdef H5 -->
        <view class="u-flex" @click="chooseAvatar">
          <u-avatar size="78" :src="userInfo.avatar"></u-avatar>
          <u-icon name="arrow-right" color="#999" class="u-m-l-15"></u-icon>
        </view>
        <!-- #endif -->
      </view>
      <view
        class="u-flex u-row-between u-p-tb-30 u-border-bottom"
        @click="
          type = 1;
          show = true;
        "
      >
        <view>昵称</view>
        <view class="u-flex">
          <view>{{ userInfo.nickname }}</view>
          <u-icon name="arrow-right" size="24" color="#666"></u-icon>
        </view>
      </view>
      <view
        class="u-flex u-row-between u-p-tb-30 u-border-bottom"
        @click="
          type = 3;
          show = true;
        "
      >
        <view>姓名</view>
        <view class="u-flex">
          <view>{{ userInfo.real_name || "未填写" }}</view>
          <u-icon name="arrow-right" size="24" color="#666"></u-icon>
        </view>
      </view>
      <view class="u-flex u-row-between u-p-tb-30 u-border-bottom">
        <view>电话</view>
        <view class="u-flex">
          <view>{{ userInfo.phone }}</view>
          <!-- <u-icon name="arrow-right" size="24" color="#666"></u-icon> -->
        </view>
      </view>
    </view>

    <!-- <view class="u-p-30">
			<u-button plain @click="outLogin">退出登录</u-button>
		</view> -->
    <!-- 	<u-select v-model="areaShow" mode="mutil-column-auto" :list="areaList" child-name="children"
			@confirm="selectAddress"></u-select> -->

    <u-popup v-model="show" mode="bottom" border-radius="14" closeable>
      <view class="u-p-30">
        <view class="u-text-center u-font-bold u-m-b-30"> 完善信息 </view>
        <u-form :model="form" ref="uForm" label-width="150">
          <view class="u-hui-bg u-p-lr-30 u-radius-5">
            <u-form-item
              label="昵称"
              prop="nickname"
              v-if="type == 1"
              :border-bottom="false"
            >
              <!-- 	<u-input type="nickname" v-model="form.nickname" placeholder="请输入昵称" :clearable="false"
							@blur="nameChange" @input="nameChange" /> -->
              <!-- #ifdef MP -->

              <u-input
                type="nickname"
                v-model="form.nickname"
                placeholder="请输入昵称"
                :clearable="false"
                @blur="nameChange"
                @input="nameChange"
                input-align="right"
              />
              <!-- #endif -->
              <!-- #ifdef H5 -->
              <u-input
                type="text"
                v-model="form.nickname"
                placeholder="请输入昵称"
                :clearable="false"
              />
              <!-- #endif -->
            </u-form-item>
          </view>
          <view class="u-hui-bg u-p-lr-30 u-radius-5">
            <u-form-item
              label="电话"
              prop="phone"
              v-if="type == 2"
              :border-bottom="false"
            >
              <u-input
                type="text"
                v-model="form.phone"
                placeholder="请输入电话"
                :clearable="false"
                input-align="right"
              />
            </u-form-item>
          </view>
          <view class="u-hui-bg u-p-lr-30 u-radius-5">
            <u-form-item
              label="姓名"
              prop="real_name"
              v-if="type == 3"
              :border-bottom="false"
            >
              <u-input
                type="text"
                v-model="form.real_name"
                placeholder="请输入姓名"
                :clearable="false"
                input-align="right"
              />
            </u-form-item>
          </view>
        </u-form>

        <view class="u-p-tb-30 u-flex u-row-between u-m-t-60">
          <u-button
            type="info"
            @click="show = false"
            :custom-style="{ width: '330rpx' }"
            shape="circle"
            >取消</u-button
          >
          <u-button
            @click="setInfo"
            :custom-style="{ width: '330rpx' }"
            shape="circle"
            >确认</u-button
          >
        </view>
      </view>
    </u-popup>
    <u-select
      v-model="area_show"
      mode="single-column"
      :list="area_list"
      @confirm="confirm"
      label-name="name"
      value-name="id"
    ></u-select>
  </view>
</template>

<script>
import { uploadUrl } from "@/common/settings";
export default {
  data() {
    return {
      uploadUrl,
      form: {
        avatar: "",
        nickname: "",
        phone: "",
        real_name: "",
      },
      filepath: "", //图片保存所需路径
      show: false,
      type: 1, //1是修改昵称 2是修改手机号
      area_list: [],
      area_show: false,
    };
  },
  onShow() {
    if (this.form.avatar)
      this.filepath = this.$u.func.cutImgUrl(this.form.avatar);
  },
  onLoad() {
    this.getUserInfo();
  },
  created() {
    // 监听从裁剪页发布的事件，获得裁剪结果
    uni.$on("uAvatarCropper", (path) => {
      // 可以在此上传到服务端
      uni.uploadFile({
        url: uploadUrl,
        filePath: path,
        name: "file",
        success: async (res) => {
          console.log(res.data);
          let obj = JSON.parse(res.data);
          console.log("555", obj.data.filepath);
          this.form.avatar = obj.data.url;
          // this.submitBtn({
          // 	avatar: obj.data.filepath
          // })
          this.submitBtn("avatar", obj.data.filepath);
        },
        fail: (e) => {
          console.log(e);
        },
      });
    });
  },
  methods: {
    confirm(e) {
      this.form.district_server = e[0].label;
    },
    // 选择地址
    selectAddress(e) {
      console.log(e);
      this.fullAddress = `${e[0].label}${e[1].label}${e[2].label}`;

      this.form.province = e[0].label;
      this.form.city = e[1].label;
      this.form.county = e[2].label;
      this.form.province_code = e[0].value;
      this.form.city_code = e[1].value;
      this.form.county_code = e[2].value;
      this.$u.api
        .updateMember(this.form)
        .then((res) => {
          this.$u.toast(res.msg, "success");
          this.getUserInfo();
        })
        .catch((err) => {
          this.$u.toast(err.msg);
        });
    },
    // 获取省市区
    // async getArea() {
    // 	try {
    // 		let res = await this.$u.api.get_area()
    // 		console.log(res);
    // 		this.areaList = res.data
    // 	} catch (e) {
    // 		//TODO handle the exception
    // 		console.log(e);
    // 	}
    // },
    // 退出登录
    outLogin() {
      this.$u.vuex("userInfo", {});
      this.$u.vuex("isLogin", false);
      // uni.clearStorageSync()
      this.$u.toast("退出登录成功");
      //断开连接
      uni.$GoEasy.disconnect({
        onSuccess: function () {
          console.log("GoEasy disconnect successfully.");
        },
        onFailed: function (error) {
          console.log(
            "Failed to disconnect GoEasy, code:" +
              error.code +
              ",error:" +
              error.content
          );
        },
      });

      setTimeout(() => {
        uni.switchTab({
          url: "/pages/index/index",
        });
      }, 500);
    },
    setInfo() {
      // let reg = /^1(3[0-9]|4[01456879]|5[0-35-9]|6[2567]|7[0-8]|8[0-9]|9[0-35-9])\d{8}$/
      if (this.type == 1) {
        if (!this.form.nickname) return this.$u.toast("请输入昵称");
        this.submitBtn("nickname", this.form.nickname);
      }
      if (this.type == 2) {
        // if (!reg.test(this.form.phone)) return this.$u.toast("请输入正确的手机号")
        let reg =
          /^1(3[0-9]|4[01456879]|5[0-35-9]|6[2567]|7[0-8]|8[0-9]|9[0-35-9])\d{8}$/;
        if (!reg.test(this.form.phone))
          return this.$u.toast("请输入正确的手机号");
        this.submitBtn("phone", this.form.phone);
      }
      if (this.type == 3) {
        if (!this.form.real_name) return this.$u.toast("请输入姓名");
        this.submitBtn("real_name", this.form.real_name);
      }

      this.show = false;
    },
    async getUserInfo() {
      try {
        let params = {};
        let res = await this.$u.api.getUserInfo(params);
        this.$u.vuex("userInfo", res.data);
        // this.form.avatar = this.userInfo.avatar || '';
        this.form.nickname = this.userInfo.nickname || "";
        // this.form.mobile = this.userInfo.mobile;
        for (let key in this.form) {
          this.form[key] = res.data[key];
        }
        // this.fullAddress = `${res.data.province || ''}${res.data.city || ''}${res.data.county || ''}`
      } catch (e) {
        console.log(e);
        this.$u.toast(e.msg);
      }
    },
    // 更新会员信息
    submitBtn(key, value) {
      let params = {};
      params[key] = value;
      console.log(params);
      this.$u.api
        .updateMember(params)
        .then((res) => {
          this.$u.toast(res.msg, "success");
          this.getUserInfo();
        })
        .catch((err) => {
          this.$u.toast(err.msg);
        });
    },
    // 获取用户头像
    chooseAvatar(e) {
      console.log("我只写了");
      console.log(e);
      var that = this;
      that.form.avatar = e.detail.avatarUrl;
      uni.uploadFile({
        url: uploadUrl,
        filePath: e.detail.avatarUrl,
        name: "file",
        header: {
          token: this.userInfo.token,
        },
        success: (uploadFileRes) => {
          let res = JSON.parse(uploadFileRes.data);
          that.filepath = res.data.filepath;
          console.log(uploadFileRes, "uploadFileRes");
          console.log(that.filepath, "that.filepaththat.filepaththat.filepath");
          this.submitBtn("avatar", that.filepath);
        },
        fail: (err) => {
          console.log(err);
        },
      });

      // #ifdef H5
      this.$u.route({
        url: "/uview-ui/components/u-avatar-cropper/u-avatar-cropper",
        params: {
          destWidth: 200,
          rectWidth: 200,
          fileType: "jpg",
        },
      });
      // #endif
    },
    // 获取用户昵称
    nameChange(value) {
      this.form.nickname = value;
    },
  },
};
</script>

<style lang="scss">
</style>