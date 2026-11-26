# EzChat 短链服务

用 PHP 8 实现、部署在 `ezchat.im` 的短链落地服务，复刻 `t.me` 的链接格式。

## 它解决什么

EzChat 服务端（`telegramserver/gramsrv`）用 IP 通讯、不解析域名，因此不支持
`t.me/xxx` 这类域名深链。本服务不查询后端，只把 HTTP 短链无状态地翻译成应用
协议 `srv://` 深链并唤起手机端；用户名、表情包、群组、联系人等内容的解析由 App
通过 IP 直连服务端完成。

## 支持的链接

| 链接格式 | 用途 | 对应服务端能力 |
|---|---|---|
| `/username`、`/username/123` | 打开用户/频道/消息 | `contacts.resolveUsername` |
| `/addstickers/NAME` | 添加表情包 | `messages.getStickerSet` |
| `/addemoji/NAME` | 添加 Emoji 包 | `messages.getStickerSet` |
| `/joinchat/HASH`、`/+HASH` | 加入群组 | `messages.importChatInvite` |
| `/contact/TOKEN` | 添加联系人 | `contacts.importContacts` |
| `/msg`、`/share?url=&text=` | 分享文本/链接 | 纯客户端 |
| `/c/ID/MSG`、`/m/SLUG` | 打开频道消息/对话 | `channels.getMessages` |
| `/addtheme/SLUG`、`/bg/COLOR` | 主题/壁纸 | `account.getWallPaper` |
| `/addlist/SLUG`、`/folder/SLUG` | 文件夹 | chatlists |
| `/search?q=`、`/scanqr`、`/call/SLUG` | 搜索/扫码/通话 | 客户端/服务端 |
| `/confirmphone?phone=&hash=` | 手机号验证 | `auth` |
| `/login/CODE` | 扫码登录 | `auth.exportLoginToken` |

未实现的能力（支付发票 `invoice`、Star 充值 `stars_topup`、TON 礼物 `nft`、
`stargift_*`、`boost`、Premium、Passport/KYC）统一返回 404，不做无效适配。

## 部署

1. 把 `public/` 作为 Web 根目录。
2. `src/Config.php` 里确认 `SITE_HOST`、`APP_SCHEME`（`srv`）、`DOWNLOAD_URL`。
3. Nginx 用 `nginx.conf.example`（改 PHP-FPM socket 版本），Apache 用 `public/.htaccess`。
4. 所有请求重写到 `index.php`。
5. 健康检查：`GET /health` 返回 `{"status":"ok","scheme":"srv"}`。

手机端必须在 `AndroidManifest.xml` 注册 `<data android:scheme="srv" />`，
否则落地页的 `srv://` 深链无法唤起 App。

## 本地验证

```bash
php -S 127.0.0.1:8080 -t public
curl 'http://127.0.0.1:8080/addstickers/CoolPack'
curl 'http://127.0.0.1:8080/joinchat/AbCdEf'
curl 'http://127.0.0.1:8080/health'
```
