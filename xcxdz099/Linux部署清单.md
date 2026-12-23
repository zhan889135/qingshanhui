# 青山荟 Linux 部署清单

本文按 Ubuntu 24.04 LTS、PHP 8.3-FPM、MySQL 8.0、Nginx 部署。域名暂用 `api.example.com` 作占位，拿到正式域名后整体替换。小程序后台使用同一域名下的 `/qingshanhui/` 路径，后续项目可以使用 `/另一个项目/`，共用 Nginx 和一张覆盖该域名的 HTTPS 证书。

## 1. 服务器和目录

建议至少 2 核、4 GB 内存、40 GB 系统盘，附件较多时另配数据盘。安全组开放 SSH、HTTP 80 和 HTTPS 443。MySQL 3306 只允许本机或内网访问，不向公网开放。

服务器目录按下面规划，项目代码按版本发布，附件、证书和 `.env` 独立保存。

```text
/home/
├── nginx/
│   ├── conf/sites-available/              # 各域名的通用 Nginx server 配置
│   ├── conf/locations/                    # 各小程序的路径代理片段
│   ├── php-fpm/pool.d/                    # 各小程序独立的 PHP-FPM pool
│   ├── certs/                             # 域名证书和私钥
│   ├── run/                               # PHP-FPM socket 和 pid
│   └── log/                               # Nginx、PHP-FPM 日志
└── qingshanhui/
    ├── incoming/                          # 待部署压缩包和数据库文件
    ├── backups/                           # 数据库备份，仅管理员可读
    ├── releases/20261222-01/              # 每次发布的代码目录
    ├── current -> releases/20261222-01    # 当前版本软链接
    └── shared/
        ├── .env                           # 生产环境配置
        ├── upload/qingshanhui/
        │   ├── default/                    # ThinkCMF 默认应用上传文件
        │   ├── qr_code/                    # 订单核销二维码
        │   ├── ueditor/                    # 富文本编辑器图片
        │   ├── wx_qrcode/                  # 微信小程序码
        │   └── xcxdz099/
        │       ├── admin/                  # 厂家交付的后台附件
        │       ├── default/                # 厂家交付的默认端附件
        │       └── wxapp/                  # 厂家交付的小程序端附件
        ├── private/certificates/           # 微信支付 PEM，不通过 HTTP 提供
        ├── runtime/                        # ThinkCMF 运行缓存
        └── tmp/                            # PHP 上传临时文件
```

数据库里的附件 key 保留项目名，例如 `qingshanhui/xcxdz099/admin/...jpg`。Linux 磁盘位置对应 `/home/qingshanhui/shared/upload/qingshanhui/xcxdz099/admin/...jpg`。上传接口返回的预览 URL 使用 `/qingshanhui/upload/qingshanhui/...`，Local 存储直接生成的附件 URL 使用 `/upload/qingshanhui/...`。Nginx 配置同时接收这两种项目隔离路径，并指向同一附件目录。

## 2. 安装 Linux 组件

以下以 Ubuntu 24.04 为例。MySQL 已经由独立数据库服务器提供时，去掉 `mysql-server`，并在 `.env` 里填数据库内网地址。

```bash
sudo apt update
sudo apt install -y nginx mysql-server \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-curl php8.3-gd \
  php8.3-mbstring php8.3-xml php8.3-zip php8.3-bcmath \
  php8.3-intl php8.3-opcache unzip rsync certbot

sudo systemctl enable --now nginx mysql php8.3-fpm
php8.3 -v
php8.3 -m
```

本项目 `composer.json` 要求 PHP 8.0 或以上，包含 PDO MySQL、cURL、OpenSSL、JSON、SimpleXML、libxml 和 sodium 等依赖。`php8.3-xml` 提供 XML/SimpleXML，Ubuntu PHP 通用包提供 OpenSSL、JSON 和 sodium。装完要运行 `php8.3 -m` 核对模块。

## 3. 创建目录和数据库

