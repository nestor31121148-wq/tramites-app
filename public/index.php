<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/public_url.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
  <title>Fuente Única de Requisitos | Portal Ciudadano</title>
  <link rel="stylesheet" href="assets/styles.css?v=11" />
  <!-- Librerías locales: el QR y el PDF funcionan aunque no haya internet. -->
  <script src="assets/vendor/qrcode.min.js?v=1" defer></script>
  <script src="assets/vendor/jspdf.umd.min.js?v=1" defer></script>
</head>
<body data-base-url="<?= htmlspecialchars(url_qr_base(), ENT_QUOTES, 'UTF-8') ?>">
  <header class="topbar">
    <div class="brand">
      <?php include __DIR__ . '/partials/entes-gobierno.php'; ?>
      <div>
        <p class="eyebrow">Portal ciudadano · Fuente Única de Requisitos</p>
        <h1>Tu trámite, sin vueltas</h1>
        <p class="lead">El sistema te guía: eliges, validamos con el Estado y obtienes tu comprobante.</p>
      </div>
    </div>
    <div class="topbar-actions">
      <a class="btn btn-sm btn-primary" href="mi-cuenta.php">👤 Mi cuenta (registro)</a>
      <span class="topbar-pill">4 pasos · Guía incluida</span>
    </div>
  </header>

  <main class="container">
    <?php include __DIR__ . '/partials/portal-main.php'; ?>
  </main>

  <script src="assets/app.js?v=8" defer></script>
</body>
</html>

