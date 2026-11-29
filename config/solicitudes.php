<?php
declare(strict_types=1);

/** Almacén de los comprobantes generados por los ciudadanos. */

function solicitudes_archivo(): string {
    return __DIR__ . '/../data/solicitudes.json';
}

function leer_solicitudes(): array {
    $archivo = solicitudes_archivo();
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

function guardar_solicitudes(array $solicitudes): void {
    $archivo = solicitudes_archivo();
    $directorio = dirname($archivo);
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }
    if (count($solicitudes) > 5000) {
        $solicitudes = array_slice($solicitudes, -5000);
    }
    $fp = @fopen($archivo, 'c+');
    if (!$fp) {
        return;
    }
    if (flock($fp, LOCK_EX)) {
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($solicitudes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function folio_valido(string $folio): bool {
    return (bool)preg_match('/^PRE-[A-Z0-9-]{4,40}$/', $folio);
}

function texto_seguro($valor, int $max = 200): string {
    return mb_substr(trim(strip_tags((string)$valor)), 0, $max);
}

/** Nombre ficticio del ciudadano según el registro simulado de interoperabilidad. */
function nombre_ciudadano_solicitud(array $solicitud): string {
    $guardado = trim((string)($solicitud['nombre_ciudadano'] ?? ''));
    if ($guardado !== '') {
        return $guardado;
    }
    $docId = (string)($solicitud['doc_id'] ?? '');
    $archivo = __DIR__ . '/../data/interop.json';
    if ($docId !== '' && file_exists($archivo)) {
        $registro = json_decode((string)file_get_contents($archivo), true);
        if (is_array($registro) && !empty($registro[$docId]['ciudadano'])) {
            return texto_seguro($registro[$docId]['ciudadano'], 120);
        }
    }
    return 'Ciudadano en consulta';
}

/** Datos que se graban dentro del dibujo que se ve al escanear el QR. */
function datos_para_dibujo(array $solicitud): array {
    $requisitos = is_array($solicitud['requisitos'] ?? null) ? $solicitud['requisitos'] : [];
    $listos = 0;
    foreach ($requisitos as $req) {
        $estado = (string)($req['estado'] ?? '');
        if (str_contains($estado, 'Estado') || str_contains($estado, 'Aportado')) {
            $listos++;
        }
    }
    return [
        'folio' => (string)($solicitud['folio'] ?? ''),
        'ciudadano' => nombre_ciudadano_solicitud($solicitud),
        'doc_id' => (string)($solicitud['doc_id'] ?? 'No indicado'),
        'estado' => (string)($solicitud['estado_admin'] ?? 'Registrada'),
        'fecha' => (string)($solicitud['fecha'] ?? ''),
        'progreso' => $listos . '/' . count($requisitos),
    ];
}

/** Resumen consistente después de que el administrador modifica un trámite. */
function resumen_solicitud(array $solicitud): string {
    $requisitos = is_array($solicitud['requisitos'] ?? null) ? $solicitud['requisitos'] : [];
    $listos = 0;
    $pendientes = [];
    foreach ($requisitos as $req) {
        $estado = (string)($req['estado'] ?? '');
        if (str_contains($estado, 'Estado') || str_contains($estado, 'Aportado')) {
            $listos++;
        } else {
            $pendientes[] = (string)($req['nombre'] ?? '');
        }
    }
    $lineas = [
        'Folio: ' . (string)($solicitud['folio'] ?? ''),
        'Trámite: ' . (string)($solicitud['tramite']['titulo'] ?? '') . ' (' . (string)($solicitud['tramite']['version'] ?? '') . ')',
        'ID Ciudadano: ' . (string)($solicitud['doc_id'] ?? 'No indicado'),
        'Ciudadano: ' . nombre_ciudadano_solicitud($solicitud),
        'Requisitos listos/validados: ' . $listos . ' de ' . count($requisitos),
        'Pendientes por aportar: ' . ($pendientes !== [] ? implode(', ', $pendientes) : 'Ninguno'),
        'Soporte adjunto: ' . (string)($solicitud['soporte'] ?? 'No adjuntado'),
        'Documentos solicitados:',
    ];
    foreach ($requisitos as $i => $req) {
        $lineas[] = ($i + 1) . '. ' . (string)($req['nombre'] ?? '-') . ' — ' . (string)($req['estado'] ?? '');
    }
    return implode(' | ', $lineas);
}
