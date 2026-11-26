<?php
declare(strict_types=1);

require __DIR__ . '/../src/Config.php';
require __DIR__ . '/../src/Router.php';

use EzChat\Links\Router;

$router = new Router();
$fail = 0;

/** @return array{path:string, query:array, expect_type:string, expect_url:string} */
$cases = [
    ['/CoolUser', [], 'resolve', 'srv://resolve?domain=CoolUser'],
    ['/CoolUser/123', [], 'resolve', 'srv://resolve?domain=CoolUser&post=123'],
    ['/CoolUser', ['start' => 'abc'], 'resolve', 'srv://resolve?domain=CoolUser&start=abc'],
    ['/addstickers/CoolPack', [], 'addstickers', 'srv://addstickers?set=CoolPack'],
    ['/addemoji/SmilePack', [], 'addemoji', 'srv://addemoji?set=SmilePack'],
    ['/joinchat/AbCdEf123', [], 'join', 'srv://join?invite=AbCdEf123'],
    ['/+AbCdEf123', [], 'join', 'srv://join?invite=AbCdEf123'],
    ['/+123456789', [], 'resolve', 'srv://resolve?domain=123456789'],
    ['/contact/tok_en-1', [], 'contact', 'srv://contact?token=tok_en-1'],
    ['/share', ['text' => 'hello world'], 'msg', 'srv://msg?text=hello%20world'],
    ['/msg', ['url' => 'https://example.com'], 'msg', 'srv://msg?url=https%3A%2F%2Fexample.com'],
    ['/addtheme/MyTheme', [], 'addtheme', 'srv://addtheme?slug=MyTheme'],
    ['/bg/3f3f46', [], 'bg', 'srv://bg?slug=3f3f46'],
    ['/addlist/MyFolder', [], 'addlist', 'srv://addlist?slug=MyFolder'],
    ['/m/chatslug', [], 'message', 'srv://message?slug=chatslug'],
    ['/c/123456789/42', [], 'privatepost', 'srv://privatepost?channel=123456789&post=42'],
    ['/confirmphone', ['phone' => '+8613800000000', 'hash' => 'abc'], 'confirmphone', 'srv://confirmphone?phone=%2B8613800000000&hash=abc'],
    ['/login/12345', [], 'login', 'srv://login?code=12345'],
    ['/search', ['q' => 'ezchat'], 'search', 'srv://search?query=ezchat'],
    ['/scanqr', [], 'scanqr', 'srv://scanqr'],
    ['/call/room1', [], 'call', 'srv://call?slug=room1'],
    // 服务端不支持的类型应 404
    ['/invoice/xyz', [], 'not_found', ''],
    ['/nft/xyz', [], 'not_found', ''],
    ['/stars_topup', [], 'not_found', ''],
    ['/boost/channel', [], 'not_found', ''],
    ['/premium_offer', [], 'not_found', ''],
];

foreach ($cases as $case) {
    [$path, $query, $expectType, $expectUrl] = $case;
    $r = $router->resolve($path, $query);
    $ok = ($r['type'] === $expectType) && ($r['scheme_url'] === $expectUrl);
    printf("%s %-46s type=%-12s url=%s\n", $ok ? 'PASS' : 'FAIL', $path, $r['type'], $r['scheme_url']);
    if (!$ok) {
        $fail++;
        echo "     期望: type={$expectType} url={$expectUrl}\n";
    }
}

echo "\n合计 " . count($cases) . " 例，失败 {$fail}\n";
exit($fail === 0 ? 0 : 1);
