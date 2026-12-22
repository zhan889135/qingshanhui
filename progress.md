# 附件本地化进度

- 厂家目录中的 1,175 个非 PEM 附件已复制到 `xcxdz099/public/upload/xcxdz099`，3 个 PEM 已放入 Web 根目录外的 `xcxdz099/private/certificates`。源目录保持不变，文件数、字节数及 15 个 SHA-256 抽样校验通过。
- 数据库文章内容还引用了交付目录外的 346 个 UEditor 图片。旧站点地址均可访问，已下载到 `public/upload/ueditor`，共 165,363,957 字节，346 个文件全部通过 HTTP 200 验证。
- 联调数据库的 408 个 OSS URL 已改为相对附件 key，70 个旧站 UEditor URL 已改为本地 key。另清空了本地联调库中一个已返回 404 的旧头像引用。当前数据库扫描未发现 OSS host 或旧 UEditor host。
- 存储选项已切为 Local 并删除 OSS 驱动配置，Oss 插件及 hook 已停用，插件配置已清空。`database.sql` 已同步更新，并在私有备份目录保留原始 SQL 和本地数据库快照。
- 图片、UEditor 图片、视频 Range、上传返回及私有证书不可经 HTTP 访问均已验证。HBuilderX 内置编译器的 mp-weixin 生产构建通过，构建产物写入私有临时目录。
- 仍需在正式服务器部署时将 3 个私有证书安全复制到 `private/certificates`，并将附件目录配置为持久化存储。
