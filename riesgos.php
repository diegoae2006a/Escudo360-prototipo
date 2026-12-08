
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_empresa = (int)$_SESSION['id_empresa'];
$administrador = esAdministrador();
$error = '';

$niveles = ['Bajo', 'Medio', 'Alto', 'Critico'];
$estados = ['Pendiente', 'En proceso', 'Resuelto'];

function eRiesgo($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoRiesgo($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function colorRiesgo($nivel) {
    $colores = [
        'Bajo' => 'verde',
        'Medio' => 'amarillo',
        'Alto' => 'rojo',
        'Critico' => 'morado'
    ];
    return $colores[$nivel] ?? 'amarillo';
}

/* PROCESAR OPERACIONES */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requerirAdministrador();

    if (!validarCSRF($_POST['csrf'] ?? null)) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            $accion = datoRiesgo('accion');

            if ($accion === 'registrar') {

                $id_activo = (int)datoRiesgo('id_activo');
                $nombre = datoRiesgo('nombre');
                $descripcion = datoRiesgo('descripcion');
                $nivel = datoRiesgo('nivel');

                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM activos
                     WHERE id_activo = ?
                     AND id_empresa = ?'
                );

                $stmt->execute([
                    $id_activo,
                    $id_empresa
                ]);

                if (
                    !$stmt->fetchColumn() ||
                    $nombre === '' ||
                    mb_strlen($nombre) > 100 ||
                    mb_strlen($descripcion) > 2000 ||
                    !in_array($nivel, $niveles, true)
                ) {

                    $error = 'Revisa los datos ingresados.';

                } else {

                    $stmt = $pdo->prepare(
                        "INSERT INTO riesgos
                        (
                            id_activo,
                            nombre,
                            descripcion,
                            nivel,
                            estado
                        )
                        VALUES (?, ?, ?, ?, 'Pendiente')"
                    );

                    $stmt->execute([
                        $id_activo,
                        $nombre,
                        $descripcion,
                        $nivel
                    ]);

                    $_SESSION['mensaje_riesgo'] =
                        'Riesgo registrado correctamente.';

                    header('Location: riesgos.php');
                    exit;
                }

            } elseif ($accion === 'actualizar') {

                $id_riesgo = (int)datoRiesgo('id_riesgo');
                $estado = datoRiesgo('estado');

                if (
                    $id_riesgo <= 0 ||
                    !in_array($estado, $estados, true)
                ) {

                    $error = 'Estado no válido.';

                } else {

                    $stmt = $pdo->prepare(
                        'UPDATE riesgos r
                         INNER JOIN activos a
                         ON r.id_activo = a.id_activo
                         SET r.estado = ?
                         WHERE r.id_riesgo = ?
                         AND a.id_empresa = ?'
                    );

                    $stmt->execute([
                        $estado,
                        $id_riesgo,
                        $id_empresa
                    ]);

                    $_SESSION['mensaje_riesgo'] =
                        'Solicitud de actualización procesada.';

                    header('Location: riesgos.php');
                    exit;
                }

            } else {

                accesoDenegado();
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'No se pudo completar la operación.';
        }
    }
}

/* CONSULTAR ACTIVOS */

$stmt = $pdo->prepare(
    'SELECT id_activo, nombre
     FROM activos
     WHERE id_empresa = ?
     ORDER BY nombre'
);

$stmt->execute([$id_empresa]);

$activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR RIESGOS */

$stmt = $pdo->prepare(
    'SELECT r.*, a.nombre AS activo
     FROM riesgos r
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?
     ORDER BY r.id_riesgo DESC'
);

$stmt->execute([$id_empresa]);

$riesgos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    'SELECT nombre FROM empresas
     WHERE id_empresa = ?'
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* ESTADISTICAS */

$total = count($riesgos);

$pendientes = 0;
$enProceso = 0;
$resueltos = 0;

$distribucion = [
    'Bajo' => 0,
    'Medio' => 0,
    'Alto' => 0,
    'Critico' => 0
];

