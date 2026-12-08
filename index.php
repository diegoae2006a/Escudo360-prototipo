
<?php
require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_empresa = (int) $_SESSION['id_empresa'];

/* =========================================
   ESCUDO360 PYME V4.1
   DASHBOARD DE CIBERSEGURIDAD
========================================= */

function consulta41($pdo, $sql, $id) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function e41($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function normalizar41($valor) {
    return strtolower(strtr(trim((string)$valor), [
        'Á'=>'a', 'É'=>'e', 'Í'=>'i',
        'Ó'=>'o', 'Ú'=>'u',
        'á'=>'a', 'é'=>'e', 'í'=>'i',
        'ó'=>'o', 'ú'=>'u'
    ]));
}

function color41($valor) {

    $valor = normalizar41($valor);

    if (in_array($valor, [
        'alto', 'alta', 'critico',
        'critica', 'abierto'
    ], true)) {
        return 'rojo';
    }

    if (in_array($valor, [
        'medio', 'media', 'pendiente',
        'en proceso', 'activo'
    ], true)) {
        return 'amarillo';
    }

    if (in_array($valor, [
        'bajo', 'baja', 'resuelto',
        'cerrado', 'completado', 'protegido'
    ], true)) {
        return 'verde';
    }

    return 'neutral';
}

/* =========================================
   ICONOS
========================================= */

function icono41($nombre) {

    $iconos = [

        'monitor' => '<rect x="3" y="3" width="18" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',

        'escudo' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'riesgo' => '<path d="M12 3 2 21h20z"/><path d="M12 9v5m0 3v1"/>',

        'campana' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',

        'grafica' => '<path d="M3 3v18h18M7 15l4-5 4 3 6-7"/>',

        'reporte' => '<path d="M5 3h9l5 5v13H5zM14 3v5h5M9 13h6M9 17h6"/>',

        'mas' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'reloj' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'empresa' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2m4 0h2M8 11h2m4 0h2M8 15h2m4 0h2"/>',

        'usuario' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

        'calendario' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 10h18"/>',

        'flecha' => '<path d="M4 12h16m-6-6 6 6-6 6"/>',

        'diagnostico' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6m-6 4h6m-6 4h4"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="24" height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos['escudo'])
        . '</svg>';
}

/* =========================================
   CONSULTAS A MYSQL
========================================= */

$empresa = consulta41(
    $pdo,
    'SELECT * FROM empresas WHERE id_empresa = ?',
    $id_empresa
)[0] ?? [];

$activos = consulta41(
    $pdo,
    'SELECT * FROM activos WHERE id_empresa = ?',
    $id_empresa
);

$riesgos = consulta41(
    $pdo,
    'SELECT r.*, a.nombre AS activo
     FROM riesgos r
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?',
    $id_empresa
);

$incidentes = consulta41(
    $pdo,
    'SELECT * FROM incidentes
     WHERE id_empresa = ?',
    $id_empresa
);

$recomendaciones = consulta41(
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

$historial = consulta41(
    $pdo,
    'SELECT * FROM diagnosticos
     WHERE id_empresa = ?
     ORDER BY id_diagnostico DESC
     LIMIT 12',
    $id_empresa
);

$diagnostico = $historial[0] ?? null;

$historial = array_reverse($historial);

/* =========================================
   INDICADORES
========================================= */

$pendientes = array_values(array_filter(
    $riesgos,
    function($r) {
        return normalizar41($r['estado'] ?? '')
            !== 'resuelto';
    }
));

$abiertos = array_values(array_filter(
    $incidentes,
    function($r) {
        return !in_array(
            normalizar41($r['estado'] ?? ''),
            ['cerrado', 'resuelto'],
            true
        );
    }
));

$completadas = count(array_filter(
    $recomendaciones,
    function($r) {
        return normalizar41($r['estado'] ?? '')
            === 'completado';
    }
));

$totalActivos = count($activos);
$totalRiesgos = count($pendientes);
$totalIncidentes = count($abiertos);
$totalMedidas = count($recomendaciones);

$score = $diagnostico
    ? max(0, min(100,
        (float) $diagnostico['porcentaje']))
    : 0;

$cumplimiento = $totalMedidas > 0
    ? round(($completadas / $totalMedidas) * 100)
    : 0;

$totalAlertas = $totalRiesgos + $totalIncidentes;

$nombre = $_SESSION['nombre'] ?? 'Usuario';
$rol = $_SESSION['rol'] ?? 'Administrador';

$nombreEmpresa = $empresa['nombre'] ?? 'Empresa';

/* =========================================
   DISTRIBUCION DE RIESGOS
========================================= */

$niveles = [
    'Crítico' => 0,
    'Alto' => 0,
    'Medio' => 0,
    'Bajo' => 0,
    'Otro' => 0
];

$mapaNiveles = [
    'critico' => 'Crítico',
    'alto' => 'Alto',
    'medio' => 'Medio',
    'bajo' => 'Bajo'
];

foreach ($pendientes as $riesgo) {

    $nivel = normalizar41($riesgo['nivel'] ?? '');

    $categoria = $mapaNiveles[$nivel] ?? 'Otro';

    $niveles[$categoria]++;
}

$colores = [
    'Crítico' => '#ef4444',
    'Alto' => '#fb7185',
    'Medio' => '#fbbf24',
    'Bajo' => '#34d399',
    'Otro' => '#94a3b8'
];

/* =========================================
   HISTORIAL DE DIAGNOSTICOS
========================================= */

$puntos = [];

foreach ($historial as $registro) {

    $puntos[] = [
        'fecha' => (string)($registro['fecha'] ?? ''),
        'valor' => max(0, min(
            100,
            (float)($registro['porcentaje'] ?? 0)
        ))
    ];
}

/* =========================================
   ACTIVIDAD RECIENTE
========================================= */

$actividad = [];

foreach ($historial as $registro) {

    if (!empty($registro['fecha'])) {

        $actividad[] = [
            'titulo' => 'Diagnóstico realizado',
            'detalle' => 'Resultado: '
                . ($registro['porcentaje'] ?? 0) . '%',
            'fecha' => $registro['fecha'],
            'icono' => 'check',
            'color' => '#34d399'
        ];
    }
}

foreach ($activos as $registro) {

    $fecha = $registro['fecha_registro']
        ?? $registro['fecha_creacion']
        ?? $registro['fecha']
        ?? '';

    if ($fecha !== '') {

        $actividad[] = [
            'titulo' => 'Activo registrado',
            'detalle' => $registro['nombre'] ?? '',
            'fecha' => $fecha,
            'icono' => 'monitor',
            'color' => '#38bdf8'
        ];
    }
}

foreach ($riesgos as $registro) {

    $fecha = $registro['fecha_registro']
        ?? $registro['fecha_creacion']
        ?? $registro['fecha']
        ?? '';

    if ($fecha !== '') {

        $actividad[] = [
            'titulo' => 'Riesgo registrado',
            'detalle' => $registro['nombre'] ?? '',
            'fecha' => $fecha,
            'icono' => 'riesgo',
            'color' => '#fbbf24'
        ];
    }
}

foreach ($incidentes as $registro) {

    $fecha = $registro['fecha_registro']
        ?? $registro['fecha_incidente']
        ?? $registro['fecha']
        ?? '';

    if ($fecha !== '') {

        $actividad[] = [
            'titulo' => 'Incidente registrado',
            'detalle' => $registro['titulo'] ?? '',
            'fecha' => $fecha,
            'icono' => 'campana',
            'color' => '#fb7185'
        ];
    }
}

usort($actividad, function($a, $b) {

    return strcmp($b['fecha'], $a['fecha']);
});

$actividad = array_slice($actividad, 0, 5);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Escudo360 PYME | Dashboard V4.1</title>

    <link rel="stylesheet" href="estilos.css">

    <link rel="stylesheet" href="estilos-v4.css">

<style>

/* =========================================
   DISEÑO ESCUDO360 V4.1
========================================= */

body.dashboard-v41 {

    background: #080f1d;

    color: #f1f5f9;

    font-family: 'Segoe UI', Arial, sans-serif;
}

.dashboard-v41 * {

    box-sizing: border-box;
}

.dashboard-v41 .contenido {

    min-height: 100vh;

    background:
        radial-gradient(
            ellipse at 75% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.d41 {

    padding: 22px;

    max-width: 1800px;

    margin: auto;
}

/* MENU LATERAL */

.dashboard-v41 #sidebar {

    background:
        linear-gradient(
            180deg,
            #0b192c,
            #091322
        );

    border-right: 1px solid #203752;
}

.dashboard-v41 #sidebar nav a.activo {

    background:
        linear-gradient(
            90deg,
            #087bdc,
            #1250a0
        );

    border-left-color: #38bdf8;

    box-shadow: 0 0 18px #008cff24;
}

/* CABECERA */

.d41-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 18px;

    padding-bottom: 20px;

    margin-bottom: 25px;

    border-bottom: 1px solid #21334a;
}

.d41-brand {

    display: flex;

    align-items: center;

    gap: 12px;
}

.d41-brand img {

    width: 45px;

    height: 45px;
}

.d41-brand strong {

    font-size: 18px;

    display: block;
}

.d41-brand small {

    color: #94a3b8;

    font-size: 12px;
}

.d41-header-right {

    display: flex;

    align-items: center;

    gap: 15px;
}

.d41-company {

    display: flex;

    align-items: center;

    gap: 10px;

    background: #102139;

    border: 1px solid #254668;

    padding: 10px 14px;

    border-radius: 10px;
}

.d41-company svg {

    color: #38bdf8;
}

.d41-company strong {

    display: block;

    font-size: 13px;
}

.d41-company small {

    color: #94a3b8;

    font-size: 11px;
}

.d41-avatar {

    width: 42px;

    height: 42px;

    background: #13365c;

    color: #7dd3fc;

    border: 1px solid #285b8a;

    border-radius: 50%;

    display: grid;

    place-items: center;
}

/* NOTIFICACIONES */

.d41-notification {

    position: relative;
}

.d41-bell {

    position: relative;

    display: grid;

    place-items: center;

    width: 44px;

    height: 44px;

    background: #112034;

    border: 1px solid #263d58;

    color: white;

    border-radius: 10px;

    cursor: pointer;
}

.d41-count {

    position: absolute;

    right: -6px;

    top: -7px;

    min-width: 21px;

    height: 21px;

    padding: 0 5px;

    background: #ef4444;

    color: white;

    border-radius: 20px;

    font-size: 11px;

    display: grid;

    place-items: center;
}

.d41-dropdown {

    display: none;

    position: absolute;

    right: 0;

    top: 55px;

    width: 310px;

    max-width: 85vw;

    background: #101e31;

    border: 1px solid #2a4868;

    box-shadow: 0 15px 40px #0008;

    border-radius: 12px;

    padding: 15px;

    z-index: 100;
}

.d41-dropdown.visible {

    display: block;
}

.d41-dropdown h3 {

    margin: 0 0 12px;

    font-size: 17px;
}

.d41-dropdown a {

    display: block;

    color: #e2e8f0;

    text-decoration: none;

    background: #17283d;

    padding: 12px;

    border-radius: 8px;

    margin-top: 8px;
}

.d41-dropdown a:hover {

    background: #213a56;
}

/* BIENVENIDA */

.d41-welcome {

    display: flex;

    justify-content: space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 15px;

    margin-bottom: 24px;
}

.d41-welcome h1 {

    font-size: clamp(25px, 3vw, 35px);

    letter-spacing: -1px;

    margin: 0 0 7px;

    color: #f8fafc;
}

.d41-welcome p {

    color: #94a3b8;

    margin: 0;

    font-size: 14px;
}

.d41-date {

    display: flex;

    align-items: center;

    gap: 8px;

    border: 1px solid #25405d;

    background: #101e31;

    padding: 10px 14px;

    border-radius: 9px;

    font-size: 13px;

    color: #cbd5e1;
}

.d41-date svg {

    width: 18px;

    height: 18px;
}

/* TARJETAS DE INDICADORES */

.d41-metrics {

    display: grid;

    grid-template-columns: repeat(4, minmax(0, 1fr));

    gap: 15px;

    margin-bottom: 18px;
}

.d41-metric {

    position: relative;

    overflow: hidden;

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 20px 16px;

    min-height: 125px;

    border: 1px solid var(--accent);

    border-radius: 13px;

    text-decoration: none;

    color: white;

    background:
        linear-gradient(
            135deg,
            var(--shade),
            #101b2c 85%
        );

    transition:
        transform .2s,
        box-shadow .2s;
}

.d41-metric:hover {

    transform: translateY(-3px);

    box-shadow: 0 8px 24px var(--shade);
}

.d41-metric-icon {

    width: 50px;

    height: 50px;

    flex-shrink: 0;

    border-radius: 12px;

    display: grid;

    place-items: center;

    background: var(--shade);

    color: var(--accent);
}

.d41-metric-icon svg {

    width: 29px;

    height: 29px;
}

.d41-metric small {

    color: #cbd5e1;

    font-size: 12px;

    display: block;
}

.d41-metric strong {

    display: block;

    font-size: 32px;

    margin-top: 4px;
}

.d41-metric p {

    color: var(--accent);

    margin: 5px 0 0;

    font-size: 11px;
}

/* PANELES */

.d41-grid {

    display: grid;

    grid-template-columns: repeat(3, minmax(0, 1fr));

    gap: 16px;

    margin-bottom: 16px;
}

.d41-grid-two {

    display: grid;

    grid-template-columns: repeat(2, minmax(0, 1fr));

    gap: 16px;

    margin-bottom: 16px;
}

.d41-panel {

    min-width: 0;

    padding: 19px;

    border: 1px solid #263d58;

    border-radius: 13px;

    background:
        linear-gradient(
            145deg,
            #102035,
            #0d1828
        );

    box-shadow: 0 5px 16px #0002;
}

.d41-panel h2 {

    display: flex;

    align-items: center;

    gap: 9px;

    color: #f1f5f9;

    font-size: 17px;

    margin: 0 0 19px;
}

.d41-panel h2 svg {

    color: #60a5fa;

    width: 21px;

    height: 21px;
}

.d41-panel-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    flex-wrap: wrap;

    gap: 8px;

    margin-bottom: 16px;
}

.d41-panel-header h2 {

    margin: 0;
}

.d41-link {

    color: #38bdf8;

    font-size: 12px;

    text-decoration: none;
}

.d41-muted {

    color: #94a3b8;

    font-size: 12px;

    line-height: 1.6;
}

.d41-empty {

    color: #94a3b8;

    text-align: center;

    font-size: 13px;

    padding: 30px 10px;
}

/* GRAFICA CIRCULAR */

.d41-security {

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 18px;

    flex-wrap: wrap;

    padding: 8px 0;
}

.d41-donut {

    position: relative;

    width: 150px;

    height: 150px;

    border-radius: 50%;

    background:
        conic-gradient(
            #0ea5e9 var(--score),
            #273b52 0
        );

    display: grid;

    place-items: center;

    flex-shrink: 0;

    box-shadow: 0 0 24px #0ea5e918;
}

.d41-donut-inner {

    position: absolute;

    inset: 13px;

    border-radius: 50%;

    background: #0d1a2b;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;
}

.d41-donut-inner svg {

    color: #38bdf8;
}

.d41-donut-inner strong {

    font-size: 34px;

    margin-top: 5px;
}

.d41-donut-inner small {

    font-size: 11px;

    color: #7dd3fc;
}

.d41-legend {

    font-size: 12px;

    color: #cbd5e1;
}

.d41-legend p {

    margin: 13px 0;
}

.d41-dot {

    display: inline-block;

    width: 9px;

    height: 9px;

    border-radius: 50%;

    margin-right: 6px;
}

.d41-disclaimer {

    font-size: 11px;

    line-height: 1.5;

    color: #94a3b8;

    margin-top: 17px;
}

/* GRAFICA HISTORICA */

.d41-chart {

    position: relative;

    width: 100%;

    height: 190px;
}

.d41-chart canvas {

    display: block;

    width: 100%;

    height: 100%;
}

/* INCIDENTES */

.d41-incident {

    display: flex;

    align-items: center;

    gap: 10px;

    background: #14253a;

    border: 1px solid #20354e;

    padding: 11px;

    border-radius: 9px;

    margin-bottom: 10px;
}

.d41-incident > svg {

    color: #fb7185;

    flex-shrink: 0;
}

.d41-incident-info {

    flex: 1;

    min-width: 0;
}

.d41-incident-info strong {

    font-size: 12px;

    display: block;

    overflow-wrap: anywhere;
}

.d41-incident-info small {

    color: #94a3b8;

    font-size: 11px;

    display: block;

    margin-top: 5px;
}

/* ETIQUETAS */

.d41-tag {

    display: inline-block;

    padding: 5px 8px;

    border-radius: 6px;

    font-size: 11px;

    font-weight: 600;

    white-space: nowrap;
}

.d41-tag.rojo {

    color: #fda4af;

    background: #fb71851a;

    border: 1px solid #fb718550;
}

.d41-tag.amarillo {

    color: #fcd34d;

    background: #fbbf2418;

    border: 1px solid #fbbf2440;
}

.d41-tag.verde {

    color: #6ee7b7;

    background: #34d39918;

    border: 1px solid #34d39940;
}

.d41-tag.neutral {

    color: #cbd5e1;

    background: #334155;
}

/* RIESGOS POR NIVEL */

.d41-risk-row {

    display: grid;

    grid-template-columns: 60px 1fr 20px;

    align-items: center;

    gap: 12px;

    margin-bottom: 17px;

    font-size: 13px;
}

.d41-risk-track {

    height: 10px;

    background: #26384e;

    border-radius: 10px;

    overflow: hidden;
}

.d41-risk-fill {

    height: 100%;

    border-radius: 10px;
}

/* ACTIVIDAD RECIENTE */

.d41-activity {

    position: relative;

    display: flex;

    align-items: flex-start;

    gap: 12px;

    padding: 0 0 17px;
}

.d41-activity:not(:last-child)::after {

    content: '';

    position: absolute;

    left: 16px;

    top: 35px;

    bottom: 1px;

    width: 1px;

    background: #30455e;
}

.d41-activity-icon {

    display: grid;

    place-items: center;

    width: 34px;

    height: 34px;

    flex-shrink: 0;

    background: #172c42;

    border-radius: 50%;

    color: var(--activity);
}

.d41-activity-icon svg {

    width: 19px;

    height: 19px;
}

.d41-activity-info {

    min-width: 0;
}

.d41-activity-info strong {

    display: block;

    font-size: 13px;
}

.d41-activity-info p {

    margin: 4px 0;

    color: #b5c4d6;

    font-size: 12px;

    overflow-wrap: anywhere;
}

.d41-activity-info small {

    color: #7890aa;

    font-size: 10px;
}

/* ACCIONES RAPIDAS */

.d41-actions {

    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 12px;
}

.d41-action {

    min-height: 92px;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    gap: 10px;

    padding: 12px;

    color: #e2e8f0;

    background: #0c2942;

    border: 1px solid #24618d;

    border-radius: 10px;

    text-decoration: none;

    font-size: 12px;

    text-align: center;

    transition: .2s;
}

.d41-action svg {

    color: #38bdf8;

    width: 27px;

    height: 27px;
}

.d41-action:hover {

    background: #15416a;

    border-color: #38bdf8;

    transform: translateY(-2px);
}

/* TABLAS */

.d41-table-wrap {

    overflow-x: auto;

    width: 100%;
}

.d41-table {

    width: 100%;

    min-width: 370px;

    border-collapse: collapse;

    font-size: 12px;
}

.d41-table th {

    text-align: left;

    background: #091525;

    color: #94a3b8;

    padding: 13px 10px;

    font-weight: 600;
}

.d41-table td {

    border-bottom: 1px solid #23364d;

    padding: 14px 10px;

    color: #e2e8f0;
}

.d41-table tr:hover td {

    background: #172b40;
}

/* PREVENCION */

.d41-prevention-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 12px;
}

