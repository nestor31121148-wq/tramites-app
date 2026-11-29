<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/solicitudes.php';
require_once __DIR__ . '/../config/dibujos.php';

/**
 * Entrega el dibujo del documento pedido con los datos del ciudadano.
 * Se usa en el panel del administrador; el portal y los PDF no lo cargan.
 */
$folio = strtoupper(preg_replace('/[^A-Z0-9-]/', '', (string)($_GET['folio'] ?? '')));
$datos = [];
if ($folio !== '') {
    foreach (leer_solicitudes() as $s) {
        if (($s['folio'] ?? '') === $folio) {
            $datos = datos_para_dibujo($s);
            $tramite = (string)($s['tramite']['id'] ?? '');
            break;
        }
    }
}
$tramite = $tramite ?? strtolower(preg_replace('/[^a-z0-9-]/', '', (string)($_GET['tramite'] ?? '')));

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: no-store');
echo svg_dibujo($tramite, $datos);
