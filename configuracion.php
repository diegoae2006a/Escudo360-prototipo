
<?php

require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/conexion.php';

$id_usuario = (int)$_SESSION['id_usuario'];
$id_empresa = (int)$_SESSION['id_empresa'];

$error = '';

function eConfig($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoConfig($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

/* CONSULTAR USUARIO */

$stmt = $pdo->prepare(
    'SELECT * FROM usuarios
     WHERE id_usuario = ?
     AND id_empresa = ?'
);

$stmt->execute([
    $id_usuario,
    $id_empresa
]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    http_response_code(403);
    exit('Usuario no encontrado.');
}

$esAdmin = $usuario['rol'] === 'Administrador';

/* PROCESAR OPERACIONES */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = datoConfig('accion');

    if (
        !is_string($_POST['csrf'] ?? null) ||
        !hash_equals(
            $_SESSION['csrf'],
            $_POST['csrf']
        )
    ) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            /* PERFIL Y CONTRASEÑA */

            if (
                $accion === 'perfil' ||
                $accion === 'contrasena'
            ) {

                $actual = $_POST['actual'] ?? '';

                if (
                    !is_string($actual) ||
                    !password_verify(
                        $actual,
                        $usuario['contrasena']
                    )
                ) {

                    $error =
                        'Contraseña actual incorrecta.';

                } elseif ($accion === 'perfil') {

                    $nombre = datoConfig('nombre');
                    $correo = datoConfig('correo');

                    if (
                        $nombre === '' ||
                        mb_strlen($nombre) > 100 ||
                        mb_strlen($correo) > 100 ||
                        !filter_var(
                            $correo,
                            FILTER_VALIDATE_EMAIL
                        )
                    ) {

                        $error =
                            'Revisa los datos ingresados.';

                    } else {

                        $stmt = $pdo->prepare(
                            'SELECT COUNT(*) FROM usuarios
                             WHERE correo = ?
                             AND id_usuario != ?'
                        );

                        $stmt->execute([
                            $correo,
                            $id_usuario
                        ]);

                        if ($stmt->fetchColumn()) {

                            $error =
                                'El correo ya está registrado.';

                        } else {

                            $stmt = $pdo->prepare(
                                'UPDATE usuarios
                                 SET nombre = ?, correo = ?
                                 WHERE id_usuario = ?
                                 AND id_empresa = ?'
                            );

                            $stmt->execute([
                                $nombre,
                                $correo,
                                $id_usuario,
                                $id_empresa
                            ]);

                            $_SESSION['nombre'] =
                                $nombre;

                            $_SESSION['mensaje_config'] =
                                'Perfil actualizado correctamente.';

                            header(
                                'Location: configuracion.php'
                            );

                            exit;
                        }
                    }

                } else {

                    $nueva = $_POST['nueva'] ?? '';

                    $confirmar =
                        $_POST['confirmar'] ?? '';

                    if (
                        !is_string($nueva) ||
                        strlen($nueva) < 12 ||
                        strlen($nueva) > 72 ||
                        strpos($nueva, "\0") !== false
                    ) {

                        $error =
                            'La contraseña debe tener entre 12 y 72 bytes válidos.';

                    } elseif ($nueva !== $confirmar) {

                        $error =
                            'Las contraseñas no coinciden.';

                    } elseif ($nueva === $actual) {

                        $error =
                            'Utiliza una contraseña diferente.';

                    } else {

                        $hash = password_hash(
                            $nueva,
                            PASSWORD_DEFAULT
                        );

                        $stmt = $pdo->prepare(
                            'UPDATE usuarios
                             SET contrasena = ?
                             WHERE id_usuario = ?
                             AND id_empresa = ?'
                        );

                        $stmt->execute([
                            $hash,
                            $id_usuario,
                            $id_empresa
                        ]);

                        session_regenerate_id(true);

                        $_SESSION = [];

                        if (ini_get('session.use_cookies')) {

                            $params =
                                session_get_cookie_params();

                            setcookie(
                                session_name(),
                                '',
                                time() - 42000,
                                $params['path'],
                                $params['domain'],
                                $params['secure'],
                                $params['httponly']
                            );
                        }

                        session_destroy();

                        header('Location: login.php');

                        exit;
                    }
                }

            /* INFORMACION EMPRESARIAL */

            } elseif ($accion === 'empresa') {

                if (!$esAdmin) {

                    http_response_code(403);

                    $error = 'No tienes permisos.';

                } else {

                    $nombre = datoConfig('empresa');

                    $giro = datoConfig('giro');

                    $correo = datoConfig(
                        'correo_empresa'
                    );

                    $telefono = datoConfig('telefono');

                    if (
                        $nombre === '' ||
                        mb_strlen($nombre) > 100 ||
                        mb_strlen($giro) > 100 ||
                        mb_strlen($correo) > 100 ||
                        mb_strlen($telefono) > 20 ||
                        (
                            $correo !== '' &&
                            !filter_var(
                                $correo,
                                FILTER_VALIDATE_EMAIL
                            )
                        )
                    ) {

                        $error =
                            'Revisa los datos de la empresa.';

                    } else {

                        $stmt = $pdo->prepare(
                            'UPDATE empresas
                             SET nombre = ?,
                                 giro = ?,
                                 correo = ?,
                                 telefono = ?
                             WHERE id_empresa = ?'
                        );

                        $stmt->execute([
                            $nombre,
                            $giro,
                            $correo,
                            $telefono,
                            $id_empresa
                        ]);

                        $_SESSION['mensaje_config'] =
                            'Empresa actualizada correctamente.';

                        header(
                            'Location: configuracion.php'
                        );

                        exit;
                    }
                }

            } else {

                $error = 'Operación no válida.';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error =
                'No se pudieron guardar los cambios.';
        }
    }
}