.d41-prevention-header strong {

    color: #34d399;

    font-size: 23px;
}

.d41-progress {

    height: 10px;

    border-radius: 10px;

    background: #273b50;

    overflow: hidden;

    margin-bottom: 15px;
}

.d41-progress span {

    display: block;

    height: 100%;

    background:
        linear-gradient(
            90deg,
            #059669,
            #34d399
        );

    border-radius: 10px;
}

/* PIE DE PAGINA */

.d41-footer {

    padding: 20px 0;

    text-align: center;

    font-size: 12px;

    color: #64748b;
}

/* ANIMACIONES */

@keyframes aparecer41 {

    from {

        opacity: 0;

        transform: translateY(7px);
    }

    to {

        opacity: 1;

        transform: translateY(0);
    }
}

.d41-panel,
.d41-metric {

    animation: aparecer41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .d41-panel,
    .d41-metric {

        animation: none;

        transition: none;
    }
}

/* RESPONSIVE */

@media (max-width: 1250px) {

    .d41-grid {

        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .d41-metrics {

        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .dashboard-v41 .contenido {

        margin-left: 0;

        padding-bottom: 100px;
    }

    .d41 {

        padding: 14px;

        padding-top: 65px;
    }

    .d41-header {

        gap: 12px;

        align-items: flex-start;
    }

    .d41-header-right {

        gap: 9px;

        flex-wrap: wrap;
    }

    .d41-brand strong {

        font-size: 15px;
    }

    .d41-brand small {

        font-size: 10px;
    }

    .d41-brand img {

        width: 37px;

        height: 37px;
    }

    .d41-company {

        padding: 9px;
    }

    .d41-avatar {

        display: none;
    }

    .d41-metrics {

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 10px;
    }

    .d41-metric {

        min-height: 115px;

        padding: 13px 10px;

        gap: 8px;
    }

    .d41-metric-icon {

        width: 35px;

        height: 35px;
    }

    .d41-metric-icon svg {

        width: 23px;

        height: 23px;
    }

    .d41-metric small {

        font-size: 11px;
    }

    .d41-metric strong {

        font-size: 25px;
    }

    .d41-grid,
    .d41-grid-two {

        grid-template-columns: minmax(0, 1fr);

        gap: 12px;
    }

    .d41-panel {

        padding: 16px;
    }

    .d41-donut {

        width: 145px;

        height: 145px;
    }

    .d41-dropdown {

        position: fixed;

        top: 125px;

        right: 14px;
    }
}

</style>

</head>

<body class="dashboard-v41">

<?php require __DIR__ . '/menu.php'; ?>

<main class="contenido">

<div class="d41">

    <!-- CABECERA -->

    <header class="d41-header">

        <div class="d41-brand">

            <img src="logo-v4.svg" alt="Escudo360">

            <div>

                <strong>
                    Gestión de ciberseguridad
                </strong>

                <small>
                    Protección y control empresarial
                </small>

            </div>

        </div>

        <div class="d41-header-right">

            <div class="d41-company">

                <?= icono41('empresa') ?>

                <div>

                    <strong>
                        <?= e41($nombreEmpresa) ?>
                    </strong>

                    <small>
                        <?= e41($rol) ?>
                    </small>

                </div>

            </div>

            <!-- CAMPANA -->

            <div class="d41-notification">

                <button type="button"
                        id="botonAlertas41"
                        class="d41-bell"
                        aria-label="Notificaciones"
                        aria-expanded="false"
                        aria-controls="panelAlertas41">

                    <?= icono41('campana') ?>

                    <?php if ($totalAlertas > 0): ?>

                        <span class="d41-count">
                            <?= $totalAlertas ?>
                        </span>

                    <?php endif; ?>

                </button>

                <div class="d41-dropdown"
                     id="panelAlertas41">

                    <h3>Notificaciones</h3>

                    <?php if ($totalAlertas === 0): ?>

                        <p class="d41-muted">
                            No tienes alertas pendientes.
                        </p>

                    <?php else: ?>

                        <?php if ($totalRiesgos > 0): ?>

                            <a href="riesgos.php">

                                <?= $totalRiesgos ?>
                                riesgos pendientes de revisión

                            </a>

                        <?php endif; ?>

                        <?php if ($totalIncidentes > 0): ?>

                            <a href="incidentes.php">

                                <?= $totalIncidentes ?>
                                incidentes activos

                            </a>

                        <?php endif; ?>

                    <?php endif; ?>

                </div>

            </div>

            <a class="d41-avatar"
               href="configuracion.php"
               aria-label="Configuración de usuario">

                <?= icono41('usuario') ?>

            </a>

        </div>

    </header>

    <!-- BIENVENIDA -->

    <section class="d41-welcome">

        <div>

            <h1>
                Bienvenido, <?= e41($nombre) ?>
            </h1>

            <p>
                Monitorea la seguridad y los riesgos
                digitales de tu empresa.
            </p>

        </div>

        <div class="d41-date">

            <?= icono41('calendario') ?>

            <span id="fechaActual41"></span>

        </div>

    </section>

    <!-- INDICADORES PRINCIPALES -->

    <section class="d41-metrics">

        <a href="activos.php"
           class="d41-metric"
           style="--accent:#38bdf8;--shade:#0e3555">

            <div class="d41-metric-icon">

                <?= icono41('monitor') ?>

            </div>

            <div>

                <small>Activos registrados</small>

                <strong><?= $totalActivos ?></strong>

                <p>Inventario digital</p>

            </div>

        </a>

        <a href="diagnostico.php"
           class="d41-metric"
           style="--accent:#34d399;--shade:#103d36">

            <div class="d41-metric-icon">

                <?= icono41('escudo') ?>

            </div>

            <div>

                <small>Nivel de seguridad</small>

                <strong>

                    <?= $diagnostico
                        ? number_format($score, 0) . '%'
                        : 'N/D' ?>

                </strong>

                <p>Última evaluación</p>

            </div>

        </a>

        <a href="riesgos.php"
           class="d41-metric"
           style="--accent:#fb7185;--shade:#482333">

            <div class="d41-metric-icon">

                <?= icono41('riesgo') ?>

            </div>

            <div>

                <small>Riesgos activos</small>

                <strong><?= $totalRiesgos ?></strong>

                <p>Pendientes de atención</p>

            </div>

        </a>

        <a href="incidentes.php"
           class="d41-metric"
           style="--accent:#c084fc;--shade:#38234f">

            <div class="d41-metric-icon">

                <?= icono41('campana') ?>

            </div>

            <div>

                <small>Incidentes activos</small>

                <strong><?= $totalIncidentes ?></strong>

                <p>Seguimiento empresarial</p>

            </div>

        </a>

    </section>

    <!-- PRIMERA FILA -->

    <div class="d41-grid">

        <!-- SEGURIDAD GENERAL -->

        <section class="d41-panel">

            <h2>

                <?= icono41('escudo') ?>

                Nivel de seguridad

            </h2>

            <?php if ($diagnostico): ?>

                <div class="d41-security">

                    <div class="d41-donut"
                         style="--score:<?= $score ?>%"
                         role="img"
                         aria-label="Resultado: <?= $score ?> por ciento">

                        <div class="d41-donut-inner">

                            <?= icono41('escudo') ?>

                            <strong>

                                <?= number_format($score, 0) ?>%

                            </strong>

                            <small>Evaluación</small>

                        </div>

                    </div>

                    <div class="d41-legend">

                        <p>

                            <span class="d41-dot"
                                  style="background:#0ea5e9">
                            </span>

                            Cumplimiento:
                            <?= number_format($score, 0) ?>%

                        </p>

                        <p>

                            <span class="d41-dot"
                                  style="background:#475569">
                            </span>

                            Por mejorar:
                            <?= number_format(100 - $score, 0) ?>%

                        </p>

                        <p>

                            Riesgo estimado:

                            <span class="d41-tag <?= color41(
                                $diagnostico['nivel_riesgo'] ?? ''
                            ) ?>">

                                <?= e41(
                                    $diagnostico['nivel_riesgo']
                                    ?? 'Sin clasificar'
                                ) ?>

                            </span>

                        </p>

                    </div>

                </div>

                <p class="d41-disclaimer">

                    Evaluación orientativa basada en el
                    cuestionario. No sustituye una auditoría
                    profesional.

                </p>

            <?php else: ?>

                <div class="d41-empty">

                    Todavía no hay diagnósticos registrados.

                </div>

                <a class="d41-link" href="diagnostico.php">

                    Realizar diagnóstico

                </a>

            <?php endif; ?>

        </section>

        <!-- EVOLUCION -->

        <section class="d41-panel">

            <h2>

                <?= icono41('grafica') ?>

                Evolución del diagnóstico

            </h2>

            <?php if (count($puntos) > 0): ?>

                <div class="d41-chart">

                    <canvas id="grafica41"
                            role="img"
                            aria-label="Historial de resultados de diagnóstico">
                    </canvas>

                </div>

                <p class="d41-muted">

                    <?= count($puntos) ?>
                    evaluaciones registradas.

                    <?php if (count($puntos) === 1): ?>

                        Realiza otra evaluación para
                        observar la evolución.

                    <?php endif; ?>

                </p>

            <?php else: ?>

                <div class="d41-empty">

                    No existe historial disponible.

                </div>

            <?php endif; ?>

        </section>

        <!-- INCIDENTES ACTIVOS -->

        <section class="d41-panel">

            <div class="d41-panel-header">

                <h2>Incidentes activos</h2>

                <a href="incidentes.php" class="d41-link">

                    Ver todos →

                </a>

            </div>

            <?php if (!$abiertos): ?>

                <div class="d41-empty">

                    No tienes incidentes activos.

                </div>

            <?php endif; ?>

            <?php foreach (
                array_slice($abiertos, 0, 4) as $incidente
            ): ?>

                <div class="d41-incident">

                    <?= icono41('riesgo') ?>

                    <div class="d41-incident-info">

                        <strong>

                            <?= e41(
                                $incidente['titulo'] ?? ''
                            ) ?>

                        </strong>

                        <small>

                            <?= e41(
                                $incidente['estado'] ?? ''
                            ) ?>

                        </small>

                    </div>

                    <span class="d41-tag <?= color41(
                        $incidente['gravedad'] ?? ''
                    ) ?>">

                        <?= e41(
                            $incidente['gravedad'] ?? ''
                        ) ?>

                    </span>

                </div>

            <?php endforeach; ?>

        </section>

    </div>

    <!-- SEGUNDA FILA -->

    <div class="d41-grid">

        <!-- DISTRIBUCION DE RIESGOS -->

        <section class="d41-panel">

            <h2>

                <?= icono41('riesgo') ?>

                Distribución de riesgos

            </h2>

            <?php foreach ($niveles as $nivel => $cantidad): ?>

                <?php if (
                    $nivel === 'Otro' && $cantidad === 0
                ) continue; ?>

                <?php

                    $ancho = $totalRiesgos > 0

                        ? ($cantidad / $totalRiesgos) * 100

                        : 0;

                ?>

                <div class="d41-risk-row">

                    <span><?= e41($nivel) ?></span>

                    <div class="d41-risk-track">

                        <div class="d41-risk-fill"
                             style="width:<?= $ancho ?>%;
                             background:<?= $colores[$nivel] ?>">

                        </div>

                    </div>

                    <strong><?= $cantidad ?></strong>

                </div>

            <?php endforeach; ?>

            <a class="d41-link" href="riesgos.php">

                Administrar riesgos →

            </a>

        </section>

        <!-- ACTIVIDAD -->

        <section class="d41-panel">

            <h2>

                <?= icono41('reloj') ?>

                Actividad reciente

            </h2>

            <?php if (!$actividad): ?>

                <div class="d41-empty">

                    No hay actividad con fecha disponible.

                </div>

            <?php endif; ?>

            <?php foreach ($actividad as $item): ?>

                <div class="d41-activity">

                    <div class="d41-activity-icon"
                         style="--activity:<?= $item['color'] ?>">

                        <?= icono41($item['icono']) ?>

                    </div>

                    <div class="d41-activity-info">

                        <strong>

                            <?= e41($item['titulo']) ?>

                        </strong>

                        <p>

                            <?= e41($item['detalle']) ?>

                        </p>

                        <small>

                            <?= e41($item['fecha']) ?>

                        </small>

                    </div>

                </div>

            <?php endforeach; ?>

        </section>

        <!-- ACCIONES RAPIDAS -->

        <section class="d41-panel">

            <h2>Acciones rápidas</h2>

            <div class="d41-actions">

                <a href="activos.php" class="d41-action">

                    <?= icono41('mas') ?>

                    Nuevo activo

                </a>

                <a href="diagnostico.php" class="d41-action">

                    <?= icono41('diagnostico') ?>

                    Realizar diagnóstico

                </a>

                <a href="riesgos.php" class="d41-action">

                    <?= icono41('riesgo') ?>

                    Registrar riesgo

                </a>

                <a href="reportes.php" class="d41-action">

                    <?= icono41('reporte') ?>

                    Generar reporte

                </a>

            </div>

        </section>

    </div>

    <!-- TERCERA FILA -->

    <div class="d41-grid-two">

        <!-- TABLA DE RIESGOS -->

        <section class="d41-panel">

            <div class="d41-panel-header">

                <h2>Riesgos pendientes</h2>

                <a href="riesgos.php" class="d41-link">

                    Ver todos →

                </a>

            </div>

            <div class="d41-table-wrap">

                <table class="d41-table">

                    <thead>

                        <tr>

                            <th>Activo</th>

                            <th>Riesgo</th>

                            <th>Nivel</th>

                            <th>Estado</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$pendientes): ?>

                            <tr>

                                <td colspan="4">

                                    No hay riesgos pendientes.

                                </td>

                            </tr>

                        <?php endif; ?>

                        <?php foreach (
                            array_slice($pendientes, 0, 5) as $r
                        ): ?>

                            <tr>

                                <td>

                                    <?= e41($r['activo'] ?? '') ?>

                                </td>

                                <td>

                                    <?= e41($r['nombre'] ?? '') ?>

                                </td>

                                <td>

                                    <span class="d41-tag <?= color41(
                                        $r['nivel'] ?? ''
                                    ) ?>">

                                        <?= e41($r['nivel'] ?? '') ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="d41-tag <?= color41(
                                        $r['estado'] ?? ''
                                    ) ?>">

                                        <?= e41($r['estado'] ?? '') ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- PREVENCION -->

        <section class="d41-panel">

            <div class="d41-panel-header">

                <h2>Medidas de prevención</h2>

                <a href="prevencion.php" class="d41-link">

                    Ver todas →

                </a>

            </div>

            <div class="d41-prevention-header">

                <span class="d41-muted">

                    <?= $completadas ?> de <?= $totalMedidas ?>

                    medidas completadas

                </span>

                <strong>

                    <?= $totalMedidas > 0
                        ? $cumplimiento . '%'
                        : 'N/D' ?>

                </strong>

            </div>

            <div class="d41-progress">

                <span style="width:<?= $cumplimiento ?>%"></span>

            </div>

            <div class="d41-table-wrap">

                <table class="d41-table">

                    <thead>

                        <tr>

                            <th>Medida preventiva</th>

                            <th>Estado</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$recomendaciones): ?>

                            <tr>

                                <td colspan="2">

                                    No hay medidas registradas.

                                </td>

                            </tr>

                        <?php endif; ?>

                        <?php foreach (
                            array_slice(
                                $recomendaciones, 0, 4
                            ) as $medida
                        ): ?>

                            <tr>

                                <td>

                                    <?= e41(
                                        $medida['titulo'] ?? ''
                                    ) ?>

                                </td>

                                <td>

                                    <span class="d41-tag <?= color41(
                                        $medida['estado'] ?? ''
                                    ) ?>">

                                        <?= e41(
                                            $medida['estado'] ?? ''
                                        ) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

    <footer class="d41-footer">

        Escudo360 PYME · V4.1

        | Sistema de gestión de ciberseguridad

    </footer>

