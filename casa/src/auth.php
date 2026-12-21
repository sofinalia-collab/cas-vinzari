<?php
// auth.php - autentificarea comună pentru toate paginile casa.sofinalia.md.
// Se pune ca primă linie în fiecare pagină .php și în fiecare handler AJAX:
//     require __DIR__.'/auth.php';
// După el sunt disponibile: casa_user() (utilizatorul conectat), casa_require_admin(),
// casa_csrf_token() / casa_csrf_check() pentru formulare.
//
// - Paginile obișnuite: fără intrare se afișează formularul de intrare (și pagina cerută se deschide după intrare).
// - Cererile AJAX (antet X-Requested-With: XMLHttpRequest sau Accept: application/json): fără intrare primesc 401 JSON.
// - Primul cont: dacă tabelul db_users e gol, formularul creează administratorul. Deschide pagina imediat după încărcare.
// - „Ține-mă minte” (implicit bifat): cookie de 60 de zile, ca telefoanele de la casă să nu ceară parola zilnic.
// - Ieșire: orice pagină cu ?logout=1.
// - Tabele: db_users, db_auth_tokens, db_auth_log (create prin MCP).

declare(strict_types=1);

if (!defined('CASA_AUTH_LOADED')) {
define('CASA_AUTH_LOADED', true);

require_once __DIR__ . '/_core/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Europe/Chisinau');   // aceeași oră ca baza (EET)

define('CASA_REMEMBER_DAYS', 60);
define('CASA_REMEMBER_COOKIE', 'casa_rem');
define('CASA_MAX_FAILS', 10);       // încercări greșite de pe același IP în 15 minute
define('CASA_MIN_PASSWORD', 8);

function casa_db_auth(): mysqli { static $db = null; return $db ??= casa_db(); }