```bash
sudo install -d -o root -g root -m 0755 /home/nginx/conf/sites-available
sudo install -d -o root -g root -m 0755 /home/nginx/conf/locations
sudo install -d -o root -g root -m 0755 /home/nginx/php-fpm/pool.d
sudo install -d -o root -g root -m 0755 /home/nginx/run /home/nginx/log /home/nginx/certs

sudo install -d -o deploy -g deploy -m 0750 /home/qingshanhui/incoming
sudo install -d -o deploy -g deploy -m 0700 /home/qingshanhui/backups
sudo install -d -o deploy -g deploy -m 0750 \
  /home/qingshanhui/incoming/upload \
  /home/qingshanhui/incoming/private/certificates
sudo install -d -o root -g www-data -m 0750 /home/qingshanhui/releases
sudo install -d -o www-data -g www-data -m 0750 \
  /home/qingshanhui/shared/upload \
  /home/qingshanhui/shared/runtime \
  /home/qingshanhui/shared/tmp
sudo install -d -o root -g www-data -m 0750 /home/qingshanhui/shared/private/certificates
```

`database.sql` 自带数据库名 `xcxdz099_zhenwen` 和建库语句，服务器数据库名先保持一致。

```sql
CREATE DATABASE IF NOT EXISTS `xcxdz099_zhenwen`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'qsh_app'@'127.0.0.1' IDENTIFIED BY '请生成一条新的强密码';
GRANT ALL PRIVILEGES ON `xcxdz099_zhenwen`.* TO 'qsh_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

在服务器上导入 SQL。该 SQL 文件含支付等敏感配置，只通过 SSH/SFTP 传输，导入后从 `incoming` 移走并设置仅管理员可读。

```bash
sudo mysql < /home/qingshanhui/incoming/database.sql
```

确认导入成功后，把含支付配置的 SQL 放入受限备份目录。

```bash
mv /home/qingshanhui/incoming/database.sql \
  /home/qingshanhui/backups/database-initial.sql
chmod 0600 /home/qingshanhui/backups/database-initial.sql
```

## 4. Windows 打包和上传

PHP 后台不是单个 JAR。部署文件是 PHP 源码目录，包含 `vendor` 依赖、配置模板、入口文件和业务代码。下面压缩包不带本机 `.env`、数据库快照、附件和私钥，避免把本地凭证或运行数据混进代码发布包。

在 Windows PowerShell 执行，替换服务器用户和公网 IP。

```powershell
$backend = 'B:\workDocument\个人\栾文智\青山荟小程序\xcxdz099'
$release = 'qingshanhui-20261222-01'
$archive = Join-Path $env:TEMP ($release + '.tar.gz')

tar.exe -czf $archive -C $backend `
  --exclude=.env `
  --exclude=database.sql `
  --exclude=.idea `
  --exclude=public/upload `
  --exclude=private `
  --exclude=public/plugins/oss `
  --exclude=data/runtime `
  --exclude=data/runtime_cli `
  .

scp $archive deploy@服务器公网IP:/home/qingshanhui/incoming/
scp "$backend\database.sql" deploy@服务器公网IP:/home/qingshanhui/incoming/
scp -r "$backend\public\upload\qingshanhui" deploy@服务器公网IP:/home/qingshanhui/incoming/upload/
scp -r "$backend\private\certificates" deploy@服务器公网IP:/home/qingshanhui/incoming/private/
```

如果用 WinSCP，上传相同的四项到对应 `incoming` 目录即可。当前附件复制目标是整个 `public/upload/qingshanhui`，它已包含 `xcxdz099`、`ueditor` 和 `qr_code` 子目录。三个支付 PEM 单独上传到 `incoming/private/certificates`，不能放在 `public/upload`。

## 5. 解包、持久目录和权限

在 Linux 上使用本次发布号解压。下面路径和发布号要与 Windows 打包命令保持一致。

