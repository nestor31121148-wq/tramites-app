<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/usuarios.php';
require_once __DIR__ . '/../config/solicitudes.php';

/**
 * GET  -> perfil del ciudadano en sesión y, si hay sesión admin, todos los registros.
 * POST -> registro/login/logout del ciudadano; activar/desactivar/eliminar son solo admin.
 */

header('Cache-Control: no-store');

function tramites_agrupados_por_usuario(): array {
    $agrupados = [];
    foreach (leer_solicitudes() as $s) {
        $id = (string)($s['usuario_id'] ?? '');
        if ($id === '') {
            continue;
        }
        if (!isset($agrupados[$id])) {
            $agrupados[$id] = [];
        }
        $agrupados[$id][] = [
            'folio' => (string)($s['folio'] ?? ''),
            'titulo' => (string)($s['tramite']['titulo'] ?? ''),
            'estado' => (string)($s['estado_admin'] ?? 'Registrada'),
            'fecha' => (string)($s['fecha'] ?? ''),
        ];
    }
    return $agrupados;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $actual = usuario_actual();
    $esAdmin = !empty($_SESSION['admin_user']);
    $respuesta = [
        'autenticado' => $actual !== null,
        'perfil' => $actual !== null ? usuario_perfil($actual) : null,
        'admin' => $esAdmin,
        'usuarios' => [],
    ];

    if ($esAdmin) {
        $agrupados = tramites_agrupados_por_usuario();
        foreach (leer_usuarios() as $u) {
            $perfil = usuario_perfil($u);
            $perfil['tramites'] = $agrupados[$perfil['id']] ?? [];
            $respuesta['usuarios'][] = $perfil;
        }
    }
    json_response($respuesta);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['error' => 'Método no permitido'], 405);
}

$raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
$accion = (string)($raw['accion'] ?? '');

if (!verify_csrf($raw['csrf_token'] ?? null)) {
    json_response(['error' => 'Token CSRF inválido'], 403);
}

if ($accion === 'registrar') {
    $resultado = crear_usuario($raw);
    if (!$resultado['ok']) {
        registrar_auditoria('registro_usuario_rechazado', ['motivo' => $resultado['error']], 'sistema');
        json_response(['error' => $resultado['error']], 400);
    }
    $perfil = $resultado['usuario'];
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $perfil['id'];
    $_SESSION['usuario_usuario'] = $perfil['usuario'];
    registrar_auditoria('usuario_registrado', [
        'usuario' => $perfil['usuario'],
        'doc_id' => enmascarar_doc($perfil['doc_id']),
    ], 'ciudadano');
    json_response(['ok' => true, 'perfil' => $perfil, 'mensaje' => 'Cuenta creada. Ya puedes generar tus trámites.']);
}