</div>

</main>

<script>

/* =========================================
   FECHA ACTUAL
========================================= */

document.getElementById('fechaActual41').textContent =

    new Intl.DateTimeFormat('es-MX', {

        day: 'numeric',

        month: 'short',

        year: 'numeric'

    }).format(new Date());

/* =========================================
   CENTRO DE NOTIFICACIONES
========================================= */

const botonAlertas41 =

    document.getElementById('botonAlertas41');

const panelAlertas41 =

    document.getElementById('panelAlertas41');

function cerrarAlertas41() {

    panelAlertas41.classList.remove('visible');

    botonAlertas41.setAttribute(
        'aria-expanded', 'false'
    );
}

botonAlertas41.addEventListener('click', function(e) {

    e.stopPropagation();

    const abierto =

        panelAlertas41.classList.toggle('visible');

    botonAlertas41.setAttribute(

        'aria-expanded',

        abierto ? 'true' : 'false'
    );
});

document.addEventListener('click', function(e) {

    if (!panelAlertas41.contains(e.target)) {

        cerrarAlertas41();
    }
});

document.addEventListener('keydown', function(e) {

    if (e.key === 'Escape') {

        cerrarAlertas41();
    }
});

/* =========================================
   GRAFICA REAL SIN LIBRERIAS EXTERNAS
========================================= */

