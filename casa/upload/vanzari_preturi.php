<?php
require __DIR__ . '/auth.php';
// vanzari_preturi.php - prețurile unui articol pe site-urile cosmeticshop.md și myskin.md (fila „Preț” din aplicație).
//   GET ?sku=<articol din 1C>   răspunde JSON: {"ok":true,"sku":"...","sites":[{site, access, items:[...]}]}
//
// Site-urile nu au coduri de bare: legătura se face prin articol (vendor_code pe site = articolul din 1C).
// Codul de bare scanat se transformă în articol în aplicație, prin nomenclatorul de pe casa (db_vz_products).
//
// Citește direct bazele site-urilor, care sunt pe același server MySQL ca baza casa, prin legătura casa_db().
// Are nevoie de drept SELECT pentru utilizatorul bazei casa pe tabelele de mai jos (îl dă Semion, IT).
// Fără acest drept răspunde pentru site-ul respectiv "access":false, iar aplicația arată „fără acces”.
// Doar citire; nu scrie nimic în bazele site-urilor.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const VZ_SITES = [
    ['site' => 'cosmeticshop.md', 'db' => 'beautystore_cosmetic'],
    ['site' => 'myskin.md',       'db' => 'beautystore_myskin'],
];

function out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

$sku = trim((string)($_GET['sku'] ?? ''));
if ($sku === '' || mb_strlen($sku) > 64) out(['error' => 'articol lipsă sau prea lung'], 400);

$db = casa_db();
$db->set_charset('utf8mb4');

// Titlurile de pe site sunt salvate cu entități HTML (&#38; în loc de &).
function plain(?string $s): string { return trim(html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8')); }

// La site, „disponibil la comandă”: produs activ, în stoc, nu doar cadou; la variație: variația activă și cu stoc >= minimul produsului.
function site_items(mysqli $db, string $base, string $sku): array {
    $p = "`$base`.db_catalog_products";
    $v = "`$base`.db_catalog_products_variations";
    $e = "`$base`.db_catalog_products_attributes_elements";
    $sql = "
        SELECT p.id, '' AS var_id, p.vendor_code, p.title_ro, p.title_ru, '' AS variant, p.price, p.base_price,
               p.active, p.archive, (p.active = 1 AND p.is_in_stock = 1 AND p.only_gift = 0 AND p.stock <> 0) AS available
        FROM $p p
        WHERE p.vendor_code = ? AND p.archive = 0
        UNION ALL
        SELECT p.id, v.id, v.vendor_code, p.title_ro, p.title_ru, COALESCE(e.title_ro, e.title_ru, ''), v.price, v.base_price,
               (p.active = 1 AND v.active = 1), p.archive,
               (p.active = 1 AND v.active = 1 AND p.is_in_stock = 1 AND p.only_gift = 0 AND v.qty > 0 AND v.qty >= p.min_stock)
        FROM $v v
        JOIN $p p ON p.id = v.product_id
        LEFT JOIN $e e ON e.id = v.attr_elem_id
        WHERE v.vendor_code = ? AND p.archive = 0
        ORDER BY active DESC, available DESC
        LIMIT 20";
    $st = $db->prepare($sql);
    $st->bind_param('ss', $sku, $sku);
    $st->execute();
    $res = $st->get_result();
    $items = [];
    while ($r = $res->fetch_assoc()) {
        $items[] = [
            'title'      => plain($r['title_ro'] !== '' ? $r['title_ro'] : $r['title_ru']),
            'variant'    => plain($r['variant']),
            'price'      => (float)$r['price'],                  // prețul de pe site acum (cu reducerea site-ului)
            'base_price' => (float)$r['base_price'],             // prețul întreg
            'active'     => (bool)$r['active'],                  // afișat pe site
            'available'  => (bool)$r['available'],               // se poate comanda acum
        ];
    }
    return $items;
}

$sites = [];
foreach (VZ_SITES as $s) {
    $row = ['site' => $s['site'], 'access' => true, 'items' => []];
    try {
        $row['items'] = site_items($db, $s['db'], $sku);
    } catch (mysqli_sql_exception $ex) {
        // 1142/1143/1044: lipsește dreptul SELECT; 1146: tabel inexistent. Detaliile tehnice nu ajung în aplicație.
        $row['access'] = false;
        if (!in_array($ex->getCode(), [1044, 1142, 1143, 1146], true)) error_log('vanzari_preturi ' . $s['site'] . ': ' . $ex->getMessage());
    }
    $sites[] = $row;
}
out(['sku' => $sku, 'sites' => $sites]);
