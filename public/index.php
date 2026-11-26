<?php
declare(strict_types=1);

/**
 * EzChat 短链服务入口。
 *
 * 复刻 t.me 的链接格式（ezchat.im/xxx），落地页把 HTTP 链接转换成
 * 应用协议 srv:// 深链并唤起手机端。服务端用 IP 通讯、不支持域名解析，
 * 因此本服务不查询后端数据库，只做 path -> scheme 的无状态转换；
 * 用户名、表情包、群组等内容的解析全部交给 App 通过 IP 直连服务端完成。
 *
 * 部署：把整个 public 目录作为 Web 根目录，所有请求重写到 index.php。
 */

require __DIR__ . '/../src/Config.php';
require __DIR__ . '/../src/Router.php';

use EzChat\Links\Config;
use EzChat\Links\Router;
use EzChat\Links\Router as LinkRouter;

/** HTML 转义，杜绝把 URL 参数直接写进页面造成 XSS。 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---- 计算当前 path / query ----
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?: '/';
$query = [];
$rawQuery = parse_url($uri, PHP_URL_QUERY) ?: '';
parse_str($rawQuery, $query);

// 静态探测与健康检查。
if ($path === '/health') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'ok', 'scheme' => Config::APP_SCHEME], JSON_UNESCAPED_UNICODE);
    exit;
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$router = new Router();
$result = $router->resolve($path, $query);

http_response_code($result['kind'] === LinkRouter::KIND_NOT_FOUND ? 404 : 200);

$brand = h(Config::BRAND);
$title = h($result['title']);
$detail = h($result['detail']);
$schemeUrl = h($result['scheme_url']);
$schemeUrlJson = json_encode($result['scheme_url'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$downloadUrl = Config::DOWNLOAD_URL;
?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<title><?= $title ?> · <?= $brand ?></title>
<style>
  :root { color-scheme: light; --ink:#18181b; --muted:#71717a; --line:#e4e4e7; --brand:#18181b; }
  * { box-sizing: border-box; }
  html,body { margin:0; height:100%; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
    background:#fafafa; color:var(--ink);
    display:flex; align-items:center; justify-content:center;
    padding:24px; -webkit-font-smoothing:antialiased;
  }
  .card {
    width:100%; max-width:420px; background:#fff;
    border:1px solid var(--line); border-radius:18px;
    padding:36px 28px 28px; text-align:center;
  }
  .logo {
    width:72px; height:72px; margin:0 auto 20px;
    border-radius:20px; background:var(--brand); color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-size:30px; font-weight:600; letter-spacing:-1px;
  }
  h1 { font-size:20px; margin:0 0 8px; font-weight:600; }
  p  { font-size:14px; color:var(--muted); margin:0 0 26px; line-height:1.6; }
  .btn {
    display:block; width:100%; padding:14px 18px; border:0; border-radius:12px;
    background:var(--brand); color:#fff; font-size:15px; font-weight:500;
    text-decoration:none; cursor:pointer;
  }
  .hint { font-size:12px; color:var(--muted); margin-top:16px; line-height:1.6; }
  .err .logo { background:#f4f4f5; color:#a1a1aa; }
  code { font-size:12px; background:#f4f4f5; padding:2px 6px; border-radius:5px; word-break:break-all; }
</style>
</head>
<body>
<main class="card<?= $result['kind'] === LinkRouter::KIND_NOT_FOUND ? ' err' : '' ?>">
  <div class="logo">Ez</div>
  <h1><?= $title ?></h1>
  <p><?= $detail ?></p>

<?php if ($result['kind'] === LinkRouter::KIND_APP): ?>
  <a class="btn" id="open" href="<?= $schemeUrl ?>">在 <?= $brand ?> 中打开</a>
  <p class="hint">若未自动打开，请点击上方按钮。</p>
<?php if ($downloadUrl !== ''): ?>
  <p class="hint">还没有 <?= $brand ?>？<a href="<?= h($downloadUrl) ?>">下载安装</a></p>
<?php endif; ?>
<script>
(function () {
  var url = <?= $schemeUrlJson ?>;
  var started = Date.now();
  // 立即尝试唤起；部分浏览器要求用户手势，按钮作为兜底。
  window.location.href = url;
  // 页面仍可见说明唤起失败，给出提示（不隐藏按钮，方便手动重试）。
  setTimeout(function () {
    if (document.visibilityState === 'visible' && Date.now() - started > 1200) {
      var hint = document.querySelector('.hint');
      if (hint) hint.textContent = '未能自动打开，请点击上方按钮，或先安装 <?= $brand ?>。';
    }
  }, 1500);
})();
</script>
<?php elseif ($result['kind'] === LinkRouter::KIND_NOT_FOUND): ?>
  <p class="hint">链接无效或已过期。原始路径：<code><?= h($path) ?></code></p>
<?php endif; ?>
</main>
</body>
</html>
