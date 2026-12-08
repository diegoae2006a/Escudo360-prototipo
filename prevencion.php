
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_empresa = (int)$_SESSION['id_empresa'];
$administrador = esAdministrador();
$error = '';

/* ESCUDO360 PYME V4.1
   MODULO DE PREVENCION */

function ePrevencion($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoPrevencion($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

/* PROCESAR OPERACIONES */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requerirAdministrador();

    if (!validarCSRF($_POST['csrf'] ?? null)) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            $accion = datoPrevencion('accion');

            /* REGISTRAR MEDIDA */

            if ($accion === 'registrar') {

                $id_riesgo = (int)datoPrevencion('id_riesgo');

                $titulo = datoPrevencion('titulo');

                $descripcion = datoPrevencion('descripcion');

                $stmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM riesgos r
                     INNER JOIN activos a
                     ON r.id_activo = a.id_activo
                     WHERE r.id_riesgo = ?
                     AND a.id_empresa = ?
                     AND r.estado != 'Resuelto'"
                );

                $stmt->execute([
                    $id_riesgo,
                    $id_empresa
                ]);

                if (
                    !$stmt->fetchColumn() ||
                    $titulo === '' ||
                    $descripcion === '' ||
                    mb_strlen($titulo) > 100 ||
                    mb_strlen($descripcion) > 2000
                ) {

                    $error = 'Revisa los datos ingresados.';

                } else {

                    $stmt = $pdo->prepare(
                        "INSERT INTO recomendaciones
                        (
                            id_riesgo,
                            titulo,
                            descripcion,
                            estado
                        )
                        VALUES (?, ?, ?, 'Pendiente')"
                    );

                    $stmt->execute([
                        $id_riesgo,
                        $titulo,
                        $descripcion
                    ]);

                    $_SESSION['mensaje_prevencion'] =
                        'Medida registrada correctamente.';

                    header('Location: prevencion.php');

                    exit;
                }

            /* COMPLETAR MEDIDA */

            } elseif ($accion === 'completar') {

                $id = (int)datoPrevencion(
                    'id_recomendacion'
                );

                $stmt = $pdo->prepare(
                    "UPDATE recomendaciones rc
                     INNER JOIN riesgos r
                     ON rc.id_riesgo = r.id_riesgo
                     INNER JOIN activos a
                     ON r.id_activo = a.id_activo
                     SET rc.estado = 'Completado'
                     WHERE rc.id_recomendacion = ?
                     AND a.id_empresa = ?
                     AND rc.estado = 'Pendiente'"
                );

                $stmt->execute([
                    $id,
                    $id_empresa
                ]);

                $_SESSION['mensaje_prevencion'] =
                    $stmt->rowCount() === 1

                    ? 'Medida completada correctamente.'

                    : 'La medida no está disponible o ya fue completada.';

                header('Location: prevencion.php');

                exit;

            } else {

                accesoDenegado();
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'No se pudo completar la operación.';
        }
    }
}

/* CONSULTAR RIESGOS ACTIVOS */

$stmt = $pdo->prepare(
    "SELECT r.*, a.nombre AS activo
     FROM riesgos r
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?
     AND r.estado != 'Resuelto'
     ORDER BY r.id_riesgo DESC"
);

$stmt->execute([$id_empresa]);

$riesgos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR MEDIDAS */

$stmt = $pdo->prepare(
    "SELECT rc.*,
            r.nombre AS riesgo,
            r.nivel,
            a.nombre AS activo
     FROM recomendaciones rc
     INNER JOIN riesgos r
     ON rc.id_riesgo = r.id_riesgo
     INNER JOIN activos a
     ON r.id_activo = a.id_activo
     WHERE a.id_empresa = ?
     ORDER BY rc.id_recomendacion DESC"
);

$stmt->execute([$id_empresa]);

$recomendaciones = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    "SELECT nombre
     FROM empresas
     WHERE id_empresa = ?"
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* ESTADISTICAS */

$total = count($recomendaciones);

$completadas = 0;

foreach ($recomendaciones as $fila) {

    if ($fila['estado'] === 'Completado') {

        $completadas++;
    }
}

$pendientes = $total - $completadas;

$cumplimiento = $total > 0

    ? round($completadas / $total * 100)

    : 0;

/* MENSAJES */

$mensaje = $_SESSION['mensaje_prevencion'] ?? '';

unset($_SESSION['mensaje_prevencion']);

/* RECOMENDACIONES AUTOMATICAS */

