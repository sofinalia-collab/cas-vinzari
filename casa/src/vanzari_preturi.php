<?php
require __DIR__ . '/auth.php';
// vanzari_preturi.php - prețurile unui articol pe site-urile cosmeticshop.md și myskin.md (fila „Preț” din aplicație).
//   GET ?sku=<articol>&code=<cod de bare>   (cel puțin unul) răspunde JSON:
//       {"ok":true, "by":"articol"|"6"|"7"|"8"|null, "sites":[{site, access, items:[{vendor_code, by, title, variant, price, ...}]}]}
//
// Site-urile nu au coduri de bare. Ordinea căutării (regula lui Lilian, 22.12.2026):
//   1. articolul din nomenclatorul casei, potrivire exactă, dacă există și diferă de codul de bare;
//   2. altfel, din codul de bare (12-14 cifre): ultimele 6 cifre, apoi ultimele 7, apoi ultimele 8, ca articol exact.
//      Se ia primul pas care găsește ceva; potrivirile de la pașii următori se arată și ele, marcate, ca vânzătorul
//      să vadă dacă 6 cifre au nimerit alt produs.
//
// Sursa: vizualizarea db_site_prices din baza casa (făcută de IT; citește catalogul cosmeticshop.md și myskin.md, doar citire).
// Coloane: site, product_id, var_id (0 = produs fără variație), vendor_code, title_ru/ro, option_ru/ro, price, base_price,
// active, archive, is_in_stock, qty.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Ordinea și numele afișate ale site-urilor din coloana site.
const VZ_SITES = ['cosmeticshop' => 'cosmeticshop.md', 'myskin' => 'myskin.md'];

function out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

$sku  = trim((string)($_GET['sku'] ?? ''));
$code = trim((string)($_GET['code'] ?? ''));
if (($sku === '' && $code === '') || mb_strlen($sku) > 64 || mb_strlen($code) > 64) out(['error' => 'articol sau cod lipsă'], 400);

// Pașii căutării: [eticheta, articolul căutat], în ordinea regulii.
$steps = [];
if ($sku !== '' && $sku !== $code) $steps[] = ['articol', $sku];
if (preg_match('/^\d{12,14}$/', $code)) foreach ([6, 7, 8] as $n) $steps[] = [(string)$n, substr($code, -$n)];
elseif ($code !== '' && $sku === '') $steps[] = ['articol', $code];
elseif ($sku !== '' && $sku === $code) $steps[] = ['articol', $sku];

$db = casa_db();
$db->set_charset('utf8mb4');

// Titlurile de pe site sunt salvate cu entități HTML (&#39; în loc de ').
function plain(?string $s): string { return trim(html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8')); }

$found = [];   // eticheta pasului => rânduri
try {
    $st = $db->prepare("SELECT site, vendor_code, title_ro, title_ru, option_ro, option_ru, price, base_price, active, is_in_stock
        FROM db_site_prices WHERE vendor_code = ? AND archive = 0
        ORDER BY active DESC, is_in_stock DESC, product_id, var_id LIMIT 50");
    foreach ($steps as [$by, $vc]) {
        $st->bind_param('s', $vc);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        if ($rows) $found[$by] = $rows;
        if ($by === 'articol' && $rows) break;      // articolul exact din nomenclator e sigur: nu mai căutăm după cifre
    }
} catch (mysqli_sql_exception $ex) {
    error_log('vanzari_preturi: ' . $ex->getMessage());
    out(['error' => 'prețurile site-urilor nu se pot citi acum'], 503);
}

$sites = [];
foreach (VZ_SITES as $key => $name) $sites[$key] = ['site' => $name, 'access' => true, 'items' => []];
foreach ($found as $by => $rows) foreach ($rows as $r) {
    $key = (string)$r['site'];
    $sites[$key] ??= ['site' => $key, 'access' => true, 'items' => []];
    $sites[$key]['items'][] = [
        'vendor_code' => $r['vendor_code'],
        'by'          => (string)$by,                                    // articol / 6 / 7 / 8 (ultimele cifre ale codului de bare)
        'title'       => plain($r['title_ro'] !== '' ? $r['title_ro'] : $r['title_ru']),
        'variant'     => plain($r['option_ro'] !== '' ? $r['option_ro'] : $r['option_ru']),
        'price'       => (float)$r['price'],                             // prețul de pe site acum (cu reducerea site-ului)
        'base_price'  => (float)$r['base_price'],                        // prețul întreg
        'active'      => (int)$r['active'] === 1,                        // afișat pe site
        'available'   => (int)$r['active'] === 1 && (int)$r['is_in_stock'] === 1,   // se poate comanda acum
    ];
}
out(['by' => $found ? (string)array_key_first($found) : null, 'tried' => array_map(fn($x) => ['by' => $x[0], 'vendor_code' => $x[1]], $steps),
     'sites' => array_values($sites)]);
