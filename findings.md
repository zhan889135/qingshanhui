# 青山荟部署调研记录

- PHP 后端是 ThinkCMF / ThinkPHP 6 项目，生产需按源码目录部署，包含 `vendor`，不是单文件 JAR。
- `database.sql` 建立 `xcxdz099_zhenwen`，字符集为 `utf8mb4`。
- `UPLOAD_PATH_PREFIX=qingshanhui` 使上传 key 采用 `qingshanhui/...`。应用路由前缀单独由 `APP_ROOT_PATH=/qingshanhui` 设置。
- 本地附件 URL 存在两种由当前框架生成的形式，上传 API 预览 `/qingshanhui/upload/qingshanhui/...` 和 Local 存储 `/upload/qingshanhui/...`。Nginx 要将两者都映射到共享附件目录。
- Linux 建议按 `/home/qingshanhui/{incoming,releases,current,shared}` 放项目，按 `/home/nginx/{conf,php-fpm,certs,run,log}` 放通用代理配置。
- PHP-FPM 和 Nginx home 配置可通过系统 `/etc` 软链接交给 Ubuntu systemd 服务加载。
- 微信支付插件将数据库 `wx_notify_url` 与请求域名拼接，所以路径部署时该字段必须包含 `/qingshanhui`。
- 支付证书位于 `private/certificates`，必须处于 public 根目录之外。
- 已知 SQL 中一条 `wjbdzoss.aulod.com/kf010/` 是无文件名的测试头像路径，不在交付附件目录中，按失效测试头像处理并置空。
- 迁移和 SQL 导入会删除 `Oss` 插件及 hook 的注册记录，Windows 打包命令排除 `public/plugins/oss`，避免部署包保留可重新启用的 OSS 驱动。
- 尚未使用真实 Linux 主机、正式域名、DNS 或证书执行部署验证。

## 附件目录一致性复核

- 新工作区为 `B:\workDocument\个人\栾文智\qingshanhui\xcxdz099`，本轮只处理此目录，没有改动旧工作区 `青山荟小程序\xcxdz099`。
- 前一次检查误用 3307 测试库。用户说明该端口是另一个项目，本轮后续已停止查询 3307。
- 原 `public/upload/default`、`qr_code`、`wx_qrcode` 目录没有文件，`default/20261222` 也为空，已清理这些空旧目录。
- 当前附件统一为 `public/upload/qingshanhui/{default,qr_code,ueditor,wx_qrcode,xcxdz099}`。其中 `xcxdz099/admin`、`default`、`wxapp` 保留厂家目录结构，不移动原交付文件。
- 前缀迁移脚本现在也核对已经带前缀的数据库附件文件。当前 dry-run 结果为待迁移字段 0 组、缺失附件 0 个。
- ThinkCMF 自带 UEditor 原先把远程抓取图片写到 public/ueditor，普通 UEditor 上传也会落到 default。已将这两条链路统一到 qingshanhui/ueditor，并同步客户端路径与文件管理器配置。
- 127.0.0.1:8000 曾同时由 PHP 内置服务器和旧本地 Nginx 监听。已停止冲突的 Nginx 实例。

## 3306 本地联调恢复

- 用户更新 `.env` 后，PDO 已成功连接 3306 的 `xcxdz099_zhenwen`，当前账号为 root，识别到 80 张表。3307 未用于本轮查询。
- `DATABASE_PASSWORD` 由 ThinkCMF 配置直接传给 PDO，必须是 MySQL 账号实际密码。项目内没有对该字段做解密。`DATABASE_AUTHCODE` 才是 ThinkCMF 自身用于账号密码摘要和字符串加解密的密钥。
- 后台模板解析先按相对路径调用 `is_file`。IDEA 的工作目录为空时该路径受进程 cwd 影响。已在 `AdminBaseController::parseTemplate` 改为从 `WEB_ROOT` 绝对定位，并在 public 入口固定切换到项目根目录。
- 首页未登录会跳转至后台登录页。用 PHP session cookie 跟随跳转时，登录页返回 HTTP 200 并包含用户名表单。
- 3306 附件迁移前备份位于 `private/backups`，dry-run 为 2 组变更、缺失附件 0 个。执行后再检查为 0 组变更、缺失附件 0 个。

## 首页轮播指定商城分类复核

- 后台 target=7 时提交一级商品分类 ID，服务端只接受启用的一级分类。
- 本地 `find_slide(slide_id=1)` 已返回“测试百货甄选”链接 `/pages/shop/index?p_cate_id=10`，`get_category` 返回“百货甄选” ID 10。
- 小程序首页使用缓存分类 ID 后切换商城 tab，商城页 onShow 消费缓存并重新加载商品，避免事件监听导致重复请求。
- 指定 404 地址缺少 `qingshanhui/` 项目附件前缀。带前缀的同一文件返回 200。

## 首页签到图片和旧链接修复

- 源码和开发包中的正则把接口域名和端口当成路径删除，签到图地址变成 http://upload/ 开头。后台返回的轮播、服务图使用独立的完整地址。
- 8000 使用 public/router.php 启动。旧链接依旧返回 404，修正配置接口只影响后续获取的新地址。
- 修复后，微信开发者工具实际显示了顶部背景、签到弹窗及下方的签到横幅。原图与旧链接返回的图片内容一致。微信地址选择仍由 requiredPrivateInfos 声明。

## 商品详情同分类推荐

- 商城左侧按 p_cate_id 筛选，详情接口已返回该编号。列表接口已处理上架状态、用户可见范围和分销价格，推荐直接沿用。
- 从商城进入详情时直接保留商城为返回目标。商城外的详情导航维持现有页面栈行为。

## 服务确认订单预填预约信息

- 服务和活动共用确认页，pageType 分别为 1、2。个人信息页保存后更新 Vuex 的 userInfo，字段为 real_name、nickname 和 phone。

## 商品分类分销员可见

- 商品分类表新增 `distribution_only`，默认 0，后台一级分类开关控制其下商品。
- 普通用户分类接口、商品列表、详情、加购物车和商品订单服务端均排除限制分类。分销员依据 `is_distribution=1` 保留。
- 购物车查询增加分类权限过滤，现有分类默认公开。

## 商城订单导出按商品汇总

- 导出和列表共用 buildFilter，导出使用 select 获取匹配的全部订单，明细包含下单时的商品名及数量。ExcelPlugin 默认第一行为标题，第二行为表头。旧列号转换仅支持到 ZZ。
- SUM 对区域求和自动跳过文本短横线。按商品名聚合同单多条明细，金额沿用订单 amount 字段，筛选结果为空时合计为 0。

## 订单导出美化与核对

- 两份下载文件各有 43 个唯一订单号，原表 85 条明细对应 7 个商品列。大米的 2kg 是规格。各单商品、数量和金额均一致，216 个缺项对应短横线。原表有 8 笔已退款和 1 笔已取消/关闭。
- 原美化版按字符数估算行高，部分短地址也被设成 38 磅。核对 43 行，最长地址在 9 磅微软雅黑下约 356 像素，适当拓宽地址列即可单行显示。
- 删除业务员两列后商品从 F 列开始，查询仍保留业务员筛选所需的关联。
- 订单状态按导出明细的 status_desc 分组，已退款与已取消/关闭分别计数，每单归入一个状态。
