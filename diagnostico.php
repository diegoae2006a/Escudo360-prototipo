
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

requerirAdministrador();

$id_empresa = (int)$_SESSION['id_empresa'];
$error = '';
$respuestas = [];

/* ESCUDO360 PYME V4.1
   DIAGNOSTICO DE CIBERSEGURIDAD */

function eDiagnostico($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function colorDiagnostico($nivel) {

    $colores = [
        'Bajo' => '#34d399',
        'Medio' => '#fbbf24',
        'Alto' => '#fb7185',
        'Critico' => '#c084fc'
    ];

    return $colores[$nivel] ?? '#94a3b8';
}

/* PREGUNTAS */

$preguntas = [

    [
        'Contraseñas',
        '¿Utilizas contraseñas seguras y diferentes?',
        'Utilizar contraseñas largas y únicas.',
        'key'
    ],

    [
        'Protección de equipos',
        '¿Tienes antivirus actualizado en los equipos?',
        'Mantener actualizado el antivirus.',
        'shield'
    ],

    [
        'Copias de seguridad',
        '¿Realizas copias de seguridad periódicas?',
        'Realizar copias de seguridad periódicas y comprobar su restauración.',
        'database'
    ],

    [
        'Actualizaciones',
        '¿Actualizas tus sistemas y programas?',
        'Actualizar los sistemas y programas.',
        'refresh'
    ],

    [
        'Autenticación',
        '¿Utilizas autenticación de dos factores?',
        'Activar la autenticación de dos factores.',
        'lock'
    ],

    [
        'Firewall',
        '¿Tienes un firewall activo?',
        'Configurar y activar el firewall.',
        'shield'
    ],

    [
        'Capacitación',
        '¿Capacitas a tus empleados sobre phishing?',
        'Capacitar al personal sobre correos fraudulentos.',
        'users'
    ],

    [
        'Control de accesos',
        '¿Controlas el acceso a información confidencial?',
        'Limitar el acceso a información confidencial.',
        'lock'
    ],

    [
        'Seguridad de red',
        '¿Proteges tu red WiFi correctamente?',
        'Proteger la red WiFi con WPA2 o WPA3.',
        'wifi'
    ],

    [
        'Respuesta a incidentes',
        '¿Tienes un plan de respuesta ante incidentes?',
        'Crear un plan de respuesta ante incidentes.',
        'warning'
    ]
];

/* PROCESAR EVALUACION */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requerirAdministrador();

    $respuestas = $_POST['respuestas'] ?? [];

    if (!validarCSRF($_POST['csrf'] ?? null)) {

        $error = 'Solicitud no válida.';

    } elseif (!is_array($respuestas)) {

        $respuestas = [];
        $error = 'Respuestas no válidas.';

    } else {

        $puntos = 0;
        $pendientes = [];

        foreach ($preguntas as $i => $pregunta) {

            $respuesta = $respuestas[$i] ?? '';

            if (!in_array($respuesta, ['si', 'no'], true)) {

                $error = 'Debes responder todas las preguntas.';

                break;
            }

            if ($respuesta === 'si') {

                $puntos++;

            } else {

                $pendientes[] = [
                    'categoria' => $pregunta[0],
                    'consejo' => $pregunta[2]
                ];
            }
        }

        if ($error === '') {

            $porcentaje = round(
                ($puntos / count($preguntas)) * 100
            );

            $nivel = $porcentaje >= 80
                ? 'Bajo'
                : (
                    $porcentaje >= 60
                    ? 'Medio'
                    : (
                        $porcentaje >= 30
                        ? 'Alto'
                        : 'Critico'
                    )
                );

            try {

                $stmt = $pdo->prepare(
                    "INSERT INTO diagnosticos
                    (
                        id_empresa,
                        porcentaje,
                        nivel_riesgo
                    )
                    VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $id_empresa,
                    $porcentaje,
                    $nivel
                ]);

                $_SESSION['resultado_diagnostico_v41'] = [

                    'id_empresa' => $id_empresa,

                    'id_diagnostico' =>
                        (int)$pdo->lastInsertId(),

                    'porcentaje' => $porcentaje,

                    'nivel' => $nivel,

                    'puntos' => $puntos,

                    'consejos' => $pendientes
                ];

                header('Location: diagnostico.php?resultado=ok');

                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $error = 'No se pudo guardar el diagnóstico.';
            }
        }
    }
}

if (!is_array($respuestas)) {
    $respuestas = [];
}

/* CONSULTAR HISTORIAL */

$stmt = $pdo->prepare(
    "SELECT *
     FROM diagnosticos
     WHERE id_empresa = ?
     ORDER BY id_diagnostico DESC"
);

$stmt->execute([$id_empresa]);

$historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($historial);

$ultimo = $historial[0] ?? null;

