<?php
require __DIR__ . '/auth.php';
// vanzari_preturi.php - prețurile unui articol pe site-urile cosmeticshop.md și myskin.md (fila „Preț” din aplicație).
//   GET ?sku=<articol din 1C>   răspunde JSON: {"ok":true,"sku":"...","sites":[{site, access, items:[...]}]}
//
// Site-urile nu au coduri de bare: legătura se face prin articol (vendor_code pe site = articolul din 1C).
// Codul de bare scanat se transformă în articol în aplicație, prin nomenclatorul de pe casa (db_vz_products).
//
// Sursa: vizualizarea db_site_prices din baza casa (făcută de IT; citește catalogul cosmeticshop.md și myskin.md, doar citire).
// Coloane: site, product_id, var_id (0 = produs fără variație), vendor_code, title_ru/ro, option_ru/ro, price, base_price,
// active, archive, is_in_stock, qty. Toate rândurile cu articolul, cu site-ul și opțiunea lor.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Ordinea și numele afișate ale site-urilor din coloana site.
const VZ_SITES = ['cosmeticshop' => 'cosmeticshop.md', 'myskin' => 'myskin.md'];

function out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

$sku = trim((string)($_GET['sku'] ?? ''));
if ($sku === '' || mb_strlen($sku) > 64) out(['error' => 'articol lipsă sau prea lung'], 400);

$db = casa_db();
$db->set_charset('utf8mb4');

// Titlurile de pe site sunt salvate cu entități HTML (&#39; în loc de ').
function plain(?string $s): string { return trim(html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8')); }

try {
    $st = $db->prepare("SELECT site, title_ro, title_ru, option_ro, option_ru, price, base_price, active, is_in_stock
        FROM db_site_prices WHERE vendor_code = ? AND archive = 0
        ORDER BY active DESC, is_in_stock DESC, product_id, var_id LIMIT 50");
    $st->bind_param('s', $sku);
    $st->execute();
    $res = $st->get_result();
} catch (mysqli_sql_exception $ex) {
    error_log('vanzari_preturi: ' . $ex->getMessage());
    out(['error' => 'prețurile site-urilor nu se pot citi acum'], 503);
}

$sites = [];
foreach (VZ_SITES as $key => $name) $sites[$key] = ['site' => $name, 'access' => true, 'items' => []];
while ($r = $res->fetch_assoc()) {
    $key = (string)$r['site'];
    $sites[$key] ??= ['site' => $key, 'access' => true, 'items' => []];
    $sites[$key]['items'][] = [
        'title'      => plain($r['title_ro'] !== '' ? $r['title_ro'] : $r['title_ru']),
        'variant'    => plain($r['option_ro'] !== '' ? $r['option_ro'] : $r['option_ru']),
        'price'      => (float)$r['price'],                            // prețul de pe site acum (cu reducerea site-ului)
        'base_price' => (float)$r['base_price'],                       // prețul întreg
        'active'     => (int)$r['active'] === 1,                       // afișat pe site
        'available'  => (int)$r['active'] === 1 && (int)$r['is_in_stock'] === 1,   // se poate comanda acum
    ];
}
out(['sku' => $sku, 'sites' => array_values($sites)]);
