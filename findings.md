# 附件本地化调查

- `xcxdz099/file` 当前包含 admin、default、wxapp 三个根目录，计 1,178 个文件，其中 PNG 730、JPG 392、JPEG 23、MP4 30、PEM 3。
- `xcxdz099/public/upload` 原来只有 `.gitignore` 与 `.htaccess`。
- PHP/NGINX 本地服务与独立 MySQL 3307 仍运行。HBuilderX 小程序工作区有此前用户改动，资源迁移不能重置或覆盖这些改动。
- 原数据库中曾有 OSS 和本地存储两类引用。后续按正在使用的数据库与源文件扫描结果继续核验。

## 本地化后的核验结果

- 联调库扫描 342 个字符或文本字段，共 22,391 个字段值。408 个完整 OSS URL 已转换，旧 OSS 域名和 70 个旧站 UEditor URL 均已从联调库移除。
- `public/upload/xcxdz099` 中有 1,175 个公开附件，包含全部非 PEM 交付文件。3 个支付 PEM 文件只位于 `private/certificates`。另有 346 个 UEditor 图片位于 `public/upload/ueditor`。
- 一个数据库头像路径未包含在附件清单，旧 OSS 对象返回 404。联调库和 `database.sql` 中均清空该失效头像，图片页面使用已有默认头像逻辑。
- `cmf_option.storage` 仅保留 Local，Oss 插件状态和 hook 已停用，插件配置已清空。新上传仍写入 `public/upload`。
- 本地数据库快照保存在 `B:\SoftWare\PHP\qsh-local\private\backups`，`database.sql` 原文件也在该目录单独备份。
