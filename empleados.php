
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

/* ACCESO EXCLUSIVO DEL ADMINISTRADOR */

requerirAdministrador();

$idEmpresa = (int)$_SESSION['id_empresa'];
$idAdmin = (int)$_SESSION['id_usuario'];

$error = '';

$departamentos = [
    'Administracion',
    'TICs',
    'Logistica'
];

function eEmpleado($valor) {

    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoEmpleado($campo) {

    $valor = $_POST[$campo] ?? '';

    return is_string($valor)
        ? trim($valor)
        : '';
}

function regresarEmpleados($mensaje) {

    $_SESSION['mensaje_empleados'] = $mensaje;

    header('Location: empleados.php');
    exit;
}

/* PROCESAR ACCIONES */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = datoEmpleado('accion');

    if (!validarCSRF($_POST['csrf'] ?? null)) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            /* REGISTRAR EMPLEADO */

            if ($accion === 'registrar') {

                $nombre = datoEmpleado('nombre');
                $correo = strtolower(datoEmpleado('correo'));
                $departamento = datoEmpleado('departamento');

                $requiereCodigo =
                    isset($_POST['requiere_codigo']) ? 1 : 0;

                if (
                    $nombre === '' ||
                    strlen($nombre) > 100 ||
                    strlen($correo) > 100 ||
                    !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
                    !in_array(
                        $departamento,
                        $departamentos,
                        true
                    )
                ) {

                    throw new DomainException(
                        'Revisa los datos del empleado.'
                    );
                }

                $consulta = $pdo->prepare(
                    "SELECT id_usuario
                     FROM usuarios
                     WHERE correo = ?
                     LIMIT 1"
                );

                $consulta->execute([$correo]);

                if ($consulta->fetch()) {

                    throw new DomainException(
                        'Este correo ya está registrado.'
                    );
                }

                /* CONTRASENA ALEATORIA TEMPORAL
                   NO SE ENTREGA AL EMPLEADO */

                $password = password_hash(
                    bin2hex(random_bytes(32)),
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios
                    (
                        id_empresa,
                        nombre,
                        correo,
                        contrasena,
                        rol,
                        departamento,
                        activo,
                        cuenta_activada,
                        requiere_codigo
                    )
                    VALUES
                    (?, ?, ?, ?, 'Empleado', ?, 1, 0, ?)"
                );

                $stmt->execute([
                    $idEmpresa,
                    $nombre,
                    $correo,
                    $password,
                    $departamento,
                    $requiereCodigo
                ]);

                regresarEmpleados(
                    'Empleado registrado correctamente.'
                );
            }

            /* ACCIONES SOBRE EMPLEADOS */

            $accionesPermitidas = [
                'generar_codigo',
                'cambiar_estado',
                'revocar',
                'cambiar_autorizacion'
            ];

            if (!in_array(
                $accion,
                $accionesPermitidas,
                true
            )) {

                throw new DomainException(
                    'Acción no permitida.'
                );
            }

            $idEmpleado = (int)datoEmpleado('id_usuario');

            $pdo->beginTransaction();

            /* VERIFICAR QUE PERTENECE A LA EMPRESA */

            $stmt = $pdo->prepare(
                "SELECT *
                 FROM usuarios
                 WHERE id_usuario = ?
                 AND id_empresa = ?
                 AND rol = 'Empleado'
                 FOR UPDATE"
            );

            $stmt->execute([
                $idEmpleado,
                $idEmpresa
            ]);

            $empleado = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$empleado) {

                throw new DomainException(
                    'Empleado no encontrado.'
                );
            }

            /* GENERAR CODIGO */

            if ($accion === 'generar_codigo') {

                if ((int)$empleado['activo'] !== 1) {

                    throw new DomainException(
                        'El empleado está bloqueado.'
                    );
                }

                $tipo =
                    (int)$empleado['cuenta_activada'] === 0
                    ? 'Activacion'
                    : 'Inicio_sesion';

                if (
                    $tipo === 'Inicio_sesion' &&
                    (int)$empleado['requiere_codigo'] !== 1
                ) {

                    throw new DomainException(
                        'Activa primero la autorización por código.'
                    );
                }

                /* CODIGO ALEATORIO DE 12 CARACTERES */

                $codigo = strtoupper(
                    bin2hex(random_bytes(6))
                );

                $codigoHash = password_hash(
                    $codigo,
                    PASSWORD_DEFAULT
                );

                /* REVOCAR CODIGOS ANTERIORES */

                $stmt = $pdo->prepare(
                    "UPDATE codigos_acceso
                     SET revocado = 1
                     WHERE id_usuario = ?
                     AND utilizado = 0
                     AND revocado = 0"
                );

                $stmt->execute([$idEmpleado]);

                /* GUARDAR NUEVO CODIGO */

                $stmt = $pdo->prepare(
                    "INSERT INTO codigos_acceso
                    (
                        id_usuario,
                        generado_por,
                        codigo_hash,
                        tipo,
                        fecha_expiracion
                    )
                    VALUES
                    (
                        ?, ?, ?, ?,
                        DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    )"
                );

                $stmt->execute([
                    $idEmpleado,
                    $idAdmin,
                    $codigoHash,
                    $tipo
                ]);

                $pdo->commit();

                /* MOSTRAR CODIGO UNA SOLA VEZ */

                $_SESSION['codigo_nuevo_empleado'] = [
                    'admin' => $idAdmin,
                    'empresa' => $idEmpresa,
                    'codigo' => $codigo,
                    'nombre' => $empleado['nombre'],
                    'correo' => $empleado['correo'],
                    'tipo' => $tipo
                ];

                regresarEmpleados(
                    'Código generado correctamente.'
                );
            }

            /* BLOQUEAR O DESBLOQUEAR */

            if ($accion === 'cambiar_estado') {

                $nuevoEstado =
                    (int)$empleado['activo'] === 1 ? 0 : 1;

                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET activo = ?
                     WHERE id_usuario = ?
                     AND id_empresa = ?
                     AND rol = 'Empleado'"
                );

                $stmt->execute([
                    $nuevoEstado,
                    $idEmpleado,
                    $idEmpresa
                ]);

                if ($nuevoEstado === 0) {

                    $stmt = $pdo->prepare(
                        "UPDATE codigos_acceso
                         SET revocado = 1
                         WHERE id_usuario = ?
                         AND utilizado = 0"
                    );

                    $stmt->execute([$idEmpleado]);
                }

                $pdo->commit();

                regresarEmpleados(
                    $nuevoEstado === 1
                    ? 'Empleado desbloqueado.'
                    : 'Empleado bloqueado y códigos revocados.'
                );
            }

            /* REVOCAR CODIGOS */

            if ($accion === 'revocar') {

                $stmt = $pdo->prepare(
                    "UPDATE codigos_acceso
                     SET revocado = 1
                     WHERE id_usuario = ?
                     AND utilizado = 0
                     AND revocado = 0"
                );

                $stmt->execute([$idEmpleado]);

                $pdo->commit();

                regresarEmpleados(
                    'Códigos pendientes revocados.'
                );
            }

            /* CAMBIAR AUTORIZACION ADICIONAL */

            if ($accion === 'cambiar_autorizacion') {

                $nuevoValor =
                    (int)$empleado['requiere_codigo'] === 1
                    ? 0 : 1;

                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET requiere_codigo = ?
                     WHERE id_usuario = ?
                     AND id_empresa = ?
                     AND rol = 'Empleado'"
                );

                $stmt->execute([
                    $nuevoValor,
                    $idEmpleado,
                    $idEmpresa
                ]);

                $stmt = $pdo->prepare(
                    "UPDATE codigos_acceso
                     SET revocado = 1
                     WHERE id_usuario = ?
                     AND tipo = 'Inicio_sesion'
                     AND utilizado = 0"
                );

                $stmt->execute([$idEmpleado]);

                $pdo->commit();

                regresarEmpleados(
                    'Autorización de acceso actualizada.'
                );
            }

        } catch (DomainException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'No se pudo completar la operación.';
        }
    }
}