```bash
release=/home/qingshanhui/releases/20261222-01
sudo install -d -o root -g www-data -m 0750 "$release"
sudo tar -xzf /home/qingshanhui/incoming/qingshanhui-20261222-01.tar.gz -C "$release"

sudo rsync -a /home/qingshanhui/incoming/upload/qingshanhui/ \
  /home/qingshanhui/shared/upload/qingshanhui/
sudo rsync -a /home/qingshanhui/incoming/private/certificates/ \
  /home/qingshanhui/shared/private/certificates/

sudo chown -R root:www-data "$release"
sudo find "$release" -type d -exec chmod 0750 {} \;
sudo find "$release" -type f -exec chmod 0640 {} \;
sudo chown -R www-data:www-data /home/qingshanhui/shared/upload
sudo chown -R root:www-data /home/qingshanhui/shared/private
sudo find /home/qingshanhui/shared/private -type d -exec chmod 0750 {} \;
sudo find /home/qingshanhui/shared/private -type f -exec chmod 0640 {} \;

sudo ln -sfn /home/qingshanhui/shared/.env "$release/.env"
sudo ln -sfn /home/qingshanhui/shared/upload "$release/public/upload"
sudo ln -sfn /home/qingshanhui/shared/private "$release/private"
sudo ln -sfn /home/qingshanhui/shared/runtime "$release/data/runtime"
sudo ln -sfn "$release" /home/qingshanhui/current.new
sudo mv -Tf /home/qingshanhui/current.new /home/qingshanhui/current
```

先用 `sudoedit /home/qingshanhui/shared/.env` 新建生产 `.env`，再启动应用。密码用新生产密码，不要复制本机 `.env`。

```ini
APP_DEBUG = false
APP_DEFAULT_TIMEZONE = Asia/Shanghai
APP_ROOT_PATH = /qingshanhui
UPLOAD_PATH_PREFIX = qingshanhui

DATABASE_DRIVER = mysql
DATABASE_TYPE = mysql
DATABASE_HOSTNAME = 127.0.0.1
DATABASE_DATABASE = xcxdz099_zhenwen
DATABASE_USERNAME = qsh_app
# DATABASE_PASSWORD 填 MySQL 账号实际密码，ThinkCMF 会原样交给 PDO。
DATABASE_PASSWORD = 请替换为生产数据库强密码
DATABASE_HOSTPORT = 3306
DATABASE_CHARSET = utf8mb4
DATABASE_PREFIX = cmf_
DATABASE_DEBUG = false
# DATABASE_AUTHCODE 是 ThinkCMF 自身的密码摘要与字符串加解密密钥，与 MySQL 登录密码无关。
DATABASE_AUTHCODE = 请设置独立随机字符串
LANG_DEFAULT_LANG = zh-cn
```

```bash
sudo chown root:www-data /home/qingshanhui/shared/.env
sudo chmod 0640 /home/qingshanhui/shared/.env
```

## 6. PHP-FPM 配置

PHP-FPM 主配置和项目 pool 都放在 `/home/nginx/php-fpm/`。先复制 Ubuntu 配置，再把 pid、日志和 pool include 改到 home 目录。系统服务仍由 apt 管理，`/etc` 中只保留指向 home 配置的软链接。

```bash
sudo cp -a /etc/php/8.3/fpm/php-fpm.conf /home/nginx/php-fpm/php-fpm.conf
sudoedit /home/nginx/php-fpm/php-fpm.conf
```

在 `/home/nginx/php-fpm/php-fpm.conf` 中设置以下三项，其它全局默认项保留。将原有指向 `/etc/php/8.3/fpm/pool.d/*.conf` 的 `include` 注释或删除，让它只读取 home 下的 pool。

```ini
pid = /home/nginx/run/php-fpm.pid
error_log = /home/nginx/log/php-fpm.log
include = /home/nginx/php-fpm/pool.d/*.conf
```

将下一段保存为 `/home/nginx/php-fpm/pool.d/qingshanhui.conf`。

```ini
[qingshanhui]
user = www-data
group = www-data
listen = /home/nginx/run/php-fpm-qingshanhui.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
request_terminate_timeout = 120s
catch_workers_output = yes

php_admin_value[date.timezone] = Asia/Shanghai
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 50M
php_admin_value[post_max_size] = 60M
php_admin_value[max_file_uploads] = 20
php_admin_value[max_execution_time] = 120
php_admin_value[max_input_time] = 120
php_admin_value[upload_tmp_dir] = /home/qingshanhui/shared/tmp
```

创建软链接并检查 pool。附件视频配置最大 30 MB，PHP 和 Nginx 上传上限留有余量。

