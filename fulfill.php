<?php
require __DIR__ . '/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?admin=1');
    exit;
}
verify_csrf();
$orderId = (string)($_POST['order_id'] ?? '');
$orders = read_data('orders', []);
$found = null;
$index = null;
foreach ($orders as $i => $order) {
    if (hash_equals((string)($order['id'] ?? ''), $orderId)) {
        $found = $order;
        $index = $i;
        break;
    }
}
if ($found === null || !empty($found['delivered'])) {
    header('Location: index.php?admin=1&delivery=unavailable');
    exit;
}
$rows = '';
foreach (($found['items'] ?? []) as $item) {
    $url = (string)($item['download'] ?? '');
    if (!filter_var($url, FILTER_VALIDATE_URL)) continue;
    $rows .= '<li><strong>' . e($item['name']) . '</strong> — <a href="' . e($url) . '">Download via GoFile</a></li>';
}
if ($rows === '') {
    header('Location: index.php?admin=1&delivery=missing');
    exit;
}
$html = '<h2>Je bestelling is klaar!</h2><p>Hoi ' . e($found['name']) . ', je bestelling #' . e($orderId) . ' is gecontroleerd. Je downloadlinks staan hieronder:</p><ul>' . $rows . '</ul><p>Bewaar deze e-mail goed. Bedankt voor je aankoop bij RA Development.</p>';
$sent = send_order_email((string)$found['email'], 'Jouw downloads — bestelling #' . $orderId, $html);
if ($sent) {
    $orders[$index]['delivered'] = true;
    $orders[$index]['delivered_at'] = date('c');
    $orders[$index]['email_status'] = 'Downloadlinks verzonden';
    write_data('orders', $orders);
    header('Location: index.php?admin=1&delivery=sent');
} else {
    header('Location: index.php?admin=1&delivery=failed');
}
exit;
