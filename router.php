<?php
declare(strict_types=1);

/**
 * Router para el servidor embebido de PHP (php -S localhost:8000 router.php).
 * Bloquea las rutas internas aunque el servidor se ejecute desde la raíz,
 * donde .htaccess de Apache no tiene efecto.
 */

$ruta = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$ruta = rawurldecode($ruta);

$bloqueadas = ['/data/', '/docs/', '/config/', '/scripts/'];
foreach ($bloqueadas as $prefijo) {
    if (str_starts_with($ruta, $prefijo)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Acceso restringido.';
        return true;
    }
}

// El informe de simulación y el registro de actividad solo se sirven por API (con sesión admin).
if (preg_match('#(^|/)(simulacion\.md|simulacion\.json|auditoria\.json|solicitudes\.json|reportes\.json|usuarios\.json)$#', $ruta)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Acceso restringido.';
    return true;
}

// El código del backoffice tampoco se entrega a visitantes sin sesión de administrador.
if (preg_match('#/public/assets/admin\.js$#', $ruta)) {
    require_once __DIR__ . '/config/auth.php';
    if (empty($_SESSION['admin_user'])) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Acceso restringido.';
        return true;
    }
}

return false; // El servidor de PHP sirve el archivo solicitado normalmente.
