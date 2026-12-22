<?php
require __DIR__ . '/auth.php';
// vanzari_api.php - datele aplicației de vânzări (vanzari.php). Răspunde JSON: {"ok":true,...} sau {"ok":false,"error":"..."}.
//   GET  ?a=me              utilizatorul conectat
//   GET  ?a=products        tot nomenclatorul
//   POST ?a=products_load   (admin) {items:[{code,sku,name,price,disc}], replace:bool}
//   POST ?a=product_delete  (admin) {code}
//   GET  ?a=sales           vânzările din ultimele 90 de zile (administratorul: toate; vânzătorul: ale lui)
//   POST ?a=sale_add        {client_id, date, pay, cash, items:[...]} - de câte ori s-ar trimite, se înregistrează o singură dată
//   POST ?a=sale_delete     (admin) {id} - eliminare logică (deleted_at), bonul rămâne în bază
//   GET  ?a=report_emails   adresele la care pleacă raportul zilnic
//   POST ?a=report_send     {day, count, total, xlsx (base64)} - trimite raportul Excel al zilei, numai la adresele salvate
// Tabele: db_vz_products, db_vz_sales, db_vz_sale_items, db_vz_settings, db_vz_mail_log.

date_default_timezone_set('Europe/Chisinau');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('VZ_SALES_DAYS', 90);
define('VZ_MAIL_MAX_PER_HOUR', 20);       // trimiteri pe oră pentru un utilizator
define('VZ_MAIL_MAX_BYTES', 5 * 1024 * 1024);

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
// Expeditorul: setarea mail_from din db_vz_settings; dacă lipsește, noreply@<domeniul paginii>.
function mail_from(mysqli $db): string {
    $f = setting($db, 'mail_from');
    if ($f === '') $f = 'noreply@' . preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    if (!filter_var($f, FILTER_VALIDATE_EMAIL)) fail('adresa expeditorului e greșită (setarea mail_from)', 500);
    return $f;
}
function ro_money(float $x): string { return number_format($x, 2, ',', '.'); }

switch ($a) {

case 'me':
    out(['user' => $user]);

case 'products':
    $res = $db->query('SELECT code, sku, name, price, disc FROM db_vz_products ORDER BY code');
    $list = [];
    while ($r = $res->fetch_assoc()) $list[] = ['code' => $r['code'], 'sku' => $r['sku'], 'name' => $r['name'], 'price' => (float)$r['price'], 'disc' => (float)$r['disc']];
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
        $price = num($it['price'] ?? null); $disc = num($it['disc'] ?? 0) ?? 0.0;
        if ($code === '' || $name === '') fail('rândul ' . ($n + 1) . ': lipsește codul de bare sau denumirea');
        if ($price === null || $price < 0 || $price > 9999999) fail('rândul ' . ($n + 1) . ' (' . $code . '): preț greșit');
        if ($disc < 0 || $disc > 100) fail('rândul ' . ($n + 1) . ' (' . $code . '): reducerea trebuie să fie între 0 și 100');
        $rows[$code] = [$code, str($it['sku'] ?? '', 64), $name, round($price, 2), round($disc, 2)];   // cod repetat: rămâne ultimul rând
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
        $st = $db->prepare('INSERT INTO db_vz_products (code, sku, name, price, disc, updated_by) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE sku = VALUES(sku), name = VALUES(name), price = VALUES(price), disc = VALUES(disc), updated_by = VALUES(updated_by)');
        foreach ($rows as $r) {
            [$code, $sku, $name, $price, $disc] = $r;
            $st->bind_param('sssddi', $code, $sku, $name, $price, $disc, $uid);
            $st->execute();
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        error_log('vanzari_api products_load: ' . $e->getMessage());
        fail('nomenclatorul nu s-a salvat (eroare pe server)', 500);
    }
    out(['count' => count($rows), 'removed' => $removed]);

case 'product_delete':
    if (!$isPost) fail('metodă greșită', 405);
    casa_require_admin();
    $code = str(body()['code'] ?? '', 64);
    $st = $db->prepare('DELETE FROM db_vz_products WHERE code = ?');
    $st->bind_param('s', $code);
    $st->execute();
    out(['deleted' => $st->affected_rows]);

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
    $xlsx = is_string($b['xlsx'] ?? null) ? base64_decode($b['xlsx'], true) : false;
    if ($xlsx === false || !str_starts_with($xlsx, "PK\x03\x04")) fail('fișierul Excel e greșit');
    if (strlen($xlsx) > VZ_MAIL_MAX_BYTES) fail('fișierul Excel e prea mare');
    $to = report_emails($db);
    if (!$to) fail('nu e setată nicio adresă de mail pentru raport');

    // Sumele din textul mesajului se citesc din bază, nu din ce trimite dispozitivul; vânzătorul trimite doar vânzările lui.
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

    $dayRo = $day->format('d.m.Y');
    $who = $isAdmin ? 'toți vânzătorii' : preg_replace('/[\x00-\x1F\x7F]+/', ' ', $user['name']);
    $subject = 'Raport de vânzări ' . $dayRo . ' - ' . $who;
    $text = "Raport de vânzări pentru $dayRo ($who)\n\n"
        . 'Vânzări (bonuri): ' . (int)$t['n'] . "\n"
        . 'Sumă fără reducere: ' . ro_money((float)$t['gross']) . "\n"
        . 'Reduceri: ' . ro_money((float)$t['discount']) . "\n"
        . 'Sumă cu reducere (încasat): ' . ro_money((float)$t['total']) . "\n"
        . 'Încasat numerar: ' . ro_money((float)$t['cash']) . "\n"
        . 'Încasat card: ' . ro_money((float)$t['card']) . "\n\n"
        . 'Detaliile sunt în fișierul Excel atașat.' . "\n"
        . 'Trimis din Casa de vânzări de ' . $user['name'] . ', ' . date('d.m.Y H:i') . ".\n";
    $sender = mail_from($db);
    $file = 'raport-vanzari-' . $day->format('Y-m-d') . '.xlsx';
    $bd = 'vz' . bin2hex(random_bytes(12));
    $headers = [
        'From' => mb_encode_mimeheader('Casa de vânzări', 'UTF-8', 'B') . " <$sender>",
        'MIME-Version' => '1.0',
        'Content-Type' => "multipart/mixed; boundary=\"$bd\"",
    ];
    $mime = "--$bd\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$bd\r\nContent-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet; name=\"$file\"\r\n"
        . "Content-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$file\"\r\n\r\n" . chunk_split(base64_encode($xlsx))
        . "--$bd--\r\n";
    $ok = false; $why = '';
    if (!function_exists('mail')) $why = 'funcția mail() e oprită';
    else {
        error_clear_last();
        $ok = @mail(implode(', ', $to), mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n", 9), $mime, $headers, '-f' . $sender);
        if (!$ok) $why = error_get_last()['message'] ?? 'mail() a întors false';
    }
    $toS = implode(', ', $to); $okI = $ok ? 1 : 0; $dayS = $day->format('Y-m-d'); $whyS = mb_substr($why, 0, 255);
    $st = $db->prepare('INSERT INTO db_vz_mail_log (user_id, report_day, recipients, ok, error) VALUES (?, ?, ?, ?, ?)');
    $st->bind_param('issis', $uid, $dayS, $toS, $okI, $whyS);
    $st->execute();
    if (!$ok) {
        error_log('vanzari_api report_send: ' . $why);
        fail('serverul nu a putut trimite mailul', 500);
    }
    out(['to' => $to]);

default:
    fail('acțiune necunoscută', 404);
}
