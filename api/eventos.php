<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/solicitudes.php';

/**
 * Acciones del ciudadano ligadas a un folio: escaneo del QR, descargas y reportes.
 * Cada evento se guarda dentro del trámite y en la auditoría, así el administrador
 * ve exactamente qué pasó con cada solicitud.
 */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['error' => 'Método no permitido'], 405);
}

$raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
if (!verify_csrf($raw['csrf_token'] ?? null)) {
    json_response(['error' => 'Token CSRF inválido'], 403);
}

$acciones = [
    'generar_comprobante' => 'Comprobante generado',
    'descargar_qr_png' => 'QR descargado (PNG)',
    'abrir_comprobante' => 'Comprobante abierto',
    'escanear_qr' => 'QR escaneado desde el celular',
    'descargar_comprobante_qr' => 'Comprobante PDF descargado desde el celular',
    'enviar_reporte_problema' => 'Reporte enviado desde el portal',
    'enviar_reporte_qr' => 'Reporte enviado desde el QR',
    'responder_reporte' => 'Mensaje enviado en el chat del reporte',
];

$accion = (string)($raw['accion'] ?? '');
if (!isset($acciones[$accion])) {
    json_response(['error' => 'Acción no permitida'], 400);
}

$folio = strtoupper(preg_replace('/[^A-Z0-9-]/', '', (string)($raw['folio'] ?? '')));
if (!folio_valido($folio)) {
    json_response(['error' => 'Folio no válido'], 400);
}

$ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$dispositivo = (string)($raw['dispositivo'] ?? '');
if (!in_array($dispositivo, ['celular', 'escritorio'], true)) {
    $dispositivo = preg_match('/mobile|android|iphone|ipad|ipod/', $ua) ? 'celular' : 'escritorio';
}

$registro = [
    'accion' => $accion,
    'etiqueta' => $acciones[$accion],
    'fecha' => date(DATE_ATOM),
    'dispositivo' => $dispositivo,
];

$solicitudes = leer_solicitudes();
foreach ($solicitudes as $i => $s) {
    if (($s['folio'] ?? '') === $folio) {
        if (!is_array($solicitudes[$i]['actividades'] ?? null)) {
            $solicitudes[$i]['actividades'] = [];
        }
        $solicitudes[$i]['actividades'][] = $registro;
        if (count($solicitudes[$i]['actividades']) > 60) {
            $solicitudes[$i]['actividades'] = array_slice($solicitudes[$i]['actividades'], -60);
        }
        $solicitudes[$i]['ultima_actividad'] = $registro;
        guardar_solicitudes($solicitudes);
        break;
    }
}

registrar_auditoria($accion, [
    'folio' => $folio,
    'dispositivo' => $dispositivo,
], 'ciudadano');

json_response(['ok' => true, 'evento' => $registro]);
