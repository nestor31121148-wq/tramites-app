<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/solicitudes.php';
require_once __DIR__ . '/../config/usuarios.php';
require_once __DIR__ . '/../config/public_url.php';

/**
 * GET  -> solo administradores: todos los trámites generados por los ciudadanos.
 * POST -> "crear" lo usa el portal ciudadano; el resto de acciones exigen admin.
 */

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'GET') {
    require_admin();
    $solicitudes = array_map(static function (array $s): array {
        $s['nombre_ciudadano'] = nombre_ciudadano_solicitud($s);
        return $s;
    }, leer_solicitudes());
    json_response(['solicitudes' => array_reverse($solicitudes)]);
}

if ($metodo !== 'POST') {
    json_response(['error' => 'Método no permitido'], 405);
}

$raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
$accion = (string)($raw['accion'] ?? 'crear');
$limpio = static function ($valor, int $max = 220): string {
    return mb_substr(trim((string)$valor), 0, $max);
};

if ($accion === 'crear') {
    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        registrar_auditoria('intento_solicitud_sin_token', ['endpoint' => 'solicitudes'], 'sistema');
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $folio = strtoupper($limpio($raw['folio'] ?? '', 40));
    if (!folio_valido($folio)) {
        json_response(['error' => 'Folio no válido'], 400);
    }

    $solicitudes = leer_solicitudes();
    $existe = false;
    foreach ($solicitudes as $s) {
        if (($s['folio'] ?? '') === $folio) {
            $existe = true;
            break;
        }
    }
    if ($existe) {
        $folio .= '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    $requisitos = [];
    foreach ((array)($raw['requisitos'] ?? []) as $req) {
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

    // Si hay una cuenta ciudadana en sesión, el comprobante queda ligado a ella.
    // El ID siempre se toma de la sesión: no se puede suplantar a otro usuario.
    $usuarioSesion = usuario_actual();
    $usuarioId = $usuarioSesion !== null ? (string)($usuarioSesion['id'] ?? '') : '';
    $docId = $limpio($raw['doc_id'] ?? 'No indicado', 120);
    $nombreCiudadano = $limpio($raw['nombre_ciudadano'] ?? 'Ciudadano en consulta', 120);
    if ($usuarioSesion !== null) {
        // Para cuentas registradas mandan los datos del perfil, no los del formulario.
        $docId = texto_usuario($usuarioSesion['doc_id'] ?? $docId, 120);
        $nombreCiudadano = texto_usuario($usuarioSesion['nombre'] ?? $nombreCiudadano, 120);
    }
    $registro = [
        'folio' => $folio,
        'fecha' => date(DATE_ATOM),
        'usuario_id' => $usuarioId,
        'registro_usuario' => $usuarioId !== '' ? 'Usuario registrado' : 'Consulta pública',
        'tramite' => [
            'id' => $limpio($raw['tramite_id'] ?? '', 120),
            'titulo' => $limpio($raw['tramite_titulo'] ?? '', 220),
            'version' => $limpio($raw['tramite_version'] ?? '', 40),
        ],
        'doc_id' => $docId,
        'nombre_ciudadano' => $nombreCiudadano,
        'requisitos' => $requisitos,
        'soporte' => $limpio($raw['soporte'] ?? 'No adjuntado', 220),
        'resumen' => $limpio($raw['resumen'] ?? '', 2000),
        // La URL que se guarda siempre apunta a la IP pública de la PC, para que el QR funcione en el celular.
        'qr_url' => url_qr_base() . 'verificar.php?folio=' . rawurlencode($folio),
        'estado_admin' => 'Registrada',
        'nota_admin' => '',
        'actividades' => [],
        'ultima_actividad' => null,
    ];

    if ($usuarioId !== '') {
        $registro['resumen'] = resumen_solicitud($registro);
    }

    $solicitudes[] = $registro;
    guardar_solicitudes($solicitudes);
    registrar_auditoria('genero_solicitud', [
        'folio' => $folio,
        'tramite' => $registro['tramite']['titulo'],
        'documentos' => count($requisitos),
        'usuario' => $usuarioId !== '' ? 'registrado' : 'publico',
    ], 'ciudadano');
    json_response([
        'ok' => true,
        'folio' => $folio,
        'qr_url' => $registro['qr_url'],
        'resumen' => $registro['resumen'],
    ]);
}

// De aquí en adelante, acciones exclusivas del administrador.
require_admin();
if (!verify_csrf($raw['csrf_token'] ?? null)) {
    json_response(['error' => 'Token CSRF inválido'], 403);
}

$folio = strtoupper($limpio($raw['folio'] ?? '', 40));
$solicitudes = leer_solicitudes();
$indice = null;
foreach ($solicitudes as $i => $s) {
    if (($s['folio'] ?? '') === $folio) {
        $indice = $i;
        break;
    }
}
if ($indice === null) {
    json_response(['error' => 'Trámite no encontrado'], 404);
}

if ($accion === 'actualizar') {
    $antes = $solicitudes[$indice];
    $estados = ['Registrada', 'En revisión', 'Aprobada', 'Rechazada'];
    $estado = (string)($raw['estado_admin'] ?? $antes['estado_admin'] ?? 'Registrada');
    if (!in_array($estado, $estados, true)) {
        json_response(['error' => 'Estado no válido'], 400);
    }

    // El administrador puede modificar cualquier dato del trámite solicitado.
    $idTramite = strtolower(preg_replace('/[^a-z0-9-]/', '', (string)($raw['tramite_id'] ?? '')));
    $solicitudes[$indice]['tramite'] = [
        'id' => $idTramite !== '' ? $idTramite : (string)($antes['tramite']['id'] ?? ''),
        'titulo' => $limpio($raw['tramite_titulo'] ?? ($antes['tramite']['titulo'] ?? ''), 220),
        'version' => $limpio($raw['tramite_version'] ?? ($antes['tramite']['version'] ?? 'v1.0'), 40),
    ];
    $solicitudes[$indice]['doc_id'] = $limpio($raw['doc_id'] ?? ($antes['doc_id'] ?? 'No indicado'), 120);
    $solicitudes[$indice]['nombre_ciudadano'] = $limpio($raw['nombre_ciudadano'] ?? nombre_ciudadano_solicitud($antes), 120);
    $solicitudes[$indice]['soporte'] = $limpio($raw['soporte'] ?? ($antes['soporte'] ?? 'No adjuntado'), 220);

    if (isset($raw['requisitos']) && is_array($raw['requisitos'])) {
        $requisitosEditados = [];
        foreach ($raw['requisitos'] as $req) {
            if (!is_array($req)) {
                continue;
            }
            $nombre = $limpio($req['nombre'] ?? '', 220);
            if ($nombre === '') {
                continue;
            }
            $requisitosEditados[] = [
                'nombre' => $nombre,
                'estado' => $limpio($req['estado'] ?? 'Pendiente de aportar', 120),
                'origen' => $limpio($req['origen'] ?? 'Ciudadano', 120),
            ];
            if (count($requisitosEditados) >= 50) {
                break;
            }
        }
        $solicitudes[$indice]['requisitos'] = $requisitosEditados;
    }

    $solicitudes[$indice]['estado_admin'] = $estado;
    $solicitudes[$indice]['nota_admin'] = texto_seguro($raw['nota_admin'] ?? ($antes['nota_admin'] ?? ''), 500);
    $solicitudes[$indice]['resumen'] = resumen_solicitud($solicitudes[$indice]);
    $admin = (string)($_SESSION['admin_user'] ?? 'admin');
    $solicitudes[$indice]['modificado_por_admin'] = $admin . ' · ' . date(DATE_ATOM);

    $campos = [];
    foreach (['tramite', 'doc_id', 'nombre_ciudadano', 'requisitos', 'soporte', 'estado_admin', 'nota_admin'] as $campo) {
        if (json_encode($antes[$campo] ?? null) !== json_encode($solicitudes[$indice][$campo] ?? null)) {
            $campos[] = $campo;
        }
    }

    guardar_solicitudes($solicitudes);
    registrar_auditoria('modifico_solicitud', [
        'folio' => $folio,
        'campos' => $campos !== [] ? implode(', ', $campos) : 'sin cambios',
        'estado' => $estado,
    ], 'administrador');
    json_response(['ok' => true, 'solicitud' => $solicitudes[$indice]]);
}

if ($accion === 'eliminar') {
    array_splice($solicitudes, $indice, 1);
    guardar_solicitudes($solicitudes);
    registrar_auditoria('elimino_solicitud', ['folio' => $folio], 'administrador');
    json_response(['ok' => true]);
}

json_response(['error' => 'Acción no permitida'], 400);