```bash
sudo ln -sfn /home/nginx/php-fpm/php-fpm.conf /etc/php/8.3/fpm/php-fpm.conf
sudo php-fpm8.3 -t
sudo systemctl restart php8.3-fpm
sudo test -S /home/nginx/run/php-fpm-qingshanhui.sock
```

## 7. Nginx 域名和路径路由

证书必须先签发，再启用下面的 443 配置。已有购买的证书时，将完整证书链放到 `/home/nginx/certs/fullchain.pem`，将私钥放到 `/home/nginx/certs/privkey.pem`，并限制私钥只有 root 可读。

使用 Certbot 时，先创建验证目录和临时 HTTP 配置。域名 A 记录已指向服务器，且 80 端口已放行。

```bash
sudo install -d -o www-data -g www-data -m 0755 \
  /home/nginx/acme/.well-known/acme-challenge
sudoedit /home/nginx/conf/sites-available/api.example.com.conf
```

临时配置只放 80 端口的验证 location，先保存、启用并重载 Nginx。

```nginx
server {
    listen 80;
    server_name api.example.com;

    location ^~ /.well-known/acme-challenge/ {
        root /home/nginx/acme;
    }

    location / {
        return 200 "certificate validation is ready";
    }
}
```

```bash
sudo ln -sfn /home/nginx/conf/sites-available/api.example.com.conf \
  /etc/nginx/sites-enabled/api.example.com.conf
sudo nginx -t
sudo systemctl reload nginx
sudo certbot certonly --webroot -w /home/nginx/acme \
  -d api.example.com --email 你的运维邮箱 --agree-tos --no-eff-email
```

签发成功后，把临时 HTTP 配置替换为下面的最终配置。若使用 Certbot，证书行填写 `/etc/letsencrypt/live/api.example.com/fullchain.pem` 和 `/etc/letsencrypt/live/api.example.com/privkey.pem`。

`/home/nginx/conf/sites-available/api.example.com.conf`：

```nginx
server {
    listen 80;
    server_name api.example.com;

    location ^~ /.well-known/acme-challenge/ {
        root /home/nginx/acme;
    }

    location / {
        return 301 https://$host$request_uri;
    }
}

server {
    listen 443 ssl;
    server_name api.example.com;
    root /home/qingshanhui/current/public;

    ssl_certificate     /home/nginx/certs/fullchain.pem;
    ssl_certificate_key /home/nginx/certs/privkey.pem;

    client_max_body_size 60m;
    access_log /home/nginx/log/api_access.log;
    error_log  /home/nginx/log/api_error.log warn;

    include /home/nginx/conf/locations/qingshanhui.conf;
    # 后续第二个小程序使用独立的路径片段和 PHP-FPM pool。
    # include /home/nginx/conf/locations/other-miniapp.conf;
}
```

`/home/nginx/conf/locations/qingshanhui.conf`：

```nginx
location = /qingshanhui {
    return 301 /qingshanhui/;
}

# 附件 URL /qingshanhui/upload/qingshanhui/... 映射到共享附件目录。
location = /qingshanhui/upload/.htaccess {
    return 404;
}

location ^~ /qingshanhui/upload/ {
    alias /home/qingshanhui/shared/upload/;
    autoindex off;
    add_header X-Content-Type-Options nosniff always;
}

# Local 存储生成的根路径 URL /upload/qingshanhui/... 也映射到同一附件目录。
location ^~ /upload/qingshanhui/ {
    alias /home/qingshanhui/shared/upload/qingshanhui/;
    autoindex off;
    add_header X-Content-Type-Options nosniff always;
}

# 管理后台模板和静态资源走文件系统，不进入 PHP 路由。
location ^~ /qingshanhui/static/ {
    alias /home/qingshanhui/current/public/static/;
    autoindex off;
}

# 只开放后台模板引用的静态资源，不把模板 HTML 当静态文件暴露。
location ^~ /qingshanhui/themes/admin_fengiy/public/assets/ {
    alias /home/qingshanhui/current/public/themes/admin_fengiy/public/assets/;
    autoindex off;
}

# ThinkCMF 接收 s=/api/... 的 PATH_INFO 参数。
location ~ ^/qingshanhui/(.*)$ {
    rewrite ^/qingshanhui/(.*)$ /__qingshanhui_index.php?s=/$1&$args last;
}

# 只允许上面的内部 rewrite 调用入口文件。
location = /__qingshanhui_index.php {
    internal;
    include /etc/nginx/fastcgi_params;
    fastcgi_param SCRIPT_FILENAME /home/qingshanhui/current/public/index.php;
    fastcgi_param SCRIPT_NAME /index.php;
    fastcgi_read_timeout 120s;
    fastcgi_pass unix:/home/nginx/run/php-fpm-qingshanhui.sock;
}
```