function sugerenciaPrevencion($nombre) {

    if (
        mb_stripos($nombre, 'contraseña') !== false ||
        mb_stripos($nombre, 'contrasena') !== false
    ) {

        return 'Utilizar contraseñas largas y únicas, activar la autenticación de dos factores y evitar reutilizar contraseñas.';

    } elseif (
        stripos($nombre, 'phishing') !== false ||
        stripos($nombre, 'correo') !== false
    ) {

        return 'Capacitar al personal para identificar correos fraudulentos y enlaces sospechosos.';

    } elseif (
        stripos($nombre, 'malware') !== false ||
        stripos($nombre, 'virus') !== false
    ) {

        return 'Actualizar el antivirus y realizar un análisis de seguridad del equipo.';

    } elseif (
        stripos($nombre, 'respaldo') !== false ||
        stripos($nombre, 'backup') !== false
    ) {

        return 'Realizar copias de seguridad periódicas y comprobar que puedan restaurarse.';

    } elseif (
        stripos($nombre, 'wifi') !== false ||
        stripos($nombre, 'red') !== false
    ) {

        return 'Revisar la configuración de red, proteger las conexiones y limitar los accesos no autorizados.';

    } elseif (
        stripos($nombre, 'actualiza') !== false
    ) {

        return 'Mantener actualizados los sistemas operativos, programas y dispositivos de la empresa.';
    }

    return 'Evaluar el riesgo, establecer medidas de seguridad y verificar su cumplimiento.';
}

/* COLORES */

function colorPrevencion($nivel) {

    $colores = [

        'Bajo' => 'verde',

        'Medio' => 'amarillo',

        'Alto' => 'rojo',

        'Critico' => 'morado'
    ];

    return $colores[$nivel] ?? 'amarillo';
}

/* ICONOS SVG */

