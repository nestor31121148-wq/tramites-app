<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';

/**
 * La simulación con datos ficticios es información de uso interno:
 * solo se entrega a una sesión de administrador autenticada.
 */
require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Método no permitido'], 405);
}

$datosFile = __DIR__ . '/../data/simulacion.json';
$informeFile = __DIR__ . '/../docs/simulacion.md';

$datos = file_exists($datosFile)
    ? (json_decode((string)file_get_contents($datosFile), true) ?: [])
    : [];
$casos = is_array($datos['casos'] ?? null) ? $datos['casos'] : [];

$pendientes = 0;
foreach ($casos as $caso) {
    $pendientes += count((array)($caso['pendientes'] ?? []));
}

registrar_auditoria('consulta_simulacion', ['casos' => count($casos)], 'administrador');

json_response([
    'aviso' => $datos['aviso'] ?? 'DATOS FICTICIOS PARA SIMULACIÓN. No son personas ni documentos reales.',
    'generada' => $datos['generada'] ?? 'Sin fecha',
    'resumen' => [
        'casos' => count($casos),
        'validados' => array_sum(array_map(static fn(array $c): int => (int)($c['validados_estado'] ?? 0), $casos)),
        'aportados' => array_sum(array_map(static fn(array $c): int => (int)($c['aportados_ciudadano'] ?? 0), $casos)),
        'pendientes' => $pendientes,
    ],
    'casos' => $casos,
    'informe' => file_exists($informeFile) ? (string)file_get_contents($informeFile) : '',
]);
