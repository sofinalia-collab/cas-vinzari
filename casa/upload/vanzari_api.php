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
// Tabele: db_vz_products, db_vz_sales, db_vz_sale_items.

date_default_timezone_set('Europe/Chisinau');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

define('VZ_SALES_DAYS', 90);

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

default:
    fail('acțiune necunoscută', 404);
}
