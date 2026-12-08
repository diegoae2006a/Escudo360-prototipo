
<?php
require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_empresa = (int) $_SESSION['id_empresa'];
$error = '';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$tipos = [
    'Computadora',
    'Servidor',
    'Router',
    'Correo electronico',
    'Base de datos',
    'Software',
    'Otro'
];

$estados = [
    'Sin evaluar',
    'Protegido',
    'Vulnerable'
];

function eActivo41($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoActivo41($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

$nombre = '';
$tipo = '';
$responsable = '';
$descripcion = '';
$estado = 'Sin evaluar';

/* REGISTRO DE ACTIVOS */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = datoActivo41('nombre');
    $tipo = datoActivo41('tipo');
    $responsable = datoActivo41('responsable');
    $descripcion = datoActivo41('descripcion');
    $estado = datoActivo41('estado');

    if (
        !is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf'], $_POST['csrf'])
    ) {

        $error = 'Solicitud no válida.';

    } elseif (
        $nombre === '' ||
        mb_strlen($nombre) > 100 ||
        mb_strlen($responsable) > 100 ||
        mb_strlen($descripcion) > 2000 ||
        !in_array($tipo, $tipos, true) ||
        !in_array($estado, $estados, true)
    ) {

        $error = 'Revisa los datos ingresados.';

    } else {

        try {

            $stmt = $pdo->prepare(
                'INSERT INTO activos
                (id_empresa, nombre, tipo,
                descripcion, responsable, estado)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $id_empresa,
                $nombre,
                $tipo,
                $descripcion,
                $responsable,
                $estado
            ]);

            header('Location: activos.php?registro=ok');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'No se pudo registrar el activo.';
        }
    }
}

/* CONSULTAR ACTIVOS */

$stmt = $pdo->prepare(
    'SELECT * FROM activos
    WHERE id_empresa = ?
    ORDER BY id_activo DESC'
);

$stmt->execute([$id_empresa]);

$activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR EMPRESA */

$stmtEmpresa = $pdo->prepare(
    'SELECT nombre FROM empresas
    WHERE id_empresa = ?'
);

$stmtEmpresa->execute([$id_empresa]);

$empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);

/* ESTADISTICAS */

$total = count($activos);
$protegidos = 0;
$vulnerables = 0;
$sinEvaluar = 0;

foreach ($activos as $activo) {

    switch ($activo['estado']) {

        case 'Protegido':
            $protegidos++;
            break;

        case 'Vulnerable':
            $vulnerables++;
            break;

        default:
            $sinEvaluar++;
            break;
    }
}

$porcentaje = $total > 0
    ? round(($protegidos / $total) * 100)
    : 0;

/* ICONOS */

