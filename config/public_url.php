<?php
declare(strict_types=1);

/**
 * URL base que se codifica dentro del QR.
 *
 * Por defecto se detecta sola:
 *  - Servidor embebido de PHP (Windows o Linux): http://IP-LAN:8000/public/
 *  - XAMPP/Apache:                              http://IP-LAN/tramites-app/public/
 *
 * Si abres el portal como "localhost", se sustituye automáticamente por la IP
 * de la red para que el celular pueda escanear el QR.
 *
 * Overrides opcionales (variables de entorno):
 *  TRAMITES_QR_BASE  URL completa, ejemplo: http://192.168.1.10:8000/public/
 *  TRAMITES_QR_HOST  Solo host y puerto, ejemplo: 192.168.1.10:8000
 * También puedes fijar la constante URL_QR_BASE más abajo.
 */
const URL_QR_BASE = '';

function es_ip_privada(string $ip): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return false;
    }
    return (bool)preg_match('/^(?:192\.168\.|10\.|172\.(?:1[6-9]|2\d|3[01])\.)/', $ip);
}

/** IP LAN de la máquina, sin depender de la extensión sockets. */
function ip_lan_local(): string {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $esWindows = DIRECTORY_SEPARATOR === '\\' || stripos(PHP_OS, 'WIN') === 0;
    $comandos = $esWindows
        ? ['ipconfig']
        : ['hostname -I', 'ip -4 -o addr show scope global'];

    $candidatos = [];
    foreach ($comandos as $comando) {
        $salida = @shell_exec($comando . ' 2>&1');
        if (!is_string($salida) || $salida === '') {
            continue;
        }
        preg_match_all('/\b(192\.168\.\d{1,3}\.\d{1,3}|10\.\d{1,3}\.\d{1,3}\.\d{1,3}|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})\b/', $salida, $coincidencias);
        foreach ($coincidencias[0] ?? [] as $ip) {
            if (es_ip_privada($ip) && !in_array($ip, $candidatos, true)) {
                $candidatos[] = $ip;
            }
        }
    }

    // Se prefiere una IP de equipo antes que la puerta de enlace (.1).
    foreach ($candidatos as $ip) {
        if (!str_ends_with($ip, '.1')) {
            return $cache = $ip;
        }
    }
    if ($candidatos !== []) {
        return $cache = $candidatos[0];
    }

    $porNombre = gethostbyname(gethostname());
    return $cache = (es_ip_privada($porNombre) ? $porNombre : '');
}

/** Host (con puerto si aplica) que debe viajar dentro del QR. */
function host_para_qr(): string {
    $entorno = trim((string)getenv('TRAMITES_QR_HOST'));
    if ($entorno !== '') {
        return $entorno;
    }

    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $hostSolo = preg_replace('/:\d+$/', '', $host) ?: $host;
    $esLocal = in_array(strtolower($hostSolo), ['localhost', '127.0.0.1', '::1', '[::1]'], true);

    if ($host === '' || $esLocal) {
        $puerto = '';
        if (preg_match('/:(\d+)$/', $host, $coincidencia) && (int)$coincidencia[1] !== 80) {
            $puerto = ':' . $coincidencia[1];
        }
        $ip = ip_lan_local();
        return ($ip !== '' ? $ip : 'localhost') . $puerto;
    }

    return $host;
}

/** Ruta web de la raíz del proyecto: '' si es documentRoot, '/tramites-app' si está en htdocs. */
function ruta_web_proyecto(): string {
    $raiz = realpath(dirname(__DIR__));
    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));

    if ($raiz !== false && $documentRoot !== false) {
        $esWindows = DIRECTORY_SEPARATOR === '\\';
        $prefijo = $esWindows ? strtolower($documentRoot) : $documentRoot;
        $raizComparar = $esWindows ? strtolower($raiz) : $raiz;
        if (str_starts_with($raizComparar, $prefijo)) {
            $relativo = str_replace('\\', '/', substr($raiz, strlen($documentRoot)));
            return $relativo === '' || $relativo === '/' ? '' : rtrim($relativo, '/');
        }
    }

    // Fallback si el documentRoot no contiene la raíz (por ejemplo, docRoot = public/).
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $directorio = rtrim((string)dirname($script), '/');
    $directorio = (string)preg_replace('#/(?:api|public|config|data|docs|scripts)$#', '', $directorio);
    return $directorio === '' || $directorio === '.' ? '' : $directorio;
}

function url_qr_base(): string {
    $entorno = trim((string)getenv('TRAMITES_QR_BASE'));
    if ($entorno !== '') {
        return rtrim($entorno, '/') . '/';
    }
    if (URL_QR_BASE !== '') {
        return rtrim(URL_QR_BASE, '/') . '/';
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $esquema = $https ? 'https' : 'http';

    return $esquema . '://' . host_para_qr() . ruta_web_proyecto() . '/public/';
}
