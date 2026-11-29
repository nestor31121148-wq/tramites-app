<?php
declare(strict_types=1);

/** Almacén de los reportes de problemas enviados por los ciudadanos. */

function reportes_archivo(): string {
    return __DIR__ . '/../data/reportes.json';
}

function leer_reportes(): array {
    $archivo = reportes_archivo();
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

function guardar_reportes(array $reportes): void {
    $archivo = reportes_archivo();
    $directorio = dirname($archivo);
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }
    if (count($reportes) > 2000) {
        $reportes = array_slice($reportes, -2000);
    }
    $fp = @fopen($archivo, 'c+');
    if (!$fp) {
        return;
    }
    if (flock($fp, LOCK_EX)) {
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($reportes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function id_reporte(): string {
    return 'REP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/** Clave secreta que se entrega al ciudadano para que pueda continuar su conversación. */
function token_reporte(): string {
    return bin2hex(random_bytes(16));
}

/** Agrega un mensaje al hilo del reporte sin alterar los mensajes anteriores. */
function agregar_mensaje_reporte(array &$reporte, string $autor, string $texto, string $por = ''): void {
    $texto = texto_reporte($texto, 1000);
    if ($texto === '') {
        return;
    }
    if (!isset($reporte['mensajes']) || !is_array($reporte['mensajes'])) {
        $reporte['mensajes'] = [];
    }
    $reporte['mensajes'][] = [
        'autor' => $autor === 'admin' ? 'admin' : 'ciudadano',
        'texto' => $texto,
        'fecha' => date(DATE_ATOM),
        'por' => texto_reporte($por, 80),
    ];
}

/** Normaliza el hilo para mostrarlo y oculta la clave privada del ciudadano. */
function reporte_para_cliente(array $reporte): array {
    $mensajes = is_array($reporte['mensajes'] ?? null) ? $reporte['mensajes'] : [];
    $limpios = [];
    foreach ($mensajes as $mensaje) {
        if (!is_array($mensaje)) {
            continue;
        }
        $texto = texto_reporte($mensaje['texto'] ?? '', 1000);
        if ($texto === '') {
            continue;
        }
        $limpios[] = [
            'autor' => ($mensaje['autor'] ?? '') === 'admin' ? 'admin' : 'ciudadano',
            'texto' => $texto,
            'fecha' => texto_reporte($mensaje['fecha'] ?? '', 40),
            'por' => texto_reporte($mensaje['por'] ?? '', 80),
        ];
    }

    // Reportes creados antes del chat conservan su descripción como primer mensaje.
    if (!$limpios) {
        $limpios[] = [
            'autor' => 'ciudadano',
            'texto' => texto_reporte($reporte['descripcion'] ?? '', 1000),
            'fecha' => texto_reporte($reporte['fecha'] ?? '', 40),
            'por' => '',
        ];
    }

    unset($reporte['token_ciudadano']);
    $reporte['mensajes'] = $limpios;
    return $reporte;
}

function texto_reporte($valor, int $max = 1000): string {
    if (is_array($valor) || is_object($valor)) {
        return '';
    }
    return mb_substr(trim(strip_tags((string)$valor)), 0, $max);
}
