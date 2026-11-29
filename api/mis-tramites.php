<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/usuarios.php';
require_once __DIR__ . '/../config/solicitudes.php';

/** Trámites generados desde la cuenta del ciudadano en sesión. */

header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Método no permitido'], 405);
}

$actual = usuario_actual();
if ($actual === null) {
    json_response(['error' => 'Inicia sesión para ver tus trámites'], 401);
}

$solicitudes = [];
foreach (leer_solicitudes() as $s) {
    if ((string)($s['usuario_id'] ?? '') !== (string)($actual['id'] ?? '')) {
        continue;
    }
    $solicitudes[] = [
        'folio' => (string)($s['folio'] ?? ''),
        'fecha' => (string)($s['fecha'] ?? ''),
        'tramite' => $s['tramite'] ?? [],
        'doc_id' => (string)($s['doc_id'] ?? ''),
        'nombre_ciudadano' => nombre_ciudadano_solicitud($s),
        'estado_admin' => (string)($s['estado_admin'] ?? 'Registrada'),
        'nota_admin' => (string)($s['nota_admin'] ?? ''),
        'resumen' => (string)($s['resumen'] ?? ''),
        'qr_url' => (string)($s['qr_url'] ?? ''),
        'requisitos' => $s['requisitos'] ?? [],
        'soporte' => (string)($s['soporte'] ?? 'No adjuntado'),
        'ultima_actividad' => $s['ultima_actividad'] ?? null,
    ];
}

json_response(['solicitudes' => array_reverse($solicitudes)]);
