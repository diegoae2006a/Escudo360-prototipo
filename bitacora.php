
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

requerirAdministrador();

/* ZONA HORARIA DE MEXICO */

date_default_timezone_set('America/Mexico_City');

$id_empresa = (int)$_SESSION['id_empresa'];

function eBitacora($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    'SELECT nombre FROM empresas
     WHERE id_empresa = ?'
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* CONSULTAR HISTORIAL */

$stmt = $pdo->prepare(
    "SELECT h.*, u.nombre, u.rol
     FROM historial_accesos h
     INNER JOIN usuarios u
        ON h.id_usuario = u.id_usuario
     WHERE u.id_empresa = ?
     ORDER BY h.id_acceso DESC"
);

$stmt->execute([$id_empresa]);

$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ESTADISTICAS */

$total = count($registros);

$exitosos = 0;
$fallidos = 0;
$bloqueados = 0;

foreach ($registros as $fila) {

    if ($fila['resultado'] === 'Exitoso') {
        $exitosos++;
    }

    if ($fila['resultado'] === 'Fallido') {
        $fallidos++;
    }

    if ($fila['resultado'] === 'Bloqueado') {
        $bloqueados++;
    }
}

$porcentaje = $total > 0
    ? round($exitosos / $total * 100)
    : 0;

/* ICONOS SVG */

function iconoBitacora($nombre) {

    $iconos = [

        'activity' => '<path d="M2 12h5l4-9 4 18 4-9h3"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'warning' => '<path d="M12 3 2 21h20zM12 9v5m0 3v1"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'blocked' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6zM9 9l6 6m0-6-6 6"/>',

        'history' => '<path d="M3 12a9 9 0 1 1 9 9M3 4v8h8M12 7v5l3 2"/>',

        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'chart' => '<path d="M3 3v18h18M7 16v-5m5 5V7m5 9V4"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'print' => '<path d="M6 9V2h12v7M6 18H3V9h18v9h-3M6 14h12v8H6z"/>',

        'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="24" height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos['shield'])
        . '</svg>';
}

/* COLORES DE RESULTADOS */

function colorBitacora($estado) {

    $colores = [

        'Exitoso' => 'verde',

        'Fallido' => 'amarillo',

        'Bloqueado' => 'rojo'

    ];

    return $colores[$estado] ?? 'azul';
}

/* TARJETAS */

$tarjetas = [

    [
        'Total de accesos',
        $total,
        'Eventos registrados',
        'activity',
        '#38bdf8',
        '#103452'
    ],

    [
        'Accesos exitosos',
        $exitosos,
        'Autorizaciones correctas',
        'check',
        '#34d399',
        '#103d36'
    ],

    [
        'Intentos fallidos',
        $fallidos,
        'Requieren seguimiento',
        'warning',
        '#fbbf24',
        '#40321c'
    ],

    [
        'Accesos bloqueados',
        $bloqueados,
        'Accesos restringidos',
        'blocked',
        '#fb7185',
        '#482333'
    ]

];

$grafica = [

    ['Exitosos', $exitosos, '#34d399'],

    ['Fallidos', $fallidos, '#fbbf24'],

    ['Bloqueados', $bloqueados, '#fb7185']

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Bitácora | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

/* ESTILOS GENERALES */

body.bitacora-v41 {
    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.bitacora-v41 .contenido {
    min-height: 100vh;
    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.b41 {
    max-width: 1800px;
    padding: 22px;
    margin: auto;
}

.b41 * {
    box-sizing: border-box;
}

.b41 [hidden] {
    display: none !important;
}

/* CABECERA */

.b41-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;
    border-bottom: 1px solid #263d58;
}

.b41-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.b41-brand img {
    width: 45px;
    height: 45px;
}

.b41-brand strong {
    display: block;
    font-size: 18px;
}

.b41-brand small {
    color: #94a3b8;
    font-size: 12px;
}

.b41-private {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 12px;
}

.b41-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.b41-heading h1 {
    margin: 0 0 8px;
    color: #f8fafc;
    font-size: clamp(25px, 3vw, 35px);
}

.b41-muted,
.b41-heading p {
    color: #94a3b8;
    font-size: 13px;
    line-height: 1.6;
}

/* BOTONES */

.b41 .b41-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: auto;
    min-height: 44px;
    margin: 0;
    padding: 11px 16px;
    border-radius: 9px;
    border: 1px solid #2994f4;
    background: linear-gradient(
        135deg,
        #0d8aec,
        #135ac5
    );
    color: #fff;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.b41 .b41-btn svg {
    width: 19px;
    height: 19px;
}

.b41 .b41-btn:hover {
    filter: brightness(1.15);
}

.b41 .b41-secondary {
    background: #17273d;
    color: #cbd5e1;
    border-color: #304b67;
}

.b41-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

/* TARJETAS */

.b41-metrics {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.b41-metric {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 115px;
    padding: 18px 15px;
    border: 1px solid var(--accent);
    border-radius: 13px;
    background: linear-gradient(
        135deg,
        var(--shade),
        #101b2c
    );
}

.b41-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    background: var(--shade);
    color: var(--accent);
    border-radius: 11px;
}

.b41-metric small {
    color: #cbd5e1;
    font-size: 12px;
}

.b41-metric strong {
    display: block;
    margin-top: 5px;
    font-size: 32px;
}

.b41-metric p {
    color: var(--accent);
    font-size: 11px;
    margin: 5px 0 0;
}

/* PANELES */

.b41-panel {
    min-width: 0;
    background: linear-gradient(
        145deg,
        #102035,
        #0d1828
    );
    border: 1px solid #263d58;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 18px;
}

.b41-panel h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 18px;
    font-size: 19px;
}

.b41-panel h2 svg {
    color: #38bdf8;
    flex-shrink: 0;
}

.b41-panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.b41-panel-top h2 {
    margin: 0;
}

.b41-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

/* GRAFICAS */

.b41-graph-row {
    display: grid;
    grid-template-columns: 85px 1fr 35px;
    align-items: center;
    gap: 12px;
    margin: 22px 0;
    font-size: 13px;
}

.b41-track {
    width: 100%;
    height: 13px;
    background: #263b51;
    border-radius: 10px;
    overflow: hidden;
}

.b41-track span {
    display: block;
    height: 100%;
    border-radius: 10px;
}

.b41-progress {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 22px;
}

.b41-donut {
    width: 145px;
    height: 145px;
    flex-shrink: 0;
    border-radius: 50%;
    background: conic-gradient(
        #34d399 var(--avance),
        #263b51 0
    );
    display: grid;
    place-items: center;
}

.b41-donut-inner {
    width: 118px;
    height: 118px;
    border-radius: 50%;
    background: #102035;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.b41-donut-inner strong {
    font-size: 30px;
}

.b41-donut-inner small {
    color: #6ee7b7;
    font-size: 11px;
}

.b41-progress-info {
    flex: 1;
    min-width: 140px;
}

/* BUSCADOR Y FILTROS */

.b41-filters {
    display: grid;
    grid-template-columns:
        minmax(0, 2fr)
        minmax(0, 1fr)
        minmax(0, 1fr)
        auto;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.b41-search {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 14px;
    height: 48px;
    min-width: 0;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 9px;
}

.b41-search svg {
    color: #94a3b8;
    flex-shrink: 0;
}

.b41 .b41-search #buscarBitacora {
    width: 100%;
    min-width: 0;
    padding: 10px 0 !important;
    border: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
    color: #e2e8f0;
    outline: none;
    font-family: inherit;
    font-size: 13px;
}

.b41-search:focus-within {
    border-color: #38bdf8;
}

.b41 .b41-filters select,
.b41 .b41-filters input[type="date"] {
    width: 100%;
    min-width: 0;
    height: 48px;
    padding: 10px 12px !important;
    margin: 0 !important;
    background: #091525;
    color: #e2e8f0;
    border: 1px solid #30465f;
    border-radius: 9px;
    font-family: inherit;
    font-size: 13px;
    color-scheme: dark;
}

.b41 .b41-filters #limpiarBitacora {
    height: 48px;
    margin: 0;
}

.b41-counter {
    padding: 7px 12px;
    border-radius: 20px;
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
    font-size: 12px;
}

/* TABLA */

.b41-table-wrap {
    overflow-x: auto;
}

.b41-table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
    font-size: 13px;
}

