<?php
/**
 * Encabezado institucional venezolano (DEMO).
 * El escudo y las insignias son representaciones estilizadas hechas en HTML/CSS/SVG:
 * no son logos oficiales ni se descargan archivos externos.
 */
$entesGobierno = [
    ['rv',     'RV',     'Bolivariana',              'República Bolivariana de Venezuela'],
    ['mppijp', 'MPPIJP', 'Interior · Justicia · Paz', 'Ministerio del Poder Popular de Interior, Justicia y Paz'],
    ['saime',  'SAIME',  'Identificación · Migración', 'Servicio Administrativo de Identificación, Migración y Extranjería'],
    ['seniat', 'SENIAT', 'Tributos · Aduanas',        'Servicio Nacional Integrado de Administración Aduanera y Tributaria'],
    ['rc',     'RC',     'Registro Civil',           'Registro Civil y Vivienda (SIMULADO)'],
];
?>
<div class="cabecera-institucional">
  <div class="ve-identidad">
    <svg class="ve-escudo" viewBox="0 0 64 72" role="img" aria-label="Escudo de armas venezolano, representación DEMO">
      <defs>
        <clipPath id="ve-escudo-clip">
          <path d="M32 2 L59 10 V35 C59 53 46 65 32 70 C18 65 5 53 5 35 V10 Z" />
        </clipPath>
      </defs>
      <g clip-path="url(#ve-escudo-clip)">
        <rect x="0" y="0" width="64" height="24" fill="#fdd116" />
        <rect x="0" y="24" width="64" height="24" fill="#005bac" />
        <rect x="0" y="48" width="64" height="24" fill="#cf142b" />
        <g fill="#ffffff" font-size="6" text-anchor="middle" font-family="Arial, sans-serif">
          <text x="12" y="20">★</text><text x="21" y="17">★</text><text x="32" y="16">★</text>
          <text x="43" y="17">★</text><text x="52" y="20">★</text>
        </g>
        <circle cx="32" cy="36" r="9" fill="#ffffff" />
        <text x="32" y="40" text-anchor="middle" font-size="11" fill="#005bac" font-family="Arial, sans-serif">★</text>
        <path d="M11 63 Q3 48 9 30 M53 63 Q61 48 55 30" fill="none" stroke="#d7f5e6" stroke-width="2" stroke-linecap="round" />
      </g>
      <path d="M32 2 L59 10 V35 C59 53 46 65 32 70 C18 65 5 53 5 35 V10 Z" fill="none" stroke="#ffffff" stroke-width="2.5" />
    </svg>
    <span class="ve-nombre">
      <strong>Gobierno Bolivariano de Venezuela</strong>
      <small>República Bolivariana de Venezuela · SIMULADO / DEMO</small>
    </span>
  </div>
  <div class="brand-logos" role="group" aria-label="Entes gubernamentales venezolanos (insignias DEMO)">
    <?php foreach ($entesGobierno as [$clase, $sigla, $detalle, $titulo]): ?>
      <span class="ente-logo ente-<?= htmlspecialchars($clase, ENT_QUOTES, 'UTF-8') ?>"
            role="img"
            title="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>">
        <b><?= htmlspecialchars($sigla, ENT_QUOTES, 'UTF-8') ?></b>
        <small><?= htmlspecialchars($detalle, ENT_QUOTES, 'UTF-8') ?></small>
      </span>
    <?php endforeach; ?>
  </div>
</div>
