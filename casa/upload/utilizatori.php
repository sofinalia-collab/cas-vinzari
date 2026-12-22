<?php
require __DIR__ . '/auth.php';
// utilizatori.php - conturile pentru paginile casa.sofinalia.md (doar administratorul).
// Adăugare cont, parolă nouă, rol, activare/dezactivare, ieșire de pe toate dispozitivele.
casa_require_admin();
header('Cache-Control: no-store');
$db = casa_db();
$me = casa_user();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    casa_csrf_check();
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $pass = (string)($_POST['password'] ?? '');
    $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
    try {
        if ($act === 'add') {
            $login = mb_strtolower(trim((string)($_POST['login'] ?? '')));
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100);
            if (!preg_match('/^[a-z0-9._-]{2,64}$/', $login)) $err = 'Utilizatorul: 2-64 caractere, litere latine mici, cifre, punct, minus sau _.';
            elseif ($name === '') $err = 'Scrie numele afișat.';
            elseif (mb_strlen($pass) < CASA_MIN_PASSWORD) $err = 'Parola trebuie să aibă cel puțin ' . CASA_MIN_PASSWORD . ' caractere.';
            else {
                $h = password_hash($pass, PASSWORD_DEFAULT);
                $st = $db->prepare('INSERT INTO db_users (login, name, pass_hash, role, active) VALUES (?, ?, ?, ?, 1)');
                $st->bind_param('ssss', $login, $name, $h, $role);
                $st->execute();
                $msg = "Contul „{$login}” a fost creat.";
            }
        } elseif ($act === 'password') {
            if (mb_strlen($pass) < CASA_MIN_PASSWORD) $err = 'Parola trebuie să aibă cel puțin ' . CASA_MIN_PASSWORD . ' caractere.';
            else {
                $h = password_hash($pass, PASSWORD_DEFAULT);
                $st = $db->prepare('UPDATE db_users SET pass_hash = ? WHERE id = ?');
                $st->bind_param('si', $h, $id);
                $st->execute();
                $st = $db->prepare('DELETE FROM db_auth_tokens WHERE user_id = ?');   // parola nouă scoate contul de pe dispozitivele ținute minte
                $st->bind_param('i', $id);
                $st->execute();
                $msg = 'Parola a fost schimbată. Contul trebuie să intre din nou pe celelalte dispozitive.';
            }
        } elseif ($act === 'role' || $act === 'toggle') {
            if ($id === $me['id']) $err = 'Propriul cont nu se poate dezactiva și nu i se poate lua rolul de administrator.';
            elseif ($act === 'role') {
                $st = $db->prepare('UPDATE db_users SET role = ? WHERE id = ?');
                $st->bind_param('si', $role, $id);
                $st->execute();
                $msg = 'Rolul a fost schimbat.';
            } else {
                $st = $db->prepare('UPDATE db_users SET active = 1 - active WHERE id = ?');
                $st->bind_param('i', $id);
                $st->execute();
                $st = $db->prepare('DELETE FROM db_auth_tokens WHERE user_id = ?');
                $st->bind_param('i', $id);
                $st->execute();
                $msg = 'Starea contului a fost schimbată.';
            }
        } elseif ($act === 'signout') {
            $st = $db->prepare('DELETE FROM db_auth_tokens WHERE user_id = ?');
            $st->bind_param('i', $id);
            $st->execute();
            $msg = 'Contul a fost scos de pe dispozitivele ținute minte (' . $st->affected_rows . ').';
        }
    } catch (mysqli_sql_exception $e) {
        $err = $e->getCode() === 1062 ? 'Există deja un cont cu acest nume de utilizator.' : 'Eroare la salvare.';
        if ($e->getCode() !== 1062) error_log('utilizatori.php: ' . $e->getMessage());
    }
}