if ($accion === 'login') {
    $perfil = autenticar_usuario((string)($raw['usuario'] ?? ''), (string)($raw['password'] ?? ''));
    if ($perfil === null) {
        registrar_auditoria('inicio_sesion_ciudadano_fallido', [
            'usuario' => mb_substr(texto_usuario($raw['usuario'] ?? '', 40), 0, 40),
        ], 'sistema');
        json_response(['error' => 'Credenciales inválidas o cuenta desactivada.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $perfil['id'];
    $_SESSION['usuario_usuario'] = $perfil['usuario'];
    registrar_auditoria('inicio_sesion_ciudadano', ['usuario' => $perfil['usuario']], 'ciudadano');
    json_response(['ok' => true, 'perfil' => $perfil]);
}

if ($accion === 'logout') {
    if (!empty($_SESSION['usuario_id'])) {
        registrar_auditoria('cerro_sesion_ciudadano', ['usuario' => (string)($_SESSION['usuario_usuario'] ?? '')], 'ciudadano');
    }
    unset($_SESSION['usuario_id'], $_SESSION['usuario_usuario']);
    json_response(['ok' => true]);
}

$actual = usuario_actual();
if ($accion === 'actualizar') {
    if ($actual === null) {
        json_response(['error' => 'Inicia sesión para actualizar tu perfil'], 401);
    }

    $usuarios = leer_usuarios();
    $indice = null;
    foreach ($usuarios as $i => $u) {
        if (($u['id'] ?? '') === ($actual['id'] ?? '')) {
            $indice = $i;
            break;
        }
    }
    if ($indice === null) {
        json_response(['error' => 'Cuenta no encontrada'], 404);
    }

    $docId = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', texto_usuario($raw['doc_id'] ?? $actual['doc_id'], 40)) ?: '');
    if (!preg_match('/^[A-Z0-9-]{4,30}$/', $docId)) {
        json_response(['error' => 'Identificador no válido'], 400);
    }
    $otro = usuario_buscar_por_doc($docId);
    if ($otro !== null && ($otro['id'] ?? '') !== ($actual['id'] ?? '')) {
        json_response(['error' => 'Ese identificador ya pertenece a otra cuenta'], 400);
    }

    $usuarios[$indice]['nombre'] = texto_usuario($raw['nombre'] ?? $actual['nombre'], 120);
    $usuarios[$indice]['doc_id'] = $docId;
    $usuarios[$indice]['email'] = texto_usuario($raw['email'] ?? $actual['email'], 160);
    if ($usuarios[$indice]['email'] !== '' && !filter_var($usuarios[$indice]['email'], FILTER_VALIDATE_EMAIL)) {
        json_response(['error' => 'Correo no válido'], 400);
    }
    $password = (string)($raw['password'] ?? '');
    if ($password !== '') {
        if (mb_strlen($password) < 8) {
            json_response(['error' => 'La contraseña debe tener al menos 8 caracteres'], 400);
        }
        $usuarios[$indice]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }
    if (mb_strlen((string)($usuarios[$indice]['nombre'] ?? '')) < 2) {
        json_response(['error' => 'Escribe tu nombre completo'], 400);
    }

    guardar_usuarios($usuarios);
    $perfil = usuario_perfil($usuarios[$indice]);
    registrar_auditoria('actualizo_perfil_ciudadano', ['usuario' => $perfil['usuario']], 'ciudadano');
    json_response(['ok' => true, 'perfil' => $perfil]);
}

// De aquí en adelante, acciones exclusivas del administrador.
require_admin();

if (!in_array($accion, ['activar', 'desactivar', 'eliminar'], true)) {
    json_response(['error' => 'Acción no permitida'], 400);
}

$id = texto_usuario($raw['id'] ?? '', 40);
$usuarios = leer_usuarios();
$indice = null;
foreach ($usuarios as $i => $u) {
    if (($u['id'] ?? '') === $id) {
        $indice = $i;
        break;
    }
}
if ($indice === null) {
    json_response(['error' => 'Usuario no encontrado'], 404);
}

$admin = (string)($_SESSION['admin_user'] ?? 'admin');

if ($accion === 'eliminar') {
    $eliminado = usuario_perfil($usuarios[$indice]);
    array_splice($usuarios, $indice, 1);
    guardar_usuarios($usuarios);
    registrar_auditoria('elimino_usuario_registrado', [
        'usuario' => $eliminado['usuario'],
        'doc_id' => enmascarar_doc($eliminado['doc_id']),
    ], 'administrador');
    json_response(['ok' => true]);
}

$usuarios[$indice]['activo'] = $accion === 'activar';
guardar_usuarios($usuarios);
$perfil = usuario_perfil($usuarios[$indice]);
registrar_auditoria($accion === 'activar' ? 'activo_usuario_registrado' : 'desactivo_usuario_registrado', [
    'usuario' => $perfil['usuario'],
    'por' => $admin,
], 'administrador');
json_response(['ok' => true, 'perfil' => $perfil]);