function iconoActivo41($nombre) {

    $iconos = [

        'monitor' => '<rect x="3" y="3" width="18" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'warning' => '<path d="M12 3 2 21h20z"/><path d="M12 9v5m0 3v1"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'server' => '<rect x="3" y="3" width="18" height="8" rx="2"/><rect x="3" y="13" width="18" height="8" rx="2"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/>',

        'router' => '<rect x="3" y="13" width="18" height="8" rx="2"/><path d="M6 13V8M18 13V8M7 17h.01M11 17h.01M9 5q3-3 6 0"/>',

        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',

        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5M3 12a9 3 0 0 0 18 0"/>',

        'software' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="m10 8-4 4 4 4m4-8 4 4-4 4"/>',

        'box' => '<rect x="4" y="4" width="16" height="16" rx="2"/>',

        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',

        'close' => '<path d="m6 6 12 12M6 18 18 6"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="24" height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos['box'])
        . '</svg>';
}

function tipoIcono41($tipo) {

    $mapa = [
        'Computadora' => 'monitor',
        'Servidor' => 'server',
        'Router' => 'router',
        'Correo electronico' => 'mail',
        'Base de datos' => 'database',
        'Software' => 'software'
    ];

    return $mapa[$tipo] ?? 'box';
}

function claseEstado41($estado) {

    if ($estado === 'Protegido') {
        return 'verde';
    }

    if ($estado === 'Vulnerable') {
        return 'rojo';
    }

    return 'amarillo';
}

$indicadores = [

    [
        'titulo' => 'Activos totales',
        'valor' => $total,
        'detalle' => 'Inventario digital',
        'icono' => 'monitor',
        'color' => '#38bdf8',
        'fondo' => '#0e3555'
    ],

    [
        'titulo' => 'Protegidos',
        'valor' => $protegidos,
        'detalle' => 'Marcados como protegidos',
        'icono' => 'shield',
        'color' => '#34d399',
        'fondo' => '#103d36'
    ],

    [
        'titulo' => 'Vulnerables',
        'valor' => $vulnerables,
        'detalle' => 'Requieren atención',
        'icono' => 'warning',
        'color' => '#fb7185',
        'fondo' => '#482333'
    ],

    [
        'titulo' => 'Sin evaluar',
        'valor' => $sinEvaluar,
        'detalle' => 'Revisión pendiente',
        'icono' => 'clock',
        'color' => '#fbbf24',
        'fondo' => '#40321c'
    ]
];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Activos digitales | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

/* ========================================
   ESCUDO360 PYME V4.1
   ACTIVOS DIGITALES
======================================== */

body.activos-v41 {

    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.activos-v41 .contenido {

    min-height: 100vh;

    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.activos-v41 #sidebar {

    background: linear-gradient(
        180deg, #0b192c, #091322
    );

    border-right: 1px solid #203752;
}

.activos-v41 #sidebar nav a.activo {

    background: linear-gradient(
        90deg, #087bdc, #1250a0
    );

    border-left-color: #38bdf8;
    box-shadow: 0 0 18px #008cff24;
}

.a41 {

    max-width: 1800px;
    margin: auto;
    padding: 22px;
}

.a41 * {

    box-sizing: border-box;
}

.a41 [hidden] {

    display: none !important;
}

/* CABECERA */

.a41-top {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;

    border-bottom: 1px solid #21334a;
}

.a41-brand {

    display: flex;
    align-items: center;
    gap: 12px;
}

.a41-brand img {

    width: 45px;
    height: 45px;
}

.a41-brand strong {

    display: block;
    font-size: 18px;
}

.a41-brand small {

    display: block;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 4px;
}

.a41-company {

    background: #102139;
    border: 1px solid #254668;
    border-radius: 10px;
    padding: 12px 17px;
}

.a41-company strong {

    display: block;
    font-size: 13px;
}

.a41-company small {

    color: #94a3b8;
    font-size: 11px;
}

.a41-heading {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 15px;
    margin-bottom: 25px;
}

.a41-heading h1 {

    font-size: clamp(25px, 3vw, 35px);
    letter-spacing: -1px;
    color: #f8fafc;
    margin: 0 0 7px;
}

.a41-heading p {

    margin: 0;
    font-size: 14px;
    color: #94a3b8;
}

/* BOTONES */

.a41 .a41-btn {

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 9px;
    padding: 12px 18px;
    min-height: 44px;

    background: linear-gradient(
        135deg, #0d8aec, #135ac5
    );

    color: white;
    border: 1px solid #2994f4;
    border-radius: 9px;

    font-family: inherit;
    font-size: 13px;
    font-weight: 600;

    cursor: pointer;
    text-decoration: none;
    transition: .2s;
}

.a41 .a41-btn:hover {

    filter: brightness(1.15);
    box-shadow: 0 5px 20px #0ea5e933;
}

.a41-btn svg {

    width: 19px;
    height: 19px;
    flex-shrink: 0;
}

.a41 .a41-btn-secondary {

    background: #17273d;
    border-color: #304b67;
    color: #cbd5e1;
}

/* TARJETAS */

.a41-metrics {

    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));

    gap: 15px;
    margin-bottom: 18px;
}

.a41-metric {

    display: flex;
    align-items: center;
    gap: 13px;

    padding: 20px 16px;
    min-height: 115px;

    background: linear-gradient(
        135deg, var(--shade), #101b2c 85%
    );

    border: 1px solid var(--accent);
    border-radius: 13px;
}

.a41-metric-icon {

    width: 47px;
    height: 47px;
    flex-shrink: 0;

    display: grid;
    place-items: center;

    background: var(--shade);
    color: var(--accent);
    border-radius: 11px;
}

.a41-metric-icon svg {

    width: 27px;
    height: 27px;
}

.a41-metric small {

    display: block;
    color: #cbd5e1;
    font-size: 12px;
}

.a41-metric strong {

    display: block;
    font-size: 32px;
    color: #fff;
    margin-top: 5px;
}

.a41-metric p {

    margin: 4px 0 0;
    font-size: 11px;
    color: var(--accent);
}

/* PANELES */

