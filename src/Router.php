<?php
declare(strict_types=1);

namespace EzChat\Links;

/**
 * 把 t.me 风格的短链 path 解析成结构化的深链意图。
 *
 * 兼容范围严格对齐手机端 LaunchActivity.handleIntent() 的 HTTP 分支：
 * 只保留服务端 telegramserver/gramsrv 真正实现了对应 RPC 的类型。
 */
final class Router
{
    /** 解析结果：一个深链意图。 */
    public const KIND_APP = 'app';       // 生成 srv:// 深链，落地页负责唤起 App
    public const KIND_TEXT = 'text';     // 纯文本分享（msg/share），内容在 query 里
    public const KIND_NOT_FOUND = 'not_found';

    /**
     * @return array{
     *   kind: string,
     *   type: string,
     *   scheme_url: string,
     *   title: string,
     *   detail: string
     * }
     */
    public function resolve(string $path, array $query): array
    {
        // 归一化：去前导斜杠、解码、去尾部斜杠。
        $path = rawurldecode(ltrim($path, '/'));
        $path = rtrim($path, '/');
        $segments = $path === '' ? [] : explode('/', $path);
        $head = $segments[0] ?? '';

        if ($head === '') {
            return $this->notFound('空链接');
        }

        // 服务端不支持的类型：直接 404，不生成落地页。
        foreach (Config::UNSUPPORTED_PREFIXES as $prefix) {
            if ($head === $prefix || str_starts_with($head, $prefix . '/')) {
                return $this->notFound("此链接类型（{$head}）当前服务端尚未支持");
            }
        }

        // s 前缀是 t.me 的转发伪装段，手机端会先移除。
        if ($head === 's' && count($segments) > 1) {
            array_shift($segments);
            $head = $segments[0];
        }

        // ---- 加联系人：/contact/TOKEN ----
        if ($head === 'contact' && isset($segments[1])) {
            $token = $segments[1];
            return $this->app('contact', ['token' => $token], '添加联系人', '通过链接添加联系人');
        }

        // ---- 表情包：/addstickers/NAME ----
        if ($head === 'addstickers' && isset($segments[1])) {
            $set = $segments[1];
            return $this->app('addstickers', ['set' => $set], '添加表情包', "添加表情包 {$set}");
        }

        // ---- Emoji 包：/addemoji/NAME ----
        if ($head === 'addemoji' && isset($segments[1])) {
            $set = $segments[1];
            return $this->app('addemoji', ['set' => $set], '添加 Emoji', "添加 Emoji 包 {$set}");
        }

        // ---- 群组邀请：/joinchat/HASH ----
        if ($head === 'joinchat' && isset($segments[1])) {
            $invite = $segments[1];
            return $this->app('join', ['invite' => $invite], '加入群组', '通过邀请链接加入群组');
        }

        // ---- 群组邀请：/+HASH（纯数字时按用户名处理）----
        if (str_starts_with($head, '+')) {
            $invite = substr($head, 1);
            if ($invite === '') {
                return $this->notFound('邀请码为空');
            }
            if (ctype_digit($invite)) {
                return $this->app('resolve', ['domain' => $invite], '打开用户或频道', "打开 @{$invite}");
            }
            return $this->app('join', ['invite' => $invite], '加入群组', '通过邀请链接加入群组');
        }

        // ---- 分享文本 / 链接：/msg 或 /share ----
        if ($head === 'msg' || $head === 'share') {
            $params = [];
            $url = $query['url'] ?? '';
            $text = $query['text'] ?? '';
            if ($url !== '') {
                $params['url'] = $url;
            }
            if ($text !== '') {
                $params['text'] = $text;
            }
            if ($params === []) {
                return $this->notFound('分享内容为空');
            }
            $kind = ($url !== '' && $text !== '') ? 'both' : ($url !== '' ? 'url' : 'text');
            $detail = $kind === 'both' ? '分享链接与文字' : ($kind === 'url' ? '分享链接' : '分享文字');
            return $this->app('msg', $params, '分享内容', $detail);
        }

        // ---- 聊天主题：/addtheme/SLUG ----
        if ($head === 'addtheme' && isset($segments[1])) {
            return $this->app('addtheme', ['slug' => $segments[1]], '添加主题', '添加聊天主题');
        }

        // ---- 壁纸：/bg/SLUG 或 /bg/COLOR ----
        if ($head === 'bg' && isset($segments[1])) {
            return $this->app('bg', ['slug' => $segments[1]], '设置壁纸', '设置聊天壁纸');
        }

        // ---- 文件夹 / 列表：/addlist/SLUG 或 /folder/SLUG ----
        if (($head === 'addlist' || $head === 'folder') && isset($segments[1])) {
            return $this->app('addlist', ['slug' => $segments[1]], '添加文件夹', '添加聊天文件夹');
        }

        // ---- 对话链接：/m/SLUG ----
        if ($head === 'm' && isset($segments[1])) {
            return $this->app('message', ['slug' => $segments[1]], '打开对话', '通过链接打开对话');
        }

        // ---- 手机号验证：/confirmphone?phone=&hash= ----
        if ($head === 'confirmphone') {
            $params = [];
            if (!empty($query['phone'])) {
                $params['phone'] = $query['phone'];
            }
            if (!empty($query['hash'])) {
                $params['hash'] = $query['hash'];
            }
            if (count($params) < 2) {
                return $this->notFound('验证链接参数不完整');
            }
            return $this->app('confirmphone', $params, '确认手机号', '继续手机号验证');
        }

        // ---- 登录二维码：/login/CODE（备用，服务端支持 exportLoginToken）----
        if ($head === 'login' && isset($segments[1]) && ctype_digit($segments[1])) {
            return $this->app('login', ['code' => $segments[1]], '扫码登录', '在 EzChat 中完成登录');
        }

        // ---- 搜索：/search?q= ----
        if ($head === 'search') {
            $q = $query['q'] ?? $query['query'] ?? '';
            if ($q === '') {
                return $this->notFound('搜索内容为空');
            }
            return $this->app('search', ['query' => $q], '搜索', "搜索：{$q}");
        }

        // ---- 扫码：/scanqr ----
        if ($head === 'scanqr') {
            return $this->app('scanqr', [], '扫一扫', '打开 EzChat 扫一扫');
        }

        // ---- 语音/视频通话：/call/SLUG ----
        if ($head === 'call' && isset($segments[1])) {
            return $this->app('call', ['slug' => $segments[1]], '加入通话', '通过链接加入语音通话');
        }

        // ---- 私信深链：/c/CHANNELID/MSGID ----
        if ($head === 'c' && isset($segments[1])) {
            $params = [];
            if (ctype_digit($segments[1])) {
                $params['channel'] = $segments[1];
            }
            if (isset($segments[2]) && ctype_digit($segments[2])) {
                $params['post'] = $segments[2];
            }
            if ($params === []) {
                return $this->notFound('消息链接无效');
            }
            $this->copyQuery($query, $params, ['thread', 'topic', 'comment', 'text']);
            return $this->app('privatepost', $params, '打开消息', '查看频道消息');
        }

        // ---- 用户 / 频道 / 消息：/username 或 /username/123 ----
        // 放在所有保留关键字之后，避免 addstickers/joinchat 等被当成用户名。
        if ($this->isUsername($head)) {
            $params = ['domain' => $head];
            $detail = "打开 @{$head}";

            if (isset($segments[1]) && $segments[1] !== '') {
                $second = $segments[1];
                if (ctype_digit($second) && (int)$second > 0) {
                    $params['post'] = (string)(int)$second;
                    $detail = "打开 @{$head} 的第 {$second} 条消息";
                } elseif (!empty($second)) {
                    $params['start'] = ltrim($second, '+');
                    $detail = "通过 @{$head} 打开 Bot";
                }
            }

            $this->copyQuery($query, $params, [
                'start', 'startgroup', 'startchannel', 'post', 'story', 'thread',
                'topic', 'text', 'comment', 'game', 'voicechat', 'videochat',
                'direct', 'profile', 'startapp', 'startattach', 'ref', 'admin',
            ]);

            return $this->app('resolve', $params, '打开用户或频道', $detail);
        }

        return $this->notFound("未知的链接类型（{$head}）");
    }

    /** 用户名规则：字母开头，5–32 位字母数字下划线。 */
    private function isUsername(string $value): bool
    {
        return (bool)preg_match('/^[A-Za-z][A-Za-z0-9_]{4,31}$/D', $value);
    }

    /** 把白名单内的 query 参数复制到深链参数中。 */
    private function copyQuery(array $query, array &$params, array $keys): void
    {
        foreach ($keys as $key) {
            if (isset($query[$key]) && $query[$key] !== '') {
                $params[$key] = $query[$key];
            }
        }
    }

    private function app(string $type, array $params, string $title, string $detail): array
    {
        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = rawurlencode($key) . '=' . rawurlencode((string)$value);
        }
        $url = Config::APP_SCHEME . '://' . $type;
        if ($parts !== []) {
            $url .= '?' . implode('&', $parts);
        }
        return [
            'kind' => self::KIND_APP,
            'type' => $type,
            'scheme_url' => $url,
            'title' => $title,
            'detail' => $detail,
        ];
    }

    private function notFound(string $detail): array
    {
        return [
            'kind' => self::KIND_NOT_FOUND,
            'type' => self::KIND_NOT_FOUND,
            'scheme_url' => '',
            'title' => '链接不可用',
            'detail' => $detail,
        ];
    }
}
