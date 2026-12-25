<?php
require __DIR__ . '/auth.php';
// vanzari_api.php - datele aplicației de vânzări (vanzari.php). Răspunde JSON: {"ok":true,...} sau {"ok":false,"error":"..."}.
//   GET  ?a=me              utilizatorul conectat
//   GET  ?a=products        tot nomenclatorul
//   POST ?a=products_load   (admin) {items:[{code,sku,name,price,disc}], replace:bool}
//                           disc lipsă sau null (coloana Reducere goală): produsul existent își păstrează reducerea, cel nou primește 0
//   POST ?a=disc_set        (admin) {code, disc} - reducerea în % (0-100) la un produs din nomenclator
//   POST ?a=product_delete  (admin) {code}
//   GET  ?a=photo&code=...  poza încărcată din aplicație pentru un produs
//   POST ?a=quick_set       (admin) {code, on:bool} - pune / scoate produsul din „Produse rapide”
//   POST ?a=photo_save      (admin) {code, data} - poza produsului, JPEG în base64 (micșorată de aplicație)
//   GET  ?a=sales           vânzările din ultimele 90 de zile (administratorul: toate; vânzătorul: ale lui)
//   POST ?a=sale_add        {client_id, date, pay, cash, items:[...]} - de câte ori s-ar trimite, se înregistrează o singură dată
//   POST ?a=sale_delete     (admin) {id} - eliminare logică (deleted_at), bonul rămâne în bază
//   GET  ?a=report_emails   adresele la care pleacă raportul zilnic
//   POST ?a=report_send     {day, count, total} - trimite raportul zilei (tabel în mesaj + link spre fișierul Excel), numai la adresele salvate
// Tabele: db_vz_products, db_vz_sales, db_vz_sale_items, db_vz_settings, db_vz_mail_log, db_vz_quick.

date_default_timezone_set('Europe/Chisinau');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('VZ_SALES_DAYS', 90);
define('VZ_PHOTO_MAX', 400 * 1024);         // mărimea maximă a unei poze încărcate
define('VZ_MAIL_MAX_PER_HOUR', 20);       // trimiteri pe oră pentru un utilizator
define('VZ_APP_URL', 'https://casa.sofinalia.md/');

function out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}
function fail(string $error, int $code = 400): never { out(['error' => $error], $code); }

function body(): array {
    $j = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($j)) fail('date lipsă sau greșite');
    return $j;
}
function str(mixed $v, int $max): string { return mb_substr(trim(is_scalar($v) ? (string)$v : ''), 0, $max); }
function num(mixed $v): ?float {
    if (is_int($v) || is_float($v)) return is_finite((float)$v) ? (float)$v : null;
    if (is_string($v) && is_numeric(str_replace(',', '.', trim($v)))) return (float)str_replace(',', '.', trim($v));
    return null;
}
function cents(float $x): int { return (int)round($x * 100); }
function money(int $c): string { return number_format($c / 100, 2, '.', ''); }
// La fel ca în aplicație: prețul final = preț × (100 − reducere) / 100, rotunjit la bani.
function unit_price(float $price, float $disc): float { return round($price * (100 - $disc)) / 100; }

