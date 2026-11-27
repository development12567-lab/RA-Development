<?php
require __DIR__ . '/config.php';

$products = read_data('products', []);
$orders = read_data('orders', []);
$adminError = '';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    verify_csrf();
    $account = read_data('admin', []);
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($account && hash_equals((string)$account['username'], $username) && password_verify($password, (string)$account['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: index.php?admin=1');
        exit;
    }
    $adminError = 'Gebruikersnaam of wachtwoord is onjuist.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    require_admin();
    verify_csrf();
    $id = trim((string)($_POST['id'] ?? ''));
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $image = trim((string)($_POST['image'] ?? ''));
    $download = trim((string)($_POST['download'] ?? ''));
    if ($name !== '' && $price !== false && $price >= 0 && $price < 100000 && filter_var($download, FILTER_VALIDATE_URL)) {
        if (!$id) $id = bin2hex(random_bytes(6));
        $products[$id] = ['id'=>$id,'name'=>$name,'description'=>$description,'price'=>(float)$price,'image'=>$image,'download'=>$download,'created'=>date('c')];
        write_data('products', $products);
        header('Location: index.php?admin=1&saved=1');
        exit;
    }
    header('Location: index.php?admin=1&error=product');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    require_admin();
    verify_csrf();
    $id = (string)($_POST['delete_product'] ?? '');
    unset($products[$id]);
    write_data('products', $products);
    header('Location: index.php?admin=1&deleted=1');
    exit;
}

$isAdminPage = isset($_GET['admin']);
$editing = null;
if ($isAdminPage && isset($_GET['edit']) && is_admin()) $editing = $products[(string)$_GET['edit']] ?? null;
$setupNeeded = !is_file(data_file('admin'));
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="RA Development — premium FiveM scripts en resources.">
<title><?= $isAdminPage ? 'Beheer' : 'FiveM Scripts' ?> — RA Development</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="index.php"><span class="brand-mark">RA</span><span>RA <b>DEVELOPMENT</b></span></a>
    <?php if (!$isAdminPage): ?>
    <nav><a href="#producten">Producten</a><a href="#over">Over ons</a><a href="#contact">Contact</a></nav>
    <a class="cart-link" href="#producten">Shop <span>↗</span></a>
    <?php else: ?>
    <nav><a href="index.php">← Naar webshop</a></nav>
    <?php if (is_admin()): ?><a class="cart-link" href="index.php?logout=1">Uitloggen</a><?php endif; ?>
    <?php endif; ?>
  </div>
</header>

<?php if ($isAdminPage): ?>
<main class="container admin-main">
<?php if ($setupNeeded): ?>
  <section class="admin-login"><p class="eyebrow">EERSTE INSTALLATIE</p><h1>Welkom bij RA Development</h1><p>Maak eerst je beheeraccount aan.</p><a class="button button-primary" href="setup.php">Installatie starten</a></section>
<?php elseif (!is_admin()): ?>
  <section class="admin-login">
    <p class="eyebrow">BEHEERDERSOMGEVING</p><h1>Inloggen</h1><p>Log in om je producten en bestellingen te beheren.</p>
    <?php if ($adminError): ?><div class="notice error"><?= e($adminError) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Gebruikersnaam<input name="username" required autocomplete="username"></label>
      <label>Wachtwoord<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="button button-primary" name="admin_login" value="1">Inloggen</button>
    </form>
  </section>
