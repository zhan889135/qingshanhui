# 青山荟附件本地化与 Linux 部署计划

## 目标

把既有附件 key 统一放在 `qingshanhui` 前缀下，确保 OSS 不参与运行，再交付可按步骤部署到 `/home/qingshanhui` 和 `/home/nginx` 的 Linux 清单。

## 验收

- 当前数据库与导入 SQL 中的附件路径关联到本地附件，OSS 插件注册记录删除，部署包排除旧插件。
- 部署文档列出目录、组件、打包、数据库、PHP-FPM、Nginx、路径路由、附件、支付回调和上线验证。
- 本地 PHP 语法检查、数据库迁移 dry-run 和 HTTP 资源检查通过。

## 阶段

1. 核对附件前缀和迁移脚本，处理残留 OSS URL 与无对应文件的测试头像。
2. 编写 Linux 部署文档并覆盖同域名路径路由、双 URL 附件入口。
3. 检查 PHP 语法、数据库状态、Nginx/PHP-FPM 配置逻辑和本地 HTTP 资源。
4. 记录未在实际云服务器验证的部分。

## 附件路径和目录一致性复核

### 目标

统一新工作区 `qingshanhui/xcxdz099` 的附件目录，并核对用户点名的头像、视频封面和视频文件是否使用 `qingshanhui/` key。

### 验收

- `public/upload` 下不保留空的旧版根目录，所有项目附件均位于 `public/upload/qingshanhui`。
- 当前项目连接的数据库中，目标字段不含未加前缀值，已有附件 key 均能找到磁盘文件。
- 原厂家 `xcxdz099/admin/default/wxapp` 目录内容不变，旧的 `青山荟小程序` 工作区不受影响。

### 待确认边界

- 当前 `.env` 指向 MySQL 3306，但配置的 `qsh_dev` 账号收到 1045 Access denied，尚待可用的 3306 账号验证目标库数据。
