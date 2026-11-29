<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/usuarios.php';
require_once __DIR__ . '/../config/public_url.php';

$usuario = usuario_actual();
$h = static fn($valor): string => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= $h(csrf_token()) ?>" />
  <title>Mi cuenta ciudadana | Ventanilla Única Digital</title>
  <link rel="stylesheet" href="assets/styles.css?v=11" />
  <script src="assets/vendor/qrcode.min.js?v=1" defer></script>
  <script src="assets/vendor/jspdf.umd.min.js?v=1" defer></script>
  <?php if ($usuario !== null): ?>
    <!-- La cuenta registrada usa la misma interfaz guiada de 4 pasos del portal. -->
    <script src="assets/app.js?v=8" defer></script>
  <?php endif; ?>
  <script src="assets/mi-cuenta.js?v=2" defer></script>
</head>
<body data-base-url="<?= $h(url_qr_base()) ?>" data-autenticado="<?= $usuario !== null ? '1' : '0' ?>">
  <header class="topbar">
    <div class="brand">
      <?php include __DIR__ . '/partials/entes-gobierno.php'; ?>
      <div>
        <p class="eyebrow">Portal ciudadano · Cuenta registrada</p>
        <h1>Mi cuenta</h1>
        <p class="lead"><?= $usuario !== null ? 'Tu trámite, sin vueltas: la misma guía de 4 pasos, ahora ligada a tu cuenta registrada.' : 'Regístrate, genera tus comprobantes y consigue tu QR desde un único lugar.' ?></p>
      </div>
    </div>
    <div class="topbar-actions">
      <a class="btn btn-sm" href="index.php">Portal ciudadano</a>
    </div>
  </header>

  <main class="container">
    <?php if ($usuario === null): ?>
      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-1">👤</span>
          <div>
            <h2>Entra o crea tu cuenta</h2>
            <p class="muted">Tu registro es independiente del backoffice. Con él puedes generar tus trámites y ver sus comprobantes.</p>
          </div>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Acceso ciudadano">
          <button type="button" class="btn btn-primary btn-sm auth-tab active" data-form="login">Iniciar sesión</button>
          <button type="button" class="btn btn-ghost btn-sm auth-tab" data-form="registro">Crear cuenta</button>
        </div>

        <form id="form-login-ciudadano" class="auth-form reporte-form" autocomplete="on">
          <label>
            <span class="muted">Usuario</span>
            <input type="text" id="login-usuario" autocomplete="username" placeholder="Ej. ana.perez" required />
          </label>
          <label>
            <span class="muted">Contraseña</span>
            <input type="password" id="login-password" autocomplete="current-password" placeholder="Tu contraseña" required />
          </label>
          <button type="submit" class="btn btn-primary">Entrar a mi cuenta</button>
        </form>

        <form id="form-registro-ciudadano" class="auth-form reporte-form hidden" autocomplete="on">
          <label>
            <span class="muted">Usuario (sin espacios)</span>
            <input type="text" id="reg-usuario" autocomplete="username" placeholder="Ej. ana.perez" required />
          </label>
          <label>
            <span class="muted">Nombre completo</span>
            <input type="text" id="reg-nombre" autocomplete="name" placeholder="Ej. Ana Pérez" required />
          </label>
          <label>
            <span class="muted">Identificador ciudadano</span>
            <input type="text" id="reg-doc" placeholder="Ej. V-12345678" required />
          </label>
          <label>
            <span class="muted">Correo (opcional)</span>
            <input type="email" id="reg-email" autocomplete="email" placeholder="nombre@ejemplo.com" />
          </label>
          <label>
            <span class="muted">Contraseña (mínimo 8 caracteres)</span>
            <input type="password" id="reg-password" autocomplete="new-password" placeholder="Al menos 8 caracteres" required />
          </label>
          <button type="submit" class="btn btn-primary">Crear cuenta y entrar</button>
        </form>

        <p id="estado-auth" class="admin-msg muted"></p>
        <div class="report-box">
          <strong>Cuenta DEMO para probar:</strong> <code>ciudadano.demo</code> / <code>Demo1234!</code>
          <span class="muted">(datos ficticios, identificador V-12345678).</span>
        </div>
      </section>
    <?php else: ?>
      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-4">✓</span>
          <div>
            <h2>Hola, <?= $h(usuario_perfil($usuario)['nombre']) ?></h2>
            <p class="muted">
              Usuario: <strong><?= $h(usuario_perfil($usuario)['usuario']) ?></strong> ·
              Identificador: <strong><?= $h(usuario_perfil($usuario)['doc_id']) ?></strong>
              <?= !empty(usuario_perfil($usuario)['email']) ? ' · ' . $h(usuario_perfil($usuario)['email']) : '' ?>
            </p>
          </div>
        </div>
        <div class="row">
          <button type="button" id="btn-cerrar-sesion-ciudadano" class="btn btn-ghost btn-sm">Cerrar sesión</button>
          <button type="button" id="btn-mostrar-perfil" class="btn btn-ghost btn-sm">Editar mis datos</button>
        </div>
        <form id="form-perfil-ciudadano" class="reporte-form hidden" style="margin-top:0.8rem">
          <label><span class="muted">Nombre completo</span><input type="text" id="perfil-nombre" value="<?= $h(usuario_perfil($usuario)['nombre']) ?>" required /></label>
          <label><span class="muted">Identificador</span><input type="text" id="perfil-doc" value="<?= $h(usuario_perfil($usuario)['doc_id']) ?>" required /></label>
          <label><span class="muted">Correo</span><input type="email" id="perfil-email" value="<?= $h(usuario_perfil($usuario)['email']) ?>" /></label>
          <label><span class="muted">Nueva contraseña (dejar vacío para conservar)</span><input type="password" id="perfil-password" autocomplete="new-password" /></label>
          <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
        </form>
        <p id="estado-perfil" class="admin-msg muted"></p>
        <p class="muted">Los trámites que generes en la guía de abajo se crean con los datos de tu cuenta y quedan ligados a ella; el administrador los ve en el backoffice.</p>
      </section>

      <?php include __DIR__ . '/partials/portal-main.php'; ?>

      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-3">▤</span>
          <div>
            <h2>Mis trámites</h2>
            <p class="muted">Solo los comprobantes creados desde esta cuenta. Toca <strong>Ver QR</strong> para mostrarlo aquí.</p>
          </div>
        </div>
        <div class="tabla-wrap">
          <table class="tabla">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Trámite</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody id="mis-tramites-cuerpo"><tr><td colspan="5" class="muted">Cargando tus trámites...</td></tr></tbody>
          </table>
        </div>
      </section>

      <section class="card hidden" id="mi-detalle">
        <div class="section-head">
          <span class="section-index paso-color-4">QR</span>
          <div>
            <h2>Comprobante <span id="mi-detalle-folio"></span></h2>
            <p class="muted" id="mi-detalle-estado"></p>
          </div>
        </div>
        <div class="comprobante" style="display:block">
          <p class="comprobante-texto" id="mi-detalle-resumen"></p>
          <canvas id="mi-qr-canvas" aria-label="Código QR del comprobante"></canvas>
        </div>
        <div class="acciones-qr">
          <a id="mi-descargar-qr" class="btn btn-primary hidden" download>Descargar QR (PNG)</a>
          <button type="button" id="mi-descargar-pdf" class="btn btn-ghost">Descargar PDF</button>
          <a id="mi-abrir-qr" class="btn btn-ghost hidden" target="_blank" rel="noopener">Abrir comprobante</a>
        </div>
        <p id="estado-detalle" class="admin-msg muted"></p>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
