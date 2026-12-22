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
- 前一次检查时 `.env` 指向 MySQL 3307，该测试库的 avatar、视频封面和 MP4 key 已加 `qingshanhui/` 前缀。当前 `.env` 已指向 3306，用户名 `qsh_dev` 在 3306 返回 MySQL 1045，当前目标库需要用有效账号重新核验。
- 用户提供的 avatar、视频封面和 MP4 key 在前一次检查的 3307 库均是 `qingshanhui/xcxdz099/...`，目标文件存在于 `public/upload/qingshanhui/xcxdz099/...`。这不能替代对 3306 目标库的检查。
- 原 `public/upload/default`、`qr_code`、`wx_qrcode` 目录没有文件，`default/20261222` 也为空，已清理这些空旧目录。
- 当前附件统一为 `public/upload/qingshanhui/{default,qr_code,ueditor,wx_qrcode,xcxdz099}`。其中 `xcxdz099/admin`、`default`、`wxapp` 保留厂家目录结构，不移动原交付文件。
- 前缀迁移脚本现在也核对已经带前缀的数据库附件文件。当前 dry-run 结果为待迁移字段 0 组、缺失附件 0 个。
- ThinkCMF 自带 UEditor 原先把远程抓取图片写到 public/ueditor，普通 UEditor 上传也会落到 default。已将这两条链路统一到 qingshanhui/ueditor，并同步客户端路径与文件管理器配置。
- 127.0.0.1:8000 曾同时由 PHP 内置服务器和旧本地 Nginx 监听。停止冲突的 Nginx 后，静态文件和附件请求由 PHP 内置服务器正常返回，后台请求因当前 3306 数据库账号无权限而返回 500。
