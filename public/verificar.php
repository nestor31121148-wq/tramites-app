<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/solicitudes.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/public_url.php';
require_once __DIR__ . '/../config/dibujos.php';

$folio = strtoupper(preg_replace('/[^A-Z0-9-]/', '', (string)($_GET['folio'] ?? '')));
$encontrada = null;
foreach (leer_solicitudes() as $s) {
    if (($s['folio'] ?? '') === $folio) {
        $encontrada = $s;
        break;
    }
}

$requisitos = is_array($encontrada['requisitos'] ?? null) ? $encontrada['requisitos'] : [];
$totalRequisitos = count($requisitos);
$listosRequisitos = 0;
foreach ($requisitos as $req) {
    $estadoReq = (string)($req['estado'] ?? '');
    if (str_contains($estadoReq, 'Estado') || str_contains($estadoReq, 'Aportado')) {
        $listosRequisitos++;
    }
}
$porcentaje = $totalRequisitos ? (int)round(($listosRequisitos / $totalRequisitos) * 100) : 0;
$estadoAdmin = (string)($encontrada['estado_admin'] ?? 'Registrada');
$esCelular = $encontrada ? es_vista_celular() : false;
$urlQrVerificar = $encontrada ? url_qr_base() . 'verificar.php?folio=' . rawurlencode($folio) : '';

