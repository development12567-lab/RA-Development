<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax'
    ]);
    session_start();
}

define('SITE_NAME', 'RA Development');
define('SITE_EMAIL', ''); // Vul hier het afzenderadres van je domein in.
define('DATA_DIR', __DIR__ . '/storage');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0750, true);
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function data_file(string $name): string {
    return DATA_DIR . '/' . $name . '.json';
}

function read_data(string $name, array $fallback = []): array {
    $file = data_file($name);
    if (!is_file($file)) return $fallback;
    $raw = file_get_contents($file);
    $decoded = json_decode($raw ?: '', true);
    return is_array($decoded) ? $decoded : $fallback;
}

function write_data(string $name, array $data): bool {
    $file = data_file($name);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $tmp = $file . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, $file);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    $sent = (string)($_POST['csrf'] ?? '');
    if (!$sent || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Ongeldige sessie. Vernieuw de pagina en probeer opnieuw.');
    }
}

function is_admin(): bool {
    return !empty($_SESSION['admin']);
}

function require_admin(): void {
    if (!is_admin()) {
        header('Location: index.php?admin=1');
        exit;
    }
}

function money($amount): string {
    return '€ ' . number_format((float)$amount, 2, ',', '.');
}

function send_order_email(string $to, string $subject, string $html): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !SITE_EMAIL) return false;
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . SITE_NAME . ' <' . SITE_EMAIL . '>',
        'Reply-To: ' . SITE_EMAIL,
        'X-Mailer: PHP/' . phpversion()
    ];
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, implode("\r\n", $headers));
}