购买的证书文件放在 home 目录时，设置以下权限。Certbot 证书保留在 `/etc/letsencrypt` 时不运行这两条命令。

```bash
sudo chown root:root /home/nginx/certs/privkey.pem
sudo chmod 0600 /home/nginx/certs/privkey.pem
sudo chmod 0644 /home/nginx/certs/fullchain.pem
```

测试语法并重载 Nginx。Certbot 自动续期后需要重载 Nginx 以加载新证书，可把下面的 deploy hook 存在 home 并链接到 Certbot 的 hook 目录。

```bash
sudo ln -sfn /home/nginx/conf/sites-available/api.example.com.conf \
  /etc/nginx/sites-enabled/api.example.com.conf
sudoedit /home/nginx/conf/locations/qingshanhui.conf
sudo nginx -t
sudo systemctl reload nginx
```

只在使用 Certbot 时配置自动续期后的 Nginx 重载。

```bash
sudo tee /home/nginx/certs/reload-nginx.sh >/dev/null <<'EOF'
#!/bin/sh
systemctl reload nginx
EOF
sudo chmod 0750 /home/nginx/certs/reload-nginx.sh
sudo install -d -o root -g root -m 0755 /etc/letsencrypt/renewal-hooks/deploy
sudo ln -sfn /home/nginx/certs/reload-nginx.sh \
  /etc/letsencrypt/renewal-hooks/deploy/qingshanhui-reload-nginx.sh
sudo certbot renew --dry-run
```

DNS 给 `api.example.com` 添加指向服务器公网 IP 的 A 记录。80/443 可达后再申请或安装证书。第二个小程序在同一个 HTTPS `server` 中 include 另一份 location 配置，使用 `/mall/` 等独立路径和单独的 FPM socket。域名证书按域名签发，一张证书可供这些路径共用。

## 8. 附件迁移、OSS 和支付回调

数据库附件字段保存相对 key，例如 `qingshanhui/xcxdz099/admin/...jpg`，不保存 OSS 域名。服务订单 `cmf_xc_service_order.image` 也按本地 key 读取。图片、视频、下载和预览的两种历史 URL 都由 Nginx 映射到服务器 `public/upload` 持久目录，key 始终带 `qingshanhui`。支付 PEM 在 `private/certificates`，应用代码只从该私有目录读取。

项目迁移脚本会扫描所有字符、文本和 JSON 字段，将 `oss.ausite.cn` URL、旧 UEditor URL 和未加前缀的附件 key 转成本地 key，确认文件存在后才写库，并把 `cmf_option.storage` 设为 Local、删除 Oss 插件和 hook 的数据库注册记录。Windows 打包命令也排除了 `public/plugins/oss` 目录，旧插件源码不会进入 Linux release。服务器运行时不保留或加载 OSS 驱动。新服务器配置好 `.env`、附件目录和证书后执行：

先执行只读检查，确认缺失附件为 0。

```bash
cd /home/qingshanhui/current
sudo -u www-data php8.3 dev/migrate-attachment-prefix.php
```

确认后、执行 `--apply` 前先备份数据库。备份文件包含支付等配置，权限保持为当前 SSH 用户私有，不要放进公开目录。

```bash
mysqldump --single-transaction -u qsh_app -p xcxdz099_zhenwen \
  > /home/qingshanhui/backups/xcxdz099_zhenwen-before-attachments.sql
chmod 0600 /home/qingshanhui/backups/xcxdz099_zhenwen-before-attachments.sql
```

再执行写入和复查。最后一遍要求待迁移字段为 0、缺失附件为 0。脚本只更新附件字段和存储设置，删除 Oss 插件及 hook 的注册行，不删除订单、图片或视频记录。遇到缺文件时先补传附件，再执行写入。

