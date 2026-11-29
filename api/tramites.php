<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';

$storeFile = __DIR__ . '/../data/store.json';

function load_store(string $file): array {
    if (!file_exists($file)) {
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        $initial = [
            'tramites' => [
                [
                    'id' => 'pasaporte-ordinario',
                    'titulo' => 'Emisión o Renovación de Pasaporte',
                    'institucion' => 'Servicio de Identificación y Migración',
                    'categoria' => 'Identidad',
                    'version' => 'v1.0',
                    'ficha' => [
                        'tiempo_respuesta' => '15 días hábiles',
                        'costo' => '120 USD (o equivalente oficial)',
                        'vigencia' => '10 años (mayores) / 5 años (menores)',
                        'canal' => 'En línea (cita) + Presencial (captura)',
                        'oficinas' => 'Sedes centrales y oficinas regionales autorizadas'
                    ],
                    'preguntas' => [
                        [
                            'id' => 'modalidad',
                            'texto' => '¿Es primera vez o renovación?',
                            'opciones' => ['primera_vez', 'renovacion']
                        ],
                        [
                            'id' => 'edad',
                            'texto' => '¿El solicitante es mayor o menor de edad?',
                            'opciones' => ['mayor', 'menor']
                        ],
                        [
                            'id' => 'apoderado',
                            'texto' => '¿Realiza el trámite mediante apoderado o representante legal?',
                            'opciones' => ['no', 'si']
                        ]
                    ],
                    'requisitos' => [
                        ['id' => 'req-id', 'nombre' => 'Documento de identidad vigente', 'interop_key' => 'identidad', 'condicion' => []],
                        ['id' => 'req-pas-ant', 'nombre' => 'Pasaporte anterior (físico o reporte)', 'interop_key' => null, 'condicion' => ['modalidad' => 'renovacion']],
                        ['id' => 'req-partida', 'nombre' => 'Acta de nacimiento certificada', 'interop_key' => null, 'condicion' => ['edad' => 'menor']],
                        ['id' => 'req-poder', 'nombre' => 'Poder notariado o autorización legal', 'interop_key' => null, 'condicion' => ['apoderado' => 'si']]
                    ]
                ],
                [
                    'id' => 'constancia-residencia',
                    'titulo' => 'Constancia de Residencia y Vivienda',
                    'institucion' => 'Registro Civil y Vivienda',
                    'categoria' => 'Vivienda',
                    'version' => 'v1.0',
                    'ficha' => [
                        'tiempo_respuesta' => '3 días hábiles',
                        'costo' => 'Gratuito',
                        'vigencia' => '90 días calendario',
                        'canal' => 'En línea / Taquilla municipal',
                        'oficinas' => 'Registros civiles y oficinas de atención al ciudadano'
                    ],
                    'preguntas' => [
                        [
                            'id' => 'tenencia',
                            'texto' => '¿Cuál es su condición de vivienda actual?',
                            'opciones' => ['propietario', 'arrendatario', 'familiar']
                        ]
                    ],
                    'requisitos' => [
                        ['id' => 'req-id2', 'nombre' => 'Documento de identidad', 'interop_key' => 'identidad', 'condicion' => []],
                        ['id' => 'req-res', 'nombre' => 'Soporte de dirección / residencia', 'interop_key' => 'residencia', 'condicion' => []],
                        ['id' => 'req-contrato', 'nombre' => 'Contrato de arrendamiento vigente', 'interop_key' => null, 'condicion' => ['tenencia' => 'arrendatario']]
                    ]
                ]
            ]
        ];
        file_put_contents($file, json_encode($initial, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    return json_decode((string)file_get_contents($file), true) ?: ['tramites' => []];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$store = load_store($storeFile);

if ($method === 'GET') {
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
    $cat = trim((string)($_GET['categoria'] ?? ''));

    $filtered = array_values(array_filter($store['tramites'], static function (array $t) use ($q, $cat): bool {
        if ($cat !== '' && strcasecmp($t['categoria'], $cat) !== 0) {
            return false;
        }
        if ($q === '') {
            return true;
        }
        $haystack = mb_strtolower($t['titulo'] . ' ' . $t['institucion'] . ' ' . $t['categoria']);
        return str_contains($haystack, $q);
    }));

    json_response(['tramites' => $filtered]);
}

if ($method === 'POST') {
    require_admin();
    $raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if (!verify_csrf($raw['csrf_token'] ?? null)) {
        registrar_auditoria('intento_guardado_sin_token', ['endpoint' => 'tramites'], 'sistema');
        json_response(['error' => 'Token CSRF inválido'], 403);
    }

    $titulo = trim((string)($raw['titulo'] ?? ''));
    $institucion = trim((string)($raw['institucion'] ?? ''));
    $categoria = trim((string)($raw['categoria'] ?? 'General'));
    $requisitoNuevo = trim((string)($raw['nuevo_requisito'] ?? ''));
    $tramiteId = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($raw['id'] ?? '')));

    if ($titulo === '' || $institucion === '') {
        json_response(['error' => 'Título e institución son obligatorios'], 400);
    }

    $updated = false;
    foreach ($store['tramites'] as &$t) {
        if ($tramiteId !== '' && $t['id'] === $tramiteId) {
            $t['titulo'] = $titulo;
            $t['institucion'] = $institucion;
            $t['categoria'] = $categoria;
            $verNum = (int)preg_replace('/[^0-9]/', '', explode('.', ltrim($t['version'], 'v'))[0] ?? '1');
            $t['version'] = 'v' . ($verNum + 1) . '.0';
            if ($requisitoNuevo !== '') {
                $t['requisitos'][] = [
                    'id' => 'req-' . uniqid(),
                    'nombre' => $requisitoNuevo,
                    'interop_key' => null,
                    'condicion' => []
                ];
            }
            $updated = true;
            break;
        }
    }
    unset($t);

    if (!$updated) {
        $newId = $tramiteId !== '' ? $tramiteId : preg_replace('/[^a-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo));
        $newId = trim((string)$newId, '-') ?: 'tramite-' . uniqid();
        $store['tramites'][] = [
            'id' => $newId,
            'titulo' => $titulo,
            'institucion' => $institucion,
            'categoria' => $categoria,
            'version' => 'v1.0',
            'ficha' => [
                'tiempo_respuesta' => trim((string)($raw['tiempo_respuesta'] ?? '5 días hábiles')),
                'costo' => trim((string)($raw['costo'] ?? 'Consultar arancel')),
                'vigencia' => trim((string)($raw['vigencia'] ?? '6 meses')),
                'canal' => trim((string)($raw['canal'] ?? 'Presencial / En línea')),
                'oficinas' => trim((string)($raw['oficinas'] ?? 'Sede principal'))
            ],
            'preguntas' => [],
            'requisitos' => $requisitoNuevo !== '' ? [[
                'id' => 'req-' . uniqid(),
                'nombre' => $requisitoNuevo,
                'interop_key' => null,
                'condicion' => []
            ]] : []
        ];
    }

    file_put_contents($storeFile, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    registrar_auditoria($updated ? 'actualizo_tramite' : 'creo_tramite', [
        'titulo' => $titulo,
        'categoria' => $categoria,
        'con_requisito_nuevo' => $requisitoNuevo !== '' ? 'si' : 'no',
    ], 'administrador');
    json_response(['ok' => true, 'tramites' => $store['tramites']]);
}

json_response(['error' => 'Método no permitido'], 405);