foreach ($riesgos as $riesgo) {

    if (isset($distribucion[$riesgo['nivel']])) {
        $distribucion[$riesgo['nivel']]++;
    }

    if ($riesgo['estado'] === 'Pendiente') {
        $pendientes++;
    }

    if ($riesgo['estado'] === 'En proceso') {
        $enProceso++;
    }

    if ($riesgo['estado'] === 'Resuelto') {
        $resueltos++;
    }
}

$avance = $total > 0
    ? round($resueltos / $total * 100)
    : 0;

$mensaje = $_SESSION['mensaje_riesgo'] ?? '';

unset($_SESSION['mensaje_riesgo']);

/* ICONOS SVG */

function iconoRiesgo($nombre) {

    $iconos = [

        'warning' => '<path d="M12 3 2 21h20z"/><path d="M12 9v5m0 3v1"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'chart' => '<path d="M3 3v18h18M7 16v-5m5 5V7m5 9V4"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',

        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',

        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>'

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

$tarjetas = [

    [
        'Total de riesgos',
        $total,
        'Riesgos identificados',
        'warning',
        '#38bdf8',
        '#0e3555'
    ],

    [
        'Pendientes',
        $pendientes,
        'Requieren atención',
        'warning',
        '#fb7185',
        '#482333'
    ],

    [
        'En proceso',
        $enProceso,
        'Medidas en ejecución',
        'clock',
        '#fbbf24',
        '#40321c'
    ],

    [
        'Resueltos',
        $resueltos,
        'Riesgos atendidos',
        'check',
        '#34d399',
        '#103d36'
    ]

];

$coloresGrafica = [

    'Bajo' => '#34d399',

    'Medio' => '#fbbf24',

    'Alto' => '#fb7185',

    'Critico' => '#c084fc'

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Riesgos | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.riesgos-v41 {
    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.riesgos-v41 .contenido {
    min-height: 100vh;
    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.r41 {
    max-width: 1800px;
    padding: 22px;
    margin: auto;
}

.r41 * {
    box-sizing: border-box;
}

.r41 [hidden] {
    display: none !important;
}

/* CABECERA */

.r41-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;
    border-bottom: 1px solid #263d58;
}

.r41-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.r41-brand img {
    width: 45px;
    height: 45px;
}

.r41-brand strong {
    display: block;
    font-size: 18px;
}

.r41-brand small {
    color: #94a3b8;
    font-size: 12px;
}

.r41-company {
    padding: 12px 17px;
    background: #102139;
    border: 1px solid #254668;
    border-radius: 10px;
}

.r41-company strong {
    display: block;
    font-size: 13px;
}

.r41-company small {
    color: #94a3b8;
}

.r41-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.r41-heading h1 {
    color: #f8fafc;
    font-size: clamp(25px, 3vw, 35px);
    margin: 0 0 8px;
}

.r41-muted,
.r41-heading p {
    color: #94a3b8;
    font-size: 13px;
    line-height: 1.6;
    margin: 5px 0;
}

/* TARJETAS */

.r41-metrics {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 18px;
}

.r41-metric {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 18px 15px;
    min-height: 115px;
    border: 1px solid var(--accent);
    border-radius: 13px;
    background: linear-gradient(
        135deg,
        var(--shade),
        #101b2c
    );
}

.r41-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    background: var(--shade);
    color: var(--accent);
    border-radius: 11px;
}

.r41-metric small {
    color: #cbd5e1;
    font-size: 12px;
}

.r41-metric strong {
    display: block;
    font-size: 32px;
    margin-top: 5px;
}

.r41-metric p {
    font-size: 11px;
    color: var(--accent);
    margin: 5px 0 0;
}

/* PANELES */

.r41-panel {
    background: linear-gradient(
        145deg,
        #102035,
        #0d1828
    );
    border: 1px solid #263d58;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 18px;
    min-width: 0;
}

.r41-panel h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    margin: 0 0 18px;
}

.r41-panel h2 svg {
    color: #38bdf8;
}

.r41-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.r41-panel-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}

.r41-panel-top h2 {
    margin: 0;
}

/* GRAFICAS */

.r41-graph-row {
    display: grid;
    grid-template-columns: 60px 1fr 30px;
    align-items: center;
    gap: 12px;
    margin: 17px 0;
    font-size: 13px;
}

.r41-track {
    background: #263b51;
    height: 12px;
    border-radius: 10px;
    overflow: hidden;
}

.r41-track span {
    display: block;
    height: 100%;
    border-radius: 10px;
}

.r41-progress {
    display: flex;
    align-items: center;
    gap: 25px;
}

.r41-donut {
    width: 125px;
    height: 125px;
    flex-shrink: 0;
    border-radius: 50%;
    background: conic-gradient(
        #34d399 var(--avance),
        #263b51 0
    );
    display: grid;
    place-items: center;
}

.r41-donut-inner {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: #102035;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.r41-donut-inner strong {
    font-size: 28px;
}

.r41-donut-inner small {
    color: #6ee7b7;
    font-size: 11px;
}

/* BOTONES */

.r41 .r41-btn {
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
        135deg, #0d8aec, #135ac5
    );
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.r41 .r41-btn svg {
    width: 19px;
    height: 19px;
}

.r41 .r41-btn:hover {
    filter: brightness(1.15);
}

.r41 .r41-secondary {
    background: #17273d;
    border-color: #304b67;
    color: #cbd5e1;
}

.r41 .r41-btn:disabled {
    opacity: .5;
    cursor: not-allowed;
}

/* FORMULARIOS */

.r41 .r41-form {
    width: 100%;
    background: transparent;
    padding: 0;
    margin: 0;
    border: 0;
    box-shadow: none;
}

.r41-fields {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.r41-full {
    grid-column: 1 / -1;
}

.r41 label {
    display: block;
    color: #cbd5e1;
    font-size: 13px;
    margin-bottom: 8px;
}

.r41 input:not([type="hidden"]),
.r41 select,
.r41 textarea {
    width: 100%;
    min-width: 0;
    min-height: 46px;
    padding: 12px 13px !important;
    margin: 0 !important;
    background: #091525;
    color: #e2e8f0;
    border: 1px solid #30465f;
    border-radius: 9px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    color-scheme: dark;
}

.r41 input:focus,
.r41 select:focus,
.r41 textarea:focus {
    border-color: #38bdf8;
    box-shadow: 0 0 0 3px #38bdf815;
}

.r41 textarea {
    min-height: 110px;
    resize: vertical;
}

.r41-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

/* MENSAJES */

.r41-message {
    padding: 15px;
    margin-bottom: 18px;
    border-radius: 9px;
    border: 1px solid #34d39955;
    background: #103d36;
    color: #6ee7b7;
}

.r41-message.error {
    background: #482333;
    color: #fda4af;
    border-color: #fb718555;
}

.r41-permission {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    margin-bottom: 18px;
    background: #103452;
    border: 1px solid #24618d;
    color: #7dd3fc;
    border-radius: 10px;
    font-size: 13px;
}

/* BUSCADOR Y FILTROS */

.r41-filters {
    display: grid;
    grid-template-columns:
        minmax(0, 2fr)
        minmax(0, 1fr)
        minmax(0, 1fr)
        auto;
    gap: 12px;
    align-items: center;
    margin-bottom: 20px;
}

.r41-search {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 14px;
    height: 48px;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 9px;
    min-width: 0;
}

.r41-search svg {
    color: #94a3b8;
    flex-shrink: 0;
}

.r41 .r41-search #buscarRiesgo {
    border: 0 !important;
    padding: 10px 0 !important;
    margin: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}

.r41-filters select,
.r41 .r41-filters #limpiarRiesgos {
    height: 48px !important;
    margin: 0 !important;
}