function h($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
  <title>Documento solicitado · Verificación de comprobante</title>
  <link rel="stylesheet" href="assets/styles.css?v=11" />
  <script src="assets/vendor/qrcode.min.js?v=1" defer></script>
  <script src="assets/vendor/jspdf.umd.min.js?v=1" defer></script>
  <script src="assets/verificar.js?v=8" defer></script>
</head>
<body data-base-url="<?= htmlspecialchars(url_qr_base(), ENT_QUOTES, 'UTF-8') ?>">
  <header class="topbar">
    <div class="brand">
      <?php include __DIR__ . '/partials/entes-gobierno.php'; ?>
      <div>
        <p class="eyebrow">Escaneo de QR · Comprobante de pre-validación</p>
        <h1>Documento solicitado</h1>
        <p class="lead">Este es el trámite y los documentos que el ciudadano está pidiendo, tal como los generó.</p>
      </div>
    </div>
    <a class="btn btn-sm" href="index.php">Ir al portal</a>
  </header>

  <main class="container">
    <?php if (!$encontrada): ?>
      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-3">!</span>
          <div><h2>No encontramos ese comprobante</h2><p class="muted">Revisa el código QR o comprueba que el folio sea correcto.</p></div>
        </div>
        <p class="tag-warn">Folio consultado: <?= h($folio !== '' ? $folio : '(vacío)') ?></p>
        <p class="muted">Si escanearon un QR antiguo que decía <code>localhost</code>, genera uno nuevo: abre el portal desde la IP de la PC, no desde <code>localhost</code>.</p>
      </section>
    <?php else: ?>
      <!-- Lo primero que se ve al escanear: el trámite y el documento pedido. -->
      <section class="card documento-hero">
        <div class="section-head">
          <span class="section-index paso-color-4">✓</span>
          <div>
            <p class="eyebrow">Trámite en curso · Folio <?= h($encontrada['folio']) ?></p>
            <h2><?= h($encontrada['tramite']['titulo'] ?? '-') ?></h2>
            <p class="muted">Versión <?= h($encontrada['tramite']['version'] ?? '-') ?> · Generado el <?= h(str_replace('T', ' ', (string)($encontrada['fecha'] ?? ''))) ?></p>
          </div>
        </div>
        <div class="acciones-qr">
          <button type="button" class="btn btn-primary" id="btn-descargar-comprobante">⬇ Descargar comprobante (PDF)</button>
          <a class="btn btn-ghost" href="#documentos-qr">Ver documentos ↓</a>
        </div>
        <p id="estado-comprobante-qr" class="muted"></p>
      </section>

      <section class="card" id="documentos-qr">
        <div class="section-head">
          <span class="section-index paso-color-2">▤</span>
          <div>
            <h2>Documento que está pidiendo el ciudadano</h2>
            <p class="muted">El dibujo con los datos del ciudadano aparece al escanear el QR desde el teléfono. Los nombres y estados se muestran sin modificarlos.</p>
          </div>
        </div>
        <?php if ($esCelular): ?>
          <div class="documento-dibujo"><?= svg_dibujo((string)($encontrada['tramite']['id'] ?? ''), datos_para_dibujo($encontrada)) ?></div>
          <p class="muted">Dibujo del documento con folio, ciudadano, identificador, estado y fecha de este trámite.</p>
        <?php else: ?>
          <p class="tag-warn">Este dibujo se muestra únicamente al escanear el QR desde el teléfono. <a href="?folio=<?= h($encontrada['folio']) ?>&amp;vista=celular">Ver vista del celular</a></p>
        <?php endif; ?>
        <?php if (!$requisitos): ?>
          <p class="tag-warn">No se registraron documentos en este comprobante.</p>
        <?php else: ?>
          <div class="documento-nombres">
            <?php foreach ($requisitos as $req): ?>
              <span class="documento-chip"><?= h($req['nombre'] ?? '-') ?> · <?= h($req['estado'] ?? '') ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <?php if ($encontrada): ?>
      <section class="card" id="qr-verificacion">
        <div class="section-head">
          <span class="section-index paso-color-4">▣</span>
          <div>
            <h2>Código QR de este comprobante</h2>
            <p class="muted">Queda dibujado en esta página para que puedas escanearlo desde otro dispositivo o descargarlo y reenviarlo.</p>
          </div>
        </div>
        <div class="comprobante">
          <div>
            <h3><?= h($folio) ?></h3>
            <p class="muted">Enlace que contiene el QR: <a id="url-qr-verificar" class="url-qr" target="_blank" rel="noopener" href="<?= h($urlQrVerificar) ?>"><?= h($urlQrVerificar) ?></a></p>
            <a id="btn-descargar-qr-verificar" class="btn btn-ghost hidden" download="<?= h($folio) ?>-QR.png" href="#">⬇ Descargar QR (PNG)</a>
            <p id="estado-qr-verificar" class="muted"></p>
          </div>
          <canvas id="qr-verificar-canvas" aria-label="Código QR del comprobante <?= h($folio) ?>"></canvas>
        </div>
      </section>
      <?php endif; ?>

      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-1">◷</span>
          <div>
            <h2>Estado del trámite que está haciendo el ciudadano</h2>
            <p class="muted">Avance registrado al generar el comprobante y su estado institucional actual.</p>
          </div>
        </div>
        <div class="ficha-grid">
          <div class="ficha-item"><span class="ficha-icon">📊</span><div><span class="ficha-label">Progreso</span><strong><?= $listosRequisitos ?> de <?= $totalRequisitos ?> requisito(s) listo(s) · <?= $porcentaje ?>%</strong></div></div>
          <div class="ficha-item"><span class="ficha-icon">🏛️</span><div><span class="ficha-label">Estado institucional</span><strong><?= h($estadoAdmin !== '' ? $estadoAdmin : 'Registrada') ?></strong></div></div>
          <div class="ficha-item"><span class="ficha-icon">👤</span><div><span class="ficha-label">Identificador</span><strong><?= h($encontrada['doc_id'] ?? 'No indicado') ?></strong></div></div>
          <div class="ficha-item"><span class="ficha-icon">📎</span><div><span class="ficha-label">Soporte</span><strong><?= h($encontrada['soporte'] ?? 'No adjuntado') ?></strong></div></div>
        </div>
        <div class="mini-progress" aria-label="Progreso de requisitos"><div style="width:<?= $porcentaje ?>%"></div></div>
      </section>

      <section class="card">
        <div class="section-head">
          <span class="section-index paso-color-3">i</span>
          <div><h2>Resumen original</h2><p class="muted">Texto tal como se guardó al generar el QR y el PDF.</p></div>
        </div>
        <p class="comprobante" style="display:block"><?= h($encontrada['resumen'] ?? '') ?></p>
        <?php if ($estadoAdmin !== '' && $estadoAdmin !== 'Registrada'): ?>
          <p class="muted">Estado institucional: <strong><?= h($estadoAdmin) ?></strong><?= !empty($encontrada['nota_admin']) ? ' · ' . h($encontrada['nota_admin']) : '' ?></p>
        <?php endif; ?>
      </section>

      <section class="card" id="reporte-qr">
        <div class="section-head">
          <span class="section-index paso-color-3">!</span>
          <div>
            <h2>Reportar un problema</h2>
            <p class="muted">El administrador recibirá este mismo trámite (folio <?= h($encontrada['folio']) ?>) para validarlo o rechazarlo.</p>
          </div>
        </div>
        <form id="form-reporte-qr" class="reporte-form">
          <input type="hidden" id="reporte-qr-folio" value="<?= h($encontrada['folio']) ?>" />
          <label>
            <span class="muted">Tipo de problema</span>
            <select id="reporte-qr-categoria">
              <option value="No entiendo los requisitos">No entiendo los requisitos</option>
              <option value="El QR no funciona">El QR no funciona</option>
              <option value="El PDF no se descarga">El PDF no se descarga</option>
              <option value="Datos incorrectos">Datos incorrectos</option>
              <option value="Otro" selected>Otro</option>
            </select>
          </label>
          <label>
            <span class="muted">¿Qué ocurrió?</span>
            <textarea id="reporte-qr-descripcion" rows="3" maxlength="1000" placeholder="Describe el problema con este trámite..." required></textarea>
          </label>
          <button type="submit" class="btn btn-primary" id="reporte-qr-enviar">Enviar reporte al administrador</button>
        </form>
        <p id="estado-reporte-qr" class="muted"></p>
        <div class="chat-reporte">
          <div class="chat-cabecera">
            <strong>Conversación con el administrador</strong>
            <button type="button" id="chat-qr-actualizar" class="btn btn-ghost btn-sm">Actualizar</button>
          </div>
          <input type="hidden" id="chat-qr-id" />
          <div id="chat-qr-mensajes" class="chat-mensajes"></div>
          <form id="form-chat-qr" class="chat-form">
            <textarea id="chat-qr-mensaje" rows="2" maxlength="1000" placeholder="Escribe tu mensaje al administrador..." required></textarea>
            <button type="submit" class="btn btn-primary btn-sm">Enviar mensaje</button>
          </form>
          <p id="estado-chat-qr" class="muted"></p>
        </div>
      </section>

      <script type="application/json" id="datos-solicitud"><?= json_encode([
        'folio' => $encontrada['folio'] ?? '',
        'fecha' => $encontrada['fecha'] ?? '',
        'tramite' => $encontrada['tramite'] ?? [],
        'doc_id' => $encontrada['doc_id'] ?? 'No indicado',
        'requisitos' => $requisitos,
        'soporte' => $encontrada['soporte'] ?? 'No adjuntado',
        'resumen' => $encontrada['resumen'] ?? '',
        'estado_admin' => $estadoAdmin,
        'vista_celular' => $esCelular,
        'progreso' => ['listos' => $listosRequisitos, 'total' => $totalRequisitos, 'porcentaje' => $porcentaje]
      ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>
  </main>
</body>
</html>
