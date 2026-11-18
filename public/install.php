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
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$root = dirname(__DIR__);
$lockFile = $root . '/runtime/install.lock';
$envFile = $root . '/.env';
$installed = is_file($lockFile) || is_file($envFile);
$errors = [];
$success = false;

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
    'PHP >= 8.0' => PHP_VERSION_ID >= 80000,
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'Mbstring' => extension_loaded('mbstring'),
    'OpenSSL' => extension_loaded('openssl'),
    'cURL' => extension_loaded('curl'),
    'Fileinfo' => extension_loaded('fileinfo'),
    'SimpleXML' => extension_loaded('simplexml'),
    '项目根目录可写' => is_writable($root),
    'runtime 可写' => is_dir($root . '/runtime') && is_writable($root . '/runtime'),
    '安装脚本存在' => is_file($root . '/database/install.sql'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    if (!hash_equals($_SESSION['install_token'], inputValue('token'))) {
        $errors[] = '页面已过期，请刷新后重试。';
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
    $siteUrl = rtrim(inputValue('site_url', $defaultSiteUrl), '/');
    $adminName = inputValue('admin_name', 'admin');
    $adminPassword = inputValue('admin_password');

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
        $errors[] = '管理员账号需为 3–32 位字母、数字或下划线。';
    }
    if (strlen($adminPassword) < 10 || strlen($adminPassword) > 72) {
        $errors[] = '管理员密码长度需为 10–72 个字符。';
    }

    if (!$errors) {
        try {
            $pdo = new PDO(
                "mysql:host={$host};port={$port};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 10,
                ]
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

            $statement = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = ? AND deleted_at IS NULL');
            $statement->execute([$adminName]);
            if ((int)$statement->fetchColumn() > 0) {
                throw new RuntimeException('管理员账号已存在，请更换账号。');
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
            $success = true;
            $installed = true;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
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
        *{box-sizing:border-box}body{margin:0;min-height:100vh;padding:40px 20px;background:#0b1124;color:#dbe7ff;font:15px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif}.wrap{max-width:860px;margin:auto}.brand{display:flex;align-items:center;gap:16px;margin-bottom:24px}.logo{display:grid;place-items:center;width:52px;height:52px;border-radius:16px;background:#2f6bff;color:#fff;font-size:28px;font-weight:800}.brand h1{margin:0;font-size:28px}.brand p{margin:2px 0 0;color:#8fa3c8}.card{padding:28px;border:1px solid #243458;border-radius:20px;background:#111c36;box-shadow:0 20px 60px #0004}.checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px;margin-bottom:26px}.check{padding:9px 12px;border-radius:9px;background:#ffffff08}.ok{color:#5ee6a8}.bad{color:#ff8b9b}h2{margin:22px 0 12px;font-size:18px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{display:block;color:#aebedd}label span{display:block;margin-bottom:6px}input{width:100%;padding:11px 12px;border:1px solid #33466f;border-radius:9px;outline:none;background:#0b152b;color:#fff}input:focus{border-color:#4d82ff;box-shadow:0 0 0 3px #2f6bff33}.full{grid-column:1/-1}.actions{margin-top:24px}button{padding:12px 24px;border:0;border-radius:10px;background:#2f6bff;color:#fff;font-weight:700;cursor:pointer}button:disabled{opacity:.45;cursor:not-allowed}.notice{padding:14px 16px;margin-bottom:18px;border-radius:10px;background:#ff8b9b12;color:#ffadb9}.success{padding:22px;border:1px solid #5ee6a844;border-radius:14px;background:#5ee6a80c}.success a{display:inline-block;margin:8px 18px 0 0;color:#8db4ff}.hint{color:#8fa3c8;font-size:13px}@media(max-width:620px){.grid{grid-template-columns:1fr}.card{padding:20px}body{padding:22px 12px}}
    </style>
</head>
<body><main class="wrap">
    <header class="brand"><div class="logo">K</div><div><h1>KaiBlog 安装向导</h1><p>ThinkPHP · Vue 3 · MySQL</p></div></header>
    <section class="card">
        <?php foreach ($errors as $error): ?><div class="notice"><?= htmlValue($error) ?></div><?php endforeach; ?>
        <?php if ($success): ?>
            <div class="success"><h2>安装完成</h2><p>管理员已创建，安装入口已锁定。请使用你刚刚设置的密码登录。</p><a href="/">访问网站</a><a href="/kaiii/">进入后台</a></div>
        <?php elseif ($installed): ?>
            <div class="success"><h2>检测到已安装</h2><p>如需重新安装，请先在备份数据库后删除根目录 <code>.env</code> 和 <code>runtime/install.lock</code>。</p><a href="/">返回网站</a></div>
        <?php else: ?>
            <div class="checks"><?php foreach ($requirements as $label => $passed): ?><div class="check <?= $passed ? 'ok' : 'bad' ?>"><?= $passed ? '✓' : '✕' ?> <?= htmlValue($label) ?></div><?php endforeach; ?></div>
            <form method="post">
                <input type="hidden" name="token" value="<?= htmlValue($_SESSION['install_token']) ?>">
                <h2>站点信息</h2><div class="grid">
                    <label><span>站点名称</span><input name="site_name" value="<?= htmlValue(inputValue('site_name', 'KaiBlog')) ?>" required></label>
                    <label><span>站点地址</span><input type="url" name="site_url" value="<?= htmlValue(inputValue('site_url', $defaultSiteUrl)) ?>" required></label>
                </div>
                <h2>MySQL 数据库</h2><div class="grid">
                    <label><span>主机</span><input name="db_host" value="<?= htmlValue(inputValue('db_host', '127.0.0.1')) ?>" required></label>
                    <label><span>端口</span><input name="db_port" value="<?= htmlValue(inputValue('db_port', '3306')) ?>" required></label>
                    <label><span>数据库名</span><input name="db_name" value="<?= htmlValue(inputValue('db_name', 'kaiblog')) ?>" required></label>
                    <label><span>用户名</span><input name="db_user" value="<?= htmlValue(inputValue('db_user', 'root')) ?>" required></label>
                    <label class="full"><span>密码</span><input type="password" name="db_password" autocomplete="off"></label>
                </div>
                <h2>管理员</h2><div class="grid">
                    <label><span>账号</span><input name="admin_name" value="<?= htmlValue(inputValue('admin_name', 'admin')) ?>" required></label>
                    <label><span>密码（至少 10 位）</span><input type="password" name="admin_password" minlength="10" autocomplete="new-password" required></label>
                </div>
                <div class="actions"><button type="submit" <?= in_array(false, $requirements, true) ? 'disabled' : '' ?>>开始安装</button></div>
                <p class="hint">安装会创建数据表并生成 .env，不会导入任何演示文章或线上用户数据。</p>
            </form>
        <?php endif; ?>
    </section>
</main></body></html>