.b41-table th {
    padding: 15px 12px;
    background: #091525;
    color: #94a3b8;
    text-align: left;
    border-bottom: 1px solid #263d58;
}

.b41-table td {
    padding: 16px 12px;
    color: #e2e8f0;
    vertical-align: middle;
    border-bottom: 1px solid #23364d;
    overflow-wrap: anywhere;
}

.b41-table tr:hover td {
    background: #172b40;
}

.b41-user {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 150px;
}

.b41-avatar {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    background: #103452;
    color: #38bdf8;
    border-radius: 10px;
}

.b41-user small {
    display: block;
    margin-top: 5px;
    color: #94a3b8;
    font-size: 11px;
    overflow-wrap: anywhere;
}

.b41-date {
    white-space: nowrap;
}

/* ESTADOS */

.b41-tag {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.b41-tag.verde {
    background: #103d36;
    color: #6ee7b7;
    border: 1px solid #34d39940;
}

.b41-tag.amarillo {
    background: #40321c;
    color: #fcd34d;
    border: 1px solid #fbbf2440;
}

.b41-tag.rojo {
    background: #482333;
    color: #fda4af;
    border: 1px solid #fb718540;
}

.b41-tag.azul {
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
}

.b41-empty {
    padding: 35px !important;
    text-align: center;
    color: #94a3b8 !important;
}

/* AVISO DE SEGURIDAD */

.b41-note {
    display: flex;
    align-items: center;
    gap: 14px;
    background: #103452;
    color: #a9c9e6;
    border: 1px solid #24618d;
    border-radius: 10px;
    padding: 17px;
    margin-bottom: 18px;
    font-size: 13px;
    line-height: 1.6;
}

.b41-note svg {
    flex-shrink: 0;
    color: #38bdf8;
}

.b41-footer {
    padding: 20px 0;
    text-align: center;
    color: #7890aa;
    font-size: 12px;
}

.b41-print-title,
.b41-print-footer {
    display: none;
}

/* ANIMACIONES */

@keyframes entradaB41 {

    from {
        opacity: 0;
        transform: translateY(7px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.b41-panel,
.b41-metric {
    animation: entradaB41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .b41-panel,
    .b41-metric {
        animation: none;
    }
}

/* VERSION MOVIL */

@media screen and (max-width: 1250px) {

    .b41-metrics,
    .b41-filters {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media screen and (max-width: 768px) {

    .bitacora-v41 .contenido {
        margin-left: 0;
        padding-bottom: 100px;
    }

    .b41 {
        padding: 65px 14px 14px;
    }

    .b41-grid,
    .b41-filters {
        grid-template-columns: 1fr;
    }

    .b41-panel {
        padding: 16px;
    }

    .b41-metrics {
        gap: 10px;
    }

    .b41-metric {
        gap: 8px;
        padding: 12px 9px;
    }

    .b41-icon {
        width: 34px;
        height: 34px;
    }

    .b41-metric strong {
        font-size: 25px;
    }
}

/* CONFIGURACION PDF */

@page {
    size: A4 landscape;
    margin: 12mm;
}

@media print {

    body.bitacora-v41 {
        display: block !important;
        background: white !important;
        color: #172033 !important;
        overflow: visible !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }

    #sidebar,
    #menuBoton,
    #menuFondo,
    #barraInferior360,
    .sidebar,
    nav,
    header,
    footer,
    .b41-top,
    .b41-heading,
    .b41-actions,
    .b41-filters,
    .b41-note {
        display: none !important;
    }

    .bitacora-v41 .contenido {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: none !important;
        min-height: 0 !important;
        background: white !important;
        overflow: visible !important;
    }

    .b41 {
        padding: 0 !important;
        max-width: none !important;
        color: #172033 !important;
    }

    /* ENCABEZADO DEL PDF */

    .b41-print-title {
        display: block !important;
        padding-bottom: 15px;
        margin-bottom: 15px;
        border-bottom: 3px solid #0369a1;
    }

    .b41-print-brand {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .b41-print-logo {
        display: grid;
        place-items: center;
        width: 65px;
        height: 65px;
        background: #102035;
        border-radius: 12px;
        flex-shrink: 0;
    }

    .b41-print-logo img {
        width: 55px;
        height: 55px;
        object-fit: contain;
    }

    .b41-print-title h1 {
        color: #102e45 !important;
        font-size: 21pt;
        margin: 0 0 8px;
    }

    .b41-print-title p {
        margin: 4px 0;
        font-size: 10pt;
    }

    .b41-panel,
    .b41-metric {
        background: white !important;
        color: #172033 !important;
        border: 1px solid #cbd5e1 !important;
        animation: none !important;
    }

    .b41-panel h2 {
        color: #102e45 !important;
        break-after: avoid;
    }

    .b41-metrics {
        grid-template-columns:
            repeat(4, minmax(0, 1fr));
        break-inside: avoid;
    }

    .b41-grid {
        break-inside: avoid;
    }

    .b41 small,
    .b41 p {
        color: #475569 !important;
    }

    .b41-donut-inner {
        background: white !important;
        color: #172033 !important;
    }

    .b41-table-wrap {
        overflow: visible !important;
    }

    .b41-table {
        width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed;
        font-size: 9pt;
    }

    .b41-table thead {
        display: table-header-group;
    }

    .b41-table th {
        background: #17354b !important;
        color: white !important;
    }

    .b41-table td {
        background: white !important;
        color: #172033 !important;
        border: 1px solid #cbd5e1 !important;
        padding: 9px 6px;
    }

    .b41-table tr {
        break-inside: avoid;
    }

    .b41-user {
        min-width: 0;
    }

    .b41-avatar {
        display: none;
    }

    .b41-date {
        white-space: normal;
    }

    .b41-counter {
        background: #eaf2f8 !important;
        color: #172033 !important;
    }

    /* COLORES DE ESTADOS EN PDF */

    .b41-tag.verde {
        background: #dcfce7 !important;
        color: #166534 !important;
    }

    .b41-tag.amarillo {
        background: #fef3c7 !important;
        color: #92400e !important;
    }

    .b41-tag.rojo {
        background: #fee2e2 !important;
        color: #991b1b !important;
    }

    /* PIE DEL DOCUMENTO */

    .b41-print-footer {
        display: block !important;
        text-align: center;
        padding: 12px;
        margin-top: 18px;
        border-top: 1px solid #cbd5e1;
        font-size: 9pt;
        color: #475569;
        break-inside: avoid;
    }
}

</style>

</head>

<body class="bitacora-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="b41">

    <!-- CABECERA -->

    <div class="b41-top">

        <div class="b41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>

                    Gestión de ciberseguridad

                </strong>

                <small>

                    <?= eBitacora(
                        $empresa['nombre'] ?? 'Empresa'
                    ) ?>

                </small>

            </div>

        </div>

        <div class="b41-private">

            <?= iconoBitacora('lock') ?>

            Acceso exclusivo del administrador

        </div>

    </div>

    <div class="b41-heading">

        <div>

            <h1>Bitácora de seguridad</h1>

            <p>

                Monitoreo y auditoría de accesos empresariales.

            </p>

        </div>

        <div class="b41-actions">

            <a href="bitacora.php"
               class="b41-btn b41-secondary">

                <?= iconoBitacora('refresh') ?>

                Actualizar

            </a>

            <button type="button"
                    class="b41-btn"
                    id="exportarBitacora">

                <?= iconoBitacora('print') ?>

                Exportar PDF

            </button>

        </div>

    </div>

    <!-- ENCABEZADO DEL PDF -->

    <div class="b41-print-title">

        <div class="b41-print-brand">

            <div class="b41-print-logo">

                <img src="logo-v4.svg"
                     alt="Escudo360">

            </div>

            <div>

                <h1>

                    Escudo360 PYME | Bitácora de seguridad

                </h1>

                <p>

                    <?= eBitacora(
                        $empresa['nombre'] ?? 'Empresa'
                    ) ?>

                    · Documento confidencial

                </p>

                <p>

                    Generado por:

                    <?= eBitacora(
                        $_SESSION['nombre'] ?? 'Administrador'
                    ) ?>

                </p>

                <p id="fechaImpresionBitacora">

                    Fecha de consulta:

                    <?= date('d/m/Y H:i:s') ?>

                    · Hora de Ciudad de México

                </p>

            </div>

        </div>

    </div>

    <!-- INDICADORES -->

    <section class="b41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <article class="b41-metric"
                     style="
                        --accent:<?= $tarjeta[4] ?>;
                        --shade:<?= $tarjeta[5] ?>
                     ">

                <div class="b41-icon">

                    <?= iconoBitacora($tarjeta[3]) ?>

                </div>

                <div>

                    <small>

                        <?= eBitacora($tarjeta[0]) ?>

                    </small>

                    <strong>

                        <?= (int)$tarjeta[1] ?>

                    </strong>

                    <p>

                        <?= eBitacora($tarjeta[2]) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- GRAFICAS -->

    <div class="b41-grid">

        <section class="b41-panel">

            <h2>

                <?= iconoBitacora('chart') ?>

                Distribución de accesos

            </h2>

            <?php foreach ($grafica as $dato): ?>

                <?php

                $avance = $total > 0
                    ? $dato[1] / $total * 100
                    : 0;

                ?>

                <div class="b41-graph-row">

                    <span>

                        <?= eBitacora($dato[0]) ?>

                    </span>

                    <div class="b41-track">

                        <span style="
                            width:<?= $avance ?>%;
                            background:<?= $dato[2] ?>
                        "></span>

                    </div>

                    <strong>

                        <?= (int)$dato[1] ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <p class="b41-muted">

                Distribución de los eventos registrados
                para usuarios de la empresa.

            </p>

        </section>

        <section class="b41-panel">

            <h2>

                <?= iconoBitacora('shield') ?>

                Accesos exitosos

            </h2>

            <div class="b41-progress">

                <div class="b41-donut"
                     style="--avance:<?= $porcentaje ?>%">

                    <div class="b41-donut-inner">

                        <strong>

                            <?= $total > 0
                                ? $porcentaje.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Exitosos</small>

                    </div>

                </div>

                <div class="b41-progress-info">

                    <h3>

                        <?= $exitosos ?> de <?= $total ?>

                        accesos exitosos

                    </h3>

                    <div class="b41-track">

                        <span style="
                            width:<?= $porcentaje ?>%;
                            background:#34d399
                        "></span>

                    </div>

                    <p class="b41-muted">

                        Proporción de eventos exitosos
                        respecto al total registrado.

                        No representa el nivel general
                        de seguridad empresarial.

                    </p>

                </div>

            </div>

        </section>

    </div>

    <!-- AVISO DE SEGURIDAD -->

    <div class="b41-note">

        <?= iconoBitacora('shield') ?>

        <div>

            <strong>Auditoría empresarial</strong>

            <br>

            El historial es de solo lectura desde este
            módulo. No almacenes contraseñas ni códigos
            de autorización en los detalles de acceso.

        </div>

    </div>

    <!-- HISTORIAL -->

    <section class="b41-panel">

        <div class="b41-panel-top">

            <h2>

                <?= iconoBitacora('history') ?>

                Historial de actividad

            </h2>

            <span class="b41-counter"
                  id="contadorBitacora"
                  aria-live="polite">

                <?= $total ?> de <?= $total ?> registros

            </span>

        </div>

        <!-- BUSCADOR -->

        <div class="b41-filters">

            <div class="b41-search">

                <?= iconoBitacora('search') ?>

                <input type="search"
                       id="buscarBitacora"
                       aria-label="Buscar en la bitácora"
                       placeholder="Buscar usuario, correo o IP...">

            </div>

            <select id="filtroResultado"
                    aria-label="Filtrar resultado">

                <option value="">

                    Todos los resultados

                </option>

                <option value="Exitoso">

                    Exitosos

                </option>

                <option value="Fallido">

                    Fallidos

                </option>

                <option value="Bloqueado">

                    Bloqueados

                </option>

            </select>

            <input type="date"
                   id="filtroFecha"
                   aria-label="Filtrar por fecha">

            <button type="button"
                    class="b41-btn b41-secondary"
                    id="limpiarBitacora">

                <?= iconoBitacora('refresh') ?>

                Limpiar

            </button>

        </div>

        <!-- TABLA -->

        <div class="b41-table-wrap">

            <table class="b41-table">

                <thead>

                    <tr>

                        <th>Usuario</th>

                        <th>Resultado</th>

                        <th>Fecha y hora</th>

                        <th>Dirección IP</th>

                        <th>Detalles</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($registros as $fila): ?>

                        <tr class="fila-bitacora"

                            data-resultado="<?= eBitacora($fila['resultado']) ?>"

                            data-fecha="<?= eBitacora(substr($fila['fecha'], 0, 10)) ?>">

                            <td>

                                <div class="b41-user">

                                    <div class="b41-avatar">

                                        <?= iconoBitacora('user') ?>

                                    </div>

                                    <div>

                                        <strong>

                                            <?= eBitacora(
                                                $fila['nombre']
                                            ) ?>

                                        </strong>

                                        <small>

                                            <?= eBitacora(
                                                $fila['correo']
                                            ) ?>

                                        </small>

                                        <small>

                                            <?= eBitacora(
                                                $fila['rol']
                                            ) ?>

                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <span class="b41-tag <?= colorBitacora($fila['resultado']) ?>">

                                    <?= eBitacora(
                                        $fila['resultado']
                                    ) ?>

                                </span>

                            </td>

                            <td class="b41-date">

                                <?= eBitacora(
                                    $fila['fecha']
                                ) ?>

                            </td>

                            <td>

                                <?= eBitacora(
                                    $fila['direccion_ip']
                                    ?? 'No disponible'
                                ) ?>

                            </td>

                            <td>

                                <?= eBitacora(
                                    $fila['detalles']
                                    ?? 'Sin detalles'
                                ) ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="sinRegistros"
                        <?= $total > 0 ? 'hidden' : '' ?>>

                        <td colspan="5"
                            class="b41-empty">

                            <?= $total === 0

                                ? 'Todavía no hay accesos registrados.'

                                : 'No se encontraron resultados.' ?>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- PIE DEL PDF -->

    <div class="b41-print-footer">

        <strong>

            ESCUDO360 PYME · V4.1

        </strong>

        <br>

        Documento de uso interno y confidencial.

        <br>

        <?= eBitacora(
            $empresa['nombre'] ?? 'Empresa'
        ) ?>

    </div>

    <footer class="b41-footer">

        Escudo360 PYME · V4.1 |

        Bitácora de seguridad

    </footer>

</div>

</main>

<script>

(function(){

    const buscar = document.getElementById(
        'buscarBitacora'
    );

    const resultado = document.getElementById(
        'filtroResultado'
    );

    const fecha = document.getElementById(
        'filtroFecha'
    );

    const filas = Array.from(
        document.querySelectorAll('.fila-bitacora')
    );

    /* NORMALIZAR TEXTO */

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    /* FILTRAR REGISTROS */

    function filtrar() {

        const texto = normalizar(buscar.value);

        let visibles = 0;

        filas.forEach(function(fila){

            const coincide =

                normalizar(fila.textContent)
                    .includes(texto)

                &&

                (
                    resultado.value === ''

                    ||

                    fila.dataset.resultado ===
                    resultado.value
                )

                &&

                (
                    fecha.value === ''

                    ||

                    fila.dataset.fecha === fecha.value
                );

            fila.hidden = !coincide;

            if (coincide) {

                visibles++;
            }
        });

        document.getElementById(
            'contadorBitacora'
        ).textContent =

            visibles + ' de ' +
            filas.length + ' registros';

        document.getElementById(
            'sinRegistros'
        ).hidden = visibles !== 0;
    }

    buscar.addEventListener('input', filtrar);

    resultado.addEventListener('change', filtrar);

    fecha.addEventListener('change', filtrar);

    /* LIMPIAR FILTROS */

    document.getElementById(
        'limpiarBitacora'
    ).addEventListener('click', function(){

        buscar.value = '';

        resultado.value = '';

        fecha.value = '';

        filtrar();

        buscar.focus();
    });

    /* ACTUALIZAR HORA DEL PDF */

    function actualizarFechaPDF() {

        const ahora = new Date();

        const fechaMexico = new Intl.DateTimeFormat(
            'es-MX',
            {
                timeZone: 'America/Mexico_City',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }
        ).format(ahora);

        document.getElementById(
            'fechaImpresionBitacora'
        ).textContent =

            'Generado el ' +
            fechaMexico +
            ' · Hora de Ciudad de México';
    }

    /* EXPORTAR PDF */

    document.getElementById(
        'exportarBitacora'
    ).addEventListener('click', function(){

        actualizarFechaPDF();

        window.print();

    });

    window.addEventListener(
        'beforeprint',
        actualizarFechaPDF
    );

})();

</script>

</body>

</html>
