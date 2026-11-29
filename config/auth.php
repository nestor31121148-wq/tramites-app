<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function auditoria_archivo(): string {
    return __DIR__ . '/../data/auditoria.json';
}

/**
 * Registro de actividad. Se escribe con bloqueo exclusivo para no perder eventos
 * cuando varias peticiones llegan al mismo tiempo.
 */
function registrar_auditoria(string $accion, array $detalles = [], string $tipo = 'ciudadano'): void {
    $archivo = auditoria_archivo();
    $directorio = dirname($archivo);
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }

    $tipo = in_array($tipo, ['administrador', 'ciudadano', 'sistema'], true) ? $tipo : 'ciudadano';
    $entrada = [
        'id' => bin2hex(random_bytes(8)),
        'fecha' => date(DATE_ATOM),
        'tipo' => $tipo,
        'actor' => $tipo === 'administrador'
            ? (string)($_SESSION['admin_user'] ?? 'admin')
            : ($tipo === 'sistema' ? 'sistema' : 'ciudadano'),
        'sesion' => substr(hash('sha256', session_id()), 0, 12),
        'accion' => mb_substr($accion, 0, 80),
        'detalles' => $detalles,
    ];

    $fp = @fopen($archivo, 'c+');
    if (!$fp) {
        return;
    }
    if (flock($fp, LOCK_EX)) {
        $contenido = stream_get_contents($fp);
        $registros = json_decode($contenido ?: '[]', true);
        if (!is_array($registros)) {
            $registros = [];
        }
        $registros[] = $entrada;
        if (count($registros) > 2000) {
            $registros = array_slice($registros, -2000);
        }
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($registros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function leer_auditoria(): array {
    $archivo = auditoria_archivo();
    if (!file_exists($archivo)) {
        return [];
    }
    $fp = @fopen($archivo, 'rb');
    if (!$fp) {
        return [];
    }
    flock($fp, LOCK_SH);
    $registros = json_decode((string)stream_get_contents($fp), true);
    flock($fp, LOCK_UN);
    fclose($fp);
    return is_array($registros) ? $registros : [];
}

/** Oculta la mayor parte del identificador antes de escribirlo en el registro. */
function enmascarar_doc(string $doc): string {
    $doc = trim($doc);
    if (strlen($doc) <= 4) {
        return '***';
    }
    return substr($doc, 0, 2) . '***' . substr($doc, -3);
}

function require_admin(): void {
    if (empty($_SESSION['admin_user'])) {
        registrar_auditoria('acceso_denegado', [
            'ruta' => mb_substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 120),
        ], 'sistema');
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'No autorizado'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
