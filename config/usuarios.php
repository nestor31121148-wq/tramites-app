<?php
declare(strict_types=1);

/** Almacén de ciudadanos registrados. Nunca se entrega el hash de la contraseña al navegador. */

function usuarios_archivo(): string {
    return __DIR__ . '/../data/usuarios.json';
}

function leer_usuarios(): array {
    $archivo = usuarios_archivo();
    if (!file_exists($archivo)) {
        return [];
    }
    $fp = @fopen($archivo, 'rb');
    if (!$fp) {
        return [];
    }
    flock($fp, LOCK_SH);
    $datos = json_decode((string)stream_get_contents($fp), true);
    flock($fp, LOCK_UN);
    fclose($fp);
    return is_array($datos) ? $datos : [];
}

function guardar_usuarios(array $usuarios): void {
    $archivo = usuarios_archivo();
    $directorio = dirname($archivo);
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }
    if (count($usuarios) > 5000) {
        $usuarios = array_slice($usuarios, -5000);
    }
    $fp = @fopen($archivo, 'c+');
    if (!$fp) {
        return;
    }
    if (flock($fp, LOCK_EX)) {
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function texto_usuario($valor, int $max = 120): string {
    if (is_array($valor) || is_object($valor)) {
        return '';
    }
    return mb_substr(trim(strip_tags((string)$valor)), 0, $max);
}

function usuario_id_nuevo(): string {
    return 'USR-' . strtoupper(bin2hex(random_bytes(6)));
}

function usuario_buscar_por_id(string $id): ?array {
    foreach (leer_usuarios() as $u) {
        if (($u['id'] ?? '') === $id) {
            return $u;
        }
    }
    return null;
}

function usuario_buscar_por_usuario(string $usuario): ?array {
    $usuario = strtolower(trim($usuario));
    foreach (leer_usuarios() as $u) {
        if (strtolower((string)($u['usuario'] ?? '')) === $usuario) {
            return $u;
        }
    }
    return null;
}

function usuario_buscar_por_doc(string $docId): ?array {
    $docId = strtoupper(trim($docId));
    if ($docId === '') {
        return null;
    }
    foreach (leer_usuarios() as $u) {
        if (strtoupper((string)($u['doc_id'] ?? '')) === $docId) {
            return $u;
        }
    }
    return null;
}

function usuario_perfil(array $usuario): array {
    unset($usuario['password_hash']);
    return [
        'id' => (string)($usuario['id'] ?? ''),
        'usuario' => (string)($usuario['usuario'] ?? ''),
        'nombre' => (string)($usuario['nombre'] ?? ''),
        'doc_id' => (string)($usuario['doc_id'] ?? ''),
        'email' => (string)($usuario['email'] ?? ''),
        'activo' => (bool)($usuario['activo'] ?? true),
        'fecha' => (string)($usuario['fecha'] ?? ''),
        'ultimo_acceso' => (string)($usuario['ultimo_acceso'] ?? ''),
        'demo' => (bool)($usuario['demo'] ?? false),
    ];
}

/** Devuelve el usuario de la sesión ciudadana, o null si no está activo. */
function usuario_actual(): ?array {
    $id = (string)($_SESSION['usuario_id'] ?? '');
    if ($id === '') {
        return null;
    }
    $usuario = usuario_buscar_por_id($id);
    if ($usuario === null || !($usuario['activo'] ?? true)) {
        return null;
    }
    return $usuario;
}

/** Alta de ciudadano. Devuelve ['ok' => bool, 'error' => string, 'usuario' => array]. */
function crear_usuario(array $datos): array {
    $usuario = strtolower(texto_usuario($datos['usuario'] ?? '', 40));
    $nombre = texto_usuario($datos['nombre'] ?? '', 120);
    $docId = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', texto_usuario($datos['doc_id'] ?? '', 40)) ?: '');
    $email = texto_usuario($datos['email'] ?? '', 160);
    $password = (string)($datos['password'] ?? '');

    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $usuario)) {
        return ['ok' => false, 'error' => 'El usuario debe tener entre 3 y 40 letras, números, puntos, guiones o guiones bajos.', 'usuario' => []];
    }
    if (mb_strlen($nombre) < 2) {
        return ['ok' => false, 'error' => 'Escribe tu nombre completo.', 'usuario' => []];
    }
    if (!preg_match('/^[A-Z0-9-]{4,30}$/', $docId)) {
        return ['ok' => false, 'error' => 'El identificador debe tener entre 4 y 30 caracteres (letras, números o guiones).', 'usuario' => []];
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo no tiene un formato válido.', 'usuario' => []];
    }
    if (mb_strlen($password) < 8) {
        return ['ok' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres.', 'usuario' => []];
    }
    if (usuario_buscar_por_usuario($usuario) !== null) {
        return ['ok' => false, 'error' => 'Ese usuario ya está registrado.', 'usuario' => []];
    }
    if (usuario_buscar_por_doc($docId) !== null) {
        return ['ok' => false, 'error' => 'Ese identificador ya tiene una cuenta registrada.', 'usuario' => []];
    }

    $registro = [
        'id' => usuario_id_nuevo(),
        'usuario' => $usuario,
        'nombre' => $nombre,
        'doc_id' => $docId,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'activo' => true,
        'fecha' => date(DATE_ATOM),
        'ultimo_acceso' => '',
        'demo' => false,
    ];

    $usuarios = leer_usuarios();
    $usuarios[] = $registro;
    guardar_usuarios($usuarios);
    return ['ok' => true, 'error' => '', 'usuario' => usuario_perfil($registro)];
}

/** Verifica credenciales y actualiza el último acceso. */
function autenticar_usuario(string $usuario, string $password): ?array {
    $encontrado = usuario_buscar_por_usuario($usuario);
    if ($encontrado === null || !($encontrado['activo'] ?? true)) {
        return null;
    }
    if (!password_verify($password, (string)($encontrado['password_hash'] ?? ''))) {
        return null;
    }

    $usuarios = leer_usuarios();
    foreach ($usuarios as $i => $u) {
        if (($u['id'] ?? '') === ($encontrado['id'] ?? '')) {
            $usuarios[$i]['ultimo_acceso'] = date(DATE_ATOM);
            guardar_usuarios($usuarios);
            $encontrado = $usuarios[$i];
            break;
        }
    }
    return usuario_perfil($encontrado);
}
