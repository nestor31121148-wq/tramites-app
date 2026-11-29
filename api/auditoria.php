<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';

/**
 * GET  -> solo administradores: devuelve el registro completo de actividad.
 * POST -> portal ciudadano: registra acciones permitidas (sin privilegios).
 */

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'GET') {
    require_admin();
    $registros = leer_auditoria();
    $folio = strtoupper(preg_replace('/[^A-Z0-9-]/', '', (string)($_GET['folio'] ?? '')));
    if ($folio !== '') {
        $registros = array_values(array_filter($registros, static function (array $r) use ($folio): bool {
            return (string)($r['detalles']['folio'] ?? '') === $folio;
        }));
    }
    json_response(['registros' => array_reverse($registros)]);
}

if ($metodo === 'POST') {
    $raw = json_decode((string)file_get_contents('php://input'), true) ?: [];

    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        registrar_auditoria('intento_registro_sin_token', ['endpoint' => 'auditoria'], 'sistema');
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $accionesPermitidas = [
        'buscar_catalogo',
        'seleccionar_tramite',
        'consultar_interoperabilidad',
        'marcar_requisito',
        'cargar_soporte',
        'generar_comprobante',
    ];

    $accion = (string)($raw['accion'] ?? '');
    if (!in_array($accion, $accionesPermitidas, true)) {
        json_response(['error' => 'Acción no permitida'], 400);
    }

    $detalles = [];
    foreach (($raw['detalles'] ?? []) as $clave => $valor) {
        if (!is_scalar($valor)) {
            continue;
        }
        $clave = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$clave));
        if ($clave === '') {
            continue;
        }
        $detalles[$clave] = mb_substr((string)$valor, 0, 120);
    }
    if (isset($detalles['doc_id'])) {
        $detalles['doc_id'] = enmascarar_doc($detalles['doc_id']);
    }

    registrar_auditoria($accion, $detalles, 'ciudadano');
    json_response(['ok' => true]);
}

json_response(['error' => 'Método no permitido'], 405);
