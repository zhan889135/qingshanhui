# 青山荟附件本地化与部署进度

- 已为 `cmf_member.avatar` 加入旧测试 OSS URL 识别，缺少对应本地附件的测试头像将清空。
- 已更新 `database.sql`，删除 OSS 插件和 hook 的数据库注册记录，并清空无文件的 OSS 测试头像。
- 已更新迁移脚本并在本地数据库执行，旧 Oss 插件和 hook 注册记录已删除；Linux release 打包时排除 `public/plugins/oss`。
- 本地 DB 复核确认 OSS 插件行 0、hook 行 0、服务订单 image 中 OSS URL 0，42 条服务订单 image 都是 `qingshanhui/` key。
- 用文档中的 Windows `tar.exe` 命令生成临时包并核对清单，`.env`、数据库文件、附件、PEM、OSS 插件和运行缓存均未进入发布包。
- 已新增 `xcxdz099/Linux部署清单.md`，包含 Ubuntu 包、目录、Windows 打包、上传、解包、权限、MySQL、`.env`、PHP-FPM、Nginx、域名路径、附件、微信支付回调和验证步骤。
- 已为后台模板 favicon 与历史上传文件 URL 增加应用路径前缀支持。
- PHP 8.0.30 已通过迁移脚本和三个 PHP 模板语法检查。
- 迁移脚本 dry-run 显示待迁移字段 0 组、缺失附件 0 个，执行后复查仍为 0。
- 导入 SQL 扫描显示 OSS 域名 URL 0 个、未加前缀附件 key 0 个、已加前缀附件 key 3,115 个。
- 前一阶段的本地 PHP HTTP 后台页返回 200，带 `qingshanhui` 前缀的图片请求返回 200 和 `image/jpeg`。
- 正式 Linux、域名和 HTTPS 上线行为尚未实测。

## 附件目录统一

- 清理了 `public/upload` 下三个无文件的旧目录和空日期目录，仅保留 `qingshanhui` 项目目录及 `.htaccess`、`.gitignore`。
- 在 `public/upload/qingshanhui` 建立当前上传代码需要的 `default` 和 `wx_qrcode` 目录，既有 `qr_code`、`ueditor`、`xcxdz099` 内容未移动。
- 对已加前缀的数据库附件也运行本地文件存在性核验，结果为 0 个缺失文件。
- 当前 `.env` 已指向用户指定的 MySQL 3306，本轮后续连接确认成功。
- 当前库非空的 `cmf_member.avatar` 共 317 行，未加前缀 0 行；`cmf_xc_video.image` 和 `video` 各 27 行，未加前缀均为 0。用户点名的三条 key 在磁盘上都能找到。
- 已修正 UEditor 的普通上传、远程图片抓取、客户端路径格式和文件管理器目录，使其都落在 `public/upload/qingshanhui/ueditor`。
- PHP 三个修改文件 lint 通过，UEditor JSON 注释清理后可解析，附件 dry-run 覆盖已有 key 后仍报告缺失文件 0 个。
- 独立 PHP 8.0 测试服务的后台页、图片和 MP4 请求均返回 200，测试进程已停止。
- 8000 曾同时由 PHP 内置服务器和 qsh-local Nginx 监听，Nginx 指向旧项目 webroot。已用 Nginx 正常 stop 只停止冲突实例，PHP 内置服务器保留并独占 8000。
- 停止冲突后，PHP 内置服务器的图片附件请求返回 200。

## 3306 本地联调恢复

- 用户已把 `.env` 改为 MySQL 3306 root 账号。PDO 连接成功，库名为 `xcxdz099_zhenwen`，共 80 张表。3307 未用于本轮查询。
- 当前项目的 `DATABASE_PASSWORD` 需要 MySQL 实际密码；`DATABASE_AUTHCODE` 是另一项 ThinkCMF 应用密钥。示例环境和部署文档已补充说明。
- 后台模板定位改为 public 根目录绝对路径，并在 `public/index.php` 将 PHP 工作目录固定到项目根目录，覆盖 IDEA 空工作目录。
- 3306 迁移前备份到 `private/backups` 并加入 gitignore。附件迁移更新 2 行，缺文件为 0。迁移后 dry-run 为 0 组变更、0 个缺失附件。
- 首页未登录正常跳转后台登录页。带 cookie 跟随跳转后，登录页返回 200、标题正常并出现登录表单。附件图片返回 200，视频返回 `video/mp4`。
