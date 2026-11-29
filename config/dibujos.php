<?php
declare(strict_types=1);

/**
 * Dibujos vectoriales del documento que el ciudadano está pidiendo.
 * Se muestran ÚNICAMENTE en la página que abre el QR desde el celular
 * y en el panel del administrador. Nunca se insertan en los PDF.
 */

function svg_h($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

/** Línea de datos del ciudadano dentro del dibujo. */
function svg_dato(string $etiqueta, $valor, int $y, int $max = 30): string {
    $valor = mb_substr(trim((string)$valor), 0, $max);
    return '<text x="16" y="' . $y . '" font-family="Arial, sans-serif" font-size="9" fill="#334155">'
        . '<tspan font-weight="bold" fill="#4f46e5">' . svg_h($etiqueta) . ': </tspan>'
        . svg_h($valor !== '' ? $valor : '—') . '</text>';
}

function svg_dibujo(string $tramiteId, array $datos = []): string {
    $id = strtolower(trim($tramiteId));

    $pasaporte = <<<'SVG'
<rect x="52" y="62" width="14" height="168" rx="3" fill="#93c5fd"/>
<rect x="60" y="55" width="120" height="176" rx="9" fill="#1e3a8a"/>
<rect x="70" y="65" width="100" height="156" rx="4" fill="none" stroke="#fbbf24" stroke-width="2"/>
<circle cx="120" cy="112" r="24" fill="none" stroke="#fbbf24" stroke-width="2"/>
<path d="M120 92 L125 106 L140 106 L128 115 L133 130 L120 121 L107 130 L112 115 L100 106 L115 106 Z" fill="#fbbf24"/>
<text x="120" y="163" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#ffffff">PASAPORTE</text>
<text x="120" y="181" text-anchor="middle" font-family="Arial, sans-serif" font-size="9" fill="#bfdbfe">REPÚBLICA · DEMO</text>
<rect x="88" y="195" width="64" height="2" rx="1" fill="#fbbf24"/>
<rect x="98" y="204" width="44" height="2" rx="1" fill="#60a5fa"/>
SVG;

    $vivienda = <<<'SVG'
<rect x="46" y="52" width="148" height="184" rx="7" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
<rect x="46" y="52" width="148" height="30" rx="7" fill="#0f766e"/>
<text x="120" y="72" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="#ffffff">CONSTANCIA</text>
<text x="120" y="86" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" fill="#ccfbf1">DE RESIDENCIA Y VIVIENDA</text>
<path d="M80 122 L120 94 L160 122 Z" fill="#f59e0b"/>
<rect x="90" y="122" width="60" height="52" fill="#fed7aa"/>
<rect x="114" y="143" width="14" height="31" fill="#0f766e"/>
<rect x="98" y="132" width="12" height="12" fill="#bae6fd" stroke="#ffffff"/>
<rect x="130" y="132" width="12" height="12" fill="#bae6fd" stroke="#ffffff"/>
<rect x="62" y="188" width="116" height="3" rx="1.5" fill="#94a3b8"/>
<rect x="62" y="200" width="96" height="3" rx="1.5" fill="#cbd5e1"/>
<rect x="62" y="212" width="108" height="3" rx="1.5" fill="#cbd5e1"/>
SVG;

    $cedula = <<<'SVG'
<rect x="32" y="84" width="176" height="116" rx="12" fill="#e0f2fe" stroke="#0284c7" stroke-width="2"/>
<rect x="32" y="84" width="176" height="26" rx="12" fill="#0284c7"/>
<text x="120" y="102" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="bold" fill="#ffffff">CÉDULA DE IDENTIDAD</text>
<rect x="48" y="122" width="44" height="58" rx="5" fill="#ffffff" stroke="#94a3b8"/>
<circle cx="70" cy="142" r="11" fill="#94a3b8"/>
<path d="M55 176 Q70 152 85 176 Z" fill="#94a3b8"/>
<rect x="104" y="126" width="82" height="4" rx="2" fill="#0284c7"/>
<rect x="104" y="138" width="64" height="3" rx="1.5" fill="#7dd3fc"/>
<rect x="104" y="148" width="72" height="3" rx="1.5" fill="#7dd3fc"/>
<rect x="104" y="162" width="24" height="18" rx="3" fill="#fbbf24"/>
<path d="M110 162 V180 M118 162 V180" stroke="#d97706" stroke-width="1"/>
<text x="170" y="188" text-anchor="end" font-family="Arial, sans-serif" font-size="9" fill="#0369a1">DEMO</text>
SVG;

    $circulacion = <<<'SVG'
<rect x="42" y="52" width="156" height="184" rx="7" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
<rect x="42" y="52" width="156" height="30" rx="7" fill="#b91c1c"/>
<text x="120" y="72" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="#ffffff">PERMISO DE CIRCULACIÓN</text>
<path d="M70 132 L82 112 H158 L170 132 Z" fill="#ef4444"/>
<rect x="68" y="130" width="104" height="34" rx="8" fill="#ef4444"/>
<rect x="88" y="116" width="26" height="14" rx="3" fill="#bfdbfe"/>
<rect x="122" y="116" width="26" height="14" rx="3" fill="#bfdbfe"/>
<circle cx="90" cy="166" r="11" fill="#1f2937"/>
<circle cx="150" cy="166" r="11" fill="#1f2937"/>
<circle cx="90" cy="166" r="4" fill="#9ca3af"/>
<circle cx="150" cy="166" r="4" fill="#9ca3af"/>
<rect x="58" y="192" width="124" height="3" rx="1.5" fill="#94a3b8"/>
<rect x="58" y="204" width="88" height="3" rx="1.5" fill="#cbd5e1"/>
SVG;

    $nacimiento = <<<'SVG'
<rect x="46" y="52" width="148" height="184" rx="7" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
<rect x="46" y="52" width="148" height="30" rx="7" fill="#7c3aed"/>
<text x="120" y="72" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" font-weight="bold" fill="#ffffff">REGISTRO DE</text>
<text x="120" y="86" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" fill="#ede9fe">NACIMIENTO</text>
<circle cx="120" cy="126" r="22" fill="#fde68a"/>
<path d="M104 118 Q120 100 136 118" fill="none" stroke="#b45309" stroke-width="3"/>
<circle cx="112" cy="126" r="2.5" fill="#78350f"/>
<circle cx="128" cy="126" r="2.5" fill="#78350f"/>
<path d="M114 136 Q120 141 126 136" fill="none" stroke="#b45309" stroke-width="2"/>
<path d="M94 176 Q120 144 146 176 Z" fill="#ddd6fe"/>
<rect x="62" y="194" width="116" height="3" rx="1.5" fill="#94a3b8"/>
<rect x="62" y="206" width="92" height="3" rx="1.5" fill="#cbd5e1"/>
SVG;

    $contenido = match ($id) {
        'constancia-residencia' => $vivienda,
        'cedula-identidad-demo' => $cedula,
        'permiso-circulacion-demo' => $circulacion,
        'registro-nacimiento-demo' => $nacimiento,
        default => $pasaporte,
    };

    $titulo = match ($id) {
        'constancia-residencia' => 'Constancia de residencia',
        'cedula-identidad-demo' => 'Cédula de identidad',
        'permiso-circulacion-demo' => 'Permiso de circulación',
        'registro-nacimiento-demo' => 'Registro de nacimiento',
        default => 'Pasaporte',
    };

    $folio = (string)($datos['folio'] ?? '—');
    $ciudadano = (string)($datos['ciudadano'] ?? '—');
    $docId = (string)($datos['doc_id'] ?? '—');
    $estado = (string)($datos['estado'] ?? 'Registrada');
    $fecha = str_replace('T', ' ', (string)($datos['fecha'] ?? '—'));

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 352" role="img" aria-label="Dibujo de ' . svg_h($titulo) . ' con los datos del ciudadano">'
        . '<rect x="0" y="0" width="240" height="352" rx="18" fill="#f8faff"/>'
        . '<rect x="0" y="0" width="240" height="8" rx="4" fill="#4f46e5"/>'
        . $contenido
        . '<text x="120" y="248" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="#4f46e5">' . svg_h($titulo) . '</text>'
        . '<line x1="12" y1="258" x2="228" y2="258" stroke="#c7d2fe" stroke-width="1"/>'
        . '<text x="16" y="272" font-family="Arial, sans-serif" font-size="8" font-weight="bold" fill="#64748b">DATOS DEL CIUDADANO · SIMULADOS</text>'
        . svg_dato('Folio', $folio, 287)
        . svg_dato('Ciudadano', $ciudadano, 302)
        . svg_dato('Identificador', $docId, 317, 18)
        . svg_dato('Estado', $estado, 332, 22)
        . svg_dato('Fecha', mb_substr($fecha, 0, 16), 347, 22)
        . '</svg>';
}

/** True cuando la petición viene de un teléfono/tablet (o se pide la vista de prueba). */
function es_vista_celular(): bool {
    $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (preg_match('/mobile|android|iphone|ipad|ipod|windows phone|opera mini|silk/', $ua)) {
        return true;
    }
    return (string)($_GET['vista'] ?? '') === 'celular';
}