```bash
sudo -u www-data php8.3 dev/migrate-attachment-prefix.php --apply
sudo -u www-data php8.3 dev/migrate-attachment-prefix.php
```

迁移脚本删除 OSS 插件的 SQL 与初始化 SQL 一致。

```sql
DELETE FROM `cmf_hook_plugin` WHERE `plugin` = 'Oss';
DELETE FROM `cmf_plugin` WHERE `name` = 'Oss';
SELECT `option_value` FROM `cmf_option` WHERE `option_name` = 'storage';
SELECT COUNT(*) FROM `cmf_plugin` WHERE `name` = 'Oss';
SELECT COUNT(*) FROM `cmf_hook_plugin` WHERE `plugin` = 'Oss';
```

正式域名上线时，微信支付配置的 `wx_notify_url` 也要加应用路径，因为支付插件只把它与域名拼接，不会自动添加 `APP_ROOT_PATH`。MySQL 8 可执行：

```sql
UPDATE `cmf_option`
SET `option_value` = JSON_SET(
  `option_value`,
  '$.wx_notify_url',
  '/qingshanhui/api/wxapp/pay/wxPayNotify'
)
WHERE `option_name` = 'weipay';
```

修改后核对完整回调地址为 `https://api.example.com/qingshanhui/api/wxapp/pay/wxPayNotify`，并在微信支付商户平台配置可公网访问的 HTTPS 通知地址。不要把支付密钥或证书内容放进部署文档。

## 9. HBuilderX 生产请求地址

`shop/common/settings.js` 的本地开发地址继续用于本机联调。买好域名后把生产接口和上传接口改成下面形式，再用 HBuilderX 发行微信小程序。

```js
prodUrl: 'https://api.example.com/qingshanhui/api',
uploadUrl: 'https://api.example.com/qingshanhui/api/wxapp/public/upload_asset',
```

微信公众平台服务器域名白名单登记 `https://api.example.com`。路径前缀由小程序请求 URL 和 Nginx 分流配置负责。小程序请求、上传、下载和业务图片地址都要使用 HTTPS。微信支付回调也必须从公网访问。

## 10. 上线检查

```bash
sudo nginx -t
sudo php-fpm8.3 -t
sudo systemctl status nginx php8.3-fpm mysql --no-pager
sudo tail -n 100 /home/nginx/log/api_error.log
```

从服务器外部核对以下请求，附件路径换成一张实际存在的图片。

```bash
curl -I https://api.example.com/qingshanhui/admin/index/index.html
curl -I https://api.example.com/qingshanhui/upload/qingshanhui/xcxdz099/admin/实际图片文件名.jpg
curl -I https://api.example.com/upload/qingshanhui/xcxdz099/admin/实际图片文件名.jpg
curl -i https://api.example.com/qingshanhui/api/实际公开接口
```

管理页应返回 200，静态图片应返回 200 且 `Content-Type` 为图片类型，接口应返回项目 JSON。再从微信开发者工具检查登录、首页图片、上传、视频播放和支付回调。上线后观察 `/home/nginx/log/api_error.log` 与 PHP-FPM 日志，未确认日志正常前不要切换正式小程序请求地址。

## 当前核对结果和未实测项

- 本地数据库已运行迁移，两个待转换字段组均更新，缺失附件为 0；再次只读检查显示待转换字段为 0、缺失附件为 0。
- `database.sql` 中原有失效的 OSS 测试头像 URL 没有对应的图片文件，已把该测试头像置空。附件 key 已使用 `qingshanhui` 前缀，文件末尾已将 storage 设为 Local，并删除 Oss 插件与 hook 的数据库注册记录。
- 本地数据库全字段扫描未发现包含 `oss.` 的 URL；厂家附件和 UEditor 附件由本地目录提供。
- 本机 PHP 8.0.30 和 8.2.37 的后台首页均返回 HTTP 200，带 `qingshanhui` 前缀的本地图片 URL 返回 200。
- 尚未连接实际 Linux 服务器或正式域名。Ubuntu 上的 PHP 8.3-FPM、Nginx 站点配置和证书需要按本文部署后执行第 10 节验证。