/* CONSULTAR EMPRESA */

$stmt = $pdo->prepare(
    'SELECT * FROM empresas
     WHERE id_empresa = ?'
);

$stmt->execute([$id_empresa]);

$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

/* MENSAJES */

$mensaje = $_SESSION['mensaje_config'] ?? '';

unset($_SESSION['mensaje_config']);

/* INFORMACION DE LA CUENTA */

$inicial = mb_strtoupper(
    mb_substr($usuario['nombre'], 0, 1)
);

$activo = (int)($usuario['activo'] ?? 1) === 1;

$activado =
    (int)($usuario['cuenta_activada'] ?? 1) === 1;

$requiereCodigo =
    (int)($usuario['requiere_codigo'] ?? 0) === 1;

/* ESTADISTICAS ADMINISTRADOR */

$totalEmpleados = 0;
$empleadosActivos = 0;

if ($esAdmin) {

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM usuarios
         WHERE id_empresa = ?
         AND rol = 'Empleado'"
    );

    $stmt->execute([$id_empresa]);

    $totalEmpleados = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM usuarios
         WHERE id_empresa = ?
         AND rol = 'Empleado'
         AND activo = 1
         AND cuenta_activada = 1"
    );

    $stmt->execute([$id_empresa]);

    $empleadosActivos =
        (int)$stmt->fetchColumn();
}

/* ICONOS SVG */