/* MENSAJES TEMPORALES */

$mensaje = $_SESSION['mensaje_empleados'] ?? '';

$codigoNuevo =
    $_SESSION['codigo_nuevo_empleado'] ?? null;

unset(
    $_SESSION['mensaje_empleados'],
    $_SESSION['codigo_nuevo_empleado']
);

if (
    !is_array($codigoNuevo) ||
    (int)($codigoNuevo['admin'] ?? 0) !== $idAdmin ||
    (int)($codigoNuevo['empresa'] ?? 0) !== $idEmpresa
) {
    $codigoNuevo = null;
}

/* CONSULTAR EMPLEADOS */

$stmt = $pdo->prepare(
    "SELECT *
     FROM usuarios
     WHERE id_empresa = ?
     AND rol = 'Empleado'
     ORDER BY id_usuario DESC"
);

$stmt->execute([$idEmpresa]);

$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    "SELECT nombre
     FROM empresas
     WHERE id_empresa = ?"
);

$stmt->execute([$idEmpresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* INDICADORES */

$total = count($empleados);

$activos = 0;
$bloqueados = 0;
$pendientes = 0;

foreach ($empleados as $empleado) {

    if ((int)$empleado['activo'] === 0) {

        $bloqueados++;

    } elseif (
        (int)$empleado['cuenta_activada'] === 0
    ) {

        $pendientes++;

    } else {

        $activos++;
    }
}

/* CODIGOS VIGENTES */

$stmt = $pdo->prepare(
    "SELECT c.id_codigo,
            c.tipo,
            c.fecha_expiracion,
            u.nombre
     FROM codigos_acceso c
     INNER JOIN usuarios u
        ON u.id_usuario = c.id_usuario
     WHERE u.id_empresa = ?
     AND u.rol = 'Empleado'
     AND u.activo = 1
     AND c.utilizado = 0
     AND c.revocado = 0
     AND c.intentos < 5
     AND c.fecha_expiracion > NOW()
     ORDER BY c.id_codigo DESC"
);

$stmt->execute([$idEmpresa]);

$codigos = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Empleados | Escudo360 V4.1</title>

<link rel="stylesheet" href="estilos.css">

<link rel="stylesheet" href="estilos-v4.css">

<style>

body.empleados-v41 {

    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.empleados-v41 .contenido {

    min-height: 100vh;
    background: #080f1d;
}

.emp41 {

    padding: 24px;
    max-width: 1800px;
    margin: auto;
}

.emp41 * {

    box-sizing: border-box;
}

.emp41 [hidden] {

    display: none !important;
}

.emp-top {

    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    margin-bottom: 25px;
    border-bottom: 1px solid #263d58;
}

.emp-brand {

    display: flex;
    align-items: center;
    gap: 12px;
}

.emp-brand img {

    width: 45px;
    height: 45px;
}

.emp-brand strong {

    display: block;
    font-size: 18px;
}

.emp-brand small {

    color: #94a3b8;
    font-size: 12px;
}

.emp-admin {

    padding: 10px 15px;
    border: 1px solid #24618d;
    border-radius: 9px;
    background: #103452;
    color: #7dd3fc;
    font-size: 13px;
}

.emp-heading {

    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.emp-heading h1 {

    margin: 0 0 8px;
    font-size: 32px;
    color: #f8fafc;
}

.emp-heading p,
.emp-muted {

    color: #94a3b8;
    font-size: 13px;
    line-height: 1.6;
}

.emp-metrics {

    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.emp-metric {

    border: 1px solid var(--color);
    border-radius: 13px;
    background: linear-gradient(
        135deg,
        var(--fondo),
        #101b2c
    );
    padding: 20px;
}

.emp-metric small {

    color: #cbd5e1;
    font-size: 13px;
}

.emp-metric strong {

    display: block;
    font-size: 34px;
    color: white;
    margin: 10px 0;
}

.emp-metric span {

    font-size: 12px;
    color: var(--color);
}

.emp-panel {

    background: linear-gradient(
        145deg,
        #102035,
        #0d1828
    );

    border: 1px solid #263d58;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 20px;
    min-width: 0;
}

.emp-panel h2 {

    margin: 0 0 18px;
    font-size: 19px;
    color: #f1f5f9;
}

.emp41 .emp-btn {

    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    width: auto;
    min-height: 42px;
    margin: 0;
    padding: 11px 16px;
    border: 1px solid #2994f4;
    border-radius: 8px;

    background: linear-gradient(
        135deg, #0d8aec, #135ac5
    );

    color: white;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.emp41 .emp-btn:hover {

    filter: brightness(1.15);
}

.emp41 .emp-btn:disabled {

    cursor: not-allowed;
    opacity: .4;
}

.emp41 .emp-secondary {

    background: #17273d;
    border-color: #304b67;
    color: #cbd5e1;
}

.emp41 .emp-danger {

    background: #482333;
    border-color: #fb718550;
    color: #fda4af;
}

.emp41 .emp-green {

    background: #103d36;
    border-color: #34d39955;
    color: #6ee7b7;
}

.emp-fields {

    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.emp41 label {

    display: block;
    color: #cbd5e1;
    font-size: 13px;
    margin-bottom: 8px;
}

.emp41 input:not([type="checkbox"]):not([type="hidden"]),
.emp41 select {

    display: block;
    width: 100%;
    height: 46px;
    padding: 12px 14px !important;
    margin: 0 !important;
    border: 1px solid #30465f;
    border-radius: 8px;
    background: #091525;
    color: #f1f5f9;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    color-scheme: dark;
}

.emp41 input:focus,
.emp41 select:focus {

    border-color: #38bdf8;
    box-shadow: 0 0 0 3px #38bdf815;
}

.emp41 .emp-check {

    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    background: #0a1727;
    border: 1px solid #30465f;
    border-radius: 9px;
    margin-top: 20px;
}

.emp41 .emp-check input {

    width: 19px !important;
    height: 19px !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    flex-shrink: 0;
    accent-color: #0ea5e9;
}

.emp-form-actions {

    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.emp-message {

    background: #103d36;
    color: #6ee7b7;
    border: 1px solid #34d39955;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 9px;
}

.emp-message.error {

    background: #482333;
    border-color: #fb718555;
    color: #fda4af;
}

.emp-code-panel {

    border: 1px solid #24618d;
    background: linear-gradient(
        135deg, #103452, #102035
    );
}

.emp-code {

    text-align: center;
    padding: 20px 10px;
    border: 1px dashed #38bdf8;
    border-radius: 12px;
    background: #091525;
    margin: 20px 0;
}

.emp-code strong {

    display: block;
    font-family: Consolas, monospace;
    font-size: clamp(19px, 3vw, 34px);
    letter-spacing: 3px;
    color: #7dd3fc;
    overflow-wrap: anywhere;
    margin-bottom: 12px;
    user-select: all;
}

.emp-code small {

    color: #94a3b8;
}

.emp-actions {

    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.emp-actions form {

    display: inline-flex;
    width: auto !important;
    padding: 0 !important;
    margin: 0 !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
}

.emp-search {

    display: flex;
    align-items: center;
    background: #091525;
    border: 1px solid #30465f;
    border-radius: 8px;
    padding: 0 14px;
    margin-bottom: 20px;
    gap: 10px;
}

.emp-search svg {

    flex-shrink: 0;
    color: #94a3b8;
}

.emp41 .emp-search #buscarEmpleado {

    border: 0 !important;
    box-shadow: none !important;
    padding: 12px 0 !important;
    background: transparent !important;
    width: 100%;
    min-width: 0;
}

.emp-table-wrap {

    overflow-x: auto;
}

.emp-table {

    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
    font-size: 13px;
}

.emp-table th {

    padding: 14px 12px;
    background: #091525;
    color: #94a3b8;
    text-align: left;
    border-bottom: 1px solid #30465f;
}

.emp-table td {

    padding: 16px 12px;
    border-bottom: 1px solid #263d58;
    vertical-align: middle;
    color: #e2e8f0;
}

.emp-table tr:hover td {

    background: #17273d;
}

.emp-person {

    display: flex;
    align-items: center;
    gap: 12px;
}

.emp-avatar {

    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    background: #123654;
    color: #38bdf8;
    border: 1px solid #275879;
    border-radius: 10px;
    font-size: 18px;
    font-weight: 600;
}

.emp-person small {

    display: block;
    color: #94a3b8;
    margin-top: 5px;
}

.emp-tag {

    display: inline-block;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.emp-tag.verde {

    color: #6ee7b7;
    background: #103d36;
    border: 1px solid #34d39940;
}

.emp-tag.rojo {

    color: #fda4af;
    background: #482333;
    border: 1px solid #fb718540;
}

.emp-tag.amarillo {

    color: #fcd34d;
    background: #40321c;
    border: 1px solid #fbbf2440;
}

.emp-empty {

    padding: 35px !important;
    text-align: center;
    color: #94a3b8 !important;
}

.emp-footer {

    padding: 20px 0;
    text-align: center;
    font-size: 12px;
    color: #7890aa;
}

@media (max-width: 1200px) {

    .emp-metrics {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {

    .empleados-v41 .contenido {

        margin-left: 0;
        padding-bottom: 100px;
    }

    .emp41 {

        padding: 65px 14px 14px;
    }

    .emp-fields {

        grid-template-columns: 1fr;
    }

    .emp-metric {

        padding: 15px;
    }

    .emp-panel {

        padding: 16px;
    }

    .emp-heading h1 {

        font-size: 26px;
    }

    .emp-heading > button {

        width: 100% !important;
    }
}

</style>

</head>

<body class="empleados-v41">

<?php require __DIR__ . '/menu.php'; ?>

<main class="contenido">

<div class="emp41">

    <!-- CABECERA -->

    <div class="emp-top">

        <div class="emp-brand">

            <img src="logo-v4.svg" alt="Escudo360">

            <div>

                <strong>Gestión de usuarios</strong>

                <small>

                    <?= eEmpleado(
                        $empresa['nombre'] ?? 'Empresa'
                    ) ?>

                </small>

            </div>

        </div>

        <div class="emp-admin">

            🔒 Acceso exclusivo del administrador

        </div>

    </div>

    <div class="emp-heading">

        <div>

            <h1>Gestión de empleados</h1>

            <p>
                Administra usuarios, permisos y códigos
                de acceso empresarial.
            </p>

        </div>

        <button type="button"
                class="emp-btn"
                id="nuevoEmpleado"
                aria-expanded="false">

            + Nuevo empleado

        </button>

    </div>

    <!-- MENSAJES -->

    <?php if ($mensaje !== ''): ?>

        <div class="emp-message" role="status">

            <?= eEmpleado($mensaje) ?>

        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="emp-message error" role="alert">

            <?= eEmpleado($error) ?>

        </div>

    <?php endif; ?>

    <!-- INDICADORES -->

    <section class="emp-metrics">

        <div class="emp-metric"
             style="--color:#38bdf8;--fondo:#0e3555">

            <small>Total de empleados</small>

            <strong><?= $total ?></strong>

            <span>Usuarios registrados</span>

        </div>

        <div class="emp-metric"
             style="--color:#34d399;--fondo:#103d36">

            <small>Cuentas activadas</small>

            <strong><?= $activos ?></strong>

            <span>Empleados habilitados</span>

        </div>

        <div class="emp-metric"
             style="--color:#fbbf24;--fondo:#40321c">

            <small>Pendientes</small>

            <strong><?= $pendientes ?></strong>

            <span>Esperando activación</span>

        </div>

        <div class="emp-metric"
             style="--color:#fb7185;--fondo:#482333">

            <small>Bloqueados</small>

            <strong><?= $bloqueados ?></strong>

            <span>Acceso restringido</span>

        </div>

    </section>

    <!-- CODIGO GENERADO -->

    <?php if ($codigoNuevo !== null): ?>

        <section class="emp-panel emp-code-panel">

            <h2>🔑 Código de acceso generado</h2>

            <p>

                <strong>Empleado:</strong>

                <?= eEmpleado(
                    $codigoNuevo['nombre']
                ) ?>

            </p>

            <p>

                <strong>Correo:</strong>

                <?= eEmpleado(
                    $codigoNuevo['correo']
                ) ?>

            </p>

            <p>

                <strong>Tipo:</strong>

                <?= $codigoNuevo['tipo'] === 'Activacion'
                    ? 'Activación de cuenta'
                    : 'Inicio de sesión' ?>

            </p>

            <div class="emp-code">

                <strong id="codigoGenerado">

                    <?= eEmpleado(
                        $codigoNuevo['codigo']
                    ) ?>

                </strong>

                <small>

                    Vigencia: 15 minutos desde su generación.

                </small>

            </div>

            <div class="emp-actions">

                <button type="button"
                        class="emp-btn"
                        id="copiarCodigo">

                    Copiar código

                </button>

                <button type="button"
                        class="emp-btn emp-green"
                        id="copiarMensaje">

                    Copiar mensaje para empleado

                </button>

            </div>

            <p class="emp-muted" id="avisoCopia">

                Comparte este código únicamente con el
                empleado correspondiente. Por seguridad,
                dejará de mostrarse al actualizar la página.

            </p>

        </section>

    <?php endif; ?>

    <!-- REGISTRAR EMPLEADO -->

    <section class="emp-panel"
             id="formularioEmpleado"
             <?= $error !== '' &&
                 datoEmpleado('accion') === 'registrar'
                 ? '' : 'hidden' ?>>

        <h2>Registrar nuevo empleado</h2>

        <form method="POST" action="empleados.php">

            <input type="hidden"
                   name="csrf"
                   value="<?= eEmpleado($_SESSION['csrf']) ?>">

            <input type="hidden"
                   name="accion"
                   value="registrar">

            <div class="emp-fields">

                <div>

                    <label for="nombreEmpleado">

                        Nombre completo

                    </label>

                    <input type="text"
                           id="nombreEmpleado"
                           name="nombre"
                           placeholder="Juan Pérez"
                           maxlength="100"
                           required>

                </div>

                <div>

                    <label for="correoEmpleado">

                        Correo electrónico

                    </label>

                    <input type="email"
                           id="correoEmpleado"
                           name="correo"
                           placeholder="empleado@empresa.com"
                           maxlength="100"
                           required>

                </div>

                <div>

                    <label for="departamentoEmpleado">

                        Departamento

                    </label>

                    <select name="departamento"
                            id="departamentoEmpleado"
                            required>

                        <option value="">

                            Seleccionar departamento

                        </option>

                        <option value="Administracion">

                            Administración

                        </option>

                        <option value="TICs">

                            TICs

                        </option>

                        <option value="Logistica">

                            Logística

                        </option>

                    </select>

                </div>

                <div>

                    <label>Rol asignado</label>

                    <input type="text"
                           value="Empleado"
                           readonly>

                </div>

            </div>

            <label class="emp-check">

                <input type="checkbox"
                       name="requiere_codigo"
                       value="1">

                <span>

                    <strong>
                        Requerir código en cada inicio de sesión
                    </strong>

                    <br>

                    <small>

                        El empleado necesitará autorización
                        adicional del administrador.

                    </small>

                </span>

            </label>

            <div class="emp-form-actions">

                <button type="button"
                        class="emp-btn emp-secondary"
                        id="cancelarEmpleado">

                    Cancelar

                </button>

                <button type="submit" class="emp-btn">

                    Registrar empleado

                </button>

            </div>

        </form>

    </section>

    <!-- LISTA DE EMPLEADOS -->

    <section class="emp-panel">

        <h2>Directorio de empleados</h2>

        <div class="emp-search">

            <svg width="20"
                 height="20"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2">

                <circle cx="10" cy="10" r="6"/>

                <path d="m15 15 6 6"/>

            </svg>

            <input type="search"
                   id="buscarEmpleado"
                   aria-label="Buscar empleados"
                   placeholder="Buscar empleado, correo o departamento...">

        </div>

        <div class="emp-table-wrap">

            <table class="emp-table">

                <thead>

                    <tr>

                        <th>Empleado</th>
                        <th>Departamento</th>
                        <th>Estado</th>
                        <th>Autorización</th>
                        <th>Acciones</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($empleados as $empleado): ?>

                    <?php

                    $habilitado =
                        (int)$empleado['activo'] === 1;

                    $activado =
                        (int)$empleado['cuenta_activada'] === 1;

                    $requiere =
                        (int)$empleado['requiere_codigo'] === 1;

                    ?>

                    <tr class="fila-empleado"
                        data-busqueda="<?= eEmpleado(
                            $empleado['nombre'] . ' ' .
                            $empleado['correo'] . ' ' .
                            $empleado['departamento']
                        ) ?>">

                        <td>

                            <div class="emp-person">

                                <div class="emp-avatar">

                                    <?= eEmpleado(
                                        mb_strtoupper(
                                            mb_substr(
                                                $empleado['nombre'],
                                                0,
                                                1
                                            )
                                        )
                                    ) ?>

                                </div>

                                <div>

                                    <strong>

                                        <?= eEmpleado(
                                            $empleado['nombre']
                                        ) ?>

                                    </strong>

                                    <small>

                                        <?= eEmpleado(
                                            $empleado['correo']
                                        ) ?>

                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <?= eEmpleado(
                                $empleado['departamento']
                            ) ?>

                        </td>

                        <td>

                            <?php if (!$habilitado): ?>

                                <span class="emp-tag rojo">

                                    Bloqueado

                                </span>

                            <?php elseif (!$activado): ?>

                                <span class="emp-tag amarillo">

                                    Pendiente

                                </span>

                            <?php else: ?>

                                <span class="emp-tag verde">

                                    Activo

                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?= $requiere
                                ? 'Código obligatorio'
                                : 'Acceso habitual' ?>

                        </td>

                        <td>

                            <div class="emp-actions">

                                <!-- GENERAR CODIGO -->

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= eEmpleado($_SESSION['csrf']) ?>">

                                    <input type="hidden"
                                           name="id_usuario"
                                           value="<?= (int)$empleado['id_usuario'] ?>">

                                    <input type="hidden"
                                           name="accion"
                                           value="generar_codigo">

                                    <button type="submit"
                                            class="emp-btn"
                                            <?= !$habilitado ||
                                                ($activado && !$requiere)
                                                ? 'disabled' : '' ?>>

                                        Generar código

                                    </button>

                                </form>

                                <!-- BLOQUEAR -->

                                <form method="POST"
                                      onsubmit="return confirm('¿Cambiar el estado de esta cuenta?')">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= eEmpleado($_SESSION['csrf']) ?>">

                                    <input type="hidden"
                                           name="id_usuario"
                                           value="<?= (int)$empleado['id_usuario'] ?>">

                                    <input type="hidden"
                                           name="accion"
                                           value="cambiar_estado">

                                    <button type="submit"
                                            class="emp-btn <?= $habilitado
                                                ? 'emp-danger'
                                                : 'emp-green' ?>">

                                        <?= $habilitado
                                            ? 'Bloquear'
                                            : 'Desbloquear' ?>

                                    </button>

                                </form>

                                <!-- REVOCAR -->

                                <form method="POST"
                                      onsubmit="return confirm('¿Revocar los códigos pendientes de este empleado?')">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= eEmpleado($_SESSION['csrf']) ?>">

                                    <input type="hidden"
                                           name="id_usuario"
                                           value="<?= (int)$empleado['id_usuario'] ?>">

                                    <input type="hidden"
                                           name="accion"
                                           value="revocar">

                                    <button type="submit"
                                            class="emp-btn emp-secondary">

                                        Revocar

                                    </button>

                                </form>

                                <!-- AUTORIZACION -->

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= eEmpleado($_SESSION['csrf']) ?>">

                                    <input type="hidden"
                                           name="id_usuario"
                                           value="<?= (int)$empleado['id_usuario'] ?>">

                                    <input type="hidden"
                                           name="accion"
                                           value="cambiar_autorizacion">

                                    <button type="submit"
                                            class="emp-btn emp-secondary">

                                        <?= $requiere
                                            ? 'Quitar código obligatorio'
                                            : 'Exigir código' ?>

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <tr id="sinEmpleados"
                    <?= $total > 0 ? 'hidden' : '' ?>>

                    <td colspan="5" class="emp-empty">

                        <?= $total === 0
                            ? 'Todavía no hay empleados registrados.'
                            : 'No se encontraron empleados.' ?>

                    </td>

                </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- CODIGOS VIGENTES -->

    <section class="emp-panel">

        <h2>Códigos de acceso vigentes</h2>

        <p class="emp-muted">

            <?= count($codigos) ?>

            códigos disponibles según su vigencia y estado.

        </p>

        <div class="emp-table-wrap">

            <table class="emp-table"
                   style="min-width:500px">

                <thead>

                    <tr>

                        <th>Empleado</th>
                        <th>Tipo</th>
                        <th>Expiración</th>
                        <th>Estado</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($codigos as $codigo): ?>

                    <tr>

                        <td>

                            <?= eEmpleado($codigo['nombre']) ?>

                        </td>

                        <td>

                            <?= $codigo['tipo'] === 'Activacion'
                                ? 'Activación'
                                : 'Inicio de sesión' ?>

                        </td>

                        <td>

                            <?= eEmpleado(
                                $codigo['fecha_expiracion']
                            ) ?>

                        </td>

                        <td>

                            <span class="emp-tag verde">

                                Vigente

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($codigos)): ?>

                    <tr>

                        <td colspan="4" class="emp-empty">

                            No hay códigos vigentes.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <div class="emp-footer">

        Escudo360 PYME · V4.1 |
        Gestión de empleados y accesos

    </div>

</div>

</main>

<script>

const formularioEmpleado =
    document.getElementById('formularioEmpleado');

const botonNuevo =
    document.getElementById('nuevoEmpleado');

botonNuevo.addEventListener('click', function(){

    formularioEmpleado.hidden =
        !formularioEmpleado.hidden;

    botonNuevo.setAttribute(
        'aria-expanded',
        String(!formularioEmpleado.hidden)
    );

    if (!formularioEmpleado.hidden) {

        formularioEmpleado.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });

        document.getElementById(
            'nombreEmpleado'
        ).focus();
    }
});

document.getElementById(
    'cancelarEmpleado'
).addEventListener('click', function(){

    formularioEmpleado.hidden = true;

    botonNuevo.setAttribute(
        'aria-expanded',
        'false'
    );

    botonNuevo.focus();
});

/* BUSCADOR */

function normalizarEmpleado(texto) {

    return String(texto || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

document.getElementById(
    'buscarEmpleado'
).addEventListener('input', function(){

    const texto = normalizarEmpleado(this.value);

    let visibles = 0;

    document.querySelectorAll(
        '.fila-empleado'
    ).forEach(function(fila){

        const coincide = normalizarEmpleado(
            fila.dataset.busqueda
        ).includes(texto);

        fila.hidden = !coincide;

        if (coincide) {
            visibles++;
        }
    });

    document.getElementById(
        'sinEmpleados'
    ).hidden = visibles !== 0;
});

/* COPIAR CODIGOS */

const botonCopiar =
    document.getElementById('copiarCodigo');

const botonMensaje =
    document.getElementById('copiarMensaje');

async function copiarTextoEmpleado(texto) {

    try {

        await navigator.clipboard.writeText(texto);

        document.getElementById(
            'avisoCopia'
        ).textContent =
            'Texto copiado correctamente.';

    } catch (error) {

        window.prompt(
            'Copia este texto manualmente:',
            texto
        );
    }
}

if (botonCopiar) {

    botonCopiar.addEventListener('click', function(){

        const codigo = document.getElementById(
            'codigoGenerado'
        ).textContent.trim();

        copiarTextoEmpleado(codigo);
    });
}

<?php if ($codigoNuevo !== null): ?>

const datosCodigo = <?= json_encode(
    $codigoNuevo,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?>;

if (botonMensaje) {

    botonMensaje.addEventListener('click', function(){

        const mensaje =
            'Hola ' + datosCodigo.nombre + '.\n\n' +
            'Escudo360 PYME\n' +
            'Correo: ' + datosCodigo.correo + '\n' +
            'Tu código de acceso es: ' +
            datosCodigo.codigo + '\n\n' +
            'Vigencia: 15 minutos desde su generación.\n' +
            'No compartas este código con otras personas.';

        copiarTextoEmpleado(mensaje);
    });
}

<?php endif; ?>

</script>

</body>
</html>