.a41-panel {

    background: linear-gradient(
        145deg, #102035, #0d1828
    );

    border: 1px solid #263d58;
    border-radius: 13px;

    padding: 20px;
    margin-bottom: 18px;

    min-width: 0;
}

.a41-panel h2 {

    display: flex;
    align-items: center;
    gap: 10px;

    margin: 0;
    font-size: 18px;
    color: #f1f5f9;
}

.a41-panel h2 svg {

    color: #38bdf8;
    width: 22px;
    height: 22px;
}

.a41-muted {

    color: #94a3b8;
    font-size: 12px;
    line-height: 1.6;
}

/* COBERTURA DE PROTECCION */

.a41-coverage {

    display: grid;
    grid-template-columns: 115px minmax(0, 1fr);
    align-items: center;
    gap: 25px;
}

.a41-donut {

    width: 110px;
    height: 110px;

    border-radius: 50%;

    background: conic-gradient(
        #34d399 var(--score),
        #263c51 0
    );

    display: grid;
    place-items: center;

    box-shadow: 0 0 22px #34d39912;
}

.a41-donut-inner {

    width: 86px;
    height: 86px;

    border-radius: 50%;
    background: #102035;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.a41-donut-inner strong {

    font-size: 25px;
    color: #f8fafc;
}

.a41-donut-inner small {

    font-size: 10px;
    color: #6ee7b7;
}

.a41-coverage h2 {

    margin-bottom: 8px;
}

.a41-progress {

    width: 100%;
    height: 10px;

    border-radius: 10px;
    background: #263b51;

    overflow: hidden;
    margin: 14px 0;
}

.a41-progress span {

    display: block;
    height: 100%;

    background: linear-gradient(
        90deg, #059669, #34d399
    );

    border-radius: 10px;
}

/* MENSAJES */

.a41-message {

    background: #103d36;
    border: 1px solid #34d39955;
    color: #6ee7b7;

    padding: 14px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.a41-message.error {

    background: #482333;
    border-color: #fb718555;
    color: #fda4af;
}

/* FORMULARIO */

.a41-form-header {

    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;
    margin-bottom: 20px;
}

.a41-fields {

    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.a41-field {

    min-width: 0;
}

.a41-field-full {

    grid-column: 1 / -1;
}

.a41 label {

    display: block;
    margin-bottom: 8px;

    font-size: 13px;
    font-weight: 600;

    color: #cbd5e1;
}

.a41 input,
.a41 select,
.a41 textarea {

    width: 100%;

    background: #091525;
    color: #e2e8f0;

    border: 1px solid #30465f;
    border-radius: 9px;

    padding: 12px 13px;
    min-height: 44px;

    font-family: inherit;
    font-size: 13px;

    outline: none;
    color-scheme: dark;
}

.a41 input:focus,
.a41 select:focus,
.a41 textarea:focus {

    border-color: #38bdf8;
    box-shadow: 0 0 0 3px #38bdf815;
}

.a41 input::placeholder,
.a41 textarea::placeholder {

    color: #73869e;
}

.a41 textarea {

    min-height: 100px;
    resize: vertical;
}

.a41-form-actions {

    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;

    gap: 10px;
    margin-top: 20px;
}

/* INVENTARIO */

.a41-panel-top {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 12px;
    margin-bottom: 20px;
}

.a41-counter {

    font-size: 12px;
    color: #7dd3fc;
    background: #0e3555;

    border: 1px solid #24618d;

    padding: 7px 12px;
    border-radius: 20px;
}

/* ========================================
   BUSCADOR CORREGIDO
======================================== */

.a41-filters {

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

.a41-search {

    position: relative;
    min-width: 0;
    width: 100%;
}

.a41 .a41-search svg {

    position: absolute !important;

    top: 50% !important;
    left: 14px !important;

    transform: translateY(-50%);

    width: 20px !important;
    height: 20px !important;

    color: #94a3b8;

    pointer-events: none;
    z-index: 2;
}

/* ESPACIO PARA LA LUPA */

.a41 .a41-search input#buscarActivo41 {

    display: block;

    width: 100% !important;
    height: 48px !important;

    padding: 12px 35px 12px 45px !important;

    margin: 0 !important;

    box-sizing: border-box !important;

    background: #091525;
    color: #e2e8f0;

    border: 1px solid #30465f;
    border-radius: 9px;

    font-size: 13px;
    line-height: normal;
}

.a41 .a41-search input#buscarActivo41:focus {

    border-color: #38bdf8;

    box-shadow: 0 0 0 3px #38bdf815;
}

.a41-filters select {

    height: 48px !important;
    min-width: 0;

    margin: 0 !important;
    padding: 10px 13px !important;
}

.a41 .a41-filters #limpiarFiltros41 {

    height: 48px !important;
    min-height: 48px !important;

    margin: 0 !important;
    padding: 10px 15px !important;

    white-space: nowrap;
}

