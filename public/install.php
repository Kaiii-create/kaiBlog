<?php
// KaiBlog web installer. No framework bootstrap is required.
declare(strict_types=1);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;
session_name('kaiblog_install');
session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$root = dirname(__DIR__);
$lockFile = $root . '/runtime/install.lock';
$envFile = $root . '/.env';
$installed = is_file($lockFile) || is_file($envFile);
$errors = [];
$success = $installed && !empty($_SESSION['install_summary']);
$review = false;

if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(32));
}

function inputValue(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_scalar($value) ? trim((string)$value) : $default;
}

function iniValue(string $value): string
{
    return '"' . addcslashes($value, "\\\"\r\n") . '"';
}

function htmlValue(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$defaultSiteUrl = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1');
$requirements = [
    'PHP 8.0 或更高版本' => PHP_VERSION_ID >= 80000,
    'PDO MySQL 扩展' => extension_loaded('pdo_mysql'),
    'Mbstring 扩展' => extension_loaded('mbstring'),
    'OpenSSL 扩展' => extension_loaded('openssl'),
    'cURL 扩展' => extension_loaded('curl'),
    'Fileinfo 扩展' => extension_loaded('fileinfo'),
    'SimpleXML 扩展' => extension_loaded('simplexml'),
    '项目根目录可写' => is_writable($root),
    'runtime 目录可写' => is_dir($root . '/runtime') && is_writable($root . '/runtime'),
    'uploads 目录可写' => is_dir($root . '/public/uploads') && is_writable($root . '/public/uploads'),
    '安装 SQL 文件存在' => is_file($root . '/database/install.sql'),
];

$step = $installed ? 4 : (!empty($_SESSION['install_environment']) ? 3 : (!empty($_SESSION['install_accepted']) ? 2 : 1));
if (isset($_GET['step'])) {
    $requestedStep = (int)$_GET['step'];
    if ($installed && in_array($requestedStep, [1, 2, 3], true) && !empty($_SESSION['install_summary'])) {
        $review = true;
        $step = $requestedStep;
    } elseif (!$installed && $requestedStep === 1) {
        unset($_SESSION['install_accepted'], $_SESSION['install_environment']);
        $step = 1;
    } elseif (!$installed && $requestedStep === 2 && !empty($_SESSION['install_accepted'])) {
        unset($_SESSION['install_environment']);
        $step = 2;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$installed) {
    $action = inputValue('action');
    if (!hash_equals($_SESSION['install_token'], inputValue('token'))) {
        $errors[] = '页面已过期，请刷新后重试。';
    } elseif ($action === 'accept') {
        $step = 1;
        if (inputValue('agree') !== '1') {
            $errors[] = '请先阅读并同意开源协议。';
        } else {
            $_SESSION['install_accepted'] = true;
            unset($_SESSION['install_environment']);
            $step = 2;
        }
    } elseif ($action === 'environment') {
        $step = 2;
        if (empty($_SESSION['install_accepted'])) {
            $errors[] = '请先确认开源协议。';
            $step = 1;
        } elseif (in_array(false, $requirements, true)) {
            $errors[] = '仍有环境检查未通过，请修复后继续。';
        } else {
            $_SESSION['install_environment'] = true;
            $step = 3;
        }
    } elseif ($action === 'install') {
        $step = 3;
        if (empty($_SESSION['install_accepted']) || empty($_SESSION['install_environment'])) {
            $errors[] = '请按步骤完成协议确认和环境检测。';
            $step = empty($_SESSION['install_accepted']) ? 1 : 2;
        }
        foreach ($requirements as $label => $passed) {
            if (!$passed) {
                $errors[] = '环境检查未通过：' . $label;
            }
        }

        $host = inputValue('db_host', '127.0.0.1');
        $port = inputValue('db_port', '3306');
        $database = inputValue('db_name', 'kaiblog');
        $username = inputValue('db_user', 'root');
        $password = inputValue('db_password');
        $siteName = inputValue('site_name', 'KaiBlog');
        $siteUrl = rtrim($defaultSiteUrl, '/');
        $adminName = inputValue('admin_name', 'admin');
        $adminPassword = inputValue('admin_password');
        $adminPasswordConfirm = inputValue('admin_password_confirm');

        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            $errors[] = '数据库名只能包含字母、数字和下划线。';
        }
        if (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
            $errors[] = '数据库端口不正确。';
        }
        if ($siteName === '' || mb_strlen($siteName) > 100) {
            $errors[] = '站点名称不能为空，且不能超过 100 个字符。';
        }
        if (!filter_var($siteUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $siteUrl)) {
            $errors[] = '站点地址必须是有效的 HTTP 或 HTTPS 地址。';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $adminName)) {
            $errors[] = '管理员账号需为 3-32 位字母、数字或下划线。';
        }
        if (strlen($adminPassword) < 10 || strlen($adminPassword) > 72) {
            $errors[] = '管理员密码长度需为 10-72 个字符。';
        }
        if ($adminPassword !== $adminPasswordConfirm) {
            $errors[] = '两次输入的管理员密码不一致。';
        }

        if (!$errors) {
            try {
                $pdo = new PDO(
                    "mysql:host={$host};port={$port};charset=utf8mb4",
                    $username,
                    $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]
                );
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$database}`");
                $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
                $statement->execute([$database]);
                if ((int)$statement->fetchColumn() > 0) {
                    throw new RuntimeException('目标数据库不为空。为避免覆盖数据，请使用一个全新的空数据库。');
                }
                $sql = file_get_contents($root . '/database/install.sql');
                if ($sql === false) {
                    throw new RuntimeException('无法读取 database/install.sql。');
                }
                $sql = preg_replace('/^--.*(?:\r?\n|$)/m', '', $sql) ?? $sql;
                foreach (preg_split('/;[ \t]*(?:\r?\n|$)/', $sql) ?: [] as $sqlStatement) {
                    if (trim($sqlStatement) !== '') {
                        $pdo->exec($sqlStatement);
                    }
                }
                $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
                $statement->execute([$database]);
                if ((int)$statement->fetchColumn() !== 43) {
                    throw new RuntimeException('数据表数量校验失败，请删除本次新建的空库后重试。');
                }

                $statement = $pdo->prepare('INSERT INTO admins (username, nickname, password, role, status, created_at, updated_at) VALUES (?, ?, ?, ?, 1, NOW(), NOW())');
                $statement->execute([$adminName, $adminName, password_hash($adminPassword, PASSWORD_DEFAULT), 'admin']);
                $adminId = (int)$pdo->lastInsertId();
                $statement = $pdo->prepare('INSERT INTO admin_roles (admin_id, role_id, created_at) VALUES (?, 1, NOW())');
                $statement->execute([$adminId]);

                $statement = $pdo->prepare('UPDATE system_configs SET config_value = ? WHERE config_key = ?');
                $statement->execute([$siteName, 'site_name']);
                $statement->execute([$siteUrl, 'seo_site_url']);
                $statement->execute([$siteName, 'seo_home_title']);

                $env = "APP_DEBUG = false\n\n[APP]\nDEFAULT_TIMEZONE = Asia/Shanghai\n\n[DATABASE]\n"
                    . "TYPE = mysql\nHOSTNAME = " . iniValue($host) . "\nDATABASE = " . iniValue($database) . "\n"
                    . "USERNAME = " . iniValue($username) . "\nPASSWORD = " . iniValue($password) . "\n"
                    . "HOSTPORT = " . iniValue($port) . "\nCHARSET = utf8mb4\nDEBUG = false\nPREFIX = \"\"\n\n"
                    . "[SECURITY]\nJWT_SECRET = " . iniValue(bin2hex(random_bytes(32))) . "\n";
                $handle = fopen($envFile, 'x');
                if ($handle === false) {
                    throw new RuntimeException('无法创建 .env；请检查是否已经完成安装。');
                }
                try {
                    if (fwrite($handle, $env) === false) {
                        throw new RuntimeException('无法写入 .env。');
                    }
                } finally {
                    fclose($handle);
                }
                @chmod($envFile, 0600);
                if (file_put_contents($lockFile, date(DATE_ATOM), LOCK_EX) === false) {
                    throw new RuntimeException('安装已完成，但无法写入安装锁；请手动创建 runtime/install.lock。');
                }
                $_SESSION['install_summary'] = [
                    '数据库' => $host . ':' . $port . ' / ' . $database,
                    '数据库用户' => $username,
                    '站点名称' => $siteName,
                    '站点地址' => $siteUrl,
                    '管理员账号' => $adminName,
                ];
                unset($_SESSION['install_accepted'], $_SESSION['install_environment']);
                $success = true;
                $installed = true;
                $step = 4;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}
?><!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KaiBlog 安装向导</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f3f5f8;
            --surface: #fcfdff;
            --surface-subtle: #f6f8fb;
            --line: #d5dde8;
            --line-strong: #b9c5d6;
            --text: #17233a;
            --muted: #52627a;
            --blue: #3d5ccc;
            --blue-hover: #304fb9;
            --green: #087f5b;
            --red: #b42348;
            /* Panels use 16px, controls use 10px, and step markers are circular. */
            --radius-panel: 16px;
            --radius-control: 10px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            background: var(--bg);
            color: var(--text);
            font: 14px/1.65 system-ui, -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .shell { width: min(960px, calc(100% - 40px)); margin: 0 auto; padding: 40px 0 32px; }
        .brand { display: flex; align-items: center; justify-content: space-between; margin-bottom: 30px; }
        .identity { display: flex; align-items: center; gap: 12px; }
        .logo { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 12px; background: var(--blue); color: #f8fbff; font-size: 22px; font-weight: 800; letter-spacing: -.03em; }
        .identity h1 { margin: 0; color: var(--text); font-size: 20px; line-height: 1.35; letter-spacing: -.01em; }
        .identity p { margin: 3px 0 0; color: var(--muted); font-size: 12px; line-height: 1.4; }
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); margin-bottom: 22px; padding: 0 12px; }
        .step { position: relative; display: block; color: var(--muted); font-size: 12px; font-weight: 600; line-height: 1.4; text-align: center; text-decoration: none; }
        a.step:hover { color: var(--blue-hover); }
        .step:not(:last-child)::after { content: ""; position: absolute; top: 15px; left: calc(50% + 22px); width: calc(100% - 44px); height: 1px; background: #c5cfdd; }
        .number { position: relative; z-index: 1; display: grid; place-items: center; width: 30px; height: 30px; margin: 0 auto 8px; border: 1px solid var(--line-strong); border-radius: 50%; background: var(--bg); color: #35445e; font-size: 12px; font-variant-numeric: tabular-nums; }
        .step.active { color: var(--blue-hover); }
        .step.active .number { border-color: var(--blue); background: var(--blue); color: #f8fbff; box-shadow: 0 0 0 4px #e4eafa; }
        .step.done { color: var(--green); }
        .step.done .number { border-color: #8bbbab; background: #edf7f3; color: var(--green); }
        .card { position: relative; border: 1px solid var(--line); border-radius: var(--radius-panel); background: var(--surface); color: var(--text); box-shadow: 0 18px 46px rgba(37, 54, 82, .07); overflow: hidden; }
        .card.is-loading { pointer-events: none; }
        .card.is-loading::after { content: ""; position: absolute; inset: 0 0 auto; height: 3px; background: var(--blue); transform-origin: left; animation: install-progress 8s cubic-bezier(.16, 1, .3, 1) forwards; }
        .content { padding: 38px 40px 36px; }
        .heading { margin-bottom: 26px; }
        .heading h2 { margin: 0 0 8px; font-size: 26px; line-height: 1.3; letter-spacing: -.025em; }
        .heading h2:focus { outline: none; }
        .heading p { max-width: 65ch; margin: 0; color: var(--muted); }
        .notice { padding: 13px 16px; margin-bottom: 18px; border: 1px solid #e5a4b3; border-radius: var(--radius-control); background: #fdf1f4; color: #98203e; }
        .license { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 22px; }
        .license-item { padding: 17px 18px; border: 1px solid var(--line); border-radius: var(--radius-control); background: var(--surface-subtle); }
        .license-item strong { display: block; margin-bottom: 4px; color: var(--text); font-size: 14px; }
        .license-item span { color: var(--muted); font-size: 13px; }
        .license-note { padding: 15px 17px; border-left: 3px solid var(--blue); border-radius: 0 var(--radius-control) var(--radius-control) 0; background: #edf2fc; color: #42536c; font-size: 13px; }
        .license-note a { color: #2547b8; text-underline-offset: 3px; }
        .agree { display: flex; align-items: flex-start; gap: 10px; margin: 24px 0; color: #263650; cursor: pointer; }
        .agree input { flex: 0 0 auto; width: 17px; height: 17px; margin-top: 3px; accent-color: var(--blue); }
        .checks { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .check { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 46px; padding: 11px 14px; border: 1px solid var(--line); border-radius: var(--radius-control); background: var(--surface-subtle); }
        .check:last-child:nth-child(odd) { grid-column: 1 / -1; }
        .check .status { flex: 0 0 auto; font-size: 12px; font-weight: 700; }
        .check.ok .status { color: var(--green); }
        .check.bad .status { color: var(--red); }
        .check.bad { border-color: #e5a4b3; background: #fdf1f4; }
        .environment-note { margin: 18px 0 0; color: var(--muted); font-size: 12px; }
        .section-title { display: flex; align-items: center; gap: 12px; margin: 28px 0 14px; font-size: 14px; line-height: 1.4; }
        .section-title::after { content: ""; flex: 1; height: 1px; background: var(--line); }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 18px; }
        label.field { display: block; color: #35445e; }
        label.field span { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 650; }
        input[type=text], input[type=password], input[type=url], input[type=number] { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--line-strong); border-radius: var(--radius-control); outline: none; background: #f9fbfd; color: var(--text); font: inherit; transition: border-color .18s, box-shadow .18s, background-color .18s; }
        input:hover { border-color: #8fa1ba; }
        input:focus-visible { border-color: var(--blue); background: var(--surface); box-shadow: 0 0 0 3px rgba(61, 92, 204, .14); }
        input:disabled, input[readonly] { background: #edf1f6; color: var(--muted); cursor: not-allowed; }
        .full { grid-column: 1 / -1; }
        .actions { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--line); }
        .hint { color: var(--muted); font-size: 12px; }
        .button { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 22px; border: 1px solid transparent; border-radius: var(--radius-control); background: var(--blue); color: #f8fbff; font: inherit; font-weight: 700; line-height: 1.4; text-decoration: none; white-space: nowrap; cursor: pointer; box-shadow: 0 5px 14px rgba(61, 92, 204, .16); transition: transform .16s, background-color .16s, box-shadow .16s; }
        .button:hover { background: var(--blue-hover); box-shadow: 0 7px 18px rgba(61, 92, 204, .2); transform: translateY(-1px); }
        .button:active { transform: scale(.98); }
        .button.secondary { border-color: var(--line-strong); background: var(--surface-subtle); color: #35445e; box-shadow: none; }
        .button.secondary:hover { background: #eaf0f7; }
        .button:disabled { opacity: .6; cursor: wait; transform: none; }
        .back { display: inline-flex; align-items: center; min-height: 42px; color: #42536c; text-decoration: none; }
        .back:hover { color: var(--blue-hover); text-decoration: underline; text-underline-offset: 4px; }
        .button:focus-visible, .back:focus-visible, a.step:focus-visible, .license-note a:focus-visible { outline: 3px solid rgba(61, 92, 204, .38); outline-offset: 4px; }
        .success { padding: 16px 0 8px; text-align: center; }
        .success-icon { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 18px; border: 1px solid #8bc8b2; border-radius: 50%; background: #eaf7f2; color: var(--green); font-size: 29px; }
        .success h2 { margin: 0 0 9px; font-size: 27px; line-height: 1.3; letter-spacing: -.02em; }
        .success h2:focus { outline: none; }
        .success p { max-width: 580px; margin: 0 auto 22px; color: var(--muted); }
        .success .actions { justify-content: center; flex-wrap: wrap; border: 0; }
        .review { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .review-item { padding: 15px 16px; border: 1px solid var(--line); border-radius: var(--radius-control); background: var(--surface-subtle); }
        .review-item span { display: block; margin-bottom: 2px; color: var(--muted); font-size: 12px; }
        .review-item strong { color: var(--text); font-weight: 650; overflow-wrap: anywhere; }
        .footer { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px 14px; margin-top: 20px; color: var(--muted); font-size: 11px; text-align: center; }
        code { color: #2547b8; }
        @keyframes install-progress { from { transform: scaleX(.06); } to { transform: scaleX(.96); } }
        ::view-transition-old(root), ::view-transition-new(root) { animation-duration: .18s; animation-timing-function: ease-out; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
        @media (max-width: 680px) {
            .shell { width: calc(100% - 24px); padding: 24px 0; }
            .brand { margin-bottom: 24px; }
            .logo { width: 40px; height: 40px; }
            .identity h1 { font-size: 18px; }
            .steps { padding: 0; }
            .content { padding: 27px 20px 25px; }
            .grid, .checks, .license, .review { grid-template-columns: 1fr; }
            .check:last-child:nth-child(odd) { grid-column: auto; }
            .step { font-size: 11px; }
            .step:not(:last-child)::after { left: calc(50% + 17px); width: calc(100% - 34px); }
            .heading h2 { font-size: 23px; }
            .actions { align-items: flex-start; flex-wrap: wrap; }
            .button { padding-inline: 18px; }
        }
    </style>
</head>
<body><main class="shell">
    <header class="brand"><div class="identity"><div class="logo" aria-hidden="true">K</div><div><h1>KaiBlog 安装向导</h1><p>ThinkPHP / Vue 3 / MySQL</p></div></div></header>
    <nav class="steps" aria-label="安装步骤">
        <?php foreach ([1 => '开源协议', 2 => '环境检测', 3 => '站点配置', 4 => '安装完成'] as $number => $label): ?>
            <?php $stepClass = 'step ' . ($number === $step ? 'active' : ($number < $step ? 'done' : '')); ?>
            <?php if ($installed && !empty($_SESSION['install_summary']) && $number < 4): ?>
                <a class="<?= $stepClass ?>" href="?step=<?= $number ?>"<?= $number === $step ? ' aria-current="step"' : '' ?>><span class="number"><?= $number < $step ? '✓' : $number ?></span><?= $label ?></a>
            <?php else: ?>
                <div class="<?= $stepClass ?>"<?= $number === $step ? ' aria-current="step"' : '' ?>><span class="number"><?= $number < $step ? '✓' : $number ?></span><?= $label ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <section class="card" aria-label="安装内容"><div class="content">
        <?php foreach ($errors as $error): ?><div class="notice" role="alert"><?= htmlValue($error) ?></div><?php endforeach; ?>

        <?php if ($step === 1): ?>
            <div class="heading"><h2>开源协议</h2><p>在开始安装前，请阅读 KaiBlog 使用的 Apache License 2.0。</p></div>
            <div class="license">
                <div class="license-item"><strong>自由使用与修改</strong><span>允许个人或商业使用、复制、修改和再分发。</span></div>
                <div class="license-item"><strong>保留版权与协议</strong><span>分发时需保留协议、版权及相关声明，并标注修改。</span></div>
                <div class="license-item"><strong>专利授权</strong><span>贡献者依据协议提供相应的专利许可。</span></div>
                <div class="license-item"><strong>无担保</strong><span>软件按“现状”提供，作者不承担使用产生的直接或间接损失。</span></div>
            </div>
            <div class="license-note">完整协议：<a href="https://github.com/Kaiii-create/kaiBlog/blob/main/LICENSE.txt" target="_blank" rel="noopener">Apache License 2.0</a>。本摘要仅用于安装说明，不能替代协议全文。</div>
            <?php if ($review): ?>
                <div class="actions"><a class="back" href="?step=4">← 返回安装完成</a><a class="button" href="?step=2">下一步：环境检测 →</a></div>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="token" value="<?= htmlValue($_SESSION['install_token']) ?>"><input type="hidden" name="action" value="accept">
                    <label class="agree"><input type="checkbox" name="agree" value="1" required><span>我已阅读并同意 Apache License 2.0，愿意保留相关版权与许可声明。</span></label>
                    <div class="actions"><span class="hint">确认协议后进入环境检测</span><button class="button" type="submit">同意并继续 →</button></div>
                </form>
            <?php endif; ?>

        <?php elseif ($step === 2): ?>
            <div class="heading"><h2>环境检测</h2><p>安装前确认 PHP 扩展、安装文件与目录权限均满足要求。</p></div>
            <div class="checks"><?php foreach ($requirements as $label => $passed): ?><div class="check <?= $passed ? 'ok' : 'bad' ?>"><span><?= htmlValue($label) ?></span><span class="status"><?= $passed ? '✓ 通过' : '✕ 未通过' ?></span></div><?php endforeach; ?></div>
            <p class="environment-note">当前 PHP：<?= PHP_VERSION ?>。数据库将在下一步进行实际连接检测。</p>
            <?php if ($review): ?>
                <div class="actions"><a class="back" href="?step=1">← 上一步：开源协议</a><a class="button" href="?step=3">下一步：站点配置 →</a></div>
            <?php else: ?>
                <form method="post"><input type="hidden" name="token" value="<?= htmlValue($_SESSION['install_token']) ?>"><input type="hidden" name="action" value="environment">
                    <div class="actions"><a class="back" href="?step=1">← 返回协议</a><button class="button" type="submit" <?= in_array(false, $requirements, true) ? 'disabled' : '' ?>>检测通过，继续 →</button></div>
                </form>
            <?php endif; ?>

        <?php elseif ($step === 3): ?>
            <?php if ($review): ?>
                <div class="heading"><h2>站点配置</h2><p>安装已完成，以下信息仅供查看。数据库密码和管理员密码不会显示。</p></div>
                <div class="review">
                    <?php foreach ($_SESSION['install_summary'] as $label => $value): ?>
                        <div class="review-item"><span><?= htmlValue((string)$label) ?></span><strong><?= htmlValue((string)$value) ?></strong></div>
                    <?php endforeach; ?>
                </div>
                <div class="actions"><a class="back" href="?step=2">← 上一步：环境检测</a><a class="button secondary" href="?step=4">返回安装完成</a></div>
            <?php else: ?>
                <div class="heading"><h2>安装配置</h2><p>请使用空数据库。站点地址将自动使用当前访问地址，密码不会保存到安装会话。</p></div>
                <form method="post"><input type="hidden" name="token" value="<?= htmlValue($_SESSION['install_token']) ?>"><input type="hidden" name="action" value="install">
                    <h3 class="section-title">数据库配置</h3><div class="grid">
                        <label class="field"><span>数据库主机</span><input type="text" name="db_host" value="<?= htmlValue(inputValue('db_host', '127.0.0.1')) ?>" required></label>
                        <label class="field"><span>端口</span><input type="number" name="db_port" value="<?= htmlValue(inputValue('db_port', '3306')) ?>" min="1" max="65535" required></label>
                        <label class="field"><span>数据库名（空库）</span><input type="text" name="db_name" value="<?= htmlValue(inputValue('db_name', 'kaiblog')) ?>" required></label>
                        <label class="field"><span>数据库用户</span><input type="text" name="db_user" value="<?= htmlValue(inputValue('db_user', 'root')) ?>" required></label>
                        <label class="field full"><span>数据库密码（本机 root 无密码可留空）</span><input type="password" name="db_password" autocomplete="off"></label>
                    </div>
                    <h3 class="section-title">站点配置</h3><div class="grid">
                        <label class="field"><span>站点名称</span><input type="text" name="site_name" value="<?= htmlValue(inputValue('site_name', 'KaiBlog')) ?>" required></label>
                        <label class="field"><span>管理员账号</span><input type="text" name="admin_name" value="<?= htmlValue(inputValue('admin_name', 'admin')) ?>" minlength="3" maxlength="32" required></label>
                        <label class="field"><span>管理员密码（10-72 位）</span><input type="password" name="admin_password" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                        <label class="field"><span>确认管理员密码</span><input type="password" name="admin_password_confirm" minlength="10" maxlength="72" autocomplete="new-password" required></label>
                    </div>
                    <div class="actions"><a class="back" href="?step=2">← 返回环境检测</a><button class="button" type="submit">开始安装 →</button></div>
                </form>
            <?php endif; ?>

        <?php else: ?>
            <div class="success"><div class="success-icon" aria-hidden="true">✓</div><h2><?= $success ? '安装完成' : '安装入口已锁定' ?></h2><p><?= $success ? '数据库、管理员和安全配置均已创建。请使用安装时设置的账号密码登录后台。' : '检测到 .env 或安装锁。如需重新安装，请先备份数据，再处理原数据库、.env 与 runtime/install.lock。' ?></p><div class="actions"><?php if (!empty($_SESSION['install_summary'])): ?><a class="button secondary" href="?step=3">← 返回上一步</a><?php endif; ?><a class="button" href="/">访问网站</a><a class="button" href="/kaiii/">进入管理后台</a></div></div>
        <?php endif; ?>
    </div></section>
    <footer class="footer"><span>KaiBlog / Apache License 2.0</span><span>请勿在公网长期开放未锁定的安装入口</span></footer>
</main><script src="/install.js" defer></script></body></html>
