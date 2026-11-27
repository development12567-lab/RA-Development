<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
verify_csrf();

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$cartRaw = (string)($_POST['cart'] ?? '');
$cart = json_decode($cartRaw, true);

if (strlen($name) < 2 || strlen($name) > 90 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_array($cart) || !$cart || count($cart) > 30) {
    http_response_code(400);
    exit('Controleer je gegevens en winkelwagen. <a href="index.php">Terug naar de webshop</a>');
}

$products = read_data('products', []);
$items = [];
$total = 0.0;
foreach ($cart as $entry) {
    if (!is_array($entry)) continue;
    $id = (string)($entry['id'] ?? '');
    $qty = max(1, min(5, (int)($entry['qty'] ?? 1)));
    if (!isset($products[$id])) continue;
    $p = $products[$id];
    $items[] = ['id'=>$id,'name'=>(string)$p['name'],'price'=>(float)$p['price'],'qty'=>$qty,'download'=>(string)$p['download']];
    $total += (float)$p['price'] * $qty;
}
if (!$items || $total > 100000) {
    http_response_code(400);
    exit('Je winkelwagen is ongeldig of bevat geen beschikbare producten. <a href="index.php">Terug</a>');
}

$orderId = strtoupper(bin2hex(random_bytes(4)));
$order = [
    'id'=>$orderId,
    'date'=>date('Y-m-d H:i:s'),
    'name'=>$name,
    'email'=>$email,
    'items'=>$items,
    'total'=>round($total, 2),
    'email_status'=>'Bestelling ontvangen'
];
$orders = read_data('orders', []);
$orders[] = $order;
if (!write_data('orders', $orders)) {
    http_response_code(500);
    exit('Opslaan van je bestelling is mislukt. Neem contact op met support.');
}

$rows = '';
foreach ($items as $item) {
    $rows .= '<tr><td>' . e($item['name']) . ' × ' . (int)$item['qty'] . '</td><td>' . e(money($item['price'] * $item['qty'])) . '</td></tr>';
}
$customerHtml = '<h2>Bedankt voor je bestelling bij RA Development</h2><p>Hoi ' . e($name) . ', we hebben je bestelverzoek ontvangen.</p><p>Ordernummer: <strong>#' . e($orderId) . '</strong></p><table>' . $rows . '</table><p><strong>Totaal: ' . e(money($total)) . '</strong></p><p>Dit is nog geen betalingsbevestiging. We nemen contact met je op over de betaling en levering.</p>';
$adminEmail = SITE_EMAIL;
$customerSent = send_order_email($email, 'Bestelling ontvangen #' . $orderId, $customerHtml);
$adminSent = false;
if ($adminEmail) {
    $adminHtml = '<h2>Nieuwe bestelling #' . e($orderId) . '</h2><p>' . e($name) . ' — ' . e($email) . '</p><table>' . $rows . '</table><p>Totaal: ' . e(money($total)) . '</p>';
    $adminSent = send_order_email($adminEmail, 'Nieuwe bestelling #' . $orderId, $adminHtml);
}
$order['email_status'] = $customerSent ? 'Bevestiging verzonden' : 'E-mail niet geconfigureerd / mislukt';
$orders[count($orders)-1] = $order;
write_data('orders', $orders);
?>
<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bestelling ontvangen — RA Development</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="setup-body"><main class="setup-card"><a class="brand" href="index.php"><span class="brand-mark">RA</span><span>RA <b>DEVELOPMENT</b></span></a><p class="eyebrow">BESTELVERZOEK ONTVANGEN</p><h1>Bedankt, <?= e($name) ?>.</h1><p>Je bestelverzoek <strong>#<?= e($orderId) ?></strong> is opgeslagen. Totaal: <strong><?= e(money($total)) ?></strong>.</p>
<?php if ($customerSent): ?><div class="notice success">Er is een bevestigingsmail naar je verzonden.</div><?php else: ?><div class="notice error">Je bestelling is opgeslagen, maar de e-mail kon niet worden verzonden. De beheerder moet de mailinstellingen controleren.</div><?php endif; ?>
<p>Dit is geen betaalbevestiging. Je ontvangt de download pas nadat de betaling en bestelling zijn gecontroleerd.</p><a class="button button-primary" href="index.php">Terug naar de webshop</a></main></body></html>
