<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/solicitudes.php';
require_once __DIR__ . '/../config/reportes.php';

/**
 * GET  -> solo administradores: todos los reportes recibidos.
 * POST -> "crear", "listar_ciudadano" y "mensaje_ciudadano" los usa el ciudadano
 *         (también desde la página del QR); "mensaje_admin", "validar" y
 *         "rechazar" son exclusivos del administrador.
 */

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'GET') {
    require_admin();
    $reportes = array_map('reporte_para_cliente', leer_reportes());
    json_response(['reportes' => array_reverse($reportes)]);
}

if ($metodo !== 'POST') {
    json_response(['error' => 'Método no permitido'], 405);
}

$raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
$accion = (string)($raw['accion'] ?? 'crear');
$limpio = static fn($valor, int $max = 220): string => texto_reporte($valor, $max);

if ($accion === 'crear') {
    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        registrar_auditoria('intento_reporte_sin_token', ['endpoint' => 'reportes'], 'sistema');
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $folio = strtoupper($limpio($raw['folio'] ?? '', 40));
    if ($folio !== '' && !preg_match('/^[A-Z0-9-]{4,40}$/', $folio)) {
        json_response(['error' => 'Folio no válido'], 400);
    }

    $descripcion = texto_reporte($raw['descripcion'] ?? '', 1000);
    if (mb_strlen($descripcion) < 5) {
        json_response(['error' => 'Describe el problema con al menos 5 caracteres'], 400);
    }

    $categorias = [
        'No entiendo los requisitos',
        'El QR no funciona',
        'El PDF no se descarga',
        'Datos incorrectos',
        'Otro'
    ];
    $categoria = $limpio($raw['categoria'] ?? 'Otro', 80);
    if (!in_array($categoria, $categorias, true)) {
        $categoria = 'Otro';
    }

    // Si el reporte llega desde la página del QR, se reconstruye el trámite en curso
    // a partir del comprobante guardado para que el administrador vea el contexto completo.
    $solicitud = null;
    if ($folio !== '') {
        foreach (leer_solicitudes() as $s) {
            if (($s['folio'] ?? '') === $folio) {
                $solicitud = $s;
                break;
            }
        }
    }

    $tramiteRaw = is_array($raw['tramite'] ?? null) ? $raw['tramite'] : [];
    $tramiteGuardado = is_array($solicitud['tramite'] ?? null) ? $solicitud['tramite'] : [];
    $tramite = [
        'id' => $limpio($tramiteRaw['id'] ?? ($tramiteGuardado['id'] ?? ''), 120),
        'titulo' => $limpio($tramiteRaw['titulo'] ?? ($tramiteGuardado['titulo'] ?? ''), 220),
        'version' => $limpio($tramiteRaw['version'] ?? ($tramiteGuardado['version'] ?? ''), 40),
        'doc_id' => $limpio($tramiteRaw['doc_id'] ?? ($solicitud['doc_id'] ?? 'No indicado'), 120),
        'estado' => $limpio($tramiteRaw['estado'] ?? ($folio !== '' ? 'Comprobante generado' : 'En curso'), 80),
    ];

    $requisitos = [];
    $requisitosRaw = (array)($raw['requisitos'] ?? ($solicitud['requisitos'] ?? []));
    foreach ($requisitosRaw as $req) {
        if (!is_array($req)) {
            continue;
        }
        $requisitos[] = [
            'nombre' => $limpio($req['nombre'] ?? '', 220),
            'estado' => $limpio($req['estado'] ?? '', 120),
            'origen' => $limpio($req['origen'] ?? '', 120),
        ];
        if (count($requisitos) >= 50) {
            break;
        }
    }

    $respuestas = [];
    foreach ((array)($raw['respuestas'] ?? []) as $clave => $valor) {
        $respuestas[$limpio((string)$clave, 80)] = $limpio($valor, 120);
        if (count($respuestas) >= 30) {
            break;
        }
    }

    $total = count($requisitos);
    $listos = count(array_filter($requisitos, static function (array $r): bool {
        return str_contains($r['estado'], 'Estado') || str_contains($r['estado'], 'Aportado');
    }));
    $progresoRaw = is_array($raw['progreso'] ?? null) ? $raw['progreso'] : [];

    $registro = [
        'id' => id_reporte(),
        'folio' => $folio !== '' ? $folio : 'Sin folio (trámite en curso)',
        'fecha' => date(DATE_ATOM),
        'categoria' => $categoria,
        'descripcion' => $descripcion,
        'origen' => $limpio($raw['origen'] ?? 'portal', 40),
        'tramite' => $tramite,
        'respuestas' => $respuestas,
        'requisitos' => $requisitos,
        'progreso' => [
            'listos' => isset($progresoRaw['listos']) ? max(0, min(200, (int)$progresoRaw['listos'])) : $listos,
            'total' => isset($progresoRaw['total']) ? max(0, min(200, (int)$progresoRaw['total'])) : $total,
        ],
        'soporte' => $limpio($raw['soporte'] ?? ($solicitud['soporte'] ?? 'No adjuntado'), 220),
        'resumen' => $limpio($raw['resumen'] ?? ($solicitud['resumen'] ?? ''), 2000),
        'qr_url' => $limpio($raw['qr_url'] ?? ($solicitud['qr_url'] ?? ''), 500),
        'estado' => 'Pendiente',
        'token_ciudadano' => token_reporte(),
        'mensajes' => [],
        'nota_admin' => '',
        'resuelto_por' => '',
        'resuelto_el' => '',
    ];
    agregar_mensaje_reporte($registro, 'ciudadano', $descripcion, 'Ciudadano');

    $reportes = leer_reportes();
    $reportes[] = $registro;
    guardar_reportes($reportes);
    registrar_auditoria('reporte_problema_recibido', [
        'id' => $registro['id'],
        'folio' => $registro['folio'],
        'tramite' => $tramite['titulo'],
        'categoria' => $categoria,
    ], 'ciudadano');

    json_response([
        'ok' => true,
        'id' => $registro['id'],
        'token' => $registro['token_ciudadano'],
        'folio' => $folio,
        'estado' => 'Pendiente',
        'mensaje' => 'Tu reporte llegó al administrador. Ya puedes conversar con él en el chat.'
    ]);
}