<?php else: ?>
  <div class="admin-heading"><div><p class="eyebrow">RA DEVELOPMENT / DASHBOARD</p><h1>Beheeromgeving</h1><p>Beheer je FiveM-producten en bekijk nieuwe bestellingen.</p></div><span class="status-pill">● Systeem actief</span></div>
  <?php if (isset($_GET['saved'])): ?><div class="notice success">Product opgeslagen.</div><?php endif; ?>
  <?php if (isset($_GET['deleted'])): ?><div class="notice success">Product verwijderd.</div><?php endif; ?>
  <?php if (isset($_GET['error'])): ?><div class="notice error">Controleer de productnaam, prijs en geldige download-URL.</div><?php endif; ?>
  <div class="stats-grid">
    <div class="stat-card"><span>Producten</span><strong><?= count($products) ?></strong></div>
    <div class="stat-card"><span>Bestellingen</span><strong><?= count($orders) ?></strong></div>
    <div class="stat-card"><span>Omzet (aangevraagde orders)</span><strong><?= money(array_sum(array_map(fn($o)=>(float)($o['total']??0),$orders))) ?></strong></div>
  </div>
  <section class="admin-panel">
    <div class="panel-title"><div><p class="eyebrow">CATALOGUS</p><h2><?= $editing ? 'Product bewerken' : 'Product toevoegen' ?></h2></div></div>
    <form method="post" class="product-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= e($editing['id'] ?? '') ?>">
      <label>Productnaam<input name="name" required maxlength="90" value="<?= e($editing['name'] ?? '') ?>" placeholder="Bijv. Advanced Police Job"></label>
      <label>Prijs (€)<input name="price" type="number" min="0" max="99999" step="0.01" required value="<?= e($editing['price'] ?? '') ?>" placeholder="9.99"></label>
      <label class="full-field">Omschrijving<textarea name="description" rows="3" maxlength="1000" placeholder="Wat zit er in dit script?"><?= e($editing['description'] ?? '') ?></textarea></label>
      <label>Afbeelding URL<input name="image" type="url" value="<?= e($editing['image'] ?? '') ?>" placeholder="https://..."></label>
      <label>GoFile / download URL<input name="download" type="url" required value="<?= e($editing['download'] ?? '') ?>" placeholder="https://gofile.io/d/..."></label>
      <div class="full-field form-actions"><button class="button button-primary" name="save_product" value="1"><?= $editing ? 'Wijzigingen opslaan' : 'Product publiceren' ?></button><?php if ($editing): ?><a class="button button-secondary" href="index.php?admin=1">Annuleren</a><?php endif; ?></div>
    </form>
  </section>
  <section class="admin-panel">
    <div class="panel-title"><div><p class="eyebrow">WEBSHOP</p><h2>Jouw producten</h2></div></div>
    <?php if (!$products): ?><p class="empty-state">Nog geen producten. Voeg hierboven je eerste script toe.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Product</th><th>Prijs</th><th>Acties</th></tr></thead><tbody>
    <?php foreach ($products as $p): ?><tr><td><strong><?= e($p['name']) ?></strong><small><?= e($p['description'] ?? '') ?></small></td><td><?= money($p['price']) ?></td><td class="table-actions"><a href="index.php?admin=1&edit=<?= e($p['id']) ?>">Bewerken</a><form method="post" onsubmit="return confirm('Dit product verwijderen?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button name="delete_product" value="<?= e($p['id']) ?>" class="text-button">Verwijderen</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
  <section class="admin-panel">
    <div class="panel-title"><div><p class="eyebrow">ORDERS</p><h2>Bestellingen</h2></div></div>
    <?php if (!$orders): ?><p class="empty-state">Er zijn nog geen bestellingen.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Order</th><th>Klant</th><th>Producten</th><th>Totaal</th><th>Status</th></tr></thead><tbody>
    <?php foreach (array_reverse($orders) as $o): ?><tr><td>#<?= e($o['id']) ?><small><?= e($o['date']) ?></small></td><td><?= e($o['name']) ?><small><?= e($o['email']) ?></small></td><td><?= e(implode(', ', array_column($o['items'], 'name'))) ?></td><td><?= money($o['total']) ?></td><td><span class="status-pill"><?= e($o['email_status'] ?? 'Ontvangen') ?></span><?php if (empty($o['delivered'])): ?><form method="post" action="fulfill.php" onsubmit="return confirm('Heb je de betaling gecontroleerd en wil je de downloadlinks versturen?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="order_id" value="<?= e($o['id']) ?>"><button class="text-button" type="submit">Verstuur download</button></form><?php else: ?><small>Download verzonden</small><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