function iconoPrevencion($nombre) {

    $iconos = [

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6m-6 4h6m-6 4h4"/>',

        'warning' => '<path d="M12 3 2 21h20z"/><path d="M12 9v5m0 3v1"/>',

        'chart' => '<path d="M3 3v18h18M7 15l4-5 4 3 6-7"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',

        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'light' => '<path d="M9 18h6m-5 3h4M8 14a6 6 0 1 1 8 0c-1 1-1 2-1 2H9s0-1-1-2z"/>'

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
        'Medidas registradas',
        $total,
        'Plan de prevención',
        'clipboard',
        '#38bdf8',
        '#0e3555'
    ],

    [
        'Medidas pendientes',
        $pendientes,
        'Requieren atención',
        'clock',
        '#fbbf24',
        '#40321c'
    ],

    [
        'Medidas completadas',
        $completadas,
        'Acciones realizadas',
        'check',
        '#34d399',
        '#103d36'
    ],

    [
        'Cumplimiento',
        $total > 0 ? $cumplimiento.'%' : 'N/D',
        'Avance registrado',
        'chart',
        '#c084fc',
        '#38234f'
    ]

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Prevención | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.prevencion-v41 {

    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.prevencion-v41 .contenido {

    min-height: 100vh;

    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.p41 {

    max-width: 1800px;
    padding: 22px;
    margin: auto;
}

.p41 * {
    box-sizing: border-box;
}

.p41 [hidden] {
    display: none !important;
}

/* CABECERA */

.p41-top {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;

    padding-bottom: 20px;
    margin-bottom: 25px;

    border-bottom: 1px solid #263d58;
}

.p41-brand {

    display: flex;
    align-items: center;
    gap: 12px;
}

.p41-brand img {

    width: 45px;
    height: 45px;
}

.p41-brand strong {

    display: block;
    font-size: 18px;
}

.p41-brand small {

    color: #94a3b8;
    font-size: 12px;
}

.p41-company {

    padding: 12px 17px;

    background: #102139;

    border: 1px solid #254668;
    border-radius: 10px;
}

.p41-company strong {

    display: block;
    font-size: 13px;
}

.p41-company small {

    color: #94a3b8;
}

.p41-heading {

    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;

    gap: 15px;

    margin-bottom: 25px;
}

.p41-heading h1 {

    color: #f8fafc;

    font-size: clamp(25px, 3vw, 35px);

    margin: 0 0 8px;
}

.p41-muted,
.p41-heading p {

    color: #94a3b8;

    font-size: 13px;

    line-height: 1.6;

    margin: 5px 0;
}

/* TARJETAS */

.p41-metrics {

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 15px;

    margin-bottom: 20px;
}

.p41-metric {

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 18px 15px;

    min-height: 115px;

    background: linear-gradient(
        135deg,
        var(--shade),
        #101b2c
    );

    border: 1px solid var(--accent);

    border-radius: 13px;
}

.p41-icon {

    display: grid;
    place-items: center;

    width: 46px;
    height: 46px;

    flex-shrink: 0;

    background: var(--shade);

    color: var(--accent);

    border-radius: 11px;
}

.p41-metric small {

    color: #cbd5e1;

    font-size: 12px;
}

.p41-metric strong {

    display: block;

    font-size: 30px;

    margin-top: 5px;
}

.p41-metric p {

    color: var(--accent);

    font-size: 11px;

    margin: 5px 0 0;
}

/* PANELES */

.p41-panel {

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

.p41-panel h2 {

    display: flex;

    align-items: center;

    gap: 10px;

    font-size: 19px;

    margin: 0 0 18px;
}

.p41-panel h2 svg {

    color: #38bdf8;

    flex-shrink: 0;
}

.p41-panel-top {

    display: flex;

    justify-content: space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 12px;

    margin-bottom: 18px;
}

.p41-panel-top h2 {

    margin: 0;
}

.p41-grid {

    display: grid;

    grid-template-columns:
        minmax(0, 1.2fr)
        minmax(0, 1fr);

    gap: 18px;
}

/* CUMPLIMIENTO */

.p41-progress {

    display: flex;

    align-items: center;

    gap: 25px;
}

.p41-donut {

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

    box-shadow: 0 0 25px #34d39912;
}

.p41-donut-inner {

    width: 119px;
    height: 119px;

    border-radius: 50%;

    background: #102035;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.p41-donut-inner strong {

    font-size: 30px;
}

.p41-donut-inner small {

    color: #6ee7b7;

    font-size: 11px;
}

.p41-track {

    height: 9px;

    width: 100%;

    background: #263b51;

    border-radius: 10px;

    overflow: hidden;

    margin: 15px 0;
}

.p41-track span {

    display: block;

    height: 100%;

    background: linear-gradient(
        90deg,
        #059669,
        #34d399
    );

    border-radius: 10px;
}

/* RESUMEN */

.p41-summary {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 14px 0;

    border-bottom: 1px solid #263d58;
}

.p41-summary:last-child {

    border-bottom: 0;
}

.p41-summary svg {

    flex-shrink: 0;
}

.p41-summary div {

    flex: 1;
}

.p41-summary small {

    display: block;

    color: #94a3b8;

    font-size: 12px;

    margin-top: 4px;
}

.p41-summary > strong {

    font-size: 22px;
}

/* BOTONES */

.p41 .p41-btn {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 8px;

    width: auto;

    min-height: 44px;

    padding: 11px 16px;

    margin: 0;

    border-radius: 9px;

    border: 1px solid #2994f4;

    background: linear-gradient(
        135deg,
        #0d8aec,
        #135ac5
    );

    color: white;

    font-size: 13px;

    font-weight: 600;

    font-family: inherit;

    text-decoration: none;

    cursor: pointer;
}

.p41 .p41-btn svg {

    width: 19px;
    height: 19px;
}

.p41 .p41-btn:hover {

    filter: brightness(1.15);
}

.p41 .p41-btn:disabled {

    opacity: .45;

    cursor: not-allowed;
}

.p41 .p41-secondary {

    background: #17273d;

    color: #cbd5e1;

    border-color: #304b67;
}

.p41 .p41-green {

    background: #103d36;

    color: #6ee7b7;

    border-color: #34d39955;
}

/* RECOMENDACIONES */

.p41-recommendations {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 15px;
}

.p41-recommendation {

    padding: 18px;

    background: #0a1727;

    border: 1px solid #30465f;

    border-radius: 11px;

    border-left: 3px solid #38bdf8;
}

.p41-rec-heading {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-bottom: 12px;
}

.p41-rec-icon {

    display: grid;

    place-items: center;

    width: 43px;
    height: 43px;

    flex-shrink: 0;

    background: #103452;

    color: #38bdf8;

    border-radius: 10px;
}

.p41-rec-heading strong {

    display: block;

    font-size: 15px;
}

.p41-rec-heading small {

    display: block;

    font-size: 11px;

    color: #94a3b8;

    margin-top: 5px;
}

.p41-advice {

    background: #11283b;

    border: 1px solid #254668;

    padding: 13px;

    border-radius: 9px;

    color: #cbd5e1;

    font-size: 13px;

    line-height: 1.6;

    margin: 15px 0;
}

/* ETIQUETAS */

.p41-tag {

    display: inline-block;

    padding: 6px 10px;

    border-radius: 6px;

    font-size: 12px;

    font-weight: 600;

    white-space: nowrap;
}

.p41-tag.verde {

    color: #6ee7b7;

    background: #103d36;

    border: 1px solid #34d39940;
}

.p41-tag.amarillo {

    color: #fcd34d;

    background: #40321c;

    border: 1px solid #fbbf2440;
}

.p41-tag.rojo {

    color: #fda4af;

    background: #482333;

    border: 1px solid #fb718540;
}

.p41-tag.morado {

    color: #d8b4fe;

    background: #38234f;

    border: 1px solid #c084fc55;
}

/* FORMULARIOS */

.p41 .p41-form {

    width: 100%;

    padding: 0;

    margin: 0;

    border: 0;

    background: transparent;

    box-shadow: none;
}

.p41-fields {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 18px;
}

.p41-full {

    grid-column: 1 / -1;
}

.p41 label {

    display: block;

    color: #cbd5e1;

    font-size: 13px;

    margin-bottom: 8px;
}

.p41 input:not([type="hidden"]),
.p41 select,
.p41 textarea {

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

.p41 input:focus,
.p41 textarea:focus,
.p41 select:focus {

    border-color: #38bdf8;

    box-shadow: 0 0 0 3px #38bdf815;
}

.p41 textarea {

    min-height: 115px;

    resize: vertical;
}

.p41-actions {

    display: flex;

    justify-content: flex-end;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 20px;
}

/* MENSAJES */

.p41-message {

    background: #103d36;

    color: #6ee7b7;

    border: 1px solid #34d39955;

    border-radius: 9px;

    padding: 15px;

    margin-bottom: 18px;
}

.p41-message.error {

    background: #482333;

    border-color: #fb718555;

    color: #fda4af;
}

.p41-permission {

    display: flex;

    align-items: center;

    gap: 12px;

    background: #103452;

    color: #7dd3fc;

    border: 1px solid #24618d;

    padding: 15px;

    margin-bottom: 20px;

    border-radius: 10px;

    font-size: 13px;
}

/* BUSCADOR */

.p41-filters {

    display: grid;

    grid-template-columns:
        minmax(0, 2fr)
        minmax(0, 1fr)
        auto;

    gap: 12px;

    align-items: center;

    margin-bottom: 20px;
}

.p41-search {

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

.p41-search svg {

    flex-shrink: 0;

    color: #94a3b8;
}

.p41 .p41-search #buscarMedida {

    padding: 10px 0 !important;

    border: 0 !important;

    box-shadow: none !important;

    background: transparent !important;

    margin: 0 !important;
}

.p41-filters select,
.p41 .p41-filters #limpiarMedidas {

    height: 48px !important;

    margin: 0 !important;
}

.p41-counter {

    background: #103452;

    border: 1px solid #24618d;

    color: #7dd3fc;

    padding: 7px 12px;

    border-radius: 20px;

    font-size: 12px;
}

/* TABLA */

.p41-table-wrap {

    overflow-x: auto;
}

.p41-table {

    width: 100%;

    min-width: 680px;

    border-collapse: collapse;

    font-size: 13px;
}

.p41-table th {

    padding: 15px 12px;

    background: #091525;

    color: #94a3b8;

    text-align: left;

    border-bottom: 1px solid #263d58;
}

.p41-table td {

    padding: 16px 12px;

    color: #e2e8f0;

    vertical-align: middle;

    border-bottom: 1px solid #23364d;
}

.p41-table tr:hover td {

    background: #172b40;
}

.p41-measure {

    display: flex;

    align-items: center;

    gap: 12px;
}

.p41-measure-icon {

    display: grid;

    place-items: center;

    width: 42px;
    height: 42px;

    flex-shrink: 0;

    background: #103d36;

    color: #34d399;

    border-radius: 10px;
}

.p41-measure small {

    display: block;

    color: #7890aa;

    margin-top: 5px;
}

.p41 .p41-view {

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

.p41-view svg {

    width: 20px;
    height: 20px;
}

.p41-empty {

    text-align: center;

    color: #94a3b8 !important;

    padding: 30px !important;
}

/* VENTANA DE DETALLES */

.p41 dialog {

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

.p41 dialog:not([open]) {

    display: none;
}

.p41 dialog::backdrop {

    background: #000a;

    backdrop-filter: blur(3px);
}

.p41-detail {

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 8px;

    padding: 12px;

    margin-bottom: 10px;
}

.p41-detail small {

    display: block;

    color: #94a3b8;

    margin-bottom: 6px;
}

.p41-detail p {

    margin: 0;

    white-space: pre-wrap;

    overflow-wrap: anywhere;
}

.p41-footer {

    padding: 20px 0;

    text-align: center;

    font-size: 12px;

    color: #7890aa;
}

/* ANIMACIONES */

@keyframes entradaP41 {

    from {

        opacity: 0;

        transform: translateY(7px);
    }

    to {

        opacity: 1;

        transform: translateY(0);
    }
}

.p41-panel,
.p41-metric {

    animation: entradaP41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .p41-panel,
    .p41-metric {

        animation: none;
    }
}

/* RESPONSIVE */

@media (max-width: 1250px) {

    .p41-metrics {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .prevencion-v41 .contenido {

        margin-left: 0;

        padding-bottom: 100px;
    }

    .p41 {

        padding: 65px 14px 14px;
    }

    .p41-grid,
    .p41-fields,
    .p41-filters,
    .p41-recommendations {

        grid-template-columns:
            minmax(0, 1fr);
    }

    .p41-panel {

        padding: 16px;
    }

    .p41-metrics {

        gap: 10px;
    }

    .p41-metric {

        padding: 12px 9px;

        gap: 8px;
    }

    .p41-icon {

        width: 34px;
        height: 34px;
    }

    .p41-metric strong {

        font-size: 23px;
    }

    .p41-progress {

        gap: 15px;

        flex-wrap: wrap;
    }

    .p41-heading > button {

        width: 100% !important;
    }
}

</style>

</head>

<body class="prevencion-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="p41">

    <!-- CABECERA -->

    <div class="p41-top">

        <div class="p41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>
                    Gestión de ciberseguridad
                </strong>

                <small>
                    Protección y mejora continua
                </small>

            </div>

        </div>

        <div class="p41-company">

            <strong>

                <?= ePrevencion(
                    $empresa['nombre'] ?? 'Empresa'
                ) ?>

            </strong>

            <small>

                <?= ePrevencion($_SESSION['rol']) ?>

            </small>

        </div>

    </div>

    <div class="p41-heading">

        <div>

            <h1>Prevención de riesgos</h1>

            <p>
                Implementa medidas de seguridad
                y supervisa su cumplimiento.
            </p>

        </div>

        <?php if ($administrador): ?>

            <button type="button"
                    class="p41-btn"
                    id="nuevaMedida"
                    aria-expanded="<?= $error !== '' ? 'true' : 'false' ?>">

                <?= iconoPrevencion('plus') ?>

                Nueva medida

            </button>

        <?php endif; ?>

    </div>

    <!-- PERMISOS -->

    <?php if (!$administrador): ?>

        <div class="p41-permission">

            <?= iconoPrevencion('lock') ?>

            Acceso de empleado: puedes consultar
            las recomendaciones y medidas de prevención.

            Solo el administrador puede modificarlas.

        </div>

    <?php endif; ?>

    <!-- MENSAJES -->

    <?php if ($error !== ''): ?>

        <div class="p41-message error"
             role="alert">

            <?= ePrevencion($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($mensaje !== ''): ?>

        <div class="p41-message"
             role="status">

            <?= ePrevencion($mensaje) ?>

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="p41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <div class="p41-metric"
                 style="--accent:<?= $tarjeta[4] ?>;
                        --shade:<?= $tarjeta[5] ?>">

                <div class="p41-icon">

                    <?= iconoPrevencion($tarjeta[3]) ?>

                </div>

                <div>

                    <small>

                        <?= ePrevencion($tarjeta[0]) ?>

                    </small>

                    <strong>

                        <?= ePrevencion($tarjeta[1]) ?>

                    </strong>

                    <p>

                        <?= ePrevencion($tarjeta[2]) ?>

                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- GRAFICAS -->

    <div class="p41-grid">

        <section class="p41-panel">

            <h2>

                <?= iconoPrevencion('shield') ?>

                Cumplimiento del plan preventivo

            </h2>

            <div class="p41-progress">

                <div class="p41-donut"
                     style="--avance:<?= $cumplimiento ?>%">

                    <div class="p41-donut-inner">

                        <strong>

                            <?= $total > 0
                                ? $cumplimiento.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>Completado</small>

                    </div>

                </div>

                <div style="flex:1">

                    <h3>

                        <?= $completadas ?>
                        de <?= $total ?>

                        medidas completadas

                    </h3>

                    <div class="p41-track">

                        <span style="width:<?= $cumplimiento ?>%">

                        </span>

                    </div>

                    <p class="p41-muted">

                        Porcentaje de medidas registradas
                        como completadas.

                        No representa una auditoría de seguridad.

                    </p>

                </div>

            </div>

        </section>

        <section class="p41-panel">

            <h2>

                <?= iconoPrevencion('chart') ?>

                Resumen de prevención

            </h2>

            <div class="p41-summary">

                <span style="color:#34d399">

                    <?= iconoPrevencion('check') ?>

                </span>

                <div>

                    <strong>Acciones completadas</strong>

                    <small>Medidas realizadas</small>

                </div>

                <strong style="color:#34d399">

                    <?= $completadas ?>

                </strong>

            </div>

            <div class="p41-summary">

                <span style="color:#fbbf24">

                    <?= iconoPrevencion('clock') ?>

                </span>

                <div>

                    <strong>Acciones pendientes</strong>

                    <small>Requieren seguimiento</small>

                </div>

                <strong style="color:#fbbf24">

                    <?= $pendientes ?>

                </strong>

            </div>

            <div class="p41-summary">

                <span style="color:#fb7185">

                    <?= iconoPrevencion('warning') ?>

                </span>

                <div>

                    <strong>Riesgos sin resolver</strong>

                    <small>Amenazas identificadas</small>

                </div>

                <strong style="color:#fb7185">

                    <?= count($riesgos) ?>

                </strong>

            </div>

        </section>

    </div>

    <!-- RECOMENDACIONES AUTOMATICAS -->

    <section class="p41-panel">

        <div class="p41-panel-top">

            <h2>

                <?= iconoPrevencion('light') ?>

                Recomendaciones de seguridad

            </h2>

            <span class="p41-counter">

                <?= count($riesgos) ?> riesgos sin resolver

            </span>

        </div>

        <p class="p41-muted">

            Sugerencias generadas mediante reglas
            según el nombre del riesgo registrado.

        </p>

        <div class="p41-recommendations">

            <?php foreach ($riesgos as $riesgo): ?>

                <?php

                $sugerencia = sugerenciaPrevencion(
                    $riesgo['nombre']
                );

                ?>

                <article class="p41-recommendation">

                    <div class="p41-rec-heading">

                        <div class="p41-rec-icon">

                            <?= iconoPrevencion('warning') ?>

                        </div>

                        <div>

                            <strong>

                                <?= ePrevencion($riesgo['nombre']) ?>

                            </strong>

                            <small>

                                Activo:
                                <?= ePrevencion($riesgo['activo']) ?>

                            </small>

                        </div>

                    </div>

                    <span class="p41-tag <?= colorPrevencion($riesgo['nivel']) ?>">

                        Riesgo:
                        <?= ePrevencion($riesgo['nivel']) ?>

                    </span>

                    <div class="p41-advice">

                        <?= ePrevencion($sugerencia) ?>

                    </div>

                    <?php if ($administrador): ?>

                        <button type="button"
                                class="p41-btn p41-secondary aplicarSugerencia"

                                data-riesgo="<?= (int)$riesgo['id_riesgo'] ?>"

                                data-titulo="<?= ePrevencion(
                                    mb_substr(
                                        'Mitigar: '.$riesgo['nombre'],
                                        0,
                                        100
                                    )
                                ) ?>"

                                data-descripcion="<?= ePrevencion($sugerencia) ?>">

                            <?= iconoPrevencion('plus') ?>

                            Usar recomendación

                        </button>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

        <?php if (empty($riesgos)): ?>

            <div class="p41-message">

                No hay riesgos sin resolver registrados.

            </div>

        <?php endif; ?>

    </section>

    <!-- REGISTRAR MEDIDAS -->

    <?php if ($administrador): ?>

        <section class="p41-panel"
                 id="formularioMedida"
                 <?= $error === '' ? 'hidden' : '' ?>>

            <div class="p41-panel-top">

                <h2>

                    <?= iconoPrevencion('plus') ?>

                    Registrar medida preventiva

                </h2>

                <button type="button"
                        class="p41-view"
                        id="cerrarFormularioMedida"
                        aria-label="Cerrar formulario">

                    <?= iconoPrevencion('close') ?>

                </button>

            </div>

            <form method="POST"
                  action="prevencion.php"
                  class="p41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= ePrevencion($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="registrar">

                <div class="p41-fields">

                    <div>

                        <label for="riesgoMedida">

                            Riesgo que se desea atender

                        </label>

                        <select id="riesgoMedida"
                                name="id_riesgo"
                                required>

                            <option value="">

                                Seleccionar riesgo

                            </option>

                            <?php foreach ($riesgos as $riesgo): ?>

                                <option value="<?= (int)$riesgo['id_riesgo'] ?>">

                                    <?= ePrevencion($riesgo['nombre']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div>

                        <label for="tituloMedida">

                            Nombre de la medida

                        </label>

                        <input type="text"
                               name="titulo"
                               id="tituloMedida"
                               maxlength="100"
                               placeholder="Fortalecer contraseña"
                               required>

                    </div>

                    <div class="p41-full">

                        <label for="descripcionMedida">

                            Descripción de la solución

                        </label>

                        <textarea name="descripcion"
                                  id="descripcionMedida"
                                  maxlength="2000"
                                  placeholder="Describe las medidas de seguridad..."
                                  required></textarea>

                    </div>

                </div>

                <div class="p41-actions">

                    <button type="submit"
                            class="p41-btn"
                            <?= empty($riesgos) ? 'disabled' : '' ?>>

                        Registrar medida

                    </button>

                </div>

                <?php if (empty($riesgos)): ?>

                    <p class="p41-muted">

                        No hay riesgos activos disponibles.

                    </p>

                <?php endif; ?>

            </form>

        </section>

    <?php endif; ?>

    <!-- INVENTARIO DE MEDIDAS -->

    <section class="p41-panel">

        <div class="p41-panel-top">

            <h2>

                <?= iconoPrevencion('clipboard') ?>

                Plan de medidas preventivas

            </h2>

            <span class="p41-counter"
                  id="contadorMedidas"
                  aria-live="polite">

                <?= $total ?> de <?= $total ?> medidas

            </span>

        </div>

        <div class="p41-filters">

            <div class="p41-search">

                <?= iconoPrevencion('search') ?>

                <input type="search"
                       id="buscarMedida"
                       aria-label="Buscar medida preventiva"
                       placeholder="Buscar medida o riesgo...">

            </div>

            <select id="filtroMedidas"
                    aria-label="Filtrar medidas por estado">

                <option value="">

                    Todos los estados

                </option>

                <option value="Pendiente">

                    Pendiente

                </option>

                <option value="Completado">

                    Completado

                </option>

            </select>

            <button type="button"
                    class="p41-btn p41-secondary"
                    id="limpiarMedidas">

                <?= iconoPrevencion('refresh') ?>

                Limpiar

            </button>

        </div>

        <div class="p41-table-wrap">

            <table class="p41-table">

                <thead>

                    <tr>

                        <th>Medida preventiva</th>

                        <th>Riesgo asociado</th>

                        <th>Estado</th>

                        <th>Detalles</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($recomendaciones as $fila): ?>

                        <tr class="fila-medida"

                            data-id="<?= (int)$fila['id_recomendacion'] ?>"

                            data-titulo="<?= ePrevencion($fila['titulo']) ?>"

                            data-riesgo="<?= ePrevencion($fila['riesgo']) ?>"

                            data-activo="<?= ePrevencion($fila['activo']) ?>"

                            data-descripcion="<?= ePrevencion($fila['descripcion']) ?>"

                            data-estado="<?= ePrevencion($fila['estado']) ?>">

                            <td>

                                <div class="p41-measure">

                                    <div class="p41-measure-icon">

                                        <?= iconoPrevencion('shield') ?>

                                    </div>

                                    <div>

                                        <strong>

                                            <?= ePrevencion($fila['titulo']) ?>

                                        </strong>

                                        <small>

                                            PRE-<?= str_pad(
                                                (string)$fila['id_recomendacion'],
                                                3,
                                                '0',
                                                STR_PAD_LEFT
                                            ) ?>

                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td>

                                <?= ePrevencion($fila['riesgo']) ?>

                            </td>

                            <td>

                                <span class="p41-tag <?= $fila['estado'] === 'Completado'
                                    ? 'verde'
                                    : 'amarillo' ?>">

                                    <?= ePrevencion($fila['estado']) ?>

                                </span>

                            </td>

                            <td>

                                <button type="button"
                                        class="p41-view verMedida"
                                        title="Ver detalles"
                                        aria-label="Ver detalles de la medida">

                                    <?= iconoPrevencion('eye') ?>

                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="sinMedidas"
                        <?= $total > 0 ? 'hidden' : '' ?>>

                        <td colspan="4"
                            class="p41-empty">

                            <?= $total === 0

                                ? 'No hay medidas registradas.'

                                : 'No se encontraron resultados.' ?>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- VENTANA DE DETALLES -->

    <dialog id="detalleMedida">

        <div class="p41-panel-top">

            <h2>Detalles de la medida</h2>

            <button type="button"
                    class="p41-view"
                    id="cerrarDetalleMedida"
                    aria-label="Cerrar detalles">

                <?= iconoPrevencion('close') ?>

            </button>

        </div>

        <div class="p41-detail">

            <small>Identificador</small>

            <p id="detalleIdMedida"></p>

        </div>

        <div class="p41-detail">

            <small>Medida preventiva</small>

            <p id="detalleTituloMedida"></p>

        </div>

        <div class="p41-detail">

            <small>Riesgo asociado</small>

            <p id="detalleRiesgoMedida"></p>

        </div>

        <div class="p41-detail">

            <small>Activo afectado</small>

            <p id="detalleActivoMedida"></p>

        </div>

        <div class="p41-detail">

            <small>Descripción de la solución</small>

            <p id="detalleDescripcionMedida"></p>

        </div>

        <div class="p41-detail">

            <small>Estado actual</small>

            <p id="detalleEstadoMedida"></p>

        </div>

        <?php if ($administrador): ?>

            <form method="POST"
                  action="prevencion.php"
                  class="p41-form"
                  id="completarMedidaForm"
                  onsubmit="return confirm('¿Confirmas que esta medida fue realizada?')">

                <input type="hidden"
                       name="csrf"
                       value="<?= ePrevencion($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="completar">

                <input type="hidden"
                       name="id_recomendacion"
                       id="completarIdMedida">

                <div class="p41-actions">

                    <button type="submit"
                            class="p41-btn p41-green">

                        <?= iconoPrevencion('check') ?>

                        Marcar como completada

                    </button>

                </div>

            </form>

            <p id="medidaCompletadaAviso"
               class="p41-message"
               hidden>

                Esta medida ya fue completada.

            </p>

        <?php else: ?>

            <p class="p41-muted">

                Únicamente el administrador puede
                actualizar esta medida.

            </p>

        <?php endif; ?>

    </dialog>

    <footer class="p41-footer">

        Escudo360 PYME · V4.1 |

        Prevención de ciberseguridad

    </footer>

</div>

</main>

<script>

(function(){

    /* FORMULARIO */

    const botonNuevo = document.getElementById(
        'nuevaMedida'
    );

    const formulario = document.getElementById(
        'formularioMedida'
    );

    function abrirFormulario() {

        if (!formulario || !botonNuevo) {
            return;
        }

        formulario.hidden = false;

        botonNuevo.setAttribute(
            'aria-expanded',
            'true'
        );

        formulario.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    if (botonNuevo && formulario) {

        botonNuevo.addEventListener(
            'click',
            function(){

                if (formulario.hidden) {

                    abrirFormulario();

                } else {

                    formulario.hidden = true;

                    botonNuevo.setAttribute(
                        'aria-expanded',
                        'false'
                    );
                }
            }
        );

        document.getElementById(
            'cerrarFormularioMedida'
        ).addEventListener('click', function(){

            formulario.hidden = true;

            botonNuevo.setAttribute(
                'aria-expanded',
                'false'
            );

            botonNuevo.focus();
        });
    }

    /* UTILIZAR RECOMENDACIONES */

    document.querySelectorAll(
        '.aplicarSugerencia'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            document.getElementById(
                'riesgoMedida'
            ).value = boton.dataset.riesgo;

            document.getElementById(
                'tituloMedida'
            ).value = boton.dataset.titulo;

            document.getElementById(
                'descripcionMedida'
            ).value = boton.dataset.descripcion;

            abrirFormulario();
        });
    });

    /* BUSCADOR Y FILTROS */

    const buscar = document.getElementById(
        'buscarMedida'
    );

    const filtro = document.getElementById(
        'filtroMedidas'
    );

    const filas = Array.from(
        document.querySelectorAll('.fila-medida')
    );

    function normalizar(texto) {

        return String(texto || '')

            .normalize('NFD')

            .replace(/[\u0300-\u036f]/g, '')

            .toLowerCase()

            .trim();
    }

    function filtrarMedidas() {

        const texto = normalizar(buscar.value);

        let visibles = 0;

        filas.forEach(function(fila){

            const datos = normalizar(

                fila.dataset.titulo + ' ' +

                fila.dataset.riesgo + ' ' +

                fila.dataset.activo + ' ' +

                fila.dataset.descripcion
            );

            const coincide =

                datos.includes(texto) &&

                (
                    filtro.value === '' ||

                    fila.dataset.estado === filtro.value
                );

            fila.hidden = !coincide;

            if (coincide) {

                visibles++;
            }
        });

        document.getElementById(
            'contadorMedidas'
        ).textContent =

            visibles + ' de ' +

            filas.length + ' medidas';

        document.getElementById(
            'sinMedidas'
        ).hidden = visibles !== 0;
    }

    buscar.addEventListener(
        'input',
        filtrarMedidas
    );

    filtro.addEventListener(
        'change',
        filtrarMedidas
    );

    document.getElementById(
        'limpiarMedidas'
    ).addEventListener('click', function(){

        buscar.value = '';

        filtro.value = '';

        filtrarMedidas();

        buscar.focus();
    });

    /* DETALLES DE MEDIDAS */

    const dialogo = document.getElementById(
        'detalleMedida'
    );

    function ponerTexto(id, texto) {

        document.getElementById(id).textContent =
            texto;
    }

    document.querySelectorAll(
        '.verMedida'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            const datos = boton.closest('tr').dataset;

            ponerTexto(
                'detalleIdMedida',
                'PRE-' + datos.id.padStart(3, '0')
            );

            ponerTexto(
                'detalleTituloMedida',
                datos.titulo
            );

            ponerTexto(
                'detalleRiesgoMedida',
                datos.riesgo
            );

            ponerTexto(
                'detalleActivoMedida',
                datos.activo
            );

            ponerTexto(
                'detalleDescripcionMedida',
                datos.descripcion
            );

            ponerTexto(
                'detalleEstadoMedida',
                datos.estado
            );

            const formCompletar =
                document.getElementById(
                    'completarMedidaForm'
                );

            const aviso =
                document.getElementById(
                    'medidaCompletadaAviso'
                );

            if (formCompletar && aviso) {

                const completada =
                    datos.estado === 'Completado';

                formCompletar.hidden =
                    datos.estado !== 'Pendiente';

                aviso.hidden = !completada;

                document.getElementById(
                    'completarIdMedida'
                ).value = datos.id;
            }

            dialogo.showModal();
        });
    });

    document.getElementById(
        'cerrarDetalleMedida'
    ).addEventListener('click', function(){

        dialogo.close();
    });

})();

</script>

</body>

</html>