const datos41 = <?= json_encode(
    $puntos,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?: '[]' ?>;

const canvas41 = document.getElementById('grafica41');

function dibujarGrafica41() {

    if (!canvas41 || datos41.length === 0) {

        return;
    }

    const rect = canvas41.getBoundingClientRect();

    const ancho = rect.width;

    const alto = rect.height;

    if (!ancho || !alto) return;

    const escala = window.devicePixelRatio || 1;

    canvas41.width = ancho * escala;

    canvas41.height = alto * escala;

    const ctx = canvas41.getContext('2d');

    ctx.scale(escala, escala);

    const margen = {

        izquierda: 42,

        derecha: 18,

        arriba: 17,

        abajo: 30
    };

    const w = ancho -

        margen.izquierda - margen.derecha;

    const h = alto -

        margen.arriba - margen.abajo;

    if (w <= 0 || h <= 0) return;

    ctx.clearRect(0, 0, ancho, alto);

    ctx.font = '10px Segoe UI, Arial';

    ctx.lineWidth = 1;

    ctx.textAlign = 'right';

    /* LINEAS DE REFERENCIA */

    for (let valor = 0; valor <= 100; valor += 20) {

        const y = margen.arriba +

            h - (valor / 100) * h;

        ctx.strokeStyle = '#233b54';

        ctx.beginPath();

        ctx.moveTo(margen.izquierda, y);

        ctx.lineTo(ancho - margen.derecha, y);

        ctx.stroke();

        ctx.fillStyle = '#94a3b8';

        ctx.fillText(

            valor + '%',

            margen.izquierda - 7,

            y + 3
        );
    }

    const puntos = datos41.map(function(d, i) {

        return {

            x: datos41.length === 1

                ? margen.izquierda + w / 2

                : margen.izquierda +

                  (i / (datos41.length - 1)) * w,

            y: margen.arriba +

               h - (Number(d.valor) / 100) * h,

            valor: Number(d.valor),

            fecha: d.fecha
        };
    });

    /* RELLENO DE LA GRAFICA */

    if (puntos.length > 1) {

        const gradiente = ctx.createLinearGradient(

            0, margen.arriba,

            0, margen.arriba + h
        );

        gradiente.addColorStop(0, '#0ea5e955');

        gradiente.addColorStop(1, '#0ea5e900');

        ctx.beginPath();

        ctx.moveTo(puntos[0].x, puntos[0].y);

        puntos.forEach(function(p) {

            ctx.lineTo(p.x, p.y);
        });

        ctx.lineTo(

            puntos[puntos.length - 1].x,

            margen.arriba + h
        );

        ctx.lineTo(

            puntos[0].x,

            margen.arriba + h
        );

        ctx.closePath();

        ctx.fillStyle = gradiente;

        ctx.fill();

        /* LINEA PRINCIPAL */

        ctx.beginPath();

        ctx.moveTo(puntos[0].x, puntos[0].y);

        puntos.forEach(function(p) {

            ctx.lineTo(p.x, p.y);
        });

        ctx.strokeStyle = '#0ea5e9';

        ctx.lineWidth = 3;

        ctx.lineJoin = 'round';

        ctx.stroke();
    }

    /* PUNTOS Y ETIQUETAS */

    puntos.forEach(function(p, i) {

        ctx.beginPath();

        ctx.arc(p.x, p.y, 4, 0, Math.PI * 2);

        ctx.fillStyle = '#7dd3fc';

        ctx.fill();

        ctx.textAlign = 'center';

        ctx.fillStyle = '#94a3b8';

        const fecha = String(p.fecha || '');

        const corta = fecha.length >= 10

            ? fecha.slice(8, 10) + '/' + fecha.slice(5, 7)

            : 'Eval. ' + (i + 1);

        const salto = Math.max(

            1,

            Math.ceil(puntos.length / 5)
        );

        if (

            i % salto === 0 ||

            i === puntos.length - 1

        ) {

            ctx.fillText(

                corta,

                p.x,

                alto - 8
            );
        }

        if (i === puntos.length - 1) {

            ctx.fillStyle = '#7dd3fc';

            ctx.font = 'bold 12px Segoe UI';

            ctx.textAlign = 'right';

            ctx.fillText(

                p.valor + '%',

                p.x,

                p.y - 9
            );

            ctx.font = '10px Segoe UI, Arial';
        }
    });
}

dibujarGrafica41();

window.addEventListener('resize', dibujarGrafica41);

if (canvas41 && typeof ResizeObserver !== 'undefined') {

    const observador41 = new ResizeObserver(

        dibujarGrafica41
    );

    observador41.observe(canvas41.parentElement);
}

</script>

</body>

</html>