$user = casa_user();
$db = casa_db();
$db->set_charset('utf8mb4');
$a = (string)($_GET['a'] ?? '');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
// Protecție CSRF: scrierile vin doar din aplicație (antetul de mai jos nu poate fi trimis de pe alt site).
if ($isPost && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') fail('cerere respinsă', 403);

function sales_json(mysqli $db, string $where, string $types, array $params): array {
    $st = $db->prepare("SELECT s.id, s.client_id, s.user_id, s.seller_name, s.sold_at, s.pay, s.cash, s.card, s.gross, s.discount, s.total, s.deleted_at
        FROM db_vz_sales s WHERE $where ORDER BY s.id");
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    $sales = []; $ids = [];
    while ($r = $res->fetch_assoc()) {
        $id = (int)$r['id'];
        $sales[$id] = [
            'id' => $id, 'client_id' => $r['client_id'], 'user_id' => (int)$r['user_id'], 'seller' => $r['seller_name'],
            'date' => (new DateTime($r['sold_at']))->format(DATE_ATOM), 'pay' => $r['pay'],
            'cash' => $r['pay'] === 'mixt' ? (float)$r['cash'] : null,
            'gross' => (float)$r['gross'], 'discount' => (float)$r['discount'], 'total' => (float)$r['total'],
            'deleted' => $r['deleted_at'] ? (new DateTime($r['deleted_at']))->format(DATE_ATOM) : null,
            'items' => [],
        ];
        $ids[] = $id;
    }
    foreach (array_chunk($ids, 1000) as $chunk) {
        $in = implode(',', array_map('intval', $chunk));
        $res = $db->query("SELECT sale_id, sku, code, name, qty, price, disc, unit FROM db_vz_sale_items WHERE sale_id IN ($in) ORDER BY id");
        while ($i = $res->fetch_assoc()) {
            $sales[(int)$i['sale_id']]['items'][] = ['sku' => $i['sku'], 'code' => $i['code'], 'name' => $i['name'], 'qty' => (int)$i['qty'],
                'price' => (float)$i['price'], 'disc' => (float)$i['disc'], 'unit' => (float)$i['unit']];
        }
    }
    return array_values($sales);
}

// ---------- raportul pe mail ----------
function setting(mysqli $db, string $name): string {
    $st = $db->prepare('SELECT value FROM db_vz_settings WHERE name = ?');
    $st->bind_param('s', $name);
    $st->execute();
    return (string)($st->get_result()->fetch_row()[0] ?? '');
}
// Destinatarul e fix: setarea report_emails din db_vz_settings (nu se schimbă din aplicație și nu se scrie în cod).
function report_emails(mysqli $db): array { return array_values(array_filter(explode(',', setting($db, 'report_emails')))); }
function ro_money(float $x): string { return number_format($x, 2, ',', ' '); }
// Mesajul e în rusă (regula casa: scrisorile interne sunt în rusă). Doar stiluri inline: clienții de mail taie restul.
// casa_mail() nu are atașamente: raportul e tabel în mesaj, iar fișierul Excel se descarcă din aplicație, după intrare.
function report_html(string $day, string $dayRo, string $who, string $sender, array $t, array $prods): string {
    $td = 'padding:6px 8px;border-bottom:1px solid #e2e5e1;'; $n = $td . 'text-align:right;white-space:nowrap;';
    $sum = '';
    foreach (['Продажи (чеки)' => (string)(int)$t['n'], 'Сумма без скидки' => ro_money((float)$t['gross']), 'Скидки' => ro_money((float)$t['discount']),
              'Сумма со скидкой (получено)' => ro_money((float)$t['total']), 'Наличные' => ro_money((float)$t['cash']), 'Карта' => ro_money((float)$t['card'])] as $k => $v)
        $sum .= "<tr><td style=\"$td\">$k</td><td style=\"{$n}font-weight:bold\">$v</td></tr>";
    $rows = '';
    foreach ($prods as $p)
        $rows .= "<tr><td style=\"$td\">" . casa_h($p['sku']) . "</td><td style=\"$td\">" . casa_h($p['code']) . "</td><td style=\"$td\">" . casa_h($p['name'])
            . "</td><td style=\"$n\">" . (int)$p['qty'] . "</td><td style=\"$n\">" . ro_money((float)$p['gross']) . "</td><td style=\"$n\">"
            . ro_money((float)$p['gross'] - (float)$p['net']) . "</td><td style=\"$n\">" . ro_money((float)$p['net']) . '</td></tr>';
    $head = '';
    foreach (['Артикул', 'Штрихкод', 'Наименование', 'Кол-во', 'Без скидки', 'Скидка', 'Со скидкой'] as $i => $x)
        $head .= '<th style="' . ($i < 3 ? $td . 'text-align:left' : $n) . '">' . $x . '</th>';
    return '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1d2421">'
        . "<h2 style=\"margin:0 0 4px;font-size:20px\">Отчёт о продажах за $dayRo</h2><p style=\"margin:0 0 12px\">" . casa_h($who) . '. Суммы в леях.</p>'
        . "<table style=\"border-collapse:collapse;margin-bottom:16px\">$sum</table>"
        . '<p style="margin:0 0 16px"><a href="' . VZ_APP_URL . '?raport=' . $day . '" style="color:#1f6f5c;font-weight:bold">Открыть отчёт в приложении и скачать Excel</a></p>'
        . "<table style=\"border-collapse:collapse;font-size:13px\"><tr>$head</tr>$rows</table>"
        . '<p style="color:#6b7570;font-size:12px;margin-top:16px">Отправил(а): ' . casa_h($sender) . ', ' . date('d.m.Y H:i') . '. На это письмо отвечать не нужно.</p></div>';
}

// ---------- produse rapide ----------
// Pozele și lista stau separat de nomenclator (db_vz_quick), ca să rămână după un import Excel nou.
function photo_url(string $code, string $hash): string { return 'vanzari_api.php?a=photo&code=' . rawurlencode($code) . '&v=' . $hash; }
function known_code(mysqli $db, mixed $v): string {
    $code = str($v, 64);
    $st = $db->prepare('SELECT code FROM db_vz_products WHERE code = ?');
    $st->bind_param('s', $code);
    $st->execute();
    $r = $st->get_result()->fetch_row();
    if (!$r) fail('produsul nu există în nomenclator', 404);
    return $r[0];
}

switch ($a) {

case 'me':
    out(['user' => $user]);

case 'products':
    $res = $db->query('SELECT p.code, p.sku, p.name, p.price, p.disc, q.pos, q.photo, q.photo_hash
        FROM db_vz_products p LEFT JOIN db_vz_quick q ON q.code = p.code ORDER BY p.code');
    $list = [];
    while ($r = $res->fetch_assoc()) $list[] = ['code' => $r['code'], 'sku' => $r['sku'], 'name' => $r['name'], 'price' => (float)$r['price'], 'disc' => (float)$r['disc'],
        'quick' => (int)$r['pos'], 'photo' => $r['photo_hash'] ? photo_url($r['code'], $r['photo_hash']) : (string)$r['photo']];
    out(['products' => $list]);

case 'products_load':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $b = body();
    $items = $b['items'] ?? null;
    if (!is_array($items) || !$items) fail('lista de produse e goală');
    if (count($items) > 50000) fail('prea multe produse într-o încărcare (maxim 50000)');
    $rows = [];
    foreach ($items as $n => $it) {
        if (!is_array($it)) fail('rândul ' . ($n + 1) . ' e greșit');
        $code = str($it['code'] ?? '', 64); $name = str($it['name'] ?? '', 255);
        $price = num($it['price'] ?? null); $disc = num($it['disc'] ?? null);
        if ($code === '' || $name === '') fail('rândul ' . ($n + 1) . ': lipsește codul de bare sau denumirea');
        if ($price === null || $price < 0 || $price > 9999999) fail('rândul ' . ($n + 1) . ' (' . $code . '): preț greșit');
        if ($disc !== null && ($disc < 0 || $disc > 100)) fail('rândul ' . ($n + 1) . ' (' . $code . '): reducerea trebuie să fie între 0 și 100');
        $rows[$code] = [$code, str($it['sku'] ?? '', 64), $name, round($price, 2), $disc === null ? null : round($disc, 2)];   // cod repetat: rămâne ultimul rând
    }
    $uid = $user['id'];
    $db->begin_transaction();
    try {
        $removed = 0;
        if (!empty($b['replace'])) {   // „Înlocuiește tot catalogul”: scoatem codurile care nu mai sunt în fișier
            $old = array_column($db->query('SELECT code FROM db_vz_products')->fetch_all(), 0);
            $gone = array_values(array_filter($old, fn($c) => !isset($rows[$c])));
            foreach (array_chunk($gone, 500) as $chunk) {
                $del = $db->prepare('DELETE FROM db_vz_products WHERE code IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')');
                $del->bind_param(str_repeat('s', count($chunk)), ...$chunk);
                $del->execute();
                $removed += $del->affected_rows;
            }
        }
        $st = $db->prepare('INSERT INTO db_vz_products (code, sku, name, price, disc, updated_by) VALUES (?, ?, ?, ?, COALESCE(?, 0), ?)
            ON DUPLICATE KEY UPDATE sku = VALUES(sku), name = VALUES(name), price = VALUES(price), disc = COALESCE(?, disc), updated_by = VALUES(updated_by)');
        foreach ($rows as $r) {
            [$code, $sku, $name, $price, $disc] = $r;
            $st->bind_param('sssddid', $code, $sku, $name, $price, $disc, $uid, $disc);
            $st->execute();
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        error_log('vanzari_api products_load: ' . $e->getMessage());
        fail('nomenclatorul nu s-a salvat (eroare pe server)', 500);
    }
    out(['count' => count($rows), 'removed' => $removed]);

case 'disc_set':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $b = body();
    $code = known_code($db, $b['code'] ?? '');
    $disc = num($b['disc'] ?? null);
    if ($disc === null || $disc < 0 || $disc > 100) fail('reducerea trebuie să fie între 0 și 100');
    $disc = round($disc, 2); $uid = $user['id'];
    $st = $db->prepare('UPDATE db_vz_products SET disc = ?, updated_by = ? WHERE code = ?');
    $st->bind_param('dis', $disc, $uid, $code);
    $st->execute();
    out(['disc' => $disc]);

case 'product_delete':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $code = str(body()['code'] ?? '', 64);
    $st = $db->prepare('DELETE FROM db_vz_products WHERE code = ?');
    $st->bind_param('s', $code);
    $st->execute();
    out(['deleted' => $st->affected_rows]);

case 'quick_set':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $b = body();
    $code = known_code($db, $b['code'] ?? '');
    $uid = $user['id']; $pos = 0;
    if (!empty($b['on'])) {   // produsul nou se pune la sfârșitul listei; unul deja în listă își păstrează locul
        $st = $db->prepare('SELECT pos FROM db_vz_quick WHERE code = ?');
        $st->bind_param('s', $code);
        $st->execute();
        $pos = (int)($st->get_result()->fetch_row()[0] ?? 0) ?: 1 + (int)$db->query('SELECT COALESCE(MAX(pos), 0) FROM db_vz_quick')->fetch_row()[0];
    }
    $st = $db->prepare('INSERT INTO db_vz_quick (code, pos, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE pos = VALUES(pos), updated_by = VALUES(updated_by)');
    $st->bind_param('sii', $code, $pos, $uid);
    $st->execute();
    out(['quick' => $pos]);

case 'photo_save':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $b = body();
    $code = known_code($db, $b['code'] ?? '');
    $bin = is_string($b['data'] ?? null) ? base64_decode($b['data'], true) : false;
    if ($bin === false || $bin === '') fail('poza lipsește sau e greșită');
    if (strlen($bin) > VZ_PHOTO_MAX) fail('poza e prea mare');
    $info = @getimagesizefromstring($bin);
    if (!$info || $info[2] !== IMAGETYPE_JPEG) fail('fișierul nu e o poză JPEG');
    $hash = md5($bin); $uid = $user['id'];
    $st = $db->prepare('INSERT INTO db_vz_quick (code, photo_hash, photo_data, updated_by) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE photo_hash = VALUES(photo_hash), photo_data = VALUES(photo_data), updated_by = VALUES(updated_by)');
    $st->bind_param('sssi', $code, $hash, $bin, $uid);
    $st->execute();
    out(['photo' => photo_url($code, $hash)]);

case 'photo':
    $code = str($_GET['code'] ?? '', 64);
    $st = $db->prepare("SELECT photo_data FROM db_vz_quick WHERE code = ? AND photo_hash <> ''");
    $st->bind_param('s', $code);
    $st->execute();
    $bin = $st->get_result()->fetch_row()[0] ?? null;
    if ($bin === null) fail('poza nu există', 404);
    header('Content-Type: image/jpeg');
    header('X-Content-Type-Options: nosniff');
    header_remove('Pragma'); header_remove('Expires');
    header('Cache-Control: private, max-age=31536000, immutable');   // adresa conține amprenta pozei: o poză nouă are altă adresă
    header('Content-Length: ' . strlen($bin));
    echo $bin;
    exit;

case 'sales':
    $since = date('Y-m-d 00:00:00', time() - VZ_SALES_DAYS * 86400);
    if ($user['role'] === 'admin') out(['sales' => sales_json($db, 's.sold_at >= ?', 's', [$since])]);
    $uid = $user['id'];
    out(['sales' => sales_json($db, 's.sold_at >= ? AND s.user_id = ?', 'si', [$since, $uid])]);

case 'sale_add':
    if (!$isPost) fail('metodă greșită', 405);
    $b = body();
    $cid = str($b['client_id'] ?? '', 64);
    if (!preg_match('/^[A-Za-z0-9-]{8,64}$/', $cid)) fail('client_id lipsă');
    $uid = $user['id'];

    // trimisă deja (ex. răspunsul anterior s-a pierdut): întoarcem vânzarea existentă, fără dublare
    $find = function () use ($db, $cid) { $r = sales_json($db, 's.client_id = ?', 's', [$cid]); return $r[0] ?? null; };
    if ($ex = $find()) out(['sale' => $ex, 'duplicate' => true]);

    try { $dt = new DateTime(str($b['date'] ?? '', 40)); } catch (Throwable $e) { fail('data vânzării e greșită'); }
    $dt->setTimezone(new DateTimeZone('Europe/Chisinau'));
    if ($dt->getTimestamp() > time() + 86400) fail('data vânzării e în viitor (verifică ceasul dispozitivului)');
    $soldAt = $dt->format('Y-m-d H:i:s');

    $pay = (string)($b['pay'] ?? '');
    if (!in_array($pay, ['numerar', 'card', 'mixt'], true)) fail('metoda de plată e greșită');
    $items = $b['items'] ?? null;
    if (!is_array($items) || !$items || count($items) > 500) fail('bonul nu are produse');
    // Sumele se recalculează din rânduri, la fel ca în aplicație (în bani, fără erori de rotunjire).
    $lines = []; $grossC = 0; $totalC = 0; $qtySum = 0;
    foreach ($items as $it) {
        if (!is_array($it)) fail('rând de bon greșit');
        $qty = (int)($it['qty'] ?? 0); $price = num($it['price'] ?? null); $disc = num($it['disc'] ?? 0) ?? 0.0;
        $code = str($it['code'] ?? '', 64); $name = str($it['name'] ?? '', 255);
        if ($qty <= 0 || $qty > 100000 || $price === null || $price < 0 || $disc < 0 || $disc > 100 || $code === '' || $name === '') fail('rând de bon greșit: ' . $code);
        $unit = num($it['unit'] ?? null) ?? unit_price($price, $disc);
        if ($unit < 0 || $unit > $price + 0.005) fail('preț final greșit la ' . $code);
        $grossC += cents($price) * $qty; $totalC += cents($unit) * $qty; $qtySum += $qty;
        $lines[] = [$code, str($it['sku'] ?? '', 64), $name, $qty, round($price, 2), round($disc, 2), round($unit, 2)];
    }
    if ($pay === 'mixt') {
        $cash = num($b['cash'] ?? null);
        if ($cash === null || cents($cash) <= 0 || cents($cash) >= $totalC) fail('plata mixtă: suma în numerar e greșită');
        $cashC = cents($cash); $cardC = $totalC - $cashC;
    } elseif ($pay === 'card') { $cashC = 0; $cardC = $totalC; }
    else { $cashC = $totalC; $cardC = 0; }
    $gross = money($grossC); $total = money($totalC); $discount = money($grossC - $totalC); $cashS = money($cashC); $cardS = money($cardC);
    $seller = mb_substr($user['name'], 0, 100); $nItems = count($lines);

    $db->begin_transaction();
    try {
        $st = $db->prepare('INSERT INTO db_vz_sales (client_id, user_id, seller_name, sold_at, pay, cash, card, gross, discount, total, items_count, qty_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->bind_param('sissssssssii', $cid, $uid, $seller, $soldAt, $pay, $cashS, $cardS, $gross, $discount, $total, $nItems, $qtySum);
        $st->execute();
        $sid = (int)$db->insert_id;
        $st = $db->prepare('INSERT INTO db_vz_sale_items (sale_id, code, sku, name, qty, price, disc, unit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($lines as $l) {
            [$code, $sku, $name, $qty, $price, $disc, $unit] = $l;
            $st->bind_param('isssiddd', $sid, $code, $sku, $name, $qty, $price, $disc, $unit);
            $st->execute();
        }
        $db->commit();
    } catch (mysqli_sql_exception $e) {
        $db->rollback();
        if ($e->getCode() === 1062 && ($ex = $find())) out(['sale' => $ex, 'duplicate' => true]);   // trimisă în paralel
        error_log('vanzari_api sale_add: ' . $e->getMessage());
        fail('vânzarea nu s-a salvat (eroare pe server)', 500);
    }
    out(['sale' => $find()]);

case 'sale_delete':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $id = (int)(body()['id'] ?? 0);
    $uid = $user['id'];
    $now = date('Y-m-d H:i:s');
    $st = $db->prepare('UPDATE db_vz_sales SET deleted_at = ?, deleted_by = ? WHERE id = ? AND deleted_at IS NULL');
    $st->bind_param('sii', $now, $uid, $id);
    $st->execute();
    $st = $db->prepare('SELECT deleted_at FROM db_vz_sales WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if (!$r || !$r['deleted_at']) fail('bonul nu există', 404);
    out(['deleted' => (new DateTime($r['deleted_at']))->format(DATE_ATOM)]);

case 'report_emails':
    out(['emails' => report_emails($db)]);

case 'report_send':
    if (!$isPost) fail('metodă greșită', 405);
    $b = body();
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', str($b['day'] ?? '', 10));
    if (!$day || $day->format('Y-m-d') !== ($b['day'] ?? '')) fail('ziua raportului e greșită');
    $to = report_emails($db);
    if (!$to) fail('nu e setată nicio adresă de mail pentru raport');

    // Raportul din mesaj se citește din bază, nu din ce trimite dispozitivul; vânzătorul trimite doar vânzările lui.
    $isAdmin = $user['role'] === 'admin'; $uid = $user['id'];
    $from = $day->format('Y-m-d 00:00:00'); $till = $day->modify('+1 day')->format('Y-m-d 00:00:00');
    $st = $db->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(gross),0) AS gross, COALESCE(SUM(discount),0) AS discount, COALESCE(SUM(total),0) AS total,
        COALESCE(SUM(cash),0) AS cash, COALESCE(SUM(card),0) AS card FROM db_vz_sales
        WHERE sold_at >= ? AND sold_at < ? AND deleted_at IS NULL AND (? = 1 OR user_id = ?)');
    $all = $isAdmin ? 1 : 0;
    $st->bind_param('ssii', $from, $till, $all, $uid);
    $st->execute();
    $t = $st->get_result()->fetch_assoc();
    if ((int)$t['n'] === 0) fail('nicio vânzare în ziua aleasă');
    if ((int)$t['n'] !== (int)($b['count'] ?? -1) || cents((float)$t['total']) !== cents(num($b['total'] ?? null) ?? -1.0))
        fail('vânzările s-au schimbat între timp; apasă încă o dată', 409);

    $st = $db->prepare('SELECT COUNT(*) FROM db_vz_mail_log WHERE user_id = ? AND created > NOW() - INTERVAL 1 HOUR');
    $st->bind_param('i', $uid);
    $st->execute();
    if ((int)$st->get_result()->fetch_row()[0] >= VZ_MAIL_MAX_PER_HOUR) fail('prea multe trimiteri într-o oră; încearcă mai târziu', 429);

    $st = $db->prepare('SELECT MAX(i.sku) AS sku, i.code, MAX(i.name) AS name, SUM(i.qty) AS qty, SUM(i.price * i.qty) AS gross, SUM(i.unit * i.qty) AS net
        FROM db_vz_sale_items i JOIN db_vz_sales s ON s.id = i.sale_id
        WHERE s.sold_at >= ? AND s.sold_at < ? AND s.deleted_at IS NULL AND (? = 1 OR s.user_id = ?) GROUP BY i.code ORDER BY net DESC');
    $st->bind_param('ssii', $from, $till, $all, $uid);
    $st->execute();
    $prods = $st->get_result()->fetch_all(MYSQLI_ASSOC);

    $dayS = $day->format('Y-m-d'); $dayRo = $day->format('d.m.Y');
    $name = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $user['name']);
    $who = $isAdmin ? 'Все продавцы' : 'Продавец: ' . $name;
    $subject = "Отчёт о продажах $dayRo - " . ($isAdmin ? 'все продавцы' : $name);
    $html = report_html($dayS, $dayRo, $who, $name, $t, $prods);

    // Trimiterea e cea a serverului: casa_mail() din _core/mail.php (SMTP-ul companiei). Fără repetare automată la eroare.
    $lib = __DIR__ . '/_core/mail.php'; $failed = [];
    foreach ($to as $addr) {
        $ok = false; $why = '';
        try {
            if (!is_file($lib)) throw new RuntimeException('lipsește _core/mail.php');
            require_once $lib;
            $ok = casa_mail($addr, $subject, $html) === true;
            if (!$ok) $why = 'casa_mail() a întors false';
        } catch (Throwable $e) { $why = $e->getMessage(); }
        if (!$ok) { $failed[] = $addr; error_log('vanzari_api report_send: ' . $why); }
        $okI = $ok ? 1 : 0; $whyS = mb_substr($why, 0, 255); $subS = mb_substr($subject, 0, 190);
        $st = $db->prepare('INSERT INTO db_vz_mail_log (user_id, report_day, recipients, subject, ok, error) VALUES (?, ?, ?, ?, ?, ?)');
        $st->bind_param('isssis', $uid, $dayS, $addr, $subS, $okI, $whyS);
        $st->execute();
    }
    if ($failed) fail('mesajul nu a plecat la ' . implode(', ', $failed) . ' (eroare la serverul de mail)', 500);
    out(['to' => $to]);

default:
    fail('acțiune necunoscută', 404);
}