$anterior = $historial[1] ?? null;

$porcentajeActual = $ultimo
    ? max(0, min(100, (float)$ultimo['porcentaje']))
    : 0;

$nivelActual = $ultimo['nivel_riesgo'] ?? 'Sin evaluar';

$diferencia = $ultimo && $anterior

    ? (float)$ultimo['porcentaje']
        - (float)$anterior['porcentaje']

    : null;

/* RESULTADO DE LA EVALUACION ACTUAL */

$resultado =
    $_SESSION['resultado_diagnostico_v41'] ?? null;

if (
    !is_array($resultado) ||
    (int)($resultado['id_empresa'] ?? 0) !== $id_empresa ||
    (int)($resultado['id_diagnostico'] ?? 0)
        !== (int)($ultimo['id_diagnostico'] ?? 0)
) {

    $resultado = null;
}

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    "SELECT nombre
     FROM empresas
     WHERE id_empresa = ?"
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* HISTORIAL PARA GRAFICA */

$datosGrafica = [];

foreach (
    array_reverse(array_slice($historial, 0, 10))
    as $fila
) {

    $datosGrafica[] = [

        'id' => (int)$fila['id_diagnostico'],

        'porcentaje' => max(
            0,
            min(100, (float)$fila['porcentaje'])
        ),

        'fecha' => $fila['fecha'] ?? ''
    ];
}

/* ICONOS */