/* TABLA */

.a41-table-wrap {

    width: 100%;
    overflow-x: auto;
}

.a41-table {

    width: 100%;
    min-width: 730px;

    border-collapse: collapse;
    font-size: 13px;
}

.a41-table th {

    background: #091525;
    color: #94a3b8;

    font-size: 12px;
    text-align: left;

    padding: 15px 12px;

    border-bottom: 1px solid #263d58;
}

.a41-table td {

    color: #e2e8f0;

    padding: 15px 12px;

    border-bottom: 1px solid #23364d;

    vertical-align: middle;
}

.a41-table tr:hover td {

    background: #172b40;
}

.a41-device {

    display: flex;
    align-items: center;
    gap: 12px;
}

.a41-device-icon {

    width: 42px;
    height: 42px;

    background: #123654;
    color: #38bdf8;

    border: 1px solid #275879;
    border-radius: 10px;

    display: grid;
    place-items: center;

    flex-shrink: 0;
}

.a41-device-icon svg {

    width: 22px;
    height: 22px;
}

.a41-device strong {

    display: block;
    color: #f1f5f9;
    overflow-wrap: anywhere;
}

.a41-device small {

    display: block;
    margin-top: 4px;
    font-size: 11px;
    color: #7890aa;
}

/* ETIQUETAS */

.a41-tag {

    display: inline-flex;
    align-items: center;

    gap: 6px;
    padding: 6px 10px;

    border-radius: 7px;

    font-size: 11px;
    font-weight: 600;

    white-space: nowrap;
}

.a41-tag::before {

    content: '';

    width: 7px;
    height: 7px;

    background: currentColor;

    border-radius: 50%;
}

.a41-tag.verde {

    color: #6ee7b7;
    background: #34d39918;
    border: 1px solid #34d39940;
}

.a41-tag.rojo {

    color: #fda4af;
    background: #fb71851a;
    border: 1px solid #fb718550;
}

.a41-tag.amarillo {

    color: #fcd34d;
    background: #fbbf2418;
    border: 1px solid #fbbf2440;
}

.a41-view {

    display: inline-grid;
    place-items: center;

    width: 35px;
    height: 35px;

    background: #123654;
    color: #7dd3fc;

    border: 1px solid #275879;
    border-radius: 8px;

    cursor: pointer;
}

.a41-view:hover {

    background: #1a4c75;
}

.a41-view svg {

    width: 19px;
    height: 19px;
}

.a41-empty {

    padding: 30px 12px !important;
    text-align: center !important;
    color: #94a3b8 !important;
}

/* ========================================
   VENTANA DE DETALLES CENTRADA
======================================== */

