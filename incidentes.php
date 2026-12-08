
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_empresa = (int)$_SESSION['id_empresa'];
$administrador = esAdministrador();

$error = '';
$titulo = '';
$descripcion = '';
$gravedad = '';

$gravedades = ['Baja', 'Media', 'Alta', 'Critica'];
$estados = ['Abierto', 'En proceso', 'Cerrado'];

/* FUNCIONES */

function eIncidente($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoIncidente($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function colorIncidente($valor) {

    $colores = [
        'Baja' => 'verde',
        'Media' => 'amarillo',
        'Alta' => 'rojo',
        'Critica' => 'morado',
        'Abierto' => 'rojo',
        'En proceso' => 'amarillo',
        'Cerrado' => 'verde'
    ];

    return $colores[$valor] ?? 'azul';
}

/* PROCESAR OPERACIONES */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validarCSRF($_POST['csrf'] ?? null)) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            $accion = datoIncidente('accion');

            /* REGISTRAR INCIDENTE */

            if ($accion === 'registrar') {

                $titulo = datoIncidente('titulo');

                $descripcion = datoIncidente(
                    'descripcion'
                );

                $gravedad = datoIncidente(
                    'gravedad'
                );

                if (
                    $titulo === '' ||
                    $descripcion === '' ||
                    mb_strlen($titulo) > 100 ||
                    mb_strlen($descripcion) > 2000 ||
                    !in_array(
                        $gravedad,
                        $gravedades,
                        true
                    )
                ) {

                    $error = 'Revisa los datos ingresados.';

                } else {

                    $stmt = $pdo->prepare(
                        "INSERT INTO incidentes
                        (
                            id_empresa,
                            titulo,
                            descripcion,
                            gravedad,
                            estado
                        )
                        VALUES (?, ?, ?, ?, 'Abierto')"
                    );

                    $stmt->execute([
                        $id_empresa,
                        $titulo,
                        $descripcion,
                        $gravedad
                    ]);

                    $_SESSION['mensaje_incidente'] =
                        'Incidente registrado correctamente.';

                    header('Location: incidentes.php');
                    exit;
                }

            /* ACTUALIZAR INCIDENTE */

            } elseif ($accion === 'actualizar') {

                requerirAdministrador();

                $id = filter_var(
                    datoIncidente('id_incidente'),
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $estado = datoIncidente('estado');

                if (
                    !$id ||
                    !in_array($estado, $estados, true)
                ) {

                    $error = 'Estado no válido.';

                } else {

                    $stmt = $pdo->prepare(
                        "UPDATE incidentes
                         SET estado = ?
                         WHERE id_incidente = ?
                         AND id_empresa = ?"
                    );

                    $stmt->execute([
                        $estado,
                        $id,
                        $id_empresa
                    ]);

                    $_SESSION['mensaje_incidente'] =
                        $stmt->rowCount() === 1
                        ? 'Estado actualizado correctamente.'
                        : 'No se realizaron cambios.';

                    header('Location: incidentes.php');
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

/* CONSULTAR INCIDENTES */

$stmt = $pdo->prepare(
    "SELECT *
     FROM incidentes
     WHERE id_empresa = ?
     ORDER BY id_incidente DESC"
);

$stmt->execute([$id_empresa]);

$incidentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    "SELECT nombre
     FROM empresas
     WHERE id_empresa = ?"
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* ESTADISTICAS */

$total = count($incidentes);

$abiertos = 0;
$enProceso = 0;
$cerrados = 0;

$distribucion = [
    'Baja' => 0,
    'Media' => 0,
    'Alta' => 0,
    'Critica' => 0
];

foreach ($incidentes as $fila) {

    if ($fila['estado'] === 'Abierto') {
        $abiertos++;
    }

    if ($fila['estado'] === 'En proceso') {
        $enProceso++;
    }

    if ($fila['estado'] === 'Cerrado') {
        $cerrados++;
    }

    if (isset($distribucion[$fila['gravedad']])) {
        $distribucion[$fila['gravedad']]++;
    }
}

$avance = $total > 0
    ? round($cerrados / $total * 100)
    : 0;

$mensaje = $_SESSION['mensaje_incidente'] ?? '';

unset($_SESSION['mensaje_incidente']);

/* ICONOS SVG */

function iconoIncidente($nombre) {

    $iconos = [

        'bolt' => '<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>',

        'warning' => '<path d="M12 3 2 21h20zM12 9v5m0 3v1"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'chart' => '<path d="M3 3v18h18M7 16v-5m5 5V7m5 9V4"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',

        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',

        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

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
        'Total de incidentes',
        $total,
        'Incidentes registrados',
        'bolt',
        '#38bdf8',
        '#0e3555'
    ],

    [
        'Incidentes abiertos',
        $abiertos,
        'Requieren atención',
        'warning',
        '#fb7185',
        '#482333'
    ],

    [
        'En proceso',
        $enProceso,
        'Investigación y seguimiento',
        'clock',
        '#fbbf24',
        '#40321c'
    ],

    [
        'Incidentes cerrados',
        $cerrados,
        'Casos atendidos',
        'check',
        '#34d399',
        '#103d36'
    ]

];

$coloresGrafica = [

    'Baja' => '#34d399',

    'Media' => '#fbbf24',

    'Alta' => '#fb7185',

    'Critica' => '#c084fc'

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Incidentes | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.incidentes-v41 {
    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.incidentes-v41 .contenido {
    min-height: 100vh;
    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.i41 {
    max-width: 1800px;
    margin: auto;
    padding: 22px;
}

.i41 * {
    box-sizing: border-box;
}

.i41 [hidden] {
    display: none !important;
}

/* CABECERA */

.i41-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;
    border-bottom: 1px solid #263d58;
}

.i41-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.i41-brand img {
    width: 45px;
    height: 45px;
}

.i41-brand strong {
    display: block;
    font-size: 18px;
}

.i41-brand small {
    color: #94a3b8;
    font-size: 12px;
}

.i41-company {
    background: #102139;
    border: 1px solid #254668;
    border-radius: 10px;
    padding: 12px 17px;
}

.i41-company strong {
    display: block;
    font-size: 13px;
}

.i41-company small {
    color: #94a3b8;
}

.i41-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.i41-heading h1 {
    color: #f8fafc;
    font-size: clamp(25px, 3vw, 35px);
    margin: 0 0 8px;
}

.i41-muted,
.i41-heading p {
    color: #94a3b8;
    font-size: 13px;
    line-height: 1.6;
    margin: 5px 0;
}

/* TARJETAS */

.i41-metrics {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.i41-metric {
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

.i41-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    background: var(--shade);
    color: var(--accent);
    border-radius: 11px;
}

.i41-metric small {
    color: #cbd5e1;
    font-size: 12px;
}

.i41-metric strong {
    display: block;
    font-size: 32px;
    margin-top: 5px;
}

.i41-metric p {
    color: var(--accent);
    font-size: 11px;
    margin: 5px 0 0;
}

/* PANELES */

.i41-panel {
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

.i41-panel h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 19px;
    margin: 0 0 18px;
}

.i41-panel h2 svg {
    color: #38bdf8;
    flex-shrink: 0;
}

.i41-panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.i41-panel-top h2 {
    margin: 0;
}

.i41-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

/* GRAFICAS */

.i41-graph-row {
    display: grid;
    grid-template-columns: 65px 1fr 30px;
    align-items: center;
    gap: 12px;
    margin: 18px 0;
    font-size: 13px;
}

.i41-track {
    width: 100%;
    height: 12px;
    background: #263b51;
    border-radius: 10px;
    overflow: hidden;
}

.i41-track span {
    display: block;
    height: 100%;
    border-radius: 10px;
}

.i41-progress {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 22px;
}

.i41-donut {
    width: 140px;
    height: 140px;
    flex-shrink: 0;
    border-radius: 50%;
    background: conic-gradient(
        #34d399 var(--avance),
        #263b51 0
    );
    display: grid;
    place-items: center;
}

.i41-donut-inner {
    width: 114px;
    height: 114px;
    border-radius: 50%;
    background: #102035;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.i41-donut-inner strong {
    font-size: 30px;
}

.i41-donut-inner small {
    color: #6ee7b7;
    font-size: 11px;
}

.i41-progress-info {
    flex: 1;
    min-width: 140px;
}

/* BOTONES */

.i41 .i41-btn {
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
    cursor: pointer;
    text-decoration: none;
}

.i41 .i41-btn:hover {
    filter: brightness(1.15);
}

.i41 .i41-btn svg {
    width: 19px;
    height: 19px;
}

.i41 .i41-secondary {
    background: #17273d;
    color: #cbd5e1;
    border-color: #304b67;
}

/* FORMULARIOS */

.i41 .i41-form {
    width: 100%;
    margin: 0;
    padding: 0;
    border: 0;
    box-shadow: none;
    background: transparent;
}

.i41-fields {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.i41-full {
    grid-column: 1 / -1;
}

.i41 label {
    display: block;
    color: #cbd5e1;
    font-size: 13px;
    margin-bottom: 8px;
}

.i41 input:not([type="hidden"]),
.i41 select,
.i41 textarea {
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

.i41 input:focus,
.i41 select:focus,
.i41 textarea:focus {
    border-color: #38bdf8;
    box-shadow: 0 0 0 3px #38bdf815;
}

.i41 textarea {
    min-height: 120px;
    resize: vertical;
}

.i41-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

/* MENSAJES */

.i41-message {
    background: #103d36;
    color: #6ee7b7;
    border: 1px solid #34d39955;
    border-radius: 9px;
    padding: 15px;
    margin-bottom: 18px;
}

.i41-message.error {
    background: #482333;
    border-color: #fb718555;
    color: #fda4af;
}

.i41-permission {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

/* BUSCADOR Y FILTROS */

.i41-filters {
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

.i41-search {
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

.i41-search svg {
    color: #94a3b8;
    flex-shrink: 0;
}

.i41 .i41-search #buscarIncidente {
    padding: 10px 0 !important;
    border: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
}

.i41-search:focus-within {
    border-color: #38bdf8;
}

.i41-filters select,
.i41 .i41-filters #limpiarIncidentes {
    height: 48px !important;
    margin: 0 !important;
}

.i41-counter {
    padding: 7px 12px;
    border-radius: 20px;
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
    font-size: 12px;
}

/* TABLA */

.i41-table-wrap {
    overflow-x: auto;
}

.i41-table {
    width: 100%;
    min-width: 700px;
    border-collapse: collapse;
    font-size: 13px;
}

.i41-table th {
    padding: 15px 12px;
    background: #091525;
    color: #94a3b8;
    text-align: left;
    border-bottom: 1px solid #263d58;
}

.i41-table td {
    padding: 16px 12px;
    color: #e2e8f0;
    vertical-align: middle;
    border-bottom: 1px solid #23364d;
}

.i41-table tr:hover td {
    background: #172b40;
}

.i41-incident-name {
    display: flex;
    align-items: center;
    gap: 12px;
}

.i41-incident-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    background: #482333;
    color: #fb7185;
    border-radius: 10px;
}

.i41-incident-name small {
    display: block;
    margin-top: 5px;
    color: #7890aa;
}

/* ETIQUETAS */

.i41-tag {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.i41-tag.verde {
    background: #103d36;
    color: #6ee7b7;
    border: 1px solid #34d39940;
}

.i41-tag.amarillo {
    background: #40321c;
    color: #fcd34d;
    border: 1px solid #fbbf2440;
}

.i41-tag.rojo {
    background: #482333;
    color: #fda4af;
    border: 1px solid #fb718540;
}

.i41-tag.morado {
    background: #38234f;
    color: #d8b4fe;
    border: 1px solid #c084fc55;
}

.i41-tag.azul {
    background: #103452;
    color: #7dd3fc;
    border: 1px solid #24618d;
}

.i41 .i41-view {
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

.i41-view svg {
    width: 20px;
    height: 20px;
}

.i41-empty {
    text-align: center;
    padding: 30px !important;
    color: #94a3b8 !important;
}

/* VENTANA DE DETALLES */

.i41 dialog {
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

.i41 dialog:not([open]) {
    display: none;
}

.i41 dialog::backdrop {
    background: #000a;
    backdrop-filter: blur(3px);
}

.i41-detail {
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
}

.i41-detail small {
    display: block;
    color: #94a3b8;
    margin-bottom: 6px;
}

.i41-detail p {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.i41-footer {
    text-align: center;
    padding: 20px 0;
    color: #7890aa;
    font-size: 12px;
}

/* ANIMACIONES */

@keyframes entradaI41 {
    from {
        opacity: 0;
        transform: translateY(7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.i41-panel,
.i41-metric {
    animation: entradaI41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {
    .i41-panel,
    .i41-metric {
        animation: none;
    }
}

/* VERSION MOVIL */

@media (max-width: 1250px) {

    .i41-metrics,
    .i41-filters {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .incidentes-v41 .contenido {
        margin-left: 0;
        padding-bottom: 100px;
    }

    .i41 {
        padding: 65px 14px 14px;
    }

    .i41-grid,
    .i41-fields,
    .i41-filters {
        grid-template-columns: minmax(0, 1fr);
    }

    .i41-panel {
        padding: 16px;
    }

    .i41-metrics {
        gap: 10px;
    }

    .i41-metric {
        gap: 8px;
        padding: 12px 9px;
    }

    .i41-icon {
        width: 34px;
        height: 34px;
    }

    .i41-metric strong {
        font-size: 25px;
    }

    .i41-heading > button {
        width: 100% !important;
    }
}

</style>

</head>

<body class="incidentes-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="i41">

    <!-- CABECERA -->

    <div class="i41-top">

        <div class="i41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>
                    Gestión de ciberseguridad
                </strong>

                <small>
                    Respuesta y seguimiento de incidentes
                </small>

            </div>

        </div>

        <div class="i41-company">

            <strong>

                <?= eIncidente(
                    $empresa['nombre'] ?? 'Empresa'
                ) ?>

            </strong>

            <small>

                <?= eIncidente($_SESSION['rol']) ?>

            </small>

        </div>

    </div>

    <div class="i41-heading">

        <div>

            <h1>

                <?= $administrador
                    ? 'Gestión de incidentes'
                    : 'Reporte de incidentes' ?>

            </h1>

            <p>

                Registra, supervisa y da seguimiento
                a los incidentes de ciberseguridad.

            </p>

        </div>

        <button type="button"
                class="i41-btn"
                id="nuevoIncidente"
                aria-controls="formularioIncidente"
                aria-expanded="<?= $error !== ''
                    ? 'true' : 'false' ?>">

            <?= iconoIncidente('plus') ?>

            <?= $administrador
                ? 'Nuevo incidente'
                : 'Reportar incidente' ?>

        </button>

    </div>

    <!-- PERMISOS -->

    <?php if (!$administrador): ?>

        <div class="i41-permission">

            <?= iconoIncidente('lock') ?>

            Puedes registrar y consultar incidentes.
            Únicamente el administrador puede
            modificar su estado.

        </div>

    <?php endif; ?>

    <!-- MENSAJES -->

    <?php if ($error !== ''): ?>

        <div class="i41-message error"
             role="alert">

            <?= eIncidente($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($mensaje !== ''): ?>

        <div class="i41-message"
             role="status">

            <?= eIncidente($mensaje) ?>

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="i41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <article class="i41-metric"
                     style="
                        --accent:<?= $tarjeta[4] ?>;
                        --shade:<?= $tarjeta[5] ?>
                     ">

                <div class="i41-icon">

                    <?= iconoIncidente($tarjeta[3]) ?>

                </div>

                <div>

                    <small>

                        <?= eIncidente($tarjeta[0]) ?>

                    </small>

                    <strong>

                        <?= (int)$tarjeta[1] ?>

                    </strong>

                    <p>

                        <?= eIncidente($tarjeta[2]) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- GRAFICAS -->

    <div class="i41-grid">

        <section class="i41-panel">

            <h2>

                <?= iconoIncidente('chart') ?>

                Distribución por gravedad

            </h2>

            <?php foreach (
                $distribucion as $nivel => $cantidad
            ): ?>

                <?php

                $porcentaje = $total > 0

                    ? $cantidad / $total * 100

                    : 0;

                ?>

                <div class="i41-graph-row">

                    <span>

                        <?= $nivel === 'Critica'
                            ? 'Crítica'
                            : eIncidente($nivel) ?>

                    </span>

                    <div class="i41-track">

                        <span style="
                            width:<?= $porcentaje ?>%;
                            background:<?= $coloresGrafica[$nivel] ?>
                        "></span>

                    </div>

                    <strong>

                        <?= $cantidad ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <p class="i41-muted">

                Distribución de todos los incidentes
                registrados en la empresa.

            </p>

        </section>

        <section class="i41-panel">

            <h2>

                <?= iconoIncidente('shield') ?>

                Avance de atención

            </h2>

            <div class="i41-progress">

                <div class="i41-donut"
                     style="--avance:<?= $avance ?>%">

                    <div class="i41-donut-inner">

                        <strong>

                            <?= $total > 0
                                ? $avance.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Cerrados</small>

                    </div>

                </div>

                <div class="i41-progress-info">

                    <h3>

                        <?= $cerrados ?> de <?= $total ?>

                        <?= $total === 1
                            ? 'incidente cerrado'
                            : 'incidentes cerrados' ?>

                    </h3>

                    <div class="i41-track">

                        <span style="
                            width:<?= $avance ?>%;
                            background:#34d399
                        "></span>

                    </div>

                    <p class="i41-muted">

                        Porcentaje de incidentes
                        registrados como cerrados.

                        No representa una verificación
                        técnica de su resolución.

                    </p>

                </div>

            </div>

        </section>

    </div>

    <!-- FORMULARIO -->

    <section class="i41-panel"
             id="formularioIncidente"
             <?= $error === '' ? 'hidden' : '' ?>>

        <div class="i41-panel-top">

            <h2>

                <?= iconoIncidente('plus') ?>

                Reportar nuevo incidente

            </h2>

            <button type="button"
                    class="i41-view"
                    id="cerrarFormularioIncidente"
                    aria-label="Cerrar formulario">

                <?= iconoIncidente('close') ?>

            </button>

        </div>

        <form method="POST"
              action="incidentes.php"
              class="i41-form">

            <input type="hidden"
                   name="csrf"
                   value="<?= eIncidente($_SESSION['csrf']) ?>">

            <input type="hidden"
                   name="accion"
                   value="registrar">

            <div class="i41-fields">

                <div>

                    <label for="tituloIncidente">

                        Nombre del incidente

                    </label>

                    <input type="text"
                           name="titulo"
                           id="tituloIncidente"
                           maxlength="100"
                           placeholder="Correo sospechoso"
                           value="<?= eIncidente($titulo) ?>"
                           required>

                </div>

                <div>

                    <label for="gravedadIncidente">

                        Nivel de gravedad

                    </label>

                    <select name="gravedad"
                            id="gravedadIncidente"
                            required>

                        <option value="">

                            Seleccionar gravedad

                        </option>

                        <?php foreach ($gravedades as $g): ?>

                            <option
                                value="<?= eIncidente($g) ?>"
                                <?= $gravedad === $g
                                    ? 'selected' : '' ?>>

                                <?= $g === 'Critica'
                                    ? 'Crítica'
                                    : eIncidente($g) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="i41-full">

                    <label for="descripcionIncidente">

                        Descripción del incidente

                    </label>

                    <textarea
                        name="descripcion"
                        id="descripcionIncidente"
                        maxlength="2000"
                        placeholder="Describe lo ocurrido. No incluyas contraseñas ni información confidencial."
                        required><?= eIncidente($descripcion) ?></textarea>

                </div>

            </div>

            <div class="i41-actions">

                <button type="submit"
                        class="i41-btn">

                    <?= iconoIncidente('plus') ?>

                    Registrar incidente

                </button>

            </div>

        </form>

    </section>

    <!-- INVENTARIO -->

    <section class="i41-panel">

        <div class="i41-panel-top">

            <h2>

                <?= iconoIncidente('bolt') ?>

                Historial de incidentes

            </h2>

            <span class="i41-counter"
                  id="contadorIncidentes"
                  aria-live="polite">

                <?= $total ?> de <?= $total ?>

                <?= $total === 1
                    ? 'incidente'
                    : 'incidentes' ?>

            </span>

        </div>

        <!-- FILTROS -->

        <div class="i41-filters">

            <div class="i41-search">

                <?= iconoIncidente('search') ?>

                <input type="search"
                       id="buscarIncidente"
                       aria-label="Buscar incidente"
                       placeholder="Buscar incidente...">

            </div>

            <select id="filtroGravedad"
                    aria-label="Filtrar por gravedad">

                <option value="">

                    Todas las gravedades

                </option>

                <?php foreach ($gravedades as $g): ?>

                    <option value="<?= eIncidente($g) ?>">

                        <?= $g === 'Critica'
                            ? 'Crítica'
                            : eIncidente($g) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <select id="filtroEstadoIncidente"
                    aria-label="Filtrar por estado">

                <option value="">

                    Todos los estados

                </option>

                <?php foreach ($estados as $e): ?>

                    <option value="<?= eIncidente($e) ?>">

                        <?= eIncidente($e) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="button"
                    class="i41-btn i41-secondary"
                    id="limpiarIncidentes">

                <?= iconoIncidente('refresh') ?>

                Limpiar

            </button>

        </div>

        <!-- TABLA -->

        <div class="i41-table-wrap">

            <table class="i41-table">

                <thead>

                    <tr>

                        <th>Incidente</th>

                        <th>Gravedad</th>

                        <th>Estado</th>

                        <th>Fecha</th>

                        <th>Detalles</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($incidentes as $fila): ?>

                        <tr class="fila-incidente"

                            data-id="<?= (int)$fila['id_incidente'] ?>"

                            data-titulo="<?= eIncidente($fila['titulo']) ?>"

                            data-descripcion="<?= eIncidente($fila['descripcion']) ?>"

                            data-gravedad="<?= eIncidente($fila['gravedad']) ?>"

                            data-estado="<?= eIncidente($fila['estado']) ?>"

                            data-fecha="<?= eIncidente($fila['fecha'] ?? '') ?>">

                            <td>

                                <div class="i41-incident-name">

                                    <div class="i41-incident-icon">

                                        <?= iconoIncidente('bolt') ?>

                                    </div>

                                    <div>

                                        <strong>

                                            <?= eIncidente($fila['titulo']) ?>

                                        </strong>

                                        <small>

                                            INC-<?= str_pad(
                                                (string)$fila['id_incidente'],
                                                3,
                                                '0',
                                                STR_PAD_LEFT
                                            ) ?>

                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <span class="i41-tag <?= colorIncidente($fila['gravedad']) ?>">

                                    <?= $fila['gravedad'] === 'Critica'
                                        ? 'Crítica'
                                        : eIncidente($fila['gravedad']) ?>

                                </span>

                            </td>

                            <td>

                                <span class="i41-tag <?= colorIncidente($fila['estado']) ?>">

                                    <?= eIncidente($fila['estado']) ?>

                                </span>

                            </td>

                            <td>

                                <?= eIncidente($fila['fecha'] ?? '') ?>

                            </td>

                            <td>

                                <button type="button"
                                        class="i41-view verIncidente"
                                        title="Ver detalles"
                                        aria-label="Ver detalles del incidente">

                                    <?= iconoIncidente('eye') ?>

                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="sinIncidentes"
                        <?= $total > 0 ? 'hidden' : '' ?>>

                        <td colspan="5"
                            class="i41-empty">

                            <?= $total === 0
                                ? 'No hay incidentes registrados.'
                                : 'No se encontraron resultados.' ?>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- VENTANA DE DETALLES -->

    <dialog id="detalleIncidente"
            aria-labelledby="tituloDetalleIncidente">

        <div class="i41-panel-top">

            <h2 id="tituloDetalleIncidente">

                Detalles del incidente

            </h2>

            <button type="button"
                    class="i41-view"
                    id="cerrarDetalleIncidente"
                    aria-label="Cerrar detalles">

                <?= iconoIncidente('close') ?>

            </button>

        </div>

        <div class="i41-detail">

            <small>Identificador</small>

            <p id="detalleIdIncidente"></p>

        </div>

        <div class="i41-detail">

            <small>Nombre del incidente</small>

            <p id="detalleNombreIncidente"></p>

        </div>

        <div class="i41-detail">

            <small>Gravedad</small>

            <p id="detalleGravedadIncidente"></p>

        </div>

        <div class="i41-detail">

            <small>Estado actual</small>

            <p id="detalleEstadoIncidente"></p>

        </div>

        <div class="i41-detail">

            <small>Fecha de registro</small>

            <p id="detalleFechaIncidente"></p>

        </div>

        <div class="i41-detail">

            <small>Descripción</small>

            <p id="detalleDescripcionIncidente"></p>

        </div>

        <!-- EDICION EXCLUSIVA ADMINISTRADOR -->

        <?php if ($administrador): ?>

            <form method="POST"
                  action="incidentes.php"
                  class="i41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= eIncidente($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="actualizar">

                <input type="hidden"
                       name="id_incidente"
                       id="editarIdIncidente">

                <label for="editarEstadoIncidente">

                    Cambiar estado del incidente

                </label>

                <select name="estado"
                        id="editarEstadoIncidente"
                        required>

                    <?php foreach ($estados as $e): ?>

                        <option value="<?= eIncidente($e) ?>">

                            <?= eIncidente($e) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <div class="i41-actions">

                    <button type="submit"
                            class="i41-btn">

                        <?= iconoIncidente('check') ?>

                        Guardar cambios

                    </button>

                </div>

            </form>

        <?php else: ?>

            <p class="i41-muted">

                Solo el administrador puede
                actualizar este incidente.

            </p>

        <?php endif; ?>

    </dialog>

    <footer class="i41-footer">

        Escudo360 PYME · V4.1 |

        Gestión de incidentes

    </footer>

</div>

</main>

<script>

(function(){

    /* FORMULARIO */

    const botonNuevo = document.getElementById(
        'nuevoIncidente'
    );

    const formulario = document.getElementById(
        'formularioIncidente'
    );

    botonNuevo.addEventListener('click', function(){

        formulario.hidden = !formulario.hidden;

        botonNuevo.setAttribute(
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
        'cerrarFormularioIncidente'
    ).addEventListener('click', function(){

        formulario.hidden = true;

        botonNuevo.setAttribute(
            'aria-expanded',
            'false'
        );

        botonNuevo.focus();
    });

    /* BUSCADOR Y FILTROS */

    const buscar = document.getElementById(
        'buscarIncidente'
    );

    const gravedad = document.getElementById(
        'filtroGravedad'
    );

    const estado = document.getElementById(
        'filtroEstadoIncidente'
    );

    const filas = Array.from(
        document.querySelectorAll('.fila-incidente')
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

                fila.dataset.titulo + ' ' +

                fila.dataset.descripcion
            );

            const coincide =

                datos.includes(texto) &&

                (
                    gravedad.value === '' ||

                    fila.dataset.gravedad === gravedad.value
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
            'contadorIncidentes'
        ).textContent =

            visibles + ' de ' +

            filas.length +

            (filas.length === 1
                ? ' incidente'
                : ' incidentes');

        document.getElementById(
            'sinIncidentes'
        ).hidden = visibles !== 0;
    }

    buscar.addEventListener('input', filtrar);

    gravedad.addEventListener('change', filtrar);

    estado.addEventListener('change', filtrar);

    document.getElementById(
        'limpiarIncidentes'
    ).addEventListener('click', function(){

        buscar.value = '';

        gravedad.value = '';

        estado.value = '';

        filtrar();

        buscar.focus();
    });

    /* DETALLES */

    const dialogo = document.getElementById(
        'detalleIncidente'
    );

    function ponerTexto(id, texto) {

        document.getElementById(id).textContent =
            texto;
    }

    document.querySelectorAll(
        '.verIncidente'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            const datos = boton.closest('tr').dataset;

            ponerTexto(
                'detalleIdIncidente',

                'INC-' + datos.id.padStart(3, '0')
            );

            ponerTexto(
                'detalleNombreIncidente',
                datos.titulo
            );

            ponerTexto(
                'detalleGravedadIncidente',

                datos.gravedad === 'Critica'
                    ? 'Crítica'
                    : datos.gravedad
            );

            ponerTexto(
                'detalleEstadoIncidente',
                datos.estado
            );

            ponerTexto(
                'detalleFechaIncidente',
                datos.fecha || 'No disponible'
            );

            ponerTexto(
                'detalleDescripcionIncidente',
                datos.descripcion || 'Sin descripción'
            );

            const editarId = document.getElementById(
                'editarIdIncidente'
            );

            const editarEstado = document.getElementById(
                'editarEstadoIncidente'
            );

            if (editarId && editarEstado) {

                editarId.value = datos.id;

                editarEstado.value = datos.estado;
            }

            dialogo.showModal();
        });
    });

    document.getElementById(
        'cerrarDetalleIncidente'
    ).addEventListener('click', function(){

        dialogo.close();
    });

})();

</script>

</body>

</html>
