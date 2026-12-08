
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

header("Cache-Control: no-store");

/* MODO TEMPORAL DE DEPURACION */

define("DEPURACION_SEGURIDAD", false);

/* CERRAR SESION NO VALIDA */

function cerrarSesionSegura(
    $motivo = "Sesion no valida"
) {

    error_log(
        "[Escudo360 Seguridad] " . $motivo
    );

    $_SESSION = [];

    session_destroy();

    /* MOSTRAR MOTIVO TEMPORALMENTE */

    if (DEPURACION_SEGURIDAD) {

        http_response_code(401);

        exit(
            htmlspecialchars(
                $motivo,
                ENT_QUOTES,
                "UTF-8"
            )
        );
    }

    header("Location: login.php");

    exit;
}

/* COMPROBAR SESION */

if (empty($_SESSION["id_usuario"])) {

    cerrarSesionSegura(
        "ERROR 01: No existe una sesion de usuario."
    );
}

if (empty($_SESSION["id_empresa"])) {

    cerrarSesionSegura(
        "ERROR 02: Falta la empresa en la sesion."
    );
}

$idUsuario = (int)$_SESSION["id_usuario"];

$idEmpresa = (int)$_SESSION["id_empresa"];

/* CONSULTAR USUARIO EN MYSQL */

$stmtSeguridad = $pdo->prepare(
    "SELECT id_usuario, id_empresa, nombre,
            correo, rol, departamento, activo,
            cuenta_activada, requiere_codigo
     FROM usuarios
     WHERE id_usuario = ?
     AND id_empresa = ?
     LIMIT 1"
);

$stmtSeguridad->execute([

    $idUsuario,

    $idEmpresa

]);

$usuarioActual = $stmtSeguridad->fetch(
    PDO::FETCH_ASSOC
);

/* VERIFICAR EXISTENCIA DEL USUARIO */

if (!$usuarioActual) {

    cerrarSesionSegura(
        "ERROR 03: Usuario no encontrado en MySQL."
    );
}

/* VERIFICAR ESTADO DE LA CUENTA */

if ((int)$usuarioActual["activo"] !== 1) {

    cerrarSesionSegura(
        "ERROR 04: La cuenta esta bloqueada."
    );
}

/* VERIFICAR ACTIVACION */

if (
    (int)$usuarioActual["cuenta_activada"] !== 1
) {

    cerrarSesionSegura(
        "ERROR 05: La cuenta no esta activada."
    );
}

/* VERIFICAR ROL */

if (
    !in_array(
        $usuarioActual["rol"],
        ["Administrador", "Empleado"],
        true
    )
) {

    cerrarSesionSegura(
        "ERROR 06: El rol del usuario no es valido."
    );
}

/* VERIFICAR AUTORIZACION POR CODIGO */

if (
    $usuarioActual["rol"] === "Empleado" &&
    (int)$usuarioActual["requiere_codigo"] === 1
) {

    if (
        (int)($_SESSION["codigo_autorizado_usuario"] ?? 0)
        !== $idUsuario
    ) {

        cerrarSesionSegura(
            "ERROR 07: La autorizacion por codigo no esta guardada correctamente en la sesion."
        );
    }
}

/* ACTUALIZAR SESION */

$_SESSION["id_usuario"] = $idUsuario;

$_SESSION["id_empresa"] = $idEmpresa;

$_SESSION["nombre"] =
    $usuarioActual["nombre"];

$_SESSION["correo"] =
    $usuarioActual["correo"];

$_SESSION["rol"] =
    $usuarioActual["rol"];

$_SESSION["departamento"] =
    $usuarioActual["departamento"];

/* TOKEN CSRF */

if (empty($_SESSION["csrf"])) {

    $_SESSION["csrf"] = bin2hex(
        random_bytes(32)
    );
}

/* VERIFICAR ADMINISTRADOR */

function esAdministrador() {

    return ($_SESSION["rol"] ?? "")
        === "Administrador";
}

/* PANTALLA DE ACCESO DENEGADO */

function accesoDenegado() {

    http_response_code(403);

    echo '<!DOCTYPE html>
    <html lang="es">

    <head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        Acceso denegado | Escudo360
    </title>

    <style>

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: #080f1d;
        color: #f1f5f9;
        font-family: Segoe UI, Arial, sans-serif;
    }

    .panel {
        width: 100%;
        max-width: 500px;
        background: #102035;
        border: 1px solid #30465f;
        border-radius: 20px;
        padding: 35px;
        text-align: center;
        box-shadow: 0 20px 60px #0005;
    }

    .panel img {
        width: 80px;
        margin-bottom: 15px;
    }

    .codigo {
        color: #fb7185;
        font-size: 65px;
        font-weight: bold;
    }

    h1 {
        font-size: 26px;
    }

    p {
        color: #94a3b8;
        line-height: 1.7;
    }

    a {
        display: block;
        background: #1467d2;
        color: white;
        text-decoration: none;
        padding: 15px;
        border-radius: 10px;
        margin-top: 25px;
    }

    small {
        display: block;
        color: #7890aa;
        margin-top: 25px;
    }

    </style>

    </head>

    <body>

        <div class="panel">

            <img src="logo-v4.svg"
                 alt="Escudo360">

            <div class="codigo">

                403

            </div>

            <h1>

                Acceso restringido

            </h1>

            <p>

                No tienes los permisos necesarios
                para realizar esta operación.

            </p>

            <p>

                Contacta al administrador de
                Logística Nova México.

            </p>

            <a href="index.php">

                Volver al inicio

            </a>

            <small>

                Escudo360 PYME | V4.1

            </small>

        </div>

    </body>

    </html>';

    exit;
}

/* REQUERIR ADMINISTRADOR */

function requerirAdministrador() {

    if (!esAdministrador()) {

        accesoDenegado();
    }
}

/* VALIDAR CSRF */

function validarCSRF($token) {

    return is_string($token) &&
        !empty($_SESSION["csrf"]) &&
        hash_equals(
            $_SESSION["csrf"],
            $token
        );
}

/* =====================================
   CONTROL CENTRALIZADO DE PERMISOS
===================================== */

$paginaSeguridad = basename(
    $_SERVER["SCRIPT_NAME"] ?? ""
);

/* PAGINAS PERMITIDAS PARA EMPLEADOS */

$paginasEmpleado = [

    "index.php",

    "activos.php",

    "riesgos.php",

    "prevencion.php",

    "incidentes.php",

    "logout.php"

];

/* PAGINAS DE SOLO CONSULTA */

$paginasSoloConsulta = [

    "index.php",

    "activos.php",

    "riesgos.php",

    "prevencion.php"

];

/* APLICAR RESTRICCIONES */

if (!esAdministrador()) {

    /* BLOQUEAR PAGINAS ADMINISTRATIVAS */

    if (
        !in_array(
            $paginaSeguridad,
            $paginasEmpleado,
            true
        )
    ) {

        accesoDenegado();
    }

    /* METODO DE SOLICITUD */

    $metodo =
        $_SERVER["REQUEST_METHOD"] ?? "GET";

    /* IMPEDIR MODIFICACIONES */

    if (
        in_array(
            $paginaSeguridad,
            $paginasSoloConsulta,
            true
        ) &&
        !in_array(
            $metodo,
            ["GET", "HEAD"],
            true
        )
    ) {

        accesoDenegado();
    }

    /* RESTRINGIR CAMBIOS EN INCIDENTES */

    if (
        $paginaSeguridad === "incidentes.php" &&
        !in_array(
            $metodo,
            ["GET", "HEAD"],
            true
        )
    ) {

        accesoDenegado();
    }
}