<?php endif; ?>
</main>
<?php else: ?>
<main>
<section class="hero"><div class="container hero-grid"><div class="hero-copy"><p class="eyebrow"><span class="eyebrow-line"></span> PREMIUM FIVEM RESOURCES</p><h1>BUILD YOUR<br><span>ROLEPLAY.</span></h1><p class="hero-description">Geef jouw FiveM-server een upgrade met scripts die zijn gemaakt voor kwaliteit, performance en een betere roleplay-ervaring.</p><div class="hero-actions"><a class="button button-primary" href="#producten">Bekijk producten <span>↗</span></a><a class="button button-secondary" href="#over">Ontdek RA</a></div><div class="hero-meta"><span><i></i> Digitale producten</span><span>Gebouwd voor FiveM</span></div></div><div class="hero-art"><div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div><div class="hero-logo">RA<span>.</span></div><div class="hero-caption">RA DEVELOPMENT <span>EST. 2026</span></div></div></div><div class="hero-bottom container"><span>01 / DIGITAL STORE</span><span>SCROLL TO EXPLORE ↓</span></div></section>
<section class="section products-section" id="producten"><div class="container"><div class="section-heading"><div><p class="eyebrow">DE COLLECTIE</p><h2>Onze <span>producten.</span></h2></div><p>Ontdek onze beschikbare FiveM-resources.<br>Direct digitaal geleverd na verwerking.</p></div>
<?php if (!$products): ?><div class="empty-products"><span class="empty-icon">＋</span><h3>Nieuwe scripts komen eraan.</h3><p>We werken aan onze productcollectie. Kom binnenkort terug.</p></div><?php else: ?>
<div class="product-grid"><?php foreach ($products as $p): ?><article class="product-card">
  <div class="product-image"><?php if (!empty($p['image']) && filter_var($p['image'], FILTER_VALIDATE_URL)): ?><img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?><div class="product-placeholder"><span>RA</span><small>DEVELOPMENT</small></div><?php endif; ?><span class="product-tag">FIVEM RESOURCE</span></div>
  <div class="product-info"><div class="product-title-row"><h3><?= e($p['name']) ?></h3><strong><?= money($p['price']) ?></strong></div><p><?= e($p['description']) ?></p><button class="button button-dark add-cart" data-id="<?= e($p['id']) ?>">Toevoegen aan bestelling <span>＋</span></button></div>
</article><?php endforeach; ?></div><?php endif; ?>
</div></section>
<section class="feature-section" id="over"><div class="container feature-grid"><div><p class="eyebrow">WAAROM RA DEVELOPMENT</p><h2>Meer dan alleen<br><span>een script.</span></h2></div><div class="feature-list"><div><b>01</b><section><h3>Focus op kwaliteit</h3><p>Resources met aandacht voor gebruiksgemak en een nette afwerking.</p></section></div><div><b>02</b><section><h3>Digitale levering</h3><p>Na ontvangst van je bestelling ontvang je bericht over de vervolgstappen.</p></section></div><div><b>03</b><section><h3>Support</h3><p>Vragen over een product? Neem contact op via je eigen supportkanaal.</p></section></div></div></div></section>
<section class="contact-section" id="contact"><div class="container contact-inner"><div><p class="eyebrow">VRAGEN OF SUPPORT?</p><h2>Let's build<br><span>something great.</span></h2></div><a class="button button-primary" href="mailto:<?= e(SITE_EMAIL ?: 'support@example.com') ?>">Neem contact op ↗</a></div></section>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="brand" href="#"><span class="brand-mark">RA</span><span>RA <b>DEVELOPMENT</b></span></a><span>© <?= date('Y') ?> RA Development. Alle rechten voorbehouden.</span><a href="index.php?admin=1">Beheer</a></div></footer>
<div class="cart-dock" id="cartDock" hidden><div><strong id="cartCount">0</strong><span>producten geselecteerd</span></div><button class="button button-primary" id="openCart">Bestellen <span>→</span></button></div>
<div class="modal-backdrop" id="cartModal" hidden><section class="cart-modal"><button class="modal-close" id="closeCart" aria-label="Sluiten">×</button><p class="eyebrow">JOUW BESTELLING</p><h2>Winkelwagen</h2><div id="cartItems"></div><div class="cart-total"><span>Totaal</span><strong id="cartTotal">€ 0,00</strong></div><form action="checkout.php" method="post" id="checkoutForm" class="form-stack"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cart" id="cartPayload"><label>Naam<input name="name" required maxlength="90" autocomplete="name"></label><label>E-mailadres<input type="email" name="email" required maxlength="190" autocomplete="email"></label><label class="check-label"><input type="checkbox" required> Ik ga akkoord met de voorwaarden en het privacybeleid.</label><button class="button button-primary" type="submit">Bestelling aanvragen <span>→</span></button><small>Dit is een bestelverzoek, geen directe online betaling. Je ontvangt een e-mail met de vervolgstappen.</small></form></section></div>
<script src="assets/store.js"></script>
<?php endif; ?>
</body></html>