function casa_is_ajax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function casa_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function casa_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('CASASESS');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function casa_load_user(int $id): ?array {
    $st = casa_db_auth()->prepare('SELECT id, login, name, role, active FROM db_users WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();
    if (!$u || !(int)$u['active']) return null;
    $u['id'] = (int)$u['id'];
    unset($u['active']);
    return $u;
}

function casa_set_cookie(string $name, string $value, int $expires): void {
    setcookie($name, $value, ['expires' => $expires, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

function casa_remember_issue(int $uid): void {
    $sel = bin2hex(random_bytes(12));
    $val = bin2hex(random_bytes(32));
    $hash = hash('sha256', $val);
    $exp = date('Y-m-d H:i:s', time() + CASA_REMEMBER_DAYS * 86400);
    $st = casa_db_auth()->prepare('INSERT INTO db_auth_tokens (user_id, selector, token_hash, expires) VALUES (?, ?, ?, ?)');
    $st->bind_param('isss', $uid, $sel, $hash, $exp);
    $st->execute();
    casa_set_cookie(CASA_REMEMBER_COOKIE, $sel . ':' . $val, time() + CASA_REMEMBER_DAYS * 86400);
}

function casa_remember_check(): ?int {
    $c = (string)($_COOKIE[CASA_REMEMBER_COOKIE] ?? '');
    if (!preg_match('/^([0-9a-f]{24}):([0-9a-f]{64})$/', $c, $m)) return null;
    $now = date('Y-m-d H:i:s');   // ora PHP, aceeași cu care s-a scris expires
    $st = casa_db_auth()->prepare('SELECT id, user_id, token_hash FROM db_auth_tokens WHERE selector = ? AND expires > ?');
    $st->bind_param('ss', $m[1], $now);
    $st->execute();
    $t = $st->get_result()->fetch_assoc();
    if (!$t || !hash_equals($t['token_hash'], hash('sha256', $m[2]))) {
        casa_set_cookie(CASA_REMEMBER_COOKIE, '', time() - 3600);
        return null;
    }
    // prelungire: 60 de zile de la ultima folosire
    $exp = date('Y-m-d H:i:s', time() + CASA_REMEMBER_DAYS * 86400);
    $tid = (int)$t['id'];
    $st = casa_db_auth()->prepare('UPDATE db_auth_tokens SET expires = ? WHERE id = ?');
    $st->bind_param('si', $exp, $tid);
    $st->execute();
    casa_set_cookie(CASA_REMEMBER_COOKIE, $c, time() + CASA_REMEMBER_DAYS * 86400);
    return (int)$t['user_id'];
}

function casa_logout(): void {
    $c = (string)($_COOKIE[CASA_REMEMBER_COOKIE] ?? '');
    if (preg_match('/^([0-9a-f]{24}):/', $c, $m)) {
        $st = casa_db_auth()->prepare('DELETE FROM db_auth_tokens WHERE selector = ?');
        $st->bind_param('s', $m[1]);
        $st->execute();
    }
    casa_set_cookie(CASA_REMEMBER_COOKIE, '', time() - 3600);
    $_SESSION = [];
    session_destroy();
}

function casa_log_attempt(string $login, bool $ok): void {
    $ip = casa_ip(); $okInt = $ok ? 1 : 0; $login = mb_substr($login, 0, 64);
    $st = casa_db_auth()->prepare('INSERT INTO db_auth_log (login, ip, ok) VALUES (?, ?, ?)');
    $st->bind_param('ssi', $login, $ip, $okInt);
    $st->execute();
}

function casa_too_many_fails(): bool {
    $ip = casa_ip();
    $st = casa_db_auth()->prepare('SELECT COUNT(*) FROM db_auth_log WHERE ip = ? AND ok = 0 AND created > NOW() - INTERVAL 15 MINUTE');
    $st->bind_param('s', $ip);
    $st->execute();
    return (int)$st->get_result()->fetch_row()[0] >= CASA_MAX_FAILS;
}

function casa_users_exist(): bool {
    return (int)casa_db_auth()->query('SELECT COUNT(*) FROM db_users')->fetch_row()[0] > 0;
}

function casa_csrf_token(): string {
    casa_session_start();
    return $_SESSION['casa_csrf'] ??= bin2hex(random_bytes(16));
}

function casa_csrf_check(): void {
    $t = (string)($_POST['csrf'] ?? '');
    if (!isset($_SESSION['casa_csrf']) || !hash_equals($_SESSION['casa_csrf'], $t)) {
        http_response_code(400);
        exit('Formularul a expirat. Întoarce-te și încearcă din nou.');
    }
}

function casa_user(): array { return $GLOBALS['CASA_USER']; }

function casa_require_admin(): void {
    if (casa_user()['role'] === 'admin') return;
    http_response_code(403);
    if (casa_is_ajax()) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => 'doar pentru administrator']); }
    else echo 'Pagina este doar pentru administrator.';
    exit;
}

function casa_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function casa_self_url(): string {
    $u = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $u = preg_replace('/([?&])logout=1(&|$)/', '$1', $u);
    return rtrim($u, '?&') ?: '/';
}

function casa_login_page(string $error = '', bool $setup = false): never {
    http_response_code($setup ? 200 : 401);
    header('Cache-Control: no-store');
    $csrf = casa_csrf_token();
    $title = $setup ? 'Primul cont: administratorul' : 'Intrare';
    ?><!doctype html>
<html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title><?= casa_h($title) ?> · SOFINALIA</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f6f4;color:#1d2421;font:16px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:16px;box-sizing:border-box}
form{background:#fff;border:1px solid #e2e5e1;border-radius:12px;padding:22px;width:100%;max-width:360px;display:grid;gap:10px}
h1{font-size:20px;margin:0 0 4px}p{margin:0;color:#6b7570;font-size:14px}
input{font:inherit;padding:11px 12px;border:1px solid #e2e5e1;border-radius:8px;width:100%;box-sizing:border-box}
button{font:inherit;font-size:17px;border:0;border-radius:8px;padding:12px;background:#1f6f5c;color:#fff;cursor:pointer}
label.c{display:flex;gap:8px;align-items:center;font-size:14px;color:#6b7570}label.c input{width:auto}
.err{background:#fbece8;color:#b4462f;border-radius:8px;padding:10px 12px;font-size:14px}
</style></head><body>
<form method="post" autocomplete="on">
  <h1><?= casa_h($title) ?></h1>
  <?php if ($setup): ?><p>Nu există încă niciun cont. Contul creat acum va fi administrator și va putea adăuga ceilalți utilizatori.</p><?php endif; ?>
  <?php if ($error !== ''): ?><div class="err"><?= casa_h($error) ?></div><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= casa_h($csrf) ?>">
  <input type="hidden" name="casa_auth" value="<?= $setup ? 'setup' : 'login' ?>">
  <input name="login" autocomplete="username" autocapitalize="none" placeholder="Utilizator" required maxlength="64" value="<?= casa_h((string)($_POST['login'] ?? '')) ?>">
  <?php if ($setup): ?><input name="name" placeholder="Numele afișat (ex. Lilian)" required maxlength="100"><?php endif; ?>
  <input name="password" type="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" placeholder="Parolă" required>
  <?php if ($setup): ?><input name="password2" type="password" autocomplete="new-password" placeholder="Parola încă o dată" required>
  <p>Cel puțin <?= CASA_MIN_PASSWORD ?> caractere.</p><?php endif; ?>
  <label class="c"><input type="checkbox" name="remember" value="1" checked> Ține-mă minte pe acest dispozitiv (<?= CASA_REMEMBER_DAYS ?> de zile)</label>
  <button type="submit"><?= $setup ? 'Creează contul' : 'Intră' ?></button>
</form></body></html><?php
    exit;
}

function casa_finish_login(int $uid, bool $remember): never {
    session_regenerate_id(true);
    $_SESSION['casa_uid'] = $uid;
    $now = date('Y-m-d H:i:s');
    $st = casa_db_auth()->prepare('UPDATE db_users SET last_login = ? WHERE id = ?');
    $st->bind_param('si', $now, $uid);
    $st->execute();
    if ($remember) casa_remember_issue($uid);
    header('Location: ' . casa_self_url(), true, 303);   // după intrare se deschide pagina cerută (GET)
    exit;
}

// ---------------- execuție ----------------
casa_session_start();
header('X-Robots-Tag: noindex');

if (($_GET['logout'] ?? '') === '1') {
    casa_logout();
    header('Location: ' . casa_self_url(), true, 303);
    exit;
}

$GLOBALS['CASA_USER'] = null;
if (isset($_SESSION['casa_uid'])) {
    $GLOBALS['CASA_USER'] = casa_load_user((int)$_SESSION['casa_uid']);
    if (!$GLOBALS['CASA_USER']) unset($_SESSION['casa_uid']);   // cont dezactivat sau șters
}
if (!$GLOBALS['CASA_USER'] && ($rid = casa_remember_check())) {
    $GLOBALS['CASA_USER'] = casa_load_user($rid);
    if ($GLOBALS['CASA_USER']) { session_regenerate_id(true); $_SESSION['casa_uid'] = $rid; }
}

if (!$GLOBALS['CASA_USER']) {
    if (casa_is_ajax()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => false, 'error' => 'neautentificat']);
        exit;
    }
    $setup = !casa_users_exist();
    $mode = (string)($_POST['casa_auth'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($mode === 'login' || $mode === 'setup')) {
        casa_csrf_check();
        $login = mb_strtolower(trim((string)($_POST['login'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $remember = ($_POST['remember'] ?? '') === '1';
        if (casa_too_many_fails()) casa_login_page('Prea multe încercări greșite. Încearcă din nou peste 15 minute.', $setup);

        if ($setup && $mode === 'setup') {
            $name = trim((string)($_POST['name'] ?? ''));
            if (!preg_match('/^[a-z0-9._-]{2,64}$/', $login)) casa_login_page('Utilizatorul: 2-64 caractere, litere latine mici, cifre, punct, minus sau _.', true);
            if ($name === '') casa_login_page('Scrie numele afișat.', true);
            if (mb_strlen($pass) < CASA_MIN_PASSWORD) casa_login_page('Parola trebuie să aibă cel puțin ' . CASA_MIN_PASSWORD . ' caractere.', true);
            if ($pass !== (string)($_POST['password2'] ?? '')) casa_login_page('Parolele nu coincid.', true);
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $name = mb_substr($name, 0, 100);
            // INSERT doar dacă tabelul e încă gol (protecție la două creări simultane)
            $st = casa_db_auth()->prepare("INSERT INTO db_users (login, name, pass_hash, role, active)
                SELECT ?, ?, ?, 'admin', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM db_users)");
            $st->bind_param('sss', $login, $name, $hash);
            $st->execute();
            if ($st->affected_rows !== 1) casa_login_page('Administratorul a fost deja creat. Intră cu contul lui.');
            $newId = (int)$st->insert_id;
            casa_log_attempt($login, true);
            casa_finish_login($newId, $remember);
        }
        if (!$setup && $mode === 'login') {
            $st = casa_db_auth()->prepare('SELECT id, pass_hash, active FROM db_users WHERE login = ?');
            $st->bind_param('s', $login);
            $st->execute();
            $u = $st->get_result()->fetch_assoc();
            $ok = $u && (int)$u['active'] && password_verify($pass, (string)$u['pass_hash']);
            casa_log_attempt($login, $ok);
            if (!$ok) { usleep(700000); casa_login_page('Utilizator sau parolă greșită.'); }
            if (password_needs_rehash((string)$u['pass_hash'], PASSWORD_DEFAULT)) {
                $nh = password_hash($pass, PASSWORD_DEFAULT); $uid = (int)$u['id'];
                $st = casa_db_auth()->prepare('UPDATE db_users SET pass_hash = ? WHERE id = ?');
                $st->bind_param('si', $nh, $uid);
                $st->execute();
            }
            casa_finish_login((int)$u['id'], $remember);
        }
    }
    casa_login_page('', $setup);
}

} // CASA_AUTH_LOADED