function iconoDiagnostico($nombre) {

    $iconos = [

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'key' => '<circle cx="8" cy="15" r="5"/><path d="m12 11 9-9M17 6l3 3M14 9l3 3"/>',

        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>',

        'refresh' => '<path d="M20 8a8 8 0 1 0 0 8M20 3v5h-5"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'users' => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a4 4 0 0 1 0 8M18 15a6 6 0 0 1 4 6"/>',

        'wifi' => '<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M9 16a5 5 0 0 1 6 0M12 20h.01"/>',

        'warning' => '<path d="M12 3 2 21h20zM12 9v5m0 3v1"/>',

        'chart' => '<path d="M3 3v18h18M7 15l4-5 4 3 6-7"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6m-6 4h6m-6 4h4"/>',

        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',

        'plus' => '<path d="M12 5v14M5 12h14"/>',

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
        'Nivel de seguridad',
        $ultimo ? $porcentajeActual.'%' : 'N/D',
        'Última evaluación',
        'shield',
        '#38bdf8',
        '#0e3555'
    ],

    [
        'Nivel de riesgo',
        $nivelActual === 'Critico'
            ? 'Crítico'
            : $nivelActual,
        'Según las respuestas',
        'warning',
        colorDiagnostico($nivelActual),
        '#17273d'
    ],

    [
        'Evaluaciones realizadas',
        $total,
        'Diagnósticos registrados',
        'clipboard',
        '#c084fc',
        '#38234f'
    ],

    [
        'Variación de puntuación',
        $diferencia !== null
            ? ($diferencia > 0 ? '+' : '').$diferencia.' pp'
            : 'N/D',
        'Respecto a la anterior',
        'chart',
        $diferencia === null
            ? '#94a3b8'
            : ($diferencia >= 0 ? '#34d399' : '#fb7185'),
        '#103d36'
    ]

];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Diagnóstico | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.diagnostico-v41 {

    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.diagnostico-v41 .contenido {

    min-height: 100vh;

    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.d41 {

    max-width: 1800px;
    padding: 22px;
    margin: auto;
}

.d41 * {
    box-sizing: border-box;
}

.d41 [hidden] {
    display: none !important;
}

/* CABECERA */

.d41-top {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 15px;

    padding-bottom: 20px;
    margin-bottom: 25px;

    border-bottom: 1px solid #263d58;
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

    display: block;
    font-size: 18px;
}

.d41-brand small {

    color: #94a3b8;
    font-size: 12px;
}

.d41-company {

    padding: 12px 17px;

    background: #102139;

    border: 1px solid #254668;
    border-radius: 10px;
}

.d41-company strong {

    display: block;
    font-size: 13px;
}

.d41-company small {

    color: #94a3b8;
}

.d41-heading {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;

    gap: 15px;

    margin-bottom: 25px;
}

.d41-heading h1 {

    color: #f8fafc;

    font-size: clamp(25px, 3vw, 35px);

    margin: 0 0 8px;
}

.d41-muted,
.d41-heading p {

    color: #94a3b8;

    font-size: 13px;

    line-height: 1.6;

    margin: 5px 0;
}

/* TARJETAS */

.d41-metrics {

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 15px;

    margin-bottom: 20px;
}

.d41-metric {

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

.d41-icon {

    display: grid;
    place-items: center;

    width: 46px;
    height: 46px;

    flex-shrink: 0;

    background: var(--shade);
    color: var(--accent);

    border-radius: 11px;
}

.d41-metric small {

    color: #cbd5e1;
    font-size: 12px;
}

.d41-metric strong {

    display: block;

    font-size: clamp(18px, 2.2vw, 30px);

    margin-top: 5px;

    overflow-wrap: anywhere;
}

.d41-metric p {

    color: var(--accent);
    font-size: 11px;

    margin: 5px 0 0;
}

/* PANELES */

.d41-panel {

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

.d41-panel h2 {

    display: flex;
    align-items: center;

    gap: 10px;

    font-size: 19px;

    margin: 0 0 18px;
}

.d41-panel h2 svg {

    color: #38bdf8;

    flex-shrink: 0;
}

.d41-grid {

    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1.3fr);

    gap: 18px;
}

/* INDICADOR CIRCULAR */

.d41-score {

    display: flex;
    align-items: center;

    gap: 25px;

    flex-wrap: wrap;
}

.d41-donut {

    width: 155px;
    height: 155px;

    flex-shrink: 0;

    border-radius: 50%;

    background: conic-gradient(
        var(--color) var(--progreso),
        #263b51 0
    );

    display: grid;
    place-items: center;
}

.d41-donut-inner {

    width: 127px;
    height: 127px;

    border-radius: 50%;

    background: #102035;

    display: flex;
    flex-direction: column;

    align-items: center;
    justify-content: center;
}

.d41-donut-inner strong {

    font-size: 33px;
}

.d41-donut-inner small {

    color: #94a3b8;
    font-size: 11px;
}

.d41-score-info {

    flex: 1;
    min-width: 140px;
}

.d41-score-info h3 {

    margin: 8px 0;

    font-size: 20px;
}

/* GRAFICA */

.d41-chart {

    width: 100%;
    height: 210px;

    display: block;
}

.d41-chart-empty {

    display: grid;
    place-items: center;

    min-height: 180px;

    color: #94a3b8;

    text-align: center;
}

.d41-chart-empty svg {

    color: #38bdf8;

    width: 45px;
    height: 45px;
}

/* BOTONES */

.d41 .d41-btn {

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

    color: white;

    font-family: inherit;

    font-size: 13px;

    font-weight: 600;

    text-decoration: none;

    cursor: pointer;
}

.d41 .d41-btn svg {

    width: 19px;
    height: 19px;
}

.d41 .d41-btn:hover {

    filter: brightness(1.15);
}

.d41 .d41-secondary {

    background: #17273d;

    color: #cbd5e1;

    border-color: #304b67;
}

.d41 .d41-btn:disabled {

    opacity: .45;

    cursor: not-allowed;
}

/* PROGRESO DEL CUESTIONARIO */

.d41-progress-box {

    padding: 17px;

    margin: 20px 0;

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 10px;
}

.d41-progress-info {

    display: flex;
    align-items: center;

    justify-content: space-between;

    gap: 10px;

    font-size: 13px;
}

.d41-progress-info strong {

    color: #7dd3fc;
}

.d41-track {

    width: 100%;
    height: 10px;

    background: #263b51;

    border-radius: 10px;

    overflow: hidden;

    margin: 13px 0;
}

.d41-track span {

    display: block;

    height: 100%;
    width: 0;

    background: linear-gradient(
        90deg,
        #0284c7,
        #38bdf8
    );

    border-radius: 10px;

    transition: width .25s ease;
}

.d41-progress-footer {

    display: flex;

    justify-content: space-between;

    flex-wrap: wrap;

    gap: 10px;

    font-size: 12px;
}

/* CUESTIONARIO */

.d41 .d41-form {

    width: 100%;

    padding: 0;
    margin: 0;

    background: transparent;

    border: 0;

    box-shadow: none;
}

.d41-question {

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 18px;

    padding: 18px;

    margin-bottom: 12px;

    background: #0a1727;

    border: 1px solid #30465f;

    border-radius: 11px;

    min-width: 0;
}

.d41-question-text {

    display: flex;
    align-items: center;

    gap: 13px;

    flex: 1;
    min-width: 0;
}

.d41-question-icon {

    display: grid;

    place-items: center;

    width: 43px;
    height: 43px;

    flex-shrink: 0;

    background: #103452;
    color: #38bdf8;

    border-radius: 10px;
}

.d41-question-text strong {

    display: block;

    color: #e2e8f0;

    font-size: 14px;

    line-height: 1.5;
}

.d41-question-text small {

    display: block;

    color: #7dd3fc;

    margin-bottom: 5px;

    font-size: 11px;
}

.d41-options {

    display: flex;
    align-items: center;

    gap: 9px;

    flex-shrink: 0;
}

.d41-option {

    position: relative;

    display: block;

    margin: 0 !important;

    cursor: pointer;
}

.d41 .d41-option input {

    position: absolute;

    width: 1px !important;
    height: 1px !important;

    padding: 0 !important;
    margin: 0 !important;

    opacity: 0;
}

.d41-option span {

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 7px;

    min-width: 75px;

    padding: 12px 16px;

    background: #101e30;

    border: 1px solid #30465f;

    color: #94a3b8;

    border-radius: 8px;

    font-size: 13px;

    font-weight: 600;

    transition: .2s;
}

.d41-option input:focus-visible + span {

    outline: 2px solid #38bdf8;

    outline-offset: 3px;
}

.d41-option.si input:checked + span {

    background: #103d36;

    border-color: #34d399;

    color: #6ee7b7;
}

.d41-option.no input:checked + span {

    background: #482333;

    border-color: #fb7185;

    color: #fda4af;
}

.d41-question.answered {

    border-color: #24618d;
}

.d41-actions {

    display: flex;

    justify-content: flex-end;

    gap: 10px;

    flex-wrap: wrap;

    margin-top: 20px;
}

/* RESULTADOS */

.d41-result {

    border-color: #24618d;
}

.d41-result-header {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-bottom: 20px;
}

.d41-result-header h2 {

    margin: 0;
}

.d41-result-icon {

    width: 45px;
    height: 45px;

    display: grid;
    place-items: center;

    background: #103d36;

    color: #34d399;

    border-radius: 10px;
}

.d41-result-info {

    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 12px;

    margin-bottom: 25px;
}

.d41-result-item {

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 10px;

    padding: 16px;
}

.d41-result-item small {

    display: block;

    color: #94a3b8;

    font-size: 12px;
}

.d41-result-item strong {

    display: block;

    font-size: 25px;

    margin-top: 8px;
}

/* RECOMENDACIONES */

.d41-recommendations {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;
}

.d41-advice {

    display: flex;

    align-items: flex-start;

    gap: 12px;

    background: #11283b;

    border: 1px solid #254668;

    border-left: 3px solid #fbbf24;

    border-radius: 9px;

    padding: 15px;
}

.d41-advice svg {

    color: #fbbf24;

    flex-shrink: 0;
}

.d41-advice strong {

    font-size: 14px;
}

.d41-advice p {

    color: #cbd5e1;

    font-size: 13px;

    line-height: 1.6;

    margin: 6px 0 0;
}

/* MENSAJES */

.d41-message {

    padding: 15px;

    margin-bottom: 18px;

    border-radius: 9px;

    background: #103d36;

    border: 1px solid #34d39955;

    color: #6ee7b7;
}

.d41-message.error {

    background: #482333;

    border-color: #fb718555;

    color: #fda4af;
}

.d41-note {

    display: flex;

    align-items: flex-start;

    gap: 10px;

    padding: 14px;

    margin-top: 18px;

    background: #103452;

    border: 1px solid #24618d;

    color: #a9c9e6;

    font-size: 12px;

    line-height: 1.6;

    border-radius: 9px;
}

.d41-note svg {

    color: #38bdf8;

    flex-shrink: 0;
}

/* HISTORIAL */

.d41-table-wrap {

    overflow-x: auto;
}

.d41-table {

    width: 100%;

    min-width: 600px;

    border-collapse: collapse;

    font-size: 13px;
}

.d41-table th {

    padding: 15px 12px;

    background: #091525;

    color: #94a3b8;

    text-align: left;

    border-bottom: 1px solid #263d58;
}

.d41-table td {

    padding: 16px 12px;

    color: #e2e8f0;

    vertical-align: middle;

    border-bottom: 1px solid #23364d;
}

.d41-table tr:hover td {

    background: #172b40;
}

.d41-tag {

    display: inline-block;

    padding: 6px 10px;

    border-radius: 6px;

    font-size: 12px;

    font-weight: 600;

    color: var(--tag-color);

    background: #17273d;

    border: 1px solid var(--tag-color);
}

.d41-history-score {

    display: flex;

    align-items: center;

    gap: 10px;
}

.d41-mini-track {

    width: 85px;

    height: 8px;

    background: #263b51;

    border-radius: 10px;

    overflow: hidden;
}

.d41-mini-track span {

    display: block;

    height: 100%;

    background: #38bdf8;

    border-radius: 10px;
}

.d41-empty {

    text-align: center;

    padding: 30px !important;

    color: #94a3b8 !important;
}

.d41-footer {

    padding: 20px 0;

    text-align: center;

    color: #7890aa;

    font-size: 12px;
}

/* ANIMACIONES */

@keyframes entradaD41 {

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

    animation: entradaD41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .d41-panel,
    .d41-metric {

        animation: none;
    }

    .d41-track span {

        transition: none;
    }
}

/* RESPONSIVE */

@media (max-width: 1250px) {

    .d41-metrics {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .diagnostico-v41 .contenido {

        margin-left: 0;

        padding-bottom: 100px;
    }

    .d41 {

        padding: 65px 14px 14px;
    }

    .d41-grid,
    .d41-recommendations {

        grid-template-columns:
            minmax(0, 1fr);
    }

    .d41-panel {

        padding: 16px;
    }

    .d41-metrics {

        gap: 10px;
    }

    .d41-metric {

        padding: 12px 9px;

        gap: 8px;
    }

    .d41-icon {

        width: 34px;
        height: 34px;
    }

    .d41-question {

        flex-direction: column;

        align-items: stretch;

        padding: 14px;
    }

    .d41-options {

        justify-content: flex-end;
    }

    .d41-option {

        flex: 1;
    }

    .d41-result-info {

        grid-template-columns: 1fr;
    }

    .d41-heading > button {

        width: 100% !important;
    }

    .d41-score {

        justify-content: center;
    }
}

</style>

</head>

<body class="diagnostico-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="d41">

    <!-- CABECERA -->

    <div class="d41-top">

        <div class="d41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>

                    Gestión de ciberseguridad

                </strong>

                <small>

                    Evaluación y análisis de seguridad

                </small>

            </div>

        </div>

        <div class="d41-company">

            <strong>

                <?= eDiagnostico(
                    $empresa['nombre'] ?? 'Empresa'
                ) ?>

            </strong>

            <small>

                <?= eDiagnostico($_SESSION['rol']) ?>

            </small>

        </div>

    </div>

    <div class="d41-heading">

        <div>

            <h1>

                Diagnóstico de ciberseguridad

            </h1>

            <p>

                Evalúa los controles de seguridad
                y detecta oportunidades de mejora.

            </p>

        </div>

        <button type="button"
                class="d41-btn"
                id="nuevoDiagnostico"
                aria-expanded="<?= $error !== '' || !$ultimo
                    ? 'true' : 'false' ?>">

            <?= iconoDiagnostico('plus') ?>

            Nueva evaluación

        </button>

    </div>

    <?php if ($error !== ''): ?>

        <div class="d41-message error"
             role="alert">

            <?= eDiagnostico($error) ?>

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="d41-metrics">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <article class="d41-metric"
                     style="--accent:<?= $tarjeta[4] ?>;
                            --shade:<?= $tarjeta[5] ?>">

                <div class="d41-icon">

                    <?= iconoDiagnostico($tarjeta[3]) ?>

                </div>

                <div>

                    <small>

                        <?= eDiagnostico($tarjeta[0]) ?>

                    </small>

                    <strong>

                        <?= eDiagnostico($tarjeta[1]) ?>

                    </strong>

                    <p>

                        <?= eDiagnostico($tarjeta[2]) ?>

                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- RESUMEN Y GRAFICA -->

    <div class="d41-grid">

        <section class="d41-panel">

            <h2>

                <?= iconoDiagnostico('shield') ?>

                Nivel de seguridad actual

            </h2>

            <div class="d41-score">

                <div class="d41-donut"
                     style="
                        --progreso:<?= $porcentajeActual ?>%;
                        --color:<?= colorDiagnostico($nivelActual) ?>
                     ">

                    <div class="d41-donut-inner">

                        <strong>

                            <?= $ultimo
                                ? $porcentajeActual.'%'
                                : 'N/D' ?>

                        </strong>

                        <small>

                            Controles evaluados

                        </small>

                    </div>

                </div>

                <div class="d41-score-info">

                    <span class="d41-muted">

                        Nivel de riesgo estimado

                    </span>

                    <h3 style="color:<?= colorDiagnostico($nivelActual) ?>">

                        <?= $nivelActual === 'Critico'
                            ? 'Crítico'
                            : eDiagnostico($nivelActual) ?>

                    </h3>

                    <?php if ($ultimo): ?>

                        <p class="d41-muted">

                            Última evaluación:

                            <?= eDiagnostico(
                                $ultimo['fecha'] ?? ''
                            ) ?>

                        </p>

                    <?php else: ?>

                        <p class="d41-muted">

                            Realiza tu primera evaluación.

                        </p>

                    <?php endif; ?>

                </div>

            </div>

            <div class="d41-note">

                <?= iconoDiagnostico('shield') ?>

                Este resultado se basa en las respuestas
                del administrador. No sustituye una
                auditoría técnica de ciberseguridad.

            </div>

        </section>

        <section class="d41-panel">

            <h2>

                <?= iconoDiagnostico('chart') ?>

                Evolución del diagnóstico

            </h2>

            <?php if (!empty($datosGrafica)): ?>

                <canvas id="graficaDiagnostico"
                        class="d41-chart"
                        role="img"
                        aria-label="Evolución de las últimas evaluaciones de seguridad">

                </canvas>

                <p class="d41-muted">

                    Últimos <?= count($datosGrafica) ?>
                    diagnósticos registrados en MySQL.

                </p>

            <?php else: ?>

                <div class="d41-chart-empty">

                    <div>

                        <?= iconoDiagnostico('chart') ?>

                        <p>

                            No hay evaluaciones registradas.

                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </section>

    </div>

    <!-- RESULTADO RECIENTE -->

    <?php if ($resultado !== null): ?>

        <section class="d41-panel d41-result">

            <div class="d41-result-header">

                <div class="d41-result-icon">

                    <?= iconoDiagnostico('check') ?>

                </div>

                <h2>

                    Resultado de la última evaluación

                </h2>

            </div>

            <div class="d41-result-info">

                <article class="d41-result-item">

                    <small>Puntuación obtenida</small>

                    <strong style="color:#38bdf8">

                        <?= (float)$resultado['porcentaje'] ?>%

                    </strong>

                </article>

                <article class="d41-result-item">

                    <small>Controles cumplidos</small>

                    <strong style="color:#34d399">

                        <?= (int)$resultado['puntos'] ?>

                        / 10

                    </strong>

                </article>

                <article class="d41-result-item">

                    <small>Controles por mejorar</small>

                    <strong style="color:#fbbf24">

                        <?= count($resultado['consejos']) ?>

                    </strong>

                </article>

            </div>

            <h2>

                <?= iconoDiagnostico('light') ?>

                Recomendaciones automáticas

            </h2>

            <div class="d41-recommendations">

                <?php foreach (
                    $resultado['consejos']
                    as $consejo
                ): ?>

                    <article class="d41-advice">

                        <?= iconoDiagnostico('warning') ?>

                        <div>

                            <strong>

                                <?= eDiagnostico(
                                    $consejo['categoria']
                                ) ?>

                            </strong>

                            <p>

                                <?= eDiagnostico(
                                    $consejo['consejo']
                                ) ?>

                            </p>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <?php if (empty($resultado['consejos'])): ?>

                <div class="d41-message">

                    ✓ Según tus respuestas, cumples
                    los diez controles evaluados.
                    Continúa revisando tu seguridad.

                </div>

            <?php endif; ?>

            <div class="d41-actions">

                <a href="riesgos.php"
                   class="d41-btn d41-secondary">

                    Gestionar riesgos

                </a>

                <a href="prevencion.php"
                   class="d41-btn">

                    <?= iconoDiagnostico('shield') ?>

                    Ver prevención

                </a>

            </div>

        </section>

    <?php endif; ?>

    <!-- CUESTIONARIO INTERACTIVO -->

    <section class="d41-panel"
             id="panelCuestionario"
             <?= $ultimo && $error === ''
                 ? 'hidden' : '' ?>>

        <h2>

            <?= iconoDiagnostico('clipboard') ?>

            Evaluación de seguridad empresarial

        </h2>

        <p class="d41-muted">

            Responde cada pregunta de acuerdo con
            las medidas que realmente aplica tu empresa.

        </p>

        <div class="d41-progress-box">

            <div class="d41-progress-info">

                <span>Progreso de evaluación</span>

                <strong id="porcentajePreguntas">

                    0%

                </strong>

            </div>

            <div class="d41-track">

                <span id="barraPreguntas"></span>

            </div>

            <div class="d41-progress-footer"
                 aria-live="polite">

                <span id="contadorPreguntas">

                    0 de 10 preguntas contestadas

                </span>

                <span style="color:#34d399"
                      id="contadorSi">

                    0 Sí

                </span>

                <span style="color:#fb7185"
                      id="contadorNo">

                    0 No

                </span>

            </div>

        </div>

        <form method="POST"
              action="diagnostico.php"
              class="d41-form"
              id="formDiagnostico">

            <input type="hidden"
                   name="csrf"
                   value="<?= eDiagnostico($_SESSION['csrf']) ?>">

            <?php foreach ($preguntas as $i => $pregunta): ?>

                <div class="d41-question"
                     role="group"
                     aria-labelledby="textoPregunta<?= $i ?>">

                    <div class="d41-question-text">

                        <div class="d41-question-icon">

                            <?= iconoDiagnostico($pregunta[3]) ?>

                        </div>

                        <div>

                            <small>

                                <?= str_pad(
                                    (string)($i + 1),
                                    2,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>

                                ·

                                <?= eDiagnostico($pregunta[0]) ?>

                            </small>

                            <strong id="textoPregunta<?= $i ?>">

                                <?= eDiagnostico($pregunta[1]) ?>

                            </strong>

                        </div>

                    </div>

                    <div class="d41-options">

                        <label class="d41-option si">

                            <input type="radio"
                                   name="respuestas[<?= $i ?>]"
                                   value="si"
                                   <?= ($respuestas[$i] ?? '') === 'si'
                                       ? 'checked' : '' ?>
                                   required>

                            <span>

                                ✓ Sí

                            </span>

                        </label>

                        <label class="d41-option no">

                            <input type="radio"
                                   name="respuestas[<?= $i ?>]"
                                   value="no"
                                   <?= ($respuestas[$i] ?? '') === 'no'
                                       ? 'checked' : '' ?>
                                   required>

                            <span>

                                ✕ No

                            </span>

                        </label>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="d41-note">

                <?= iconoDiagnostico('light') ?>

                Cada respuesta afirmativa representa
                10 puntos porcentuales. Todos los
                controles tienen el mismo peso
                en esta evaluación básica.

            </div>

            <div class="d41-actions">

                <button type="button"
                        class="d41-btn d41-secondary"
                        id="limpiarRespuestas">

                    <?= iconoDiagnostico('refresh') ?>

                    Limpiar respuestas

                </button>

                <button type="submit"
                        class="d41-btn"
                        id="realizarDiagnostico">

                    <?= iconoDiagnostico('shield') ?>

                    Realizar diagnóstico

                </button>

            </div>

        </form>

    </section>

    <!-- HISTORIAL -->

    <section class="d41-panel">

        <h2>

            <?= iconoDiagnostico('clock') ?>

            Historial de diagnósticos

        </h2>

        <p class="d41-muted">

            <?= $total ?>

            evaluaciones registradas.

        </p>

        <div class="d41-table-wrap">

            <table class="d41-table">

                <thead>

                    <tr>

                        <th>Evaluación</th>

                        <th>Nivel de seguridad</th>

                        <th>Nivel de riesgo</th>

                        <th>Fecha</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($historial as $fila): ?>

                        <?php

                        $puntuacion = max(
                            0,
                            min(100, (float)$fila['porcentaje'])
                        );

                        ?>

                        <tr>

                            <td>

                                <strong>

                                    DIA-<?= str_pad(
                                        (string)$fila['id_diagnostico'],
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ) ?>

                                </strong>

                            </td>

                            <td>

                                <div class="d41-history-score">

                                    <div class="d41-mini-track">

                                        <span style="width:<?= $puntuacion ?>%">

                                        </span>

                                    </div>

                                    <strong>

                                        <?= $puntuacion ?>%

                                    </strong>

                                </div>

                            </td>

                            <td>

                                <span class="d41-tag"
                                      style="--tag-color:<?= colorDiagnostico($fila['nivel_riesgo']) ?>">

                                    <?= $fila['nivel_riesgo'] === 'Critico'
                                        ? 'Crítico'
                                        : eDiagnostico($fila['nivel_riesgo']) ?>

                                </span>

                            </td>

                            <td>

                                <?= eDiagnostico(
                                    $fila['fecha'] ?? ''
                                ) ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($historial)): ?>

                        <tr>

                            <td colspan="4"
                                class="d41-empty">

                                No hay diagnósticos registrados.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="d41-footer">

        Escudo360 PYME · V4.1 |
        Diagnóstico de ciberseguridad

    </footer>

</div>

</main>

<script>

(function(){

    /* ABRIR CUESTIONARIO */

    const botonNuevo = document.getElementById(
        'nuevoDiagnostico'
    );

    const panel = document.getElementById(
        'panelCuestionario'
    );

    botonNuevo.addEventListener('click', function(){

        panel.hidden = false;

        botonNuevo.setAttribute(
            'aria-expanded',
            'true'
        );

        panel.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    });

    /* PROGRESO */

    const formulario = document.getElementById(
        'formDiagnostico'
    );

    const preguntas = Array.from(
        formulario.querySelectorAll('.d41-question')
    );

    const totalPreguntas = preguntas.length;

    const botonRealizar = document.getElementById(
        'realizarDiagnostico'
    );

    function actualizarProgreso() {

        let respondidas = 0;

        let positivas = 0;

        let negativas = 0;

        preguntas.forEach(function(pregunta){

            const seleccionada =
                pregunta.querySelector('input:checked');

            pregunta.classList.toggle(
                'answered',
                Boolean(seleccionada)
            );

            if (seleccionada) {

                respondidas++;

                if (seleccionada.value === 'si') {

                    positivas++;

                } else {

                    negativas++;
                }
            }
        });

        const progreso = Math.round(
            respondidas / totalPreguntas * 100
        );

        document.getElementById(
            'barraPreguntas'
        ).style.width = progreso + '%';

        document.getElementById(
            'porcentajePreguntas'
        ).textContent = progreso + '%';

        document.getElementById(
            'contadorPreguntas'
        ).textContent =

            respondidas + ' de ' +
            totalPreguntas + ' preguntas contestadas';

        document.getElementById(
            'contadorSi'
        ).textContent = positivas + ' Sí';

        document.getElementById(
            'contadorNo'
        ).textContent = negativas + ' No';

        botonRealizar.disabled =
            respondidas !== totalPreguntas;
    }

    formulario.querySelectorAll(
        'input[type="radio"]'
    ).forEach(function(input){

        input.addEventListener(
            'change',
            actualizarProgreso
        );
    });

    document.getElementById(
        'limpiarRespuestas'
    ).addEventListener('click', function(){

        formulario.querySelectorAll(
            'input[type="radio"]'
        ).forEach(function(input){

            input.checked = false;
        });

        actualizarProgreso();
    });

    formulario.addEventListener(
        'submit',
        function(e){

            if (!formulario.checkValidity()) {

                e.preventDefault();

                formulario.reportValidity();

                return;
            }

            botonRealizar.disabled = true;

            botonRealizar.textContent =
                'Guardando diagnóstico...';
        }
    );

    actualizarProgreso();

    /* GRAFICA DE EVOLUCION */

    const datos = <?= json_encode(
        $datosGrafica,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ) ?>;

    const canvas = document.getElementById(
        'graficaDiagnostico'
    );

    if (!canvas || datos.length === 0) {
        return;
    }

    function dibujarGrafica() {

        const ctx = canvas.getContext('2d');

        if (!ctx) {
            return;
        }

        const ancho = canvas.clientWidth;

        const alto = 210;

        if (ancho < 90) {
            return;
        }

        const escala = window.devicePixelRatio || 1;

        canvas.width = Math.round(ancho * escala);

        canvas.height = Math.round(alto * escala);

        ctx.scale(escala, escala);

        ctx.clearRect(0, 0, ancho, alto);

        const margen = {
            izquierda: 45,
            derecha: 25,
            arriba: 22,
            abajo: 35
        };

        const anchoGrafica =
            ancho - margen.izquierda - margen.derecha;

        const altoGrafica =
            alto - margen.arriba - margen.abajo;

        function posicionY(valor) {

            return margen.arriba +
                altoGrafica * (1 - valor / 100);
        }

        function posicionX(indice) {

            if (datos.length === 1) {

                return margen.izquierda +
                    anchoGrafica / 2;
            }

            return margen.izquierda +
                indice * anchoGrafica / (datos.length - 1);
        }

        /* LINEAS DE REFERENCIA */

        ctx.font = '11px Segoe UI, Arial';

        ctx.textAlign = 'right';

        ctx.textBaseline = 'middle';

        [0, 25, 50, 75, 100].forEach(function(valor){

            const y = posicionY(valor);

            ctx.strokeStyle = '#263b51';

            ctx.lineWidth = 1;

            ctx.beginPath();

            ctx.moveTo(margen.izquierda, y);

            ctx.lineTo(ancho - margen.derecha, y);

            ctx.stroke();

            ctx.fillStyle = '#94a3b8';

            ctx.fillText(
                valor + '%',
                margen.izquierda - 8,
                y
            );
        });

        /* LINEA DEL HISTORIAL */

        if (datos.length > 1) {

            ctx.beginPath();

            datos.forEach(function(dato, i){

                const x = posicionX(i);

                const y = posicionY(dato.porcentaje);

                if (i === 0) {

                    ctx.moveTo(x, y);

                } else {

                    ctx.lineTo(x, y);
                }
            });

            ctx.strokeStyle = '#38bdf8';

            ctx.lineWidth = 2.5;

            ctx.lineJoin = 'round';

            ctx.stroke();
        }

        /* PUNTOS REALES */

        datos.forEach(function(dato, i){

            const x = posicionX(i);

            const y = posicionY(dato.porcentaje);

            ctx.beginPath();

            ctx.arc(x, y, 4.5, 0, Math.PI * 2);

            ctx.fillStyle = '#7dd3fc';

            ctx.fill();

            ctx.textAlign = 'center';

            ctx.font = 'bold 11px Segoe UI, Arial';

            ctx.fillStyle = '#7dd3fc';

            if (
                datos.length <= 5 ||
                i === datos.length - 1
            ) {

                ctx.fillText(
                    dato.porcentaje + '%',
                    x,
                    y - 13
                );
            }

            if (
                datos.length <= 5 ||
                i === 0 ||
                i === datos.length - 1
            ) {

                ctx.font = '10px Segoe UI, Arial';

                ctx.fillStyle = '#94a3b8';

                ctx.fillText(
                    'DIA-' + String(dato.id).padStart(3, '0'),
                    x,
                    alto - 13
                );
            }
        });
    }

    dibujarGrafica();

    if (typeof ResizeObserver !== 'undefined') {

        const observador = new ResizeObserver(
            dibujarGrafica
        );

        observador.observe(canvas);

    } else {

        window.addEventListener(
            'resize',
            dibujarGrafica
        );
    }

})();

</script>

</body>

</html>