/**
 * El ciudadano consulta sus conversaciones con la clave que recibió al crear el
 * reporte. Desde la página del QR el folio actúa como credencial de lectura,
 * igual que ocurre con los datos del comprobante.
 */
if ($accion === 'listar_ciudadano') {
    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $token = strtolower($limpio($raw['token'] ?? '', 64));
    $folio = strtoupper($limpio($raw['folio'] ?? '', 40));
    if ($token === '' && $folio === '') {
        json_response(['reportes' => []]);
    }

    $salida = [];
    foreach (leer_reportes() as $r) {
        $guardado = strtolower((string)($r['token_ciudadano'] ?? ''));
        $porToken = $token !== '' && $guardado !== '' && hash_equals($guardado, $token);
        $porFolio = $folio !== '' && folio_valido($folio) && ($r['folio'] ?? '') === $folio;
        if (!$porToken && !$porFolio) {
            continue;
        }

        $v = reporte_para_cliente($r);
        $salida[] = [
            'id' => (string)($v['id'] ?? ''),
            'folio' => (string)($v['folio'] ?? ''),
            'fecha' => (string)($v['fecha'] ?? ''),
            'categoria' => (string)($v['categoria'] ?? ''),
            'descripcion' => (string)($v['descripcion'] ?? ''),
            'estado' => (string)($v['estado'] ?? 'Pendiente'),
            'mensajes' => $v['mensajes'],
            'nota_admin' => (string)($v['nota_admin'] ?? ''),
            'resuelto_el' => (string)($v['resuelto_el'] ?? ''),
        ];
    }
    json_response(['reportes' => array_reverse($salida)]);
}