$users = $db->query('SELECT u.id, u.login, u.name, u.role, u.active, u.created, u.last_login,
    (SELECT COUNT(*) FROM db_auth_tokens t WHERE t.user_id = u.id) AS devices FROM db_users u ORDER BY u.active DESC, u.name')->fetch_all(MYSQLI_ASSOC);
$csrf = casa_csrf_token();
$h = 'casa_h';
$ROLE = ['admin' => 'administrator', 'user' => 'vânzător'];
?><!doctype html>
<html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Utilizatori · SOFINALIA</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--ink:#1d2421;--muted:#6b7570;--line:#e2e5e1;--acc:#1f6f5c;--acc2:#e8f3ef;--warn:#b4462f;--warnbg:#fbece8}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header{background:var(--acc);color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center}
header h1{font-size:18px;margin:0;flex:1}header a{color:#fff}
main{max-width:980px;margin:0 auto;padding:16px;display:grid;gap:16px}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px;overflow-x:auto}
h2{font-size:14px;margin:0 0 10px;color:var(--muted);text-transform:uppercase}
input,select{font:inherit;padding:8px 10px;border:1px solid var(--line);border-radius:8px}
button{font:inherit;border:0;border-radius:8px;padding:8px 12px;background:var(--acc);color:#fff;cursor:pointer}
button.g{background:var(--acc2);color:var(--acc)}button.r{background:var(--warnbg);color:var(--warn)}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px 4px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:12px;color:var(--muted)}.off td{color:var(--muted)}.muted{color:var(--muted);font-size:13px}
form.i{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin:0}
.ok{background:var(--acc2);color:var(--acc);padding:10px;border-radius:8px}.err{background:var(--warnbg);color:var(--warn);padding:10px;border-radius:8px}
</style></head><body>
<header><h1>Utilizatori</h1><a href="./">Vânzări</a><span><?= $h($me['name']) ?></span><a href="?logout=1">Ieșire</a></header>
<main>
<?php if ($msg): ?><div class="ok"><?= $h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= $h($err) ?></div><?php endif; ?>
<div class="card">
  <h2>Cont nou</h2>
  <form method="post" class="i" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="act" value="add">
    <input name="login" placeholder="Utilizator (ex. casa1)" required maxlength="64" autocapitalize="none">
    <input name="name" placeholder="Numele afișat" required maxlength="100">
    <input name="password" type="text" placeholder="Parolă (min. <?= CASA_MIN_PASSWORD ?>)" required autocomplete="new-password">
    <select name="role"><option value="user">vânzător</option><option value="admin">administrator</option></select>
    <button>Creează</button>
  </form>
  <p class="muted">Vânzătorul vinde, vede lista de produse cu preț și reducere și vânzările lui, dar nu poate schimba produsele. Administratorul încarcă nomenclatorul, vede toate vânzările, elimină bonuri și gestionează conturile.</p>
</div>
<div class="card">
  <h2>Conturi (<?= count($users) ?>)</h2>
  <table><thead><tr><th>Utilizator</th><th>Rol</th><th>Ultima intrare</th><th>Dispozitive ținute minte</th><th>Acțiuni</th></tr></thead><tbody>
  <?php foreach ($users as $u): $self = (int)$u['id'] === $me['id']; ?>
    <tr class="<?= $u['active'] ? '' : 'off' ?>">
      <td><b><?= $h($u['name']) ?></b><div class="muted"><?= $h($u['login']) ?><?= $u['active'] ? '' : ' · dezactivat' ?></div></td>
      <td><?= $h($ROLE[$u['role']] ?? $u['role']) ?></td>
      <td><?= $u['last_login'] ? $h(date('d.m.Y H:i', strtotime($u['last_login']))) : '—' ?></td>
      <td><?= (int)$u['devices'] ?></td>
      <td>
        <form method="post" class="i" style="margin-bottom:6px">
          <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="act" value="password"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <input name="password" type="text" placeholder="Parolă nouă" required autocomplete="new-password" style="width:140px"><button class="g">Schimbă parola</button>
        </form>
        <?php if (!$self): ?>
        <form method="post" class="i" style="margin-bottom:6px">
          <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="act" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <select name="role"><option value="user"<?= $u['role'] === 'user' ? ' selected' : '' ?>>vânzător</option><option value="admin"<?= $u['role'] === 'admin' ? ' selected' : '' ?>>administrator</option></select><button class="g">Salvează rolul</button>
        </form>
        <form method="post" class="i">
          <input type="hidden" name="csrf" value="<?= $h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="g" name="act" value="signout">Scoate de pe dispozitive</button>
          <button class="r" name="act" value="toggle"><?= $u['active'] ? 'Dezactivează' : 'Activează' ?></button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="muted">„Scoate de pe dispozitive” anulează „Ține-mă minte” pe toate telefoanele contului; sesiunea deschisă acum se închide la închiderea browserului. Dezactivarea blochează imediat contul.</p>
</div>
</main></body></html>