.r41-counter {
    background: #103452;
    border: 1px solid #24618d;
    color: #7dd3fc;
    border-radius: 20px;
    padding: 7px 12px;
    font-size: 12px;
}

/* TABLA */

.r41-table-wrap {
    overflow-x: auto;
}

.r41-table {
    width: 100%;
    min-width: 690px;
    border-collapse: collapse;
    font-size: 13px;
}

.r41-table th {
    padding: 15px 12px;
    text-align: left;
    background: #091525;
    color: #94a3b8;
    border-bottom: 1px solid #263d58;
}

.r41-table td {
    padding: 16px 12px;
    border-bottom: 1px solid #23364d;
    color: #e2e8f0;
    vertical-align: middle;
}

.r41-table tr:hover td {
    background: #172b40;
}

.r41-risk-name {
    display: flex;
    align-items: center;
    gap: 12px;
}

.r41-risk-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    background: #482333;
    color: #fb7185;
    border-radius: 10px;
}

.r41-risk-name small {
    display: block;
    margin-top: 5px;
    color: #7890aa;
}

/* ETIQUETAS */

.r41-tag {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.r41-tag.verde {
    color: #6ee7b7;
    background: #103d36;
    border: 1px solid #34d39940;
}

.r41-tag.amarillo {
    color: #fcd34d;
    background: #40321c;
    border: 1px solid #fbbf2440;
}

.r41-tag.rojo {
    color: #fda4af;
    background: #482333;
    border: 1px solid #fb718540;
}

.r41-tag.morado {
    color: #d8b4fe;
    background: #38234f;
    border: 1px solid #c084fc55;
}

.r41 .r41-view {
    display: inline-grid;
    place-items: center;
    width: 36px;
    height: 36px;
    padding: 5px;
    margin: 0;
    background: #123654;
    color: #7dd3fc;
    border: 1px solid #275879;
    border-radius: 8px;
    cursor: pointer;
}

.r41-view svg {
    width: 20px;
    height: 20px;
}

.r41-empty {
    text-align: center;
    padding: 30px !important;
    color: #94a3b8 !important;
}

/* VENTANA DE DETALLES */

.r41 dialog {
    position: fixed !important;
    inset: 0 !important;
    margin: auto !important;
    width: 500px;
    max-width: calc(100vw - 30px);
    max-height: 85vh;
    overflow-y: auto;
    background: #102035;
    color: #f1f5f9;
    border: 1px solid #304e70;
    border-radius: 15px;
    padding: 24px;
    box-shadow: 0 20px 60px #0009;
}

.r41 dialog:not([open]) {
    display: none;
}

.r41 dialog::backdrop {
    background: #000a;
    backdrop-filter: blur(3px);
}

.r41-detail {
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
}

.r41-detail small {
    display: block;
    color: #94a3b8;
    margin-bottom: 6px;
}

.r41-detail p {
    margin: 0;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.r41-footer {
    text-align: center;
    padding: 20px 0;
    color: #7890aa;
    font-size: 12px;
}

/* ANIMACIONES */

@keyframes entradaR41 {
    from {
        opacity: 0;
        transform: translateY(7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.r41-panel,
.r41-metric {
    animation: entradaR41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {
    .r41-panel,
    .r41-metric {
        animation: none;
    }
}

/* CELULARES */

@media (max-width: 1250px) {

    .r41-metrics,
    .r41-filters {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .riesgos-v41 .contenido {
        margin-left: 0;
        padding-bottom: 100px;
    }

    .r41 {
        padding: 65px 14px 14px;
    }

    .r41-panel {
        padding: 16px;
    }

    .r41-grid,
    .r41-fields,
    .r41-filters {
        grid-template-columns: minmax(0, 1fr);
    }

    .r41-metrics {
        gap: 10px;
    }

    .r41-metric {
        padding: 12px 9px;
        gap: 8px;
    }

    .r41-icon {
        width: 34px;
        height: 34px;
    }

    .r41-metric strong {
        font-size: 25px;
    }

    .r41-heading > button {
        width: 100% !important;
    }

    .r41-progress {
        gap: 15px;
    }
}

</style>

</head>

<body class="riesgos-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="r41">

    <!-- CABECERA -->

    <div class="r41-top">

        <div class="r41-brand">

            <img src="logo-v4.svg" alt="Escudo360">

            <div>

                <strong>Gestión de ciberseguridad</strong>

                <small>
                    Identificación y control de riesgos
                </small>

            </div>

        </div>

        <div class="r41-company">

            <strong>
                <?= eRiesgo($empresa['nombre'] ?? 'Empresa') ?>
            </strong>

            <small>
                <?= eRiesgo($_SESSION['rol']) ?>
            </small>

        </div>

    </div>

    <div class="r41-heading">

        <div>

            <h1>Gestión de riesgos</h1>

            <p>
                Identifica, clasifica y supervisa
                las amenazas digitales de tu empresa.
            </p>

        </div>

        <?php if ($administrador): ?>

            <button type="button"
                    class="r41-btn"
                    id="nuevoRiesgo"
                    aria-expanded="<?= $error !== '' ? 'true' : 'false' ?>">

                <?= iconoRiesgo('plus') ?>

                Nuevo riesgo

            </button>

        <?php endif; ?>

    </div>

    <?php if (!$administrador): ?>

        <div class="r41-permission">

            <?= iconoRiesgo('lock') ?>

            Acceso de empleado: únicamente puedes
            consultar los riesgos registrados.

        </div>

    <?php endif; ?>

    <!-- MENSAJES -->

    <?php if ($error !== ''): ?>

        <div class="r41-message error" role="alert">

            <?= eRiesgo($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($mensaje !== ''): ?>

        <div class="r41-message" role="status">

            <?= eRiesgo($mensaje) ?>

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="r41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <div class="r41-metric"
                 style="--accent:<?= $tarjeta[4] ?>;
                        --shade:<?= $tarjeta[5] ?>">

                <div class="r41-icon">

                    <?= iconoRiesgo($tarjeta[3]) ?>

                </div>

                <div>

                    <small><?= eRiesgo($tarjeta[0]) ?></small>

                    <strong><?= $tarjeta[1] ?></strong>

                    <p><?= eRiesgo($tarjeta[2]) ?></p>

                </div>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- GRAFICAS -->

    <div class="r41-grid">

        <section class="r41-panel">

            <h2>

                <?= iconoRiesgo('chart') ?>

                Distribución por nivel de riesgo

            </h2>

            <?php foreach ($distribucion as $nivel => $cantidad): ?>

                <?php

                $porcentaje = $total > 0
                    ? ($cantidad / $total) * 100
                    : 0;

                ?>

                <div class="r41-graph-row">

                    <span>

                        <?= $nivel === 'Critico'
                            ? 'Crítico'
                            : eRiesgo($nivel) ?>

                    </span>

                    <div class="r41-track">

                        <span style="
                            width:<?= $porcentaje ?>%;
                            background:<?= $coloresGrafica[$nivel] ?>
                        "></span>

                    </div>

                    <strong><?= $cantidad ?></strong>

                </div>

            <?php endforeach; ?>

            <p class="r41-muted">

                Distribución de todos los riesgos
                registrados en la empresa.

            </p>

        </section>

        <section class="r41-panel">

            <h2>

                <?= iconoRiesgo('shield') ?>

                Avance de resolución

            </h2>

            <div class="r41-progress">

                <div class="r41-donut"
                     style="--avance:<?= $avance ?>%">

                    <div class="r41-donut-inner">

                        <strong>

                            <?= $total > 0
                                ? $avance.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Resueltos</small>

                    </div>

                </div>

                <div>

                    <h3>

                        <?= $resueltos ?> de <?= $total ?>

                        riesgos resueltos

                    </h3>

                    <p class="r41-muted">

                        Supervisa las medidas aplicadas
                        para atender los riesgos.

                    </p>

                    <a href="prevencion.php"
                       class="r41-btn r41-secondary">

                        Ver prevención

                    </a>

                </div>

            </div>

        </section>

    </div>

    <!-- FORMULARIO DEL ADMINISTRADOR -->

    <?php if ($administrador): ?>

        <section class="r41-panel"
                 id="formularioRiesgo"
                 <?= $error === '' ? 'hidden' : '' ?>>

            <div class="r41-panel-top">

                <h2>

                    <?= iconoRiesgo('plus') ?>

                    Registrar nuevo riesgo

                </h2>

                <button type="button"
                        class="r41-view"
                        id="cerrarFormularioRiesgo"
                        aria-label="Cerrar formulario">

                    <?= iconoRiesgo('close') ?>

                </button>

            </div>

            <form method="POST"
                  action="riesgos.php"
                  class="r41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= eRiesgo($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="registrar">

                <div class="r41-fields">

                    <div>

                        <label for="activoRiesgo">

                            Activo afectado

                        </label>

                        <select name="id_activo"
                                id="activoRiesgo"
                                required>

                            <option value="">

                                Seleccionar activo

                            </option>

                            <?php foreach ($activos as $activo): ?>

                                <option value="<?= (int)$activo['id_activo'] ?>">

                                    <?= eRiesgo($activo['nombre']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label for="nombreRiesgo">

                            Nombre del riesgo

                        </label>

                        <input name="nombre"
                               id="nombreRiesgo"
                               maxlength="100"
                               placeholder="Contraseña débil"
                               required>

                    </div>

                    <div class="r41-full">

                        <label for="nivelRiesgo">

                            Nivel de riesgo

                        </label>

                        <select name="nivel"
                                id="nivelRiesgo"
                                required>

                            <option value="">

                                Seleccionar nivel

                            </option>

                            <?php foreach ($niveles as $nivel): ?>

                                <option value="<?= eRiesgo($nivel) ?>">

                                    <?= $nivel === 'Critico'
                                        ? 'Crítico'
                                        : eRiesgo($nivel) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="r41-full">

                        <label for="descripcionRiesgo">

                            Descripción

                        </label>

                        <textarea name="descripcion"
                                  id="descripcionRiesgo"
                                  maxlength="2000"
                                  placeholder="Describe el riesgo identificado"></textarea>

                    </div>

                </div>

                <div class="r41-actions">

                    <button type="submit"
                            class="r41-btn"
                            <?= empty($activos) ? 'disabled' : '' ?>>

                        <?= iconoRiesgo('plus') ?>

                        Registrar riesgo

                    </button>

                </div>

                <?php if (empty($activos)): ?>

                    <p class="r41-muted">

                        Primero debes registrar un activo digital.

                    </p>

                <?php endif; ?>

            </form>

        </section>

    <?php endif; ?>

    <!-- TABLA DE RIESGOS -->

    <section class="r41-panel">

        <div class="r41-panel-top">

            <h2>

                <?= iconoRiesgo('warning') ?>

                Inventario de riesgos

            </h2>

            <span class="r41-counter"
                  id="contadorRiesgos"
                  aria-live="polite">

                <?= $total ?> de <?= $total ?> riesgos

            </span>

        </div>

        <div class="r41-filters">

            <div class="r41-search">

                <?= iconoRiesgo('search') ?>

                <input type="search"
                       id="buscarRiesgo"
                       aria-label="Buscar riesgo"
                       placeholder="Buscar riesgo o activo...">

            </div>

            <select id="filtroNivel"
                    aria-label="Filtrar por nivel">

                <option value="">Todos los niveles</option>

                <?php foreach ($niveles as $nivel): ?>

                    <option value="<?= eRiesgo($nivel) ?>">

                        <?= $nivel === 'Critico'
                            ? 'Crítico'
                            : eRiesgo($nivel) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <select id="filtroEstadoRiesgo"
                    aria-label="Filtrar por estado">

                <option value="">Todos los estados</option>

                <?php foreach ($estados as $estado): ?>

                    <option value="<?= eRiesgo($estado) ?>">

                        <?= eRiesgo($estado) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="button"
                    class="r41-btn r41-secondary"
                    id="limpiarRiesgos">

                <?= iconoRiesgo('refresh') ?>

                Limpiar

            </button>

        </div>

        <div class="r41-table-wrap">

            <table class="r41-table">

                <thead>

                    <tr>

                        <th>Riesgo identificado</th>
                        <th>Activo afectado</th>
                        <th>Nivel</th>
                        <th>Estado</th>
                        <th>Detalles</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($riesgos as $riesgo): ?>

                    <tr class="fila-riesgo"
                        data-id="<?= (int)$riesgo['id_riesgo'] ?>"
                        data-nombre="<?= eRiesgo($riesgo['nombre']) ?>"
                        data-activo="<?= eRiesgo($riesgo['activo']) ?>"
                        data-descripcion="<?= eRiesgo($riesgo['descripcion'] ?? '') ?>"
                        data-nivel="<?= eRiesgo($riesgo['nivel']) ?>"
                        data-estado="<?= eRiesgo($riesgo['estado']) ?>">

                        <td>

                            <div class="r41-risk-name">

                                <div class="r41-risk-icon">

                                    <?= iconoRiesgo('warning') ?>

                                </div>

                                <div>

                                    <strong>

                                        <?= eRiesgo($riesgo['nombre']) ?>

                                    </strong>

                                    <small>

                                        RIE-<?= str_pad(
                                            (string)$riesgo['id_riesgo'],
                                            3,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>

                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <?= eRiesgo($riesgo['activo']) ?>

                        </td>

                        <td>

                            <span class="r41-tag <?= colorRiesgo($riesgo['nivel']) ?>">

                                <?= $riesgo['nivel'] === 'Critico'
                                    ? 'Crítico'
                                    : eRiesgo($riesgo['nivel']) ?>

                            </span>

                        </td>

                        <td>

                            <span class="r41-tag <?= $riesgo['estado'] === 'Resuelto'
                                ? 'verde'
                                : ($riesgo['estado'] === 'Pendiente'
                                    ? 'rojo'
                                    : 'amarillo') ?>">

                                <?= eRiesgo($riesgo['estado']) ?>

                            </span>

                        </td>

                        <td>

                            <button type="button"
                                    class="r41-view verRiesgo"
                                    title="Ver detalles"
                                    aria-label="Ver detalles del riesgo">

                                <?= iconoRiesgo('eye') ?>

                            </button>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <tr id="sinRiesgos"
                    <?= $total > 0 ? 'hidden' : '' ?>>

                    <td colspan="5" class="r41-empty">

                        <?= $total === 0
                            ? 'No hay riesgos registrados.'
                            : 'No se encontraron resultados.' ?>

                    </td>

                </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- VENTANA DE DETALLES -->

    <dialog id="detalleRiesgo">

        <div class="r41-panel-top">

            <h2>Detalles del riesgo</h2>

            <button type="button"
                    class="r41-view"
                    id="cerrarDetalleRiesgo"
                    aria-label="Cerrar detalles">

                <?= iconoRiesgo('close') ?>

            </button>

        </div>

        <div class="r41-detail">

            <small>Identificador</small>

            <p id="detalleIdRiesgo"></p>

        </div>

        <div class="r41-detail">

            <small>Nombre del riesgo</small>

            <p id="detalleNombreRiesgo"></p>

        </div>

        <div class="r41-detail">

            <small>Activo afectado</small>

            <p id="detalleActivoRiesgo"></p>

        </div>

        <div class="r41-detail">

            <small>Nivel</small>

            <p id="detalleNivelRiesgo"></p>

        </div>

        <div class="r41-detail">

            <small>Estado actual</small>

            <p id="detalleEstadoRiesgo"></p>

        </div>

        <div class="r41-detail">

            <small>Descripción</small>

            <p id="detalleDescripcionRiesgo"></p>

        </div>

        <?php if ($administrador): ?>

            <form method="POST"
                  action="riesgos.php"
                  class="r41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= eRiesgo($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="actualizar">

                <input type="hidden"
                       name="id_riesgo"
                       id="editarIdRiesgo">

                <label for="editarEstadoRiesgo">

                    Cambiar estado del riesgo

                </label>

                <select name="estado"
                        id="editarEstadoRiesgo"
                        required>

                    <?php foreach ($estados as $estado): ?>

                        <option value="<?= eRiesgo($estado) ?>">

                            <?= eRiesgo($estado) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <div class="r41-actions">

                    <button class="r41-btn" type="submit">

                        Guardar cambios

                    </button>

                </div>

            </form>

        <?php else: ?>

            <p class="r41-muted">

                Solo el administrador puede
                modificar el estado del riesgo.

            </p>

        <?php endif; ?>

    </dialog>

    <footer class="r41-footer">

        Escudo360 PYME · V4.1 |
        Gestión de riesgos

    </footer>

</div>

</main>

<script>

(function(){

    /* FORMULARIO */

    const nuevo = document.getElementById('nuevoRiesgo');

    const formulario = document.getElementById(
        'formularioRiesgo'
    );

    if (nuevo && formulario) {

        nuevo.addEventListener('click', function(){

            formulario.hidden = !formulario.hidden;

            nuevo.setAttribute(
                'aria-expanded',
                String(!formulario.hidden)
            );

            if (!formulario.hidden) {

                formulario.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });

        document.getElementById(
            'cerrarFormularioRiesgo'
        ).addEventListener('click', function(){

            formulario.hidden = true;

            nuevo.setAttribute(
                'aria-expanded', 'false'
            );

            nuevo.focus();
        });
    }

    /* BUSCADOR Y FILTROS */

    const buscar = document.getElementById(
        'buscarRiesgo'
    );

    const nivel = document.getElementById(
        'filtroNivel'
    );

    const estado = document.getElementById(
        'filtroEstadoRiesgo'
    );

    const filas = Array.from(
        document.querySelectorAll('.fila-riesgo')
    );

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function filtrar() {

        const texto = normalizar(buscar.value);

        let visibles = 0;

        filas.forEach(function(fila){

            const datos = normalizar(

                fila.dataset.nombre + ' ' +

                fila.dataset.activo + ' ' +

                fila.dataset.descripcion
            );

            const coincide =

                datos.includes(texto) &&

                (
                    nivel.value === '' ||
                    fila.dataset.nivel === nivel.value
                ) &&

                (
                    estado.value === '' ||
                    fila.dataset.estado === estado.value
                );

            fila.hidden = !coincide;

            if (coincide) {
                visibles++;
            }
        });

        document.getElementById(
            'contadorRiesgos'
        ).textContent =

            visibles + ' de ' +

            filas.length + ' riesgos';

        document.getElementById(
            'sinRiesgos'
        ).hidden = visibles !== 0;
    }

    buscar.addEventListener('input', filtrar);

    nivel.addEventListener('change', filtrar);

    estado.addEventListener('change', filtrar);

    document.getElementById(
        'limpiarRiesgos'
    ).addEventListener('click', function(){

        buscar.value = '';

        nivel.value = '';

        estado.value = '';

        filtrar();

        buscar.focus();
    });

    /* VENTANA DE DETALLES */

    const dialogo = document.getElementById(
        'detalleRiesgo'
    );

    function ponerTexto(id, texto) {

        document.getElementById(id).textContent = texto;
    }

    document.querySelectorAll(
        '.verRiesgo'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            const datos = boton.closest('tr').dataset;

            ponerTexto(
                'detalleIdRiesgo',
                'RIE-' + datos.id.padStart(3, '0')
            );

            ponerTexto(
                'detalleNombreRiesgo',
                datos.nombre
            );

            ponerTexto(
                'detalleActivoRiesgo',
                datos.activo
            );

            ponerTexto(
                'detalleNivelRiesgo',
                datos.nivel === 'Critico'
                    ? 'Crítico'
                    : datos.nivel
            );

            ponerTexto(
                'detalleEstadoRiesgo',
                datos.estado
            );

            ponerTexto(
                'detalleDescripcionRiesgo',
                datos.descripcion || 'Sin descripción'
            );

            const editarId = document.getElementById(
                'editarIdRiesgo'
            );

            const editarEstado = document.getElementById(
                'editarEstadoRiesgo'
            );

            if (editarId && editarEstado) {

                editarId.value = datos.id;

                editarEstado.value = datos.estado;
            }

            dialogo.showModal();
        });
    });

    document.getElementById(
        'cerrarDetalleRiesgo'
    ).addEventListener('click', function(){

        dialogo.close();
    });

})();

</script>

</body>

</html>