if ($accion === 'mensaje_ciudadano') {
    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $id = strtoupper($limpio($raw['id'] ?? '', 40));
    $token = strtolower($limpio($raw['token'] ?? '', 64));
    $folio = strtoupper($limpio($raw['folio'] ?? '', 40));
    $texto = texto_reporte($raw['mensaje'] ?? '', 1000);
    if (mb_strlen($texto) < 2) {
        json_response(['error' => 'Escribe un mensaje de al menos 2 caracteres'], 400);
    }

    $reportes = leer_reportes();
    $indice = null;
    foreach ($reportes as $i => $r) {
        if (($r['id'] ?? '') === $id) {
            $indice = $i;
            break;
        }
    }
    if ($indice === null) {
        json_response(['error' => 'Reporte no encontrado'], 404);
    }

    $guardado = strtolower((string)($reportes[$indice]['token_ciudadano'] ?? ''));
    $porToken = $token !== '' && $guardado !== '' && hash_equals($guardado, $token);
    $porFolio = $folio !== '' && folio_valido($folio) && ($reportes[$indice]['folio'] ?? '') === $folio;
    if (!$porToken && !$porFolio) {
        json_response(['error' => 'No tienes acceso a esta conversación'], 403);
    }

    agregar_mensaje_reporte($reportes[$indice], 'ciudadano', $texto, 'Ciudadano');
    guardar_reportes($reportes);
    registrar_auditoria('mensaje_reporte_ciudadano', [
        'id' => $id,
        'folio' => (string)($reportes[$indice]['folio'] ?? ''),
    ], 'ciudadano');

    json_response(['ok' => true, 'reporte' => reporte_para_cliente($reportes[$indice])]);
}

// De aquí en adelante, acciones exclusivas del administrador.
require_admin();
if (!verify_csrf($raw['csrf_token'] ?? null)) {
    json_response(['error' => 'Token CSRF inválido'], 403);
}

if (!in_array($accion, ['mensaje_admin', 'validar', 'rechazar'], true)) {
    json_response(['error' => 'Acción no permitida'], 400);
}

$id = strtoupper($limpio($raw['id'] ?? '', 40));
$reportes = leer_reportes();
$indice = null;
foreach ($reportes as $i => $r) {
    if (($r['id'] ?? '') === $id) {
        $indice = $i;
        break;
    }
}
if ($indice === null) {
    json_response(['error' => 'Reporte no encontrado'], 404);
}

$admin = (string)($_SESSION['admin_user'] ?? 'admin');

if ($accion === 'mensaje_admin') {
    $mensaje = texto_reporte($raw['mensaje'] ?? '', 1000);
    if (mb_strlen($mensaje) < 2) {
        json_response(['error' => 'Escribe un mensaje de al menos 2 caracteres'], 400);
    }
    agregar_mensaje_reporte($reportes[$indice], 'admin', $mensaje, $admin);
    guardar_reportes($reportes);
    registrar_auditoria('mensaje_reporte_admin', [
        'id' => $id,
        'folio' => (string)($reportes[$indice]['folio'] ?? ''),
    ], 'administrador');
    json_response(['ok' => true, 'reporte' => reporte_para_cliente($reportes[$indice])]);
}

$estado = $accion === 'validar' ? 'Validado' : 'Rechazado';
$nota = texto_reporte($raw['nota_admin'] ?? '', 500);

$reportes[$indice]['estado'] = $estado;
$reportes[$indice]['nota_admin'] = $nota;
$reportes[$indice]['resuelto_por'] = $admin;
$reportes[$indice]['resuelto_el'] = date(DATE_ATOM);
$textoResolucion = ($accion === 'validar' ? '✓ Reporte validado' : '✕ Reporte rechazado')
    . ($nota !== '' ? '. ' . $nota : '');
agregar_mensaje_reporte($reportes[$indice], 'admin', $textoResolucion, $admin);

// Si el reporte está ligado a un comprobante, el trámite queda aprobado o rechazado también.
$folio = (string)($reportes[$indice]['folio'] ?? '');
if (folio_valido($folio)) {
    $solicitudes = leer_solicitudes();
    foreach ($solicitudes as $i => $s) {
        if (($s['folio'] ?? '') === $folio) {
            $solicitudes[$i]['estado_admin'] = $accion === 'validar' ? 'Aprobada' : 'Rechazada';
            $solicitudes[$i]['nota_admin'] = $nota;
            $solicitudes[$i]['modificado_por_admin'] = $admin . ' · ' . date(DATE_ATOM);
            guardar_solicitudes($solicitudes);
            break;
        }
    }
}

guardar_reportes($reportes);
registrar_auditoria('reporte_' . $accion, [
    'id' => $id,
    'folio' => $folio,
    'nota' => $nota,
], 'administrador');

json_response(['ok' => true, 'reporte' => reporte_para_cliente($reportes[$indice])]);