function iconoConfig($nombre) {

    $iconos = [

        'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/>',

        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'shield' => '<path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/><path d="m8 12 3 3 5-6"/>',

        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 6h1m4 0h1M9 10h1m4 0h1M9 14h1m4 0h1M10 22v-4h4v4"/>',

        'users' => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a4 4 0 0 1 0 8M18 15a6 6 0 0 1 4 6"/>',

        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',

        'key' => '<circle cx="8" cy="15" r="5"/><path d="m12 11 9-9M17 6l3 3M14 9l3 3"/>',

        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="8"/>',

        'logout' => '<path d="M10 3H3v18h7M8 12h13m-5-5 5 5-5 5"/>',

        'save' => '<path d="M3 3h15l3 3v15H3zM7 3v7h10V3M7 21v-7h10v7"/>',

        'arrow' => '<path d="M4 12h16m-6-6 6 6-6 6"/>',

        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="24" height="24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos['settings'])
        . '</svg>';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Configuración | Escudo360 V4.1</title>

<link rel="stylesheet"
      href="estilos.css?v=<?= filemtime(__DIR__.'/estilos.css') ?>">

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

body.configuracion-v41 {

    background: #080f1d;
    color: #f1f5f9;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.configuracion-v41 .contenido {

    min-height: 100vh;

    background:
        radial-gradient(
            ellipse at 80% 0%,
            #0d284950,
            transparent 45%
        ),
        #080f1d;
}

.c41 {

    max-width: 1800px;

    padding: 22px;

    margin: auto;
}

.c41 * {

    box-sizing: border-box;
}

/* CABECERA */

.c41-top {

    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;

    gap: 15px;

    padding-bottom: 20px;
    margin-bottom: 25px;

    border-bottom: 1px solid #263d58;
}

.c41-brand {

    display: flex;
    align-items: center;

    gap: 12px;
}

.c41-brand img {

    width: 45px;
    height: 45px;
}

.c41-brand strong {

    display: block;

    font-size: 18px;
}

.c41-brand small {

    color: #94a3b8;

    font-size: 12px;
}

.c41-role {

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 12px 17px;

    border: 1px solid #254668;

    background: #102139;

    color: #7dd3fc;

    border-radius: 10px;

    font-size: 13px;
}

.c41-heading {

    margin-bottom: 25px;
}

.c41-heading h1 {

    color: #f8fafc;

    font-size: clamp(25px, 3vw, 35px);

    margin: 0 0 8px;
}

.c41-muted,
.c41-heading p {

    color: #94a3b8;

    font-size: 13px;

    line-height: 1.6;
}

/* PERFIL PRINCIPAL */

.c41-profile {

    display: flex;

    align-items: center;

    flex-wrap: wrap;

    gap: 25px;

    padding: 25px;

    background: linear-gradient(
        120deg,
        #103452,
        #101e32
    );

    border: 1px solid #28608a;

    border-radius: 14px;

    margin-bottom: 20px;
}

.c41-avatar {

    display: grid;

    place-items: center;

    width: 90px;
    height: 90px;

    flex-shrink: 0;

    border-radius: 50%;

    background: linear-gradient(
        135deg,
        #0ea5e9,
        #1d4ed8
    );

    color: white;

    border: 3px solid #7dd3fc60;

    font-size: 37px;

    font-weight: bold;
}

.c41-profile-info {

    flex: 1;

    min-width: 180px;
}

.c41-profile-info h2 {

    margin: 0 0 8px;

    font-size: 25px;
}

.c41-profile-info p {

    color: #a8bfd6;

    font-size: 14px;

    margin: 5px 0;

    overflow-wrap: anywhere;
}

.c41-profile-tags {

    display: flex;

    gap: 8px;

    flex-wrap: wrap;

    margin-top: 12px;
}

/* ETIQUETAS */

.c41-tag {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    font-size: 12px;

    font-weight: 600;

    padding: 7px 10px;

    border-radius: 6px;

    background: #103452;

    color: #7dd3fc;

    border: 1px solid #24618d;
}

.c41-tag.verde {

    background: #103d36;

    color: #6ee7b7;

    border-color: #34d39955;
}

.c41-tag.rojo {

    background: #482333;

    color: #fda4af;

    border-color: #fb718555;
}

.c41-tag.amarillo {

    background: #40321c;

    color: #fcd34d;

    border-color: #fbbf2455;
}

/* PANELES */

.c41-grid {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 18px;
}

.c41-panel {

    min-width: 0;

    padding: 22px;

    margin-bottom: 18px;

    border: 1px solid #263d58;

    border-radius: 13px;

    background: linear-gradient(
        145deg,
        #102035,
        #0d1828
    );
}

.c41-panel h2 {

    display: flex;

    align-items: center;

    gap: 10px;

    font-size: 19px;

    margin: 0 0 10px;
}

.c41-panel h2 svg {

    flex-shrink: 0;

    color: #38bdf8;
}

.c41-section-description {

    color: #94a3b8;

    font-size: 13px;

    line-height: 1.6;

    margin: 0 0 22px;
}

/* FORMULARIOS */

.c41 .c41-form {

    width: 100%;

    padding: 0;

    margin: 0;

    border: 0;

    box-shadow: none;

    background: transparent;
}

.c41-fields {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 18px;
}

.c41-field {

    min-width: 0;

    margin-bottom: 16px;
}

.c41 label {

    display: block;

    color: #cbd5e1;

    font-size: 13px;

    margin-bottom: 8px;
}

.c41 input:not([type="hidden"]) {

    display: block;

    width: 100%;

    min-width: 0;

    min-height: 46px;

    padding: 12px 13px !important;

    margin: 0 !important;

    border-radius: 9px;

    border: 1px solid #30465f;

    background: #091525;

    color: #e2e8f0;

    font-family: inherit;

    font-size: 13px;

    outline: none;
}

.c41 input:focus {

    border-color: #38bdf8;

    box-shadow: 0 0 0 3px #38bdf815;
}

.c41 input[readonly] {

    background: #17273d;

    color: #94a3b8;

    cursor: not-allowed;
}

.c41-password {

    position: relative;
}

.c41 .c41-password input {

    padding-right: 48px !important;
}

.c41 .c41-eye {

    position: absolute;

    top: 50%;

    right: 10px;

    transform: translateY(-50%);

    display: grid;

    place-items: center;

    width: 32px;

    height: 32px;

    padding: 4px;

    margin: 0;

    background: transparent;

    color: #94a3b8;

    border: 0;

    cursor: pointer;
}

.c41-eye svg {

    width: 20px;

    height: 20px;
}

/* BOTONES */

.c41 .c41-btn {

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

    font-family: inherit;

    font-size: 13px;

    font-weight: 600;

    cursor: pointer;

    text-decoration: none;
}

.c41 .c41-btn svg {

    width: 19px;

    height: 19px;
}

.c41 .c41-btn:hover {

    filter: brightness(1.15);
}

.c41 .c41-secondary {

    background: #17273d;

    color: #cbd5e1;

    border-color: #304b67;
}

.c41 .c41-danger {

    background: #482333;

    color: #fda4af;

    border-color: #fb718555;
}

.c41-actions {

    display: flex;

    justify-content: flex-end;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 20px;
}

/* CONTRASEÑA */

.c41-password-rules {

    padding: 13px;

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 9px;

    margin-bottom: 14px;
}

.c41-rule {

    display: flex;

    align-items: center;

    gap: 8px;

    margin: 7px 0;

    color: #94a3b8;

    font-size: 12px;
}

.c41-rule.valid {

    color: #34d399;
}

.c41-rule span {

    font-size: 15px;
}

.c41-match {

    margin: 8px 0;

    font-size: 12px;

    color: #94a3b8;
}

/* SEGURIDAD */

.c41-security-row {

    display: flex;

    align-items: center;

    gap: 13px;

    padding: 16px 0;

    border-bottom: 1px solid #263d58;
}

.c41-security-row:last-child {

    border-bottom: 0;
}

.c41-security-icon {

    display: grid;

    place-items: center;

    width: 42px;

    height: 42px;

    background: #103452;

    color: #38bdf8;

    border-radius: 9px;

    flex-shrink: 0;
}

.c41-security-text {

    flex: 1;

    min-width: 0;
}

.c41-security-text strong {

    display: block;

    font-size: 13px;
}

.c41-security-text small {

    display: block;

    color: #94a3b8;

    font-size: 11px;

    line-height: 1.5;

    margin-top: 5px;
}

/* ESTADISTICAS */

.c41-stats {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;

    margin: 18px 0;
}

.c41-stat {

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 10px;

    padding: 18px;
}

.c41-stat small {

    display: block;

    color: #94a3b8;

    font-size: 12px;
}

.c41-stat strong {

    display: block;

    margin-top: 7px;

    color: #38bdf8;

    font-size: 30px;
}

/* MENSAJES */

.c41-message {

    padding: 15px;

    margin-bottom: 18px;

    border-radius: 9px;

    border: 1px solid #34d39955;

    background: #103d36;

    color: #6ee7b7;
}

.c41-message.error {

    background: #482333;

    color: #fda4af;

    border-color: #fb718555;
}

.c41-note {

    background: #103452;

    border: 1px solid #24618d;

    border-radius: 9px;

    padding: 14px;

    color: #a9c9e6;

    line-height: 1.6;

    font-size: 12px;

    margin-top: 15px;
}

/* INFORMACION DEL SISTEMA */

.c41-system {

    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 12px;

    margin-top: 20px;
}

.c41-system-item {

    padding: 15px;

    background: #091525;

    border: 1px solid #30465f;

    border-radius: 9px;
}

.c41-system-item small {

    display: block;

    color: #94a3b8;

    font-size: 12px;

    margin-bottom: 7px;
}

.c41-system-item strong {

    font-size: 14px;
}

.c41-footer {

    padding: 20px 0;

    text-align: center;

    color: #7890aa;

    font-size: 12px;
}

/* ANIMACIONES */

@keyframes entradaC41 {

    from {

        opacity: 0;

        transform: translateY(7px);
    }

    to {

        opacity: 1;

        transform: translateY(0);
    }
}

.c41-panel,
.c41-profile {

    animation: entradaC41 .35s ease both;
}

@media (prefers-reduced-motion: reduce) {

    .c41-panel,
    .c41-profile {

        animation: none;
    }
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .c41-grid {

        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {

    .configuracion-v41 .contenido {

        margin-left: 0;

        padding-bottom: 100px;
    }

    .c41 {

        padding: 65px 14px 14px;
    }

    .c41-panel {

        padding: 16px;
    }

    .c41-fields,
    .c41-system {

        grid-template-columns: 1fr;
    }

    .c41-profile {

        padding: 18px;

        gap: 15px;
    }

    .c41-avatar {

        width: 65px;

        height: 65px;

        font-size: 27px;
    }

    .c41-security-row {

        flex-wrap: wrap;
    }

    .c41-actions .c41-btn {

        width: 100%;
    }
}

</style>

</head>

<body class="configuracion-v41">

<?php require __DIR__.'/menu.php'; ?>

<main class="contenido">

<div class="c41">

    <!-- CABECERA -->

    <div class="c41-top">

        <div class="c41-brand">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div>

                <strong>

                    Gestión de ciberseguridad

                </strong>

                <small>

                    Administración y configuración

                </small>

            </div>

        </div>

        <div class="c41-role">

            <?= iconoConfig('shield') ?>

            <?= eConfig($usuario['rol']) ?>

        </div>

    </div>

    <div class="c41-heading">

        <h1>Configuración</h1>

        <p>

            Administra tu perfil, la seguridad
            de tu cuenta y la información empresarial.

        </p>

    </div>

    <!-- MENSAJES -->

    <?php if ($error !== ''): ?>

        <div class="c41-message error"
             role="alert">

            <?= eConfig($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($mensaje !== ''): ?>

        <div class="c41-message"
             role="status">

            <?= eConfig($mensaje) ?>

        </div>

    <?php endif; ?>

    <!-- PERFIL PRINCIPAL -->

    <section class="c41-profile">

        <div class="c41-avatar">

            <?= eConfig($inicial) ?>

        </div>

        <div class="c41-profile-info">

            <h2>

                <?= eConfig($usuario['nombre']) ?>

            </h2>

            <p>

                <?= eConfig($usuario['correo']) ?>

            </p>

            <p>

                <?= eConfig(
                    $empresa['nombre'] ?? 'Empresa'
                ) ?>

            </p>

            <div class="c41-profile-tags">

                <span class="c41-tag">

                    <?= eConfig($usuario['rol']) ?>

                </span>

                <span class="c41-tag <?= $activo
                    ? 'verde' : 'rojo' ?>">

                    <?= $activo
                        ? 'Cuenta habilitada'
                        : 'Cuenta bloqueada' ?>

                </span>

                <?php if (
                    !empty($usuario['departamento'])
                ): ?>

                    <span class="c41-tag">

                        <?= eConfig(
                            $usuario['departamento']
                        ) ?>

                    </span>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <!-- PERFIL Y CONTRASEÑA -->

    <div class="c41-grid">

        <section class="c41-panel">

            <h2>

                <?= iconoConfig('user') ?>

                Información personal

            </h2>

            <p class="c41-section-description">

                Actualiza los datos asociados
                a tu cuenta.

            </p>

            <form method="POST"
                  action="configuracion.php"
                  class="c41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= eConfig($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="perfil">

                <div class="c41-field">

                    <label for="nombre">

                        Nombre del usuario

                    </label>

                    <input type="text"
                           id="nombre"
                           name="nombre"
                           maxlength="100"
                           value="<?= eConfig($usuario['nombre']) ?>"
                           required>

                </div>

                <div class="c41-field">

                    <label for="correo">

                        Correo electrónico

                    </label>

                    <input type="email"
                           id="correo"
                           name="correo"
                           maxlength="100"
                           value="<?= eConfig($usuario['correo']) ?>"
                           required>

                </div>

                <div class="c41-field">

                    <label for="rol">

                        Rol de acceso

                    </label>

                    <input id="rol"
                           value="<?= eConfig($usuario['rol']) ?>"
                           readonly>

                </div>

                <div class="c41-field">

                    <label for="actualPerfil">

                        Confirma tu contraseña actual

                    </label>

                    <div class="c41-password">

                        <input type="password"
                               id="actualPerfil"
                               name="actual"
                               autocomplete="current-password"
                               placeholder="Contraseña actual"
                               required>

                        <button type="button"
                                class="c41-eye"
                                data-password="actualPerfil"
                                aria-label="Mostrar contraseña">

                            <?= iconoConfig('eye') ?>

                        </button>

                    </div>

                </div>

                <div class="c41-actions">

                    <button type="submit"
                            class="c41-btn">

                        <?= iconoConfig('save') ?>

                        Guardar perfil

                    </button>

                </div>

            </form>

        </section>

        <!-- CAMBIAR CONTRASEÑA -->

        <section class="c41-panel">

            <h2>

                <?= iconoConfig('lock') ?>

                Cambiar contraseña

            </h2>

            <p class="c41-section-description">

                Protege tu cuenta utilizando
                una contraseña segura y única.

            </p>

            <form method="POST"
                  action="configuracion.php"
                  class="c41-form"
                  id="formContrasena">

                <input type="hidden"
                       name="csrf"
                       value="<?= eConfig($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="contrasena">

                <div class="c41-field">

                    <label for="actual">

                        Contraseña actual

                    </label>

                    <div class="c41-password">

                        <input type="password"
                               id="actual"
                               name="actual"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="c41-eye"
                                data-password="actual"
                                aria-label="Mostrar contraseña">

                            <?= iconoConfig('eye') ?>

                        </button>

                    </div>

                </div>

                <div class="c41-field">

                    <label for="nueva">

                        Nueva contraseña

                    </label>

                    <div class="c41-password">

                        <input type="password"
                               id="nueva"
                               name="nueva"
                               minlength="12"
                               maxlength="72"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="c41-eye"
                                data-password="nueva"
                                aria-label="Mostrar contraseña">

                            <?= iconoConfig('eye') ?>

                        </button>

                    </div>

                </div>

                <div class="c41-password-rules">

                    <div class="c41-rule"
                         id="reglaLongitud">

                        <span>○</span>

                        Entre 12 y 72 bytes válidos

                    </div>

                    <div class="c41-rule"
                         id="reglaDiferente">

                        <span>○</span>

                        Diferente de la contraseña actual

                    </div>

                    <p class="c41-muted">

                        Evita contraseñas reutilizadas
                        o fáciles de adivinar.

                    </p>

                </div>

                <div class="c41-field">

                    <label for="confirmar">

                        Confirmar nueva contraseña

                    </label>

                    <div class="c41-password">

                        <input type="password"
                               id="confirmar"
                               name="confirmar"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="c41-eye"
                                data-password="confirmar"
                                aria-label="Mostrar contraseña">

                            <?= iconoConfig('eye') ?>

                        </button>

                    </div>

                    <p class="c41-match"
                       id="coincidencia"
                       aria-live="polite">

                        Confirma tu nueva contraseña.

                    </p>

                </div>

                <div class="c41-note">

                    Por seguridad, se cerrará esta
                    sesión al cambiar tu contraseña.

                </div>

                <div class="c41-actions">

                    <button type="submit"
                            class="c41-btn">

                        <?= iconoConfig('key') ?>

                        Cambiar contraseña

                    </button>

                </div>

            </form>

        </section>

    </div>

    <!-- INFORMACION EMPRESARIAL -->

    <?php if ($esAdmin): ?>

        <section class="c41-panel">

            <h2>

                <?= iconoConfig('building') ?>

                Información de la empresa

            </h2>

            <p class="c41-section-description">

                Configuración empresarial exclusiva
                del administrador.

            </p>

            <form method="POST"
                  action="configuracion.php"
                  class="c41-form">

                <input type="hidden"
                       name="csrf"
                       value="<?= eConfig($_SESSION['csrf']) ?>">

                <input type="hidden"
                       name="accion"
                       value="empresa">

                <div class="c41-fields">

                    <div class="c41-field">

                        <label for="empresa">

                            Nombre de la empresa

                        </label>

                        <input id="empresa"
                               name="empresa"
                               maxlength="100"
                               value="<?= eConfig($empresa['nombre'] ?? '') ?>"
                               required>

                    </div>

                    <div class="c41-field">

                        <label for="giro">

                            Giro empresarial

                        </label>

                        <input id="giro"
                               name="giro"
                               maxlength="100"
                               value="<?= eConfig($empresa['giro'] ?? '') ?>">

                    </div>

                    <div class="c41-field">

                        <label for="correoEmpresa">

                            Correo empresarial

                        </label>

                        <input type="email"
                               id="correoEmpresa"
                               name="correo_empresa"
                               maxlength="100"
                               value="<?= eConfig($empresa['correo'] ?? '') ?>">

                    </div>

                    <div class="c41-field">

                        <label for="telefono">

                            Teléfono

                        </label>

                        <input type="tel"
                               id="telefono"
                               name="telefono"
                               maxlength="20"
                               value="<?= eConfig($empresa['telefono'] ?? '') ?>">

                    </div>

                </div>

                <div class="c41-actions">

                    <button type="submit"
                            class="c41-btn">

                        <?= iconoConfig('save') ?>

                        Guardar datos de la empresa

                    </button>

                </div>

            </form>

        </section>

    <?php endif; ?>

    <!-- SEGURIDAD Y ACCESOS -->

    <div class="c41-grid">

        <section class="c41-panel">

            <h2>

                <?= iconoConfig('shield') ?>

                Seguridad de la cuenta

            </h2>

            <div class="c41-security-row">

                <div class="c41-security-icon">

                    <?= iconoConfig('lock') ?>

                </div>

                <div class="c41-security-text">

                    <strong>

                        Almacenamiento de contraseña

                    </strong>

                    <small>

                        Contraseñas almacenadas mediante hash.

                    </small>

                </div>

                <span class="c41-tag verde">

                    Hash

                </span>

            </div>

            <div class="c41-security-row">

                <div class="c41-security-icon">

                    <?= iconoConfig('check') ?>

                </div>

                <div class="c41-security-text">

                    <strong>

                        Estado de activación

                    </strong>

                    <small>

                        Activación de la cuenta empresarial.

                    </small>

                </div>

                <span class="c41-tag <?= $activado
                    ? 'verde' : 'amarillo' ?>">

                    <?= $activado
                        ? 'Activada'
                        : 'Pendiente' ?>

                </span>

            </div>

            <div class="c41-security-row">

                <div class="c41-security-icon">

                    <?= iconoConfig('key') ?>

                </div>

                <div class="c41-security-text">

                    <strong>

                        Código de autorización

                    </strong>

                    <small>

                        Política de acceso de esta cuenta.

                    </small>

                </div>

                <span class="c41-tag <?= $requiereCodigo
                    ? 'verde' : '' ?>">

                    <?= $requiereCodigo
                        ? 'Obligatorio'
                        : 'No requerido' ?>

                </span>

            </div>

            <div class="c41-security-row">

                <div class="c41-security-icon">

                    <?= iconoConfig('shield') ?>

                </div>

                <div class="c41-security-text">

                    <strong>

                        Protección de formularios

                    </strong>

                    <small>

                        Validación de tokens CSRF.

                    </small>

                </div>

                <span class="c41-tag verde">

                    Habilitada

                </span>

            </div>

        </section>

        <?php if ($esAdmin): ?>

            <section class="c41-panel">

                <h2>

                    <?= iconoConfig('users') ?>

                    Control de accesos empresariales

                </h2>

                <p class="c41-muted">

                    Administra las cuentas autorizadas
                    para utilizar Escudo360.

                </p>

                <div class="c41-stats">

                    <div class="c41-stat">

                        <small>

                            Empleados registrados

                        </small>

                        <strong>

                            <?= $totalEmpleados ?>

                        </strong>

                    </div>

                    <div class="c41-stat">

                        <small>

                            Cuentas habilitadas

                        </small>

                        <strong style="color:#34d399">

                            <?= $empleadosActivos ?>

                        </strong>

                    </div>

                </div>

                <div class="c41-note">

                    Únicamente el administrador puede
                    gestionar empleados, generar códigos
                    de autorización y bloquear cuentas.

                </div>

                <div class="c41-actions">

                    <a href="empleados.php"
                       class="c41-btn">

                        <?= iconoConfig('users') ?>

                        Gestionar empleados

                        <?= iconoConfig('arrow') ?>

                    </a>

                </div>

            </section>

        <?php else: ?>

            <section class="c41-panel">

                <h2>

                    <?= iconoConfig('lock') ?>

                    Permisos empresariales

                </h2>

                <p class="c41-muted">

                    Tu cuenta tiene permisos de empleado.
                    Contacta al administrador si necesitas
                    modificar tus autorizaciones de acceso.

                </p>

            </section>

        <?php endif; ?>

    </div>

    <!-- INFORMACION DEL SISTEMA -->

    <section class="c41-panel">

        <h2>

            <?= iconoConfig('settings') ?>

            Información del sistema

        </h2>

        <div class="c41-system">

            <div class="c41-system-item">

                <small>Aplicación</small>

                <strong>Escudo360 PYME</strong>

            </div>

            <div class="c41-system-item">

                <small>Versión</small>

                <strong style="color:#38bdf8">

                    V4.1

                </strong>

            </div>

            <div class="c41-system-item">

                <small>Base de datos</small>

                <strong style="color:#34d399">

                    Conectada

                </strong>

            </div>

            <div class="c41-system-item">

                <small>Tipo de aplicación</small>

                <strong>

                    Sistema web empresarial

                </strong>

            </div>

            <div class="c41-system-item">

                <small>Tecnologías</small>

                <strong>

                    PHP · MySQL · JavaScript

                </strong>

            </div>

            <div class="c41-system-item">

                <small>Proyecto</small>

                <strong>

                    Hackatón UMB 2026

                </strong>

            </div>

        </div>

    </section>

    <section class="c41-panel">

        <h2>

            <?= iconoConfig('logout') ?>

            Sesión actual

        </h2>

        <p class="c41-muted">

            Cierra tu sesión al finalizar
            tus actividades para evitar accesos
            no autorizados desde este dispositivo.

        </p>

        <div class="c41-actions">

            <a href="logout.php"
               class="c41-btn c41-danger">

                <?= iconoConfig('logout') ?>

                Cerrar sesión

            </a>

        </div>

    </section>

    <footer class="c41-footer">

        Escudo360 PYME · V4.1 |

        Configuración del sistema

    </footer>

</div>

</main>

<script>

(function(){

    /* MOSTRAR Y OCULTAR CONTRASEÑAS */

    document.querySelectorAll(
        '.c41-eye'
    ).forEach(function(boton){

        boton.addEventListener('click', function(){

            const input = document.getElementById(
                boton.dataset.password
            );

            if (!input) {
                return;
            }

            const mostrar = input.type === 'password';

            input.type = mostrar
                ? 'text'
                : 'password';

            boton.setAttribute(
                'aria-label',
                mostrar
                    ? 'Ocultar contraseña'
                    : 'Mostrar contraseña'
            );

            boton.setAttribute(
                'aria-pressed',
                String(mostrar)
            );
        });
    });

    /* VALIDACION DE CONTRASEÑA */

    const actual = document.getElementById('actual');

    const nueva = document.getElementById('nueva');

    const confirmar = document.getElementById(
        'confirmar'
    );

    const mensaje = document.getElementById(
        'coincidencia'
    );

    function actualizarRegla(id, valida) {

        const regla = document.getElementById(id);

        regla.classList.toggle(
            'valid',
            valida
        );

        regla.querySelector('span').textContent =
            valida ? '✓' : '○';
    }

    function validarContrasena() {

        const bytes = new TextEncoder()
            .encode(nueva.value).length;

        const longitudValida =
            bytes >= 12 &&
            bytes <= 72 &&
            !nueva.value.includes('\0');

        const diferente =
            nueva.value.length > 0 &&
            actual.value.length > 0 &&
            nueva.value !== actual.value;

        actualizarRegla(
            'reglaLongitud',
            longitudValida
        );

        actualizarRegla(
            'reglaDiferente',
            diferente
        );

        nueva.setCustomValidity(
            !longitudValida
                ? 'Introduce entre 12 y 72 bytes válidos.'
                : !diferente
                    ? 'Utiliza una contraseña diferente.'
                    : ''
        );

        if (confirmar.value === '') {

            mensaje.textContent =
                'Confirma tu nueva contraseña.';

            mensaje.style.color = '#94a3b8';

            confirmar.setCustomValidity('');

        } else if (
            nueva.value === confirmar.value
        ) {

            mensaje.textContent =
                '✓ Las contraseñas coinciden.';

            mensaje.style.color = '#34d399';

            confirmar.setCustomValidity('');

        } else {

            mensaje.textContent =
                'Las contraseñas no coinciden.';

            mensaje.style.color = '#fb7185';

            confirmar.setCustomValidity(
                'Las contraseñas no coinciden.'
            );
        }
    }

    [actual, nueva, confirmar].forEach(function(input){

        input.addEventListener(
            'input',
            validarContrasena
        );
    });

    document.getElementById(
        'formContrasena'
    ).addEventListener('submit', function(e){

        validarContrasena();

        if (!this.checkValidity()) {

            e.preventDefault();

            this.reportValidity();

            return;
        }

        if (!confirm(
            '¿Deseas cambiar tu contraseña? Se cerrará tu sesión actual.'
        )) {

            e.preventDefault();
        }
    });

})();

</script>

</body>

</html>
