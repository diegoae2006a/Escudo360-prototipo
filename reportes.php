
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

requerirAdministrador();

$id_empresa = (int)$_SESSION['id_empresa'];

date_default_timezone_set('America/Mexico_City');

function eReporte($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function consultarReporte($pdo, $sql, $id) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* INFORMACION DE LA EMPRESA */

$empresa = consultarReporte(
    $pdo,
    'SELECT * FROM empresas WHERE id_empresa = ?',
    $id_empresa
)[0] ?? [];

/* ACTIVOS */

$activos = consultarReporte(
    $pdo,
    'SELECT * FROM activos WHERE id_empresa = ?',
    $id_empresa
);

/* RIESGOS */

$riesgos = consultarReporte(
    $pdo,
    'SELECT r.*, a.nombre AS activo
     FROM riesgos r
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?',
    $id_empresa
);

/* INCIDENTES */

$incidentes = consultarReporte(
    $pdo,
    'SELECT * FROM incidentes WHERE id_empresa = ?',
    $id_empresa
);

/* PREVENCION */

$recomendaciones = consultarReporte(
    $pdo,
    'SELECT rc.*, r.nombre AS riesgo
     FROM recomendaciones rc
     INNER JOIN riesgos r
     ON rc.id_riesgo = r.id_riesgo
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?',
    $id_empresa
);

/* DIAGNOSTICO */

$diagnostico = consultarReporte(
    $pdo,
    'SELECT * FROM diagnosticos
     WHERE id_empresa = ?
     ORDER BY id_diagnostico DESC LIMIT 1',
    $id_empresa
)[0] ?? null;

$porcentaje = $diagnostico
    ? max(0, min(100, (float)$diagnostico['porcentaje']))
    : 0;

$nivel = $diagnostico['nivel_riesgo'] ?? 'Sin evaluar';

/* ESTADISTICAS */

$totalActivos = count($activos);
$totalMedidas = count($recomendaciones);

$protegidos = count(
    array_filter($activos, function ($fila) {
        return $fila['estado'] === 'Protegido';
    })
);

$pendientes = count(
    array_filter($riesgos, function ($fila) {
        return $fila['estado'] !== 'Resuelto';
    })
);

$abiertos = count(
    array_filter($incidentes, function ($fila) {
        return $fila['estado'] !== 'Cerrado';
    })
);

$completadas = count(
    array_filter($recomendaciones, function ($fila) {
        return $fila['estado'] === 'Completado';
    })
);

$cobertura = $totalActivos > 0
    ? round($protegidos / $totalActivos * 100)
    : 0;

$cumplimiento = $totalMedidas > 0
    ? round($completadas / $totalMedidas * 100)
    : 0;

$fechaGeneracion = date('d/m/Y H:i');

/* COLORES */

function colorReporte($estado) {

    $colores = [

        'Protegido' => 'verde',
        'Completado' => 'verde',
        'Resuelto' => 'verde',
        'Cerrado' => 'verde',
        'Bajo' => 'verde',
        'Baja' => 'verde',

        'Pendiente' => 'amarillo',
        'En proceso' => 'amarillo',
        'Medio' => 'amarillo',
        'Media' => 'amarillo',
        'Sin evaluar' => 'amarillo',

        'Alto' => 'rojo',
        'Alta' => 'rojo',
        'Abierto' => 'rojo',
        'Vulnerable' => 'rojo',

        'Critico' => 'morado',
        'Critica' => 'morado'

    ];

    return $colores[$estado] ?? 'azul';
}

/* ICONOS */

function iconoReporte($nombre) {

    $iconos = [

        'file' => '<path d="M6 2h8l5 5v15H6zM14 2v6h5M9 13h7m-7 4h7"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8m-4-4v4"/>',

        'warning' => '<path d="M12 3 2 21h20zM12 9v5m0 3v1"/>',

        'bolt' => '<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'chart' => '<path d="M3 3v18h18M7 16v-5m5 5V7m5 9V4"/>',

        'print' => '<path d="M6 9V2h12v7M6 18H3V9h18v9h-3"/><path d="M6 14h12v8H6zM17 11h1"/>',

        'arrow' => '<path d="m12 5-7 7 7 7M5 12h15"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'settings' => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="18" r="2"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="24" height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos['file'])
        . '</svg>';
}

/* TARJETAS */

$tarjetas = [

    [
        'Activos digitales',
        $totalActivos,
        'Inventario empresarial',
        'monitor',
        '#38bdf8',
        '#0e3555'
    ],

    [
        'Riesgos activos',
        $pendientes,
        'Pendientes de resolver',
        'warning',
        '#fb7185',
        '#482333'
    ],

    [
        'Incidentes activos',
        $abiertos,
        'Requieren seguimiento',
        'bolt',
        '#fbbf24',
        '#40321c'
    ],

    [
        'Medidas completadas',
        $completadas,
        'Acciones preventivas',
        'check',
        '#34d399',
        '#103d36'
    ]

];

/* TABLAS DEL INFORME */

$tablas = [

    [
        'reporteActivos',
        'Inventario de activos digitales',
        'monitor',
        $activos,
        [
            'id_activo' => 'ID',
            'nombre' => 'Nombre',
            'tipo' => 'Tipo',
            'responsable' => 'Responsable',
            'estado' => 'Estado'
        ]
    ],

    [
        'reporteRiesgos',
        'Riesgos identificados',
        'warning',
        $riesgos,
        [
            'activo' => 'Activo',
            'nombre' => 'Riesgo',
            'nivel' => 'Nivel',
            'estado' => 'Estado'
        ]
    ],

    [
        'reportePrevencion',
        'Medidas de prevención',
        'shield',
        $recomendaciones,
        [
            'riesgo' => 'Riesgo',
            'titulo' => 'Medida',
            'descripcion' => 'Descripción',
            'estado' => 'Estado'
        ]
    ],

    [
        'reporteIncidentes',
        'Historial de incidentes',
        'bolt',
        $incidentes,
        [
            'titulo' => 'Incidente',
            'gravedad' => 'Gravedad',
            'estado' => 'Estado',
            'fecha' => 'Fecha'
        ]
    ]

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Reportes | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.reportes-v41 {
    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.reportes-v41 .contenido {
    min-height: 100vh;
    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.rep41 {
    max-width: 1800px;
    margin: auto;
    padding: 22px;
}

.rep41 * {
    box-sizing: border-box;
}

.rep41 [hidden] {
    display: none !important;
}

/* CABECERA */

.rep41-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;
    border-bottom: 1px solid #263d58;
}

.rep41-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.rep41-brand img {
    width: 45px;
    height: 45px;
}

.rep41-brand strong {
    display: block;
    font-size: 18px;
}

.rep41-brand small {
    color: #94a3b8;
    font-size: 12px;
}

.rep41-private {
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

.rep41-private svg {
    width: 18px;
    height: 18px;
}

.rep41-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.rep41-heading h1 {
    font-size: clamp(25px, 3vw, 35px);
    color: #f8fafc;
    margin: 0 0 8px;
}

.rep41-muted,
.rep41-heading p {
    color: #94a3b8;
    font-size: 13px;
    line-height: 1.6;
}

/* BOTONES */

.rep41-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.rep41 .rep41-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    width: auto;
    margin: 0;
    padding: 11px 16px;
    border-radius: 9px;
    border: 1px solid #2994f4;
    background: linear-gradient(
        135deg, #0d8aec, #135ac5
    );
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.rep41 .rep41-btn svg {
    width: 19px;
    height: 19px;
}

.rep41 .rep41-btn:hover {
    filter: brightness(1.15);
}

.rep41 .rep41-secondary {
    background: #17273d;
    color: #cbd5e1;
    border-color: #304b67;
}

/* PORTADA */

.rep41-cover {
    background: linear-gradient(
        120deg,
        #103452,
        #101e32 65%
    );
    border: 1px solid #28608a;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 20px;
}

.rep41-cover-top {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 23px;
}

.rep41-cover-top img {
    width: 75px;
    height: 75px;
}

.rep41-cover-top small {
    display: block;
    color: #38bdf8;
    font-size: 11px;
    letter-spacing: 2px;
    font-weight: bold;
    margin-bottom: 7px;
}

.rep41-cover h2 {
    margin: 0;
    font-size: 25px;
}

.rep41-cover p {
    color: #94a3b8;
    font-size: 13px;
}

.rep41-company-data {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.rep41-data {
    padding: 13px;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 9px;
    min-width: 0;
}

.rep41-data small {
    display: block;
    color: #94a3b8;
    font-size: 11px;
    margin-bottom: 7px;
}

.rep41-data strong {
    font-size: 13px;
    overflow-wrap: anywhere;
}

/* TARJETAS */

.rep41-metrics {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.rep41-metric {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 115px;
    padding: 18px 15px;
    background: linear-gradient(
        135deg,
        var(--shade),
        #101b2c
    );
    border: 1px solid var(--accent);
    border-radius: 13px;
}

.rep41-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    background: var(--shade);
    color: var(--accent);
    border-radius: 10px;
}

.rep41-metric small {
    color: #cbd5e1;
    font-size: 12px;
}

.rep41-metric strong {
    display: block;
    font-size: 30px;
    margin-top: 5px;
}

.rep41-metric p {
    color: var(--accent);
    font-size: 11px;
    margin: 5px 0 0;
}

/* PANELES */

.rep41-panel {
    padding: 22px;
    margin-bottom: 18px;
    background: linear-gradient(
        145deg,
        #102035,
        #0d1828
    );
    border: 1px solid #263d58;
    border-radius: 13px;
    min-width: 0;
}

.rep41-panel h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 19px;
    margin: 0 0 18px;
}

.rep41-panel h2 svg {
    color: #38bdf8;
    flex-shrink: 0;
}

.rep41-panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.rep41-panel-top h2 {
    margin: 0;
}

.rep41-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 15px;
}

/* GRAFICAS */

.rep41-graph-card {
    padding: 18px;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 11px;
    text-align: center;
}

.rep41-graph-card h3 {
    font-size: 15px;
    margin: 0 0 20px;
}

.rep41-donut {
    width: 140px;
    height: 140px;
    margin: 10px auto 20px;
    border-radius: 50%;
    background: conic-gradient(
        var(--color) var(--avance),
        #263b51 0
    );
    display: grid;
    place-items: center;
}

.rep41-donut-inner {
    width: 114px;
    height: 114px;
    border-radius: 50%;
    background: #102035;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.rep41-donut-inner strong {
    font-size: 29px;
}

.rep41-donut-inner small {
    color: #94a3b8;
    font-size: 11px;
}

.rep41-graph-card p {
    font-size: 12px;
    color: #94a3b8;
    line-height: 1.6;
}

.rep41-note {
    padding: 14px;
    margin-top: 15px;
    border-radius: 8px;
    background: #103452;
    border: 1px solid #24618d;
    color: #a9c9e6;
    font-size: 12px;
    line-height: 1.6;
}

/* CONFIGURACION DEL INFORME */

.rep41-options {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.rep41-option {
    display: flex !important;
    align-items: center;
    gap: 10px;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 8px;
    padding: 12px;
    margin: 0 !important;
    color: #cbd5e1;
    font-size: 13px;
    cursor: pointer;
}

.rep41 .rep41-option input {
    appearance: auto !important;
    width: 17px !important;
    height: 17px !important;
    min-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    accent-color: #0ea5e9;
    flex-shrink: 0;
}

/* TABLAS */

.rep41-table-wrap {
    overflow-x: auto;
}

.rep41-table {
    width: 100%;
    min-width: 620px;
    border-collapse: collapse;
    font-size: 13px;
}

.rep41-table th {
    padding: 15px 12px;
    background: #091525;
    color: #94a3b8;
    text-align: left;
    border-bottom: 1px solid #263d58;
}

.rep41-table td {
    padding: 16px 12px;
    color: #e2e8f0;
    border-bottom: 1px solid #23364d;
    vertical-align: top;
    overflow-wrap: anywhere;
    white-space: normal;
}

.rep41-table tr:hover td {
    background: #172b40;
}

.rep41-count {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    color: #7dd3fc;
    background: #103452;
    border: 1px solid #24618d;
    font-size: 12px;
}

.rep41-empty {
    color: #94a3b8 !important;
    text-align: center;
    padding: 25px !important;
}

/* ETIQUETAS */

.rep41-tag {
    display: inline-block;
    padding: 6px 10px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 6px;
}

.rep41-tag.verde {
    background: #103d36;
    color: #6ee7b7;
    border: 1px solid #34d39940;
}

.rep41-tag.amarillo {
    background: #40321c;
    color: #fcd34d;
    border: 1px solid #fbbf2440;
}

.rep41-tag.rojo {
    background: #482333;
    color: #fda4af;
    border: 1px solid #fb718540;
}

.rep41-tag.morado {
    background: #38234f;
    color: #d8b4fe;
    border: 1px solid #c084fc55;
}

.rep41-tag.azul {
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
}

/* CONCLUSIONES */

.rep41-conclusion {
    padding: 16px;
    background: #11283b;
    border: 1px solid #254668;
    border-left: 3px solid #38bdf8;
    border-radius: 9px;
    line-height: 1.7;
    color: #cbd5e1;
    font-size: 13px;
    margin-bottom: 12px;
}

.rep41-conclusion strong {
    display: block;
    margin-bottom: 6px;
    color: #f1f5f9;
}

.rep41-footer {
    text-align: center;
    padding: 20px 0;
    color: #7890aa;
    font-size: 12px;
}

.rep41-print-footer {
    display: none;
}

/* ANIMACIONES */

@keyframes entradaRep41 {
    from {
        opacity: 0;
        transform: translateY(7px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.rep41-metric,
.rep41-panel,
.rep41-cover {
    animation: entradaRep41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .rep41-metric,
    .rep41-panel,
    .rep41-cover {
        animation: none;
    }
}

/* VERSION MOVIL */

@media screen and (max-width: 1250px) {

    .rep41-metrics,
    .rep41-company-data {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media screen and (max-width: 768px) {

    .reportes-v41 .contenido {
        margin-left: 0;
        padding-bottom: 100px;
    }

    .rep41 {
        padding: 65px 14px 14px;
    }

    .rep41-grid,
    .rep41-options {
        grid-template-columns: minmax(0, 1fr);
    }

    .rep41-panel,
    .rep41-cover {
        padding: 16px;
    }

    .rep41-metrics {
        gap: 10px;
    }

    .rep41-metric {
        gap: 8px;
        padding: 12px 9px;
    }

    .rep41-icon {
        width: 34px;
        height: 34px;
    }

    .rep41-metric strong {
        font-size: 25px;
    }

    .rep41-cover h2 {
        font-size: 20px;
    }

    .rep41-cover-top img {
        width: 52px;
        height: 52px;
    }

    .rep41-actions {
        width: 100%;
    }

    .rep41-actions .rep41-btn {
        flex: 1 1 140px;
    }

    .rep41-company-data {
        grid-template-columns: 1fr;
    }
}

/* ===================================
   FORMATO PROFESIONAL PARA PDF
=================================== */

@page {
    size: A4;
    margin: 14mm;
}

@media print {

    html {
        color-scheme: light !important;
    }

    body.reportes-v41 {
        background: white !important;
        color: #172033 !important;
        font-family: Arial, sans-serif;
        font-size: 10pt;
        display: block !important;
        overflow: visible !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    #sidebar,
    #menuBoton,
    #menuFondo,
    #barraInferior360,
    .sidebar,
    .rep41-no-print,
    .rep41-top,
    .rep41-heading,
    .rep41-footer,
    header,
    nav,
    footer {
        display: none !important;
    }

    .reportes-v41 .contenido {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: none !important;
        min-height: 0 !important;
        background: white !important;
        overflow: visible !important;
    }

    .rep41 {
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
        color: #172033 !important;
    }

    .rep41-panel,
    .rep41-cover,
    .rep41-metric,
    .rep41-graph-card,
    .rep41-data {
        background: white !important;
        color: #172033 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        animation: none !important;
    }

    .rep41-panel,
    .rep41-cover {
        padding: 12px !important;
        margin-bottom: 12px !important;
        border-radius: 6px !important;
    }

    .rep41-cover {
        border-top: 4px solid #0369a1 !important;
        break-inside: avoid;
    }

    .rep41-cover-top img {
        width: 55px;
        height: 55px;
        background: #102035;
        border-radius: 8px;
        padding: 4px;
    }

    .rep41-cover-top {
        margin-bottom: 12px;
    }

    .rep41-cover-top small {
        color: #0369a1 !important;
        font-size: 9pt;
    }

    .rep41-cover h2 {
        color: #102e45 !important;
        font-size: 19pt;
    }

    .rep41-company-data,
    .rep41-metrics {
        grid-template-columns:
            repeat(2, minmax(0, 1fr)) !important;
        gap: 8px;
    }

    .rep41-metrics {
        break-inside: avoid;
        margin-bottom: 12px;
    }

    .rep41-metric {
        min-height: 0 !important;
        padding: 10px !important;
    }

    .rep41-icon {
        background: #eaf2f8 !important;
        color: #0369a1 !important;
        width: 32px;
        height: 32px;
    }

    .rep41-metric strong {
        font-size: 22pt;
        color: #0369a1 !important;
    }

    .rep41 p,
    .rep41 small,
    .rep41-muted {
        color: #475569 !important;
    }

    .rep41-panel h2 {
        color: #102e45 !important;
        font-size: 13pt;
        margin-bottom: 10px;
        break-after: avoid;
    }

    .rep41-grid {
        grid-template-columns:
            repeat(3, minmax(0, 1fr)) !important;
        gap: 8px;
    }

    .rep41-graph-card {
        padding: 10px !important;
        break-inside: avoid;
    }

    .rep41-graph-card h3 {
        color: #102e45 !important;
        font-size: 10pt;
    }

    .rep41-donut {
        width: 100px;
        height: 100px;
    }

    .rep41-donut-inner {
        width: 78px;
        height: 78px;
        background: white !important;
        color: #172033 !important;
    }

    .rep41-donut-inner strong {
        font-size: 20pt;
    }

    .rep41-donut-inner small {
        font-size: 7pt;
    }

    .rep41-note,
    .rep41-conclusion {
        background: #eef6fa !important;
        color: #172033 !important;
        border-color: #cbd5e1 !important;
    }

    .rep41-conclusion strong {
        color: #102e45 !important;
    }

    .rep41-table-wrap {
        overflow: visible !important;
        max-width: 100% !important;
    }

    .rep41-table {
        width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed;
        font-size: 9pt;
        border-collapse: collapse;
    }

    .rep41-table thead {
        display: table-header-group;
    }

    .rep41-table th {
        background: #17354b !important;
        color: white !important;
        border: 1px solid #cbd5e1 !important;
        padding: 8px 6px !important;
        font-size: 9pt;
        overflow-wrap: anywhere;
    }

    .rep41-table td {
        background: white !important;
        color: #172033 !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 9pt;
        padding: 8px 6px !important;
        overflow-wrap: anywhere;
    }

    .rep41-table tr {
        break-inside: avoid;
    }

    .rep41-table tbody tr:nth-child(even) td {
        background: #f1f5f9 !important;
    }

    .rep41-tag {
        background: #eaf2f8 !important;
        color: #172033 !important;
        border: 0 !important;
        padding: 3px 5px;
        font-size: 8pt;
    }

    .rep41-count {
        background: white !important;
        color: #475569 !important;
        border: 0 !important;
    }

    #reporteResumen,
    #reporteConclusiones {
        break-inside: avoid;
    }

    .rep41-excluir {
        display: none !important;
    }

    .rep41-print-footer {
        display: block !important;
        text-align: center;
        border-top: 1px solid #cbd5e1;
        padding-top: 12px;
        margin-top: 15px;
        color: #64748b;
        font-size: 8pt;
    }
}

</style>

</head>

<body class="reportes-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="rep41">

    <!-- CABECERA -->

    <div class="rep41-top">

        <div class="rep41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>
                    Gestión de ciberseguridad
                </strong>

                <small>
                    Informes y análisis empresarial
                </small>

            </div>

        </div>

        <div class="rep41-private">

            <?= iconoReporte('lock') ?>

            Acceso exclusivo del administrador

        </div>

    </div>

    <div class="rep41-heading">

        <div>

            <h1>Reportes de ciberseguridad</h1>

            <p>

                Genera informes ejecutivos
                sobre la seguridad de tu empresa.

            </p>

        </div>

        <div class="rep41-actions">

            <button type="button"
                    id="configurarReporte"
                    class="rep41-btn rep41-secondary"
                    aria-expanded="false">

                <?= iconoReporte('settings') ?>

                Configurar

            </button>

            <button type="button"
                    id="imprimirReporte"
                    class="rep41-btn">

                <?= iconoReporte('print') ?>

                Exportar PDF

            </button>

        </div>

    </div>

    <!-- CONFIGURACION -->

    <section class="rep41-panel rep41-no-print"
             id="opcionesReporte"
             hidden>

        <h2>

            <?= iconoReporte('settings') ?>

            Configuración del informe

        </h2>

        <p class="rep41-muted">

            Selecciona las secciones que deseas
            incluir al imprimir o guardar el PDF.

        </p>

        <div class="rep41-options">

            <?php

            $opciones = [

                'reporteResumen' =>
                    'Resumen de seguridad',

                'reporteActivos' =>
                    'Activos digitales',

                'reporteRiesgos' =>
                    'Riesgos identificados',

                'reportePrevencion' =>
                    'Medidas preventivas',

                'reporteIncidentes' =>
                    'Historial de incidentes',

                'reporteConclusiones' =>
                    'Conclusiones'

            ];

            ?>

            <?php foreach ($opciones as $id => $texto): ?>

                <label class="rep41-option">

                    <input type="checkbox"
                           class="seccionReporte"
                           value="<?= eReporte($id) ?>"
                           checked>

                    <?= eReporte($texto) ?>

                </label>

            <?php endforeach; ?>

        </div>

        <div class="rep41-actions"
             style="margin-top:15px">

            <button type="button"
                    class="rep41-btn rep41-secondary"
                    id="seleccionarTodo">

                Seleccionar todo

            </button>

            <button type="button"
                    class="rep41-btn"
                    id="cerrarConfiguracion">

                Listo

            </button>

        </div>

    </section>

    <!-- PORTADA -->

    <section class="rep41-cover">

        <div class="rep41-cover-top">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <small>

                    ESCUDO360 PYME · V4.1

                </small>

                <h2>

                    Informe de seguridad empresarial

                </h2>

                <p>

                    Resumen ejecutivo de ciberseguridad

                </p>

            </div>

        </div>

        <div class="rep41-company-data">

            <div class="rep41-data">

                <small>Empresa</small>

                <strong>

                    <?= eReporte(
                        $empresa['nombre'] ?? 'Sin empresa'
                    ) ?>

                </strong>

            </div>

            <div class="rep41-data">

                <small>Giro empresarial</small>

                <strong>

                    <?= eReporte(
                        $empresa['giro'] ?? 'No registrado'
                    ) ?>

                </strong>

            </div>

            <div class="rep41-data">

                <small>Fecha de generación</small>

                <strong>

                    <?= eReporte($fechaGeneracion) ?>

                </strong>

            </div>

            <div class="rep41-data">

                <small>Generado por</small>

                <strong>

                    <?= eReporte(
                        $_SESSION['nombre'] ?? 'Usuario'
                    ) ?>

                </strong>

            </div>

        </div>

    </section>

    <!-- INDICADORES GENERALES -->

    <section class="rep41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <article class="rep41-metric"
                     style="
                        --accent:<?= $tarjeta[4] ?>;
                        --shade:<?= $tarjeta[5] ?>
                     ">

                <div class="rep41-icon">

                    <?= iconoReporte($tarjeta[3]) ?>

                </div>

                <div>

                    <small>

                        <?= eReporte($tarjeta[0]) ?>

                    </small>

                    <strong>

                        <?= (int)$tarjeta[1] ?>

                    </strong>

                    <p>

                        <?= eReporte($tarjeta[2]) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- RESUMEN DE SEGURIDAD -->

    <section class="rep41-panel"
             id="reporteResumen">

        <h2>

            <?= iconoReporte('chart') ?>

            Resumen de seguridad

        </h2>

        <div class="rep41-grid">

            <!-- DIAGNOSTICO -->

            <article class="rep41-graph-card">

                <h3>Nivel de seguridad</h3>

                <div class="rep41-donut"
                     style="
                        --color:#38bdf8;
                        --avance:<?= $porcentaje ?>%
                     ">

                    <div class="rep41-donut-inner">

                        <strong>

                            <?= $diagnostico
                                ? $porcentaje.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Evaluación</small>

                    </div>

                </div>

                <span class="rep41-tag <?= colorReporte($nivel) ?>">

                    Riesgo:

                    <?= eReporte(
                        $nivel === 'Critico'
                            ? 'Crítico' : $nivel
                    ) ?>

                </span>

                <p>

                    <?= $diagnostico

                        ? eReporte($diagnostico['fecha'] ?? '')

                        : 'Sin evaluaciones registradas' ?>

                </p>

            </article>

            <!-- ACTIVOS -->

            <article class="rep41-graph-card">

                <h3>Protección de activos</h3>

                <div class="rep41-donut"
                     style="
                        --color:#34d399;
                        --avance:<?= $cobertura ?>%
                     ">

                    <div class="rep41-donut-inner">

                        <strong>

                            <?= $totalActivos > 0
                                ? $cobertura.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Protegidos</small>

                    </div>

                </div>

                <strong>

                    <?= $protegidos ?>

                    de

                    <?= $totalActivos ?>

                    activos

                </strong>

                <p>

                    Equipos registrados como protegidos.

                </p>

            </article>

            <!-- PREVENCION -->

            <article class="rep41-graph-card">

                <h3>Cumplimiento preventivo</h3>

                <div class="rep41-donut"
                     style="
                        --color:#c084fc;
                        --avance:<?= $cumplimiento ?>%
                     ">

                    <div class="rep41-donut-inner">

                        <strong>

                            <?= $totalMedidas > 0
                                ? $cumplimiento.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Completado</small>

                    </div>

                </div>

                <strong>

                    <?= $completadas ?>

                    de

                    <?= $totalMedidas ?>

                    medidas

                </strong>

                <p>

                    Acciones registradas como completadas.

                </p>

            </article>

        </div>

        <div class="rep41-note">

            Los indicadores se calculan con los datos
            registrados en Escudo360. Los resultados
            son orientativos y no sustituyen una
            auditoría técnica de ciberseguridad.

        </div>

    </section>

    <!-- TABLAS DEL INFORME -->

    <?php foreach ($tablas as $tabla): ?>

        <?php

        list(
            $idSeccion,
            $titulo,
            $icono,
            $filas,
            $columnas
        ) = $tabla;

        ?>

        <section class="rep41-panel"
                 id="<?= eReporte($idSeccion) ?>">

            <div class="rep41-panel-top">

                <h2>

                    <?= iconoReporte($icono) ?>

                    <?= eReporte($titulo) ?>

                </h2>

                <span class="rep41-count">

                    <?= count($filas) ?>

                    <?= count($filas) === 1
                        ? 'registro'
                        : 'registros' ?>

                </span>

            </div>

            <div class="rep41-table-wrap">

                <table class="rep41-table">

                    <thead>

                        <tr>

                            <?php foreach ($columnas as $label): ?>

                                <th>

                                    <?= eReporte($label) ?>

                                </th>

                            <?php endforeach; ?>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($filas as $fila): ?>

                            <tr>

                                <?php foreach (
                                    $columnas as $campo => $label
                                ): ?>

                                    <td>

                                        <?php

                                        $valor = $fila[$campo] ?? '';

                                        ?>

                                        <?php if (
                                            in_array(
                                                $campo,
                                                [
                                                    'estado',
                                                    'nivel',
                                                    'gravedad'
                                                ],
                                                true
                                            )
                                        ): ?>

                                            <span class="rep41-tag <?= colorReporte($valor) ?>">

                                                <?= eReporte($valor) ?>

                                            </span>

                                        <?php else: ?>

                                            <?= eReporte($valor) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($filas)): ?>

                            <tr>

                                <td colspan="<?= count($columnas) ?>"
                                    class="rep41-empty">

                                    No hay registros disponibles.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endforeach; ?>

    <!-- CONCLUSIONES -->

    <section class="rep41-panel"
             id="reporteConclusiones">

        <h2>

            <?= iconoReporte('file') ?>

            Conclusiones y recomendaciones

        </h2>

        <div class="rep41-conclusion">

            <strong>Situación actual</strong>

            La empresa cuenta con

            <?= $totalActivos ?>

            activos digitales registrados,

            <?= $pendientes ?>

            riesgos sin resolver y

            <?= $abiertos ?>

            incidentes activos.

            <?php if ($diagnostico): ?>

                La última evaluación obtuvo

                <?= $porcentaje ?>%

                de cumplimiento de los controles evaluados.

            <?php endif; ?>

        </div>

        <?php if ($pendientes > 0): ?>

            <div class="rep41-conclusion">

                <strong>
                    Atención de riesgos
                </strong>

                Revisar los riesgos pendientes,
                priorizar aquellos de mayor nivel
                y verificar la eficacia de las
                soluciones implementadas.

            </div>

        <?php endif; ?>

        <?php if ($abiertos > 0): ?>

            <div class="rep41-conclusion">

                <strong>
                    Seguimiento de incidentes
                </strong>

                Investigar los incidentes abiertos,
                documentar las acciones realizadas
                y comprobar su resolución antes
                de cerrarlos.

            </div>

        <?php endif; ?>

        <div class="rep41-conclusion">

            <strong>Mejora continua</strong>

            Mantener actualizado el inventario,
            fortalecer el control de accesos,
            capacitar al personal y realizar
            evaluaciones periódicas de seguridad.

        </div>

    </section>

    <!-- PIE DEL PDF -->

    <div class="rep41-print-footer">

        <strong>

            ESCUDO360 PYME · V4.1

        </strong>

        <p>

            Documento de uso interno y confidencial.

        </p>

        <p>

            Generado el

            <?= eReporte($fechaGeneracion) ?>

        </p>

    </div>

    <div class="rep41-actions rep41-no-print">

        <a href="index.php"
           class="rep41-btn rep41-secondary">

            <?= iconoReporte('arrow') ?>

            Volver al Dashboard

        </a>

        <button type="button"
                class="rep41-btn"
                id="imprimirReporteFinal">

            <?= iconoReporte('print') ?>

            Exportar informe PDF

        </button>

    </div>

    <footer class="rep41-footer">

        Escudo360 PYME · V4.1 |
        Reportes de ciberseguridad

    </footer>

</div>

</main>

<script>

(function(){

    const opciones = document.getElementById(
        'opcionesReporte'
    );

    const configurar = document.getElementById(
        'configurarReporte'
    );

    const casillas = Array.from(
        document.querySelectorAll('.seccionReporte')
    );

    configurar.addEventListener('click', function(){

        opciones.hidden = !opciones.hidden;

        configurar.setAttribute(
            'aria-expanded',
            String(!opciones.hidden)
        );

        if (!opciones.hidden) {

            opciones.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });

    document.getElementById(
        'cerrarConfiguracion'
    ).addEventListener('click', function(){

        opciones.hidden = true;

        configurar.setAttribute(
            'aria-expanded',
            'false'
        );

        configurar.focus();
    });

    function actualizarSecciones() {

        casillas.forEach(function(casilla){

            const seccion = document.getElementById(
                casilla.value
            );

            if (seccion) {

                seccion.classList.toggle(
                    'rep41-excluir',
                    !casilla.checked
                );
            }
        });
    }

    casillas.forEach(function(casilla){

        casilla.addEventListener(
            'change',
            actualizarSecciones
        );
    });

    document.getElementById(
        'seleccionarTodo'
    ).addEventListener('click', function(){

        casillas.forEach(function(casilla){

            casilla.checked = true;
        });

        actualizarSecciones();
    });

    function imprimirInforme() {

        actualizarSecciones();

        window.print();
    }

    document.getElementById(
        'imprimirReporte'
    ).addEventListener(
        'click',
        imprimirInforme
    );

    document.getElementById(
        'imprimirReporteFinal'
    ).addEventListener(
        'click',
        imprimirInforme
    );

    window.addEventListener(
        'beforeprint',
        actualizarSecciones
    );

    actualizarSecciones();

})();

</script>

</body>

</html>