.a41 dialog.a41-dialog {

    position: fixed !important;

    inset: 0 !important;
    margin: auto !important;

    width: 480px;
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

.a41-dialog:not([open]) {

    display: none;
}

.a41-dialog::backdrop {

    background: #000a;
    backdrop-filter: blur(3px);
}

.a41-dialog h2 {

    font-size: 21px;
    margin: 0;
}

.a41-detail {

    background: #0a1727;

    border: 1px solid #253b54;
    border-radius: 8px;

    padding: 12px;
    margin-bottom: 10px;
}

.a41-detail small {

    display: block;
    color: #94a3b8;
    margin-bottom: 6px;
}

.a41-detail p {

    margin: 0;
    font-size: 14px;

    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.a41-footer {

    text-align: center;
    padding: 20px 0;

    color: #7890aa;
    font-size: 12px;
}

/* ANIMACIONES */

@keyframes activoEntrada41 {

    from {

        opacity: 0;
        transform: translateY(7px);
    }

    to {

        opacity: 1;
        transform: translateY(0);
    }
}

.a41-panel,
.a41-metric {

    animation: activoEntrada41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .a41-panel,
    .a41-metric {

        animation: none;
        transition: none;
    }
}

/* ADAPTACION A PANTALLAS */

@media (max-width: 1250px) {

    .a41-metrics {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .a41-filters {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .activos-v41 .contenido {

        margin-left: 0;
        padding-bottom: 100px;
    }

    .a41 {

        padding: 65px 14px 14px;
    }

    .a41-brand strong {

        font-size: 15px;
    }

    .a41-brand img {

        width: 37px;
        height: 37px;
    }

    .a41-heading h1 {

        font-size: 27px;
    }

    .a41-heading > .a41-btn {

        width: 100%;
    }

    .a41-metrics {

        gap: 10px;
    }

    .a41-metric {

        padding: 12px 9px;
        min-height: 110px;
        gap: 8px;
    }

    .a41-metric-icon {

        width: 34px;
        height: 34px;
    }

    .a41-metric-icon svg {

        width: 21px;
        height: 21px;
    }

    .a41-metric strong {

        font-size: 26px;
    }

    .a41-metric small {

        font-size: 11px;
    }

    .a41-metric p {

        font-size: 10px;
    }

    .a41-panel {

        padding: 15px;
    }

    .a41-fields,
    .a41-filters {

        grid-template-columns: minmax(0, 1fr);
    }

    .a41-coverage {

        grid-template-columns: 90px minmax(0, 1fr);
        gap: 15px;
    }

    .a41-donut {

        width: 90px;
        height: 90px;
    }

    .a41-donut-inner {

        width: 70px;
        height: 70px;
    }

    .a41-donut-inner strong {

        font-size: 20px;
    }

    .a41-form-actions .a41-btn {

        flex: 1;
    }

    .a41 dialog.a41-dialog {

        padding: 18px;
        max-height: 80vh;
    }
}

</style>

</head>

<body class="activos-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="a41">

    <!-- CABECERA -->

    <div class="a41-top">

        <div class="a41-brand">

            <img src="logo-v4.svg" alt="Escudo360">

            <div>

                <strong>
                    Gestión de ciberseguridad
                </strong>

                <small>
                    Inventario y protección empresarial
                </small>

            </div>

        </div>

        <div class="a41-company">

            <strong>

                <?= eActivo41(
                    $empresa['nombre'] ?? 'Empresa'
                ) ?>

            </strong>

            <small>

                <?= eActivo41(
                    $_SESSION['rol'] ?? 'Usuario'
                ) ?>

            </small>

        </div>

    </div>

    <div class="a41-heading">

        <div>

            <h1>Activos digitales</h1>

            <p>
                Administra y supervisa los recursos
                tecnológicos de tu empresa.
            </p>

        </div>

        <button type="button"
                class="a41-btn"
                id="nuevoActivo41"
                aria-controls="formularioActivo41"
                aria-expanded="<?= $error !== '' ? 'true' : 'false' ?>">

            <?= iconoActivo41('plus') ?>

            Nuevo activo

        </button>

    </div>

    <!-- MENSAJES -->

    <?php if ($error !== ''): ?>

        <div class="a41-message error" role="alert">

            <?= eActivo41($error) ?>

        </div>

    <?php endif; ?>

    <?php if (($_GET['registro'] ?? '') === 'ok'): ?>

        <div class="a41-message" role="status">

            Activo registrado correctamente.

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="a41-metrics">

        <?php foreach ($indicadores as $item): ?>

            <div class="a41-metric"
                 style="--accent:<?= $item['color'] ?>;
                        --shade:<?= $item['fondo'] ?>">

                <div class="a41-metric-icon">

                    <?= iconoActivo41($item['icono']) ?>

                </div>

                <div>

                    <small>

                        <?= eActivo41($item['titulo']) ?>

                    </small>

                    <strong>

                        <?= $item['valor'] ?>

                    </strong>

                    <p>

                        <?= eActivo41($item['detalle']) ?>

                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- COBERTURA -->

    <section class="a41-panel">

        <div class="a41-coverage">

            <div class="a41-donut"
                 style="--score:<?= $porcentaje ?>%"
                 role="img"
                 aria-label="Activos protegidos: <?= $total ? $porcentaje.'%' : 'Sin datos' ?>">

                <div class="a41-donut-inner">

                    <strong>

                        <?= $total > 0
                            ? $porcentaje.'%'
                            : 'N/D' ?>

                    </strong>

                    <small>Protegidos</small>

                </div>

            </div>

            <div>

                <h2>Cobertura de protección</h2>

                <p class="a41-muted">

                    <?= $protegidos ?> de <?= $total ?>

                    activos registrados como protegidos.

                </p>

                <div class="a41-progress">

                    <span style="width:<?= $porcentaje ?>%">

                    </span>

                </div>

                <p class="a41-muted">

                    Indicador basado en el estado registrado
                    de cada activo. No representa un análisis
                    automático de vulnerabilidades.

                </p>

            </div>

        </div>

    </section>

    <!-- FORMULARIO -->

    <section class="a41-panel"
             id="formularioActivo41"
             <?= $error === '' ? 'hidden' : '' ?>>

        <div class="a41-form-header">

            <h2>

                <?= iconoActivo41('plus') ?>

                Registrar nuevo activo

            </h2>

            <button type="button"
                    class="a41-view"
                    id="cerrarFormulario41"
                    aria-label="Cerrar formulario">

                <?= iconoActivo41('close') ?>

            </button>

        </div>

        <form method="POST" action="activos.php">

            <input type="hidden"
                   name="csrf"
                   value="<?= eActivo41($_SESSION['csrf']) ?>">

            <div class="a41-fields">

                <div class="a41-field">

                    <label for="nombre41">

                        Nombre del activo

                    </label>

                    <input id="nombre41"
                           name="nombre"
                           maxlength="100"
                           value="<?= eActivo41($nombre) ?>"
                           placeholder="PC administrativa"
                           required>

                </div>

                <div class="a41-field">

                    <label for="tipo41">

                        Tipo de activo

                    </label>

                    <select id="tipo41"
                            name="tipo" required>

                        <option value="">

                            Seleccionar tipo

                        </option>

                        <?php foreach ($tipos as $opcion): ?>

                            <option
                                value="<?= eActivo41($opcion) ?>"
                                <?= $tipo === $opcion
                                    ? 'selected' : '' ?>>

                                <?= eActivo41($opcion) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="a41-field">

                    <label for="responsable41">

                        Responsable

                    </label>

                    <input id="responsable41"
                           name="responsable"
                           maxlength="100"
                           value="<?= eActivo41($responsable) ?>"
                           placeholder="Nombre del responsable">

                </div>

                <div class="a41-field">

                    <label for="estado41">

                        Estado de seguridad

                    </label>

                    <select id="estado41" name="estado">

                        <?php foreach ($estados as $opcion): ?>

                            <option
                                value="<?= eActivo41($opcion) ?>"
                                <?= $estado === $opcion
                                    ? 'selected' : '' ?>>

                                <?= eActivo41($opcion) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="a41-field a41-field-full">

                    <label for="descripcion41">

                        Descripción

                    </label>

                    <textarea id="descripcion41"
                              name="descripcion"
                              maxlength="2000"
                              placeholder="Describe el activo digital"><?= eActivo41($descripcion) ?></textarea>

                </div>

            </div>

            <div class="a41-form-actions">

                <button type="button"
                        class="a41-btn a41-btn-secondary"
                        id="cancelarActivo41">

                    Cancelar

                </button>

                <button type="submit" class="a41-btn">

                    <?= iconoActivo41('plus') ?>

                    Registrar activo

                </button>

            </div>

        </form>

    </section>

    <!-- INVENTARIO DIGITAL -->

    <section class="a41-panel">

        <div class="a41-panel-top">

            <h2>

                <?= iconoActivo41('list') ?>

                Inventario digital

            </h2>

            <span class="a41-counter"
                  id="contadorActivos41"
                  aria-live="polite">

                <?= $total ?> de <?= $total ?> activos

            </span>

        </div>

        <!-- BUSCADOR CORREGIDO -->

        <div class="a41-filters">

            <div class="a41-search">

                <?= iconoActivo41('search') ?>

                <input type="search"
                       id="buscarActivo41"
                       aria-label="Buscar activo"
                       placeholder="Buscar activo o responsable..."
                       autocomplete="off">

            </div>

            <select id="filtroTipo41"
                    aria-label="Filtrar por tipo">

                <option value="">

                    Todos los tipos

                </option>

                <?php foreach ($tipos as $opcion): ?>

                    <option value="<?= eActivo41($opcion) ?>">

                        <?= eActivo41($opcion) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <select id="filtroEstado41"
                    aria-label="Filtrar por estado">

                <option value="">

                    Todos los estados

                </option>

                <?php foreach ($estados as $opcion): ?>

                    <option value="<?= eActivo41($opcion) ?>">

                        <?= eActivo41($opcion) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="button"
                    class="a41-btn a41-btn-secondary"
                    id="limpiarFiltros41">

                <?= iconoActivo41('refresh') ?>

                Limpiar

            </button>

        </div>

        <!-- TABLA -->

        <div class="a41-table-wrap">

            <table class="a41-table">

                <thead>

                    <tr>

                        <th scope="col">Activo digital</th>

                        <th scope="col">Tipo</th>

                        <th scope="col">Responsable</th>

                        <th scope="col">Estado</th>

                        <th scope="col">Detalles</th>

                    </tr>

                </thead>

                <tbody id="tablaActivos41">

                    <?php foreach ($activos as $activo): ?>

                        <tr class="a41-row"
                            data-tipo="<?= eActivo41($activo['tipo']) ?>"
                            data-estado="<?= eActivo41($activo['estado']) ?>"
                            data-nombre="<?= eActivo41($activo['nombre']) ?>"
                            data-responsable="<?= eActivo41($activo['responsable'] ?? '') ?>"
                            data-descripcion="<?= eActivo41($activo['descripcion'] ?? '') ?>"
                            data-id="<?= (int)$activo['id_activo'] ?>">

                            <td>

                                <div class="a41-device">

                                    <div class="a41-device-icon">

                                        <?= iconoActivo41(
                                            tipoIcono41($activo['tipo'])
                                        ) ?>

                                    </div>

                                    <div>

                                        <strong>

                                            <?= eActivo41(
                                                $activo['nombre']
                                            ) ?>

                                        </strong>

                                        <small>

                                            ACT-<?= str_pad(
                                                (string)$activo['id_activo'],
                                                3,
                                                '0',
                                                STR_PAD_LEFT
                                            ) ?>

                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <?= eActivo41($activo['tipo']) ?>

                            </td>

                            <td>

                                <?= eActivo41(
                                    !empty($activo['responsable'])
                                    ? $activo['responsable']
                                    : 'Sin asignar'
                                ) ?>

                            </td>

                            <td>

                                <span class="a41-tag <?= claseEstado41(
                                    $activo['estado']
                                ) ?>">

                                    <?= eActivo41(
                                        $activo['estado']
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <button type="button"
                                        class="a41-view verActivo41"
                                        aria-label="Ver detalles del activo"
                                        title="Ver detalles">

                                    <?= iconoActivo41('eye') ?>

                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="sinResultados41"
                        <?= $total > 0 ? 'hidden' : '' ?>>

                        <td colspan="5" class="a41-empty">

                            <?= $total === 0
                                ? 'No hay activos registrados.'
                                : 'No se encontraron resultados.' ?>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- VENTANA DE DETALLES -->

    <dialog id="detalleActivo41"
            class="a41-dialog"
            aria-labelledby="tituloDetalle41">

        <div class="a41-form-header">

            <h2 id="tituloDetalle41">

                Detalles del activo

            </h2>

            <button type="button"
                    class="a41-view"
                    id="cerrarDetalle41"
                    aria-label="Cerrar detalles">

                <?= iconoActivo41('close') ?>

            </button>

        </div>

        <div class="a41-detail">

            <small>Identificador</small>

            <p id="detalleId41"></p>

        </div>

        <div class="a41-detail">

            <small>Nombre</small>

            <p id="detalleNombre41"></p>

        </div>

        <div class="a41-detail">

            <small>Tipo de activo</small>

            <p id="detalleTipo41"></p>

        </div>

        <div class="a41-detail">

            <small>Responsable</small>

            <p id="detalleResponsable41"></p>

        </div>

        <div class="a41-detail">

            <small>Estado de seguridad</small>

            <p id="detalleEstado41"></p>

        </div>

        <div class="a41-detail">

            <small>Descripción</small>

            <p id="detalleDescripcion41"></p>

        </div>

        <button type="button"
                class="a41-btn"
                id="aceptarDetalle41">

            Cerrar

        </button>

    </dialog>

    <div class="a41-footer">

        Escudo360 PYME · V4.1 |
        Gestión de activos digitales

    </div>

</div>

</main>

<script>

(function(){

    /* FORMULARIO DESPLEGABLE */

    const formulario = document.getElementById(
        'formularioActivo41'
    );

    const nuevo = document.getElementById(
        'nuevoActivo41'
    );

    function abrirFormulario() {

        formulario.hidden = false;

        nuevo.setAttribute(
            'aria-expanded', 'true'
        );

        formulario.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });

        document.getElementById(
            'nombre41'
        ).focus({
            preventScroll: true
        });
    }

    function cerrarFormulario() {

        formulario.hidden = true;

        nuevo.setAttribute(
            'aria-expanded', 'false'
        );

        nuevo.focus();
    }

    nuevo.addEventListener('click', function(){

        if (formulario.hidden) {

            abrirFormulario();

        } else {

            cerrarFormulario();
        }
    });

    document.getElementById(
        'cerrarFormulario41'
    ).addEventListener('click', cerrarFormulario);

    document.getElementById(
        'cancelarActivo41'
    ).addEventListener('click', cerrarFormulario);


    /* BUSCADOR Y FILTROS */

    const buscar = document.getElementById(
        'buscarActivo41'
    );

    const filtroTipo = document.getElementById(
        'filtroTipo41'
    );

    const filtroEstado = document.getElementById(
        'filtroEstado41'
    );

    const filas = Array.from(
        document.querySelectorAll('.a41-row')
    );

    const contador = document.getElementById(
        'contadorActivos41'
    );

    const sinResultados = document.getElementById(
        'sinResultados41'
    );

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function filtrarActivos() {

        const texto = normalizar(buscar.value);

        const tipo = filtroTipo.value;

        const estado = filtroEstado.value;

        let visibles = 0;

        filas.forEach(function(fila){

            const contenido = normalizar(

                fila.dataset.nombre + ' ' +

                fila.dataset.tipo + ' ' +

                fila.dataset.responsable + ' ' +

                fila.dataset.estado
            );

            const coincideTexto =
                contenido.includes(texto);

            const coincideTipo =
                tipo === '' ||
                fila.dataset.tipo === tipo;

            const coincideEstado =
                estado === '' ||
                fila.dataset.estado === estado;

            const mostrar =

                coincideTexto &&

                coincideTipo &&

                coincideEstado;

            fila.hidden = !mostrar;

            if (mostrar) {

                visibles++;
            }
        });

        contador.textContent =

            visibles + ' de ' +

            filas.length + ' activos';

        sinResultados.hidden = visibles !== 0;
    }

    buscar.addEventListener(
        'input', filtrarActivos
    );

    filtroTipo.addEventListener(
        'change', filtrarActivos
    );

    filtroEstado.addEventListener(
        'change', filtrarActivos
    );

    document.getElementById(
        'limpiarFiltros41'
    ).addEventListener('click', function(){

        buscar.value = '';

        filtroTipo.value = '';

        filtroEstado.value = '';

        filtrarActivos();

        buscar.focus();
    });


    /* DETALLES */

    const dialogo = document.getElementById(
        'detalleActivo41'
    );

    document.querySelectorAll(
        '.verActivo41'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            const fila = boton.closest('tr');

            document.getElementById(
                'detalleId41'
            ).textContent =

                'ACT-' +

                fila.dataset.id.padStart(3, '0');

            document.getElementById(
                'detalleNombre41'
            ).textContent = fila.dataset.nombre;

            document.getElementById(
                'detalleTipo41'
            ).textContent = fila.dataset.tipo;

            document.getElementById(
                'detalleResponsable41'
            ).textContent =

                fila.dataset.responsable ||

                'Sin asignar';

            document.getElementById(
                'detalleEstado41'
            ).textContent = fila.dataset.estado;

            document.getElementById(
                'detalleDescripcion41'
            ).textContent =

                fila.dataset.descripcion ||

                'Sin descripción';

            if (typeof dialogo.showModal === 'function') {

                dialogo.showModal();

            } else {

                dialogo.setAttribute('open', '');
            }
        });
    });

    function cerrarDetalle() {

        if (typeof dialogo.close === 'function') {

            dialogo.close();

        } else {

            dialogo.removeAttribute('open');
        }
    }

    document.getElementById(
        'cerrarDetalle41'
    ).addEventListener('click', cerrarDetalle);

    document.getElementById(
        'aceptarDetalle41'
    ).addEventListener('click', cerrarDetalle);

    dialogo.addEventListener('click', function(e){

        if (e.target === dialogo) {

            const rect = dialogo.getBoundingClientRect();

            if (

                e.clientX < rect.left ||

                e.clientX > rect.right ||

                e.clientY < rect.top ||

                e.clientY > rect.bottom

            ) {

                cerrarDetalle();
            }
        }
    });

})();

</script>

</body>
</html>
