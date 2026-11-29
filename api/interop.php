<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';

$docId = preg_replace('/[^A-Za-z0-9\-]/', '', (string)($_GET['doc_id'] ?? ''));

if ($docId === '' || strlen($docId) < 5) {
    json_response(['error' => 'Identificador ciudadano inválido'], 400);
}

$registryFile = __DIR__ . '/../data/interop.json';
if (file_exists($registryFile)) {
    // Registro ficticio editable: lo genera scripts/simular.py
    $mockRegistry = json_decode((string)file_get_contents($registryFile), true) ?: [];
} else {
    $mockRegistry = [
        'V-12345678' => [
            'ciudadano' => 'Ana Pérez',
            'verificados' => [
                'identidad' => [
                    'ente' => 'Servicio Nacional de Identificación',
                    'codigo_validacion' => 'ID-994821',
                    'mensaje' => 'Identidad verificada vía Servicio de Identificación — No requiere consignar copia física'
                ],
                'residencia' => [
                    'ente' => 'Registro Civil y Catastro',
                    'codigo_validacion' => 'RES-44120',
                    'mensaje' => 'Constancia de residencia vigente en sistema estatal'
                ]
            ]
        ],
        'V-87654321' => [
            'ciudadano' => 'Carlos Mendoza',
            'verificados' => [
                'identidad' => [
                    'ente' => 'Servicio Nacional de Identificación',
                    'codigo_validacion' => 'ID-771029',
                    'mensaje' => 'Identidad verificada vía Servicio de Identificación — No requiere consignar copia física'
                ]
            ]
        ]
    ];
}

$record = $mockRegistry[$docId] ?? [
    'ciudadano' => 'Ciudadano en consulta',
    'verificados' => []
];

registrar_auditoria('consulta_interoperabilidad', [
    'doc_id' => enmascarar_doc($docId),
    'datos_validados' => count((array)($record['verificados'] ?? [])),
], 'ciudadano');

json_response([
    'doc_id' => $docId,
    'ciudadano' => $record['ciudadano'],
    'verificados' => $record['verificados'],
    'timestamp' => date(DATE_ATOM)
]);
