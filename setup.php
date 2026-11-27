<?php
require __DIR__ . '/config.php';

$adminFile = data_file('admin');
$exists = is_file($adminFile);
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$exists) {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    if (strlen($username) < 3 || strlen($username) > 40) {
        $error = 'Gebruikersnaam moet 3 tot 40 tekens bevatten.';
    } elseif (strlen($password) < 12) {
        $error = 'Gebruik een wachtwoord van minimaal 12 tekens.';
    } elseif ($password !== $confirm) {
        $error = 'De wachtwoorden komen niet overeen.';
    } else {
        write_data('admin', [
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT)
        ]);
        $done = true;
    }
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Installatie — RA Development</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="setup-body">
<main class="setup-card">
  <a class="brand" href="index.php"><span class="brand-mark">RA</span><span>RA <b>DEVELOPMENT</b></span></a>
  <?php if ($exists): ?>
    <h1>Installatie is al voltooid</h1>
    <p>Er bestaat al een beheeraccount. Ga naar het beheerdersgedeelte.</p>
    <a class="button button-primary" href="index.php?admin=1">Naar beheer</a>
  <?php elseif ($done): ?>
    <div class="notice success">Beheeraccount aangemaakt. Bewaar je inloggegevens goed.</div>
    <a class="button button-primary" href="index.php?admin=1">Inloggen</a>
  <?php else: ?>
    <p class="eyebrow">EERSTE INSTALLATIE</p>
    <h1>Maak je beheeraccount</h1>
    <p>Dit account krijgt toegang tot producten, downloadlinks en bestellingen.</p>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Gebruikersnaam<input name="username" required minlength="3" maxlength="40" autocomplete="username"></label>
      <label>Wachtwoord<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
      <label>Herhaal wachtwoord<input type="password" name="confirm" required minlength="12" autocomplete="new-password"></label>
      <button class="button button-primary" type="submit">Beheeraccount aanmaken</button>
    </form>
  <?php endif; ?>
</main>
</body></html>
