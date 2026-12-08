
<?php

session_start();

require_once __DIR__ . '/conexion.php';

header('Cache-Control: no-store');

$error = '';
$correo = '';

/* ESCUDO360 PYME V4.1
   AUTENTICACION Y CONTROL DE ACCESOS */

if (!empty($_SESSION['id_usuario'])) {

    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf'])) {

    $_SESSION['csrf'] = bin2hex(
        random_bytes(32)
    );
}

/* FUNCIONES */

function e4login($valor) {

    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoLogin($campo) {

    $valor = $_POST[$campo] ?? '';

    return is_string($valor)
        ? $valor
        : '';
}

/* REGISTRAR HISTORIAL DE ACCESOS */

function registrarAcceso(
    $pdo,
    $idUsuario,
    $correo,
    $resultado,
    $detalles
) {

    $stmt = $pdo->prepare(
        "INSERT INTO historial_accesos
        (
            id_usuario,
            correo,
            direccion_ip,
            resultado,
            detalles
        )
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $idUsuario,
        substr($correo, 0, 100),
        substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
        $resultado,
        $detalles
    ]);
}

/* CREAR SESION AUTORIZADA */

function iniciarSesionEscudo(
    $usuario,
    $autorizadoPorCodigo = false
) {

    session_regenerate_id(true);

    $_SESSION = [];

    $_SESSION['id_usuario'] =
        (int)$usuario['id_usuario'];

    $_SESSION['id_empresa'] =
        (int)$usuario['id_empresa'];

    $_SESSION['nombre'] =
        $usuario['nombre'];

    $_SESSION['correo'] =
        $usuario['correo'];

    $_SESSION['rol'] =
        $usuario['rol'];

    $_SESSION['departamento'] =
        $usuario['departamento'];

    $_SESSION['csrf'] = bin2hex(
        random_bytes(32)
    );

    if ($autorizadoPorCodigo) {

        $_SESSION['codigo_autorizado_usuario'] =
            (int)$usuario['id_usuario'];
    }

    header('Location: index.php');
    exit;
}

/* COMPROBAR SOLICITUD PENDIENTE */

$pendiente = $_SESSION['login_pendiente'] ?? null;

if (
    !is_array($pendiente) ||
    (int)($pendiente['expira'] ?? 0) <= time()
) {

    unset($_SESSION['login_pendiente']);

    $pendiente = null;
}

/* PROCESAR FORMULARIOS */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = datoLogin('accion');

    $csrf = datoLogin('csrf');

    if (!hash_equals($_SESSION['csrf'], $csrf)) {

        $error = 'Solicitud no válida.';

    } else {

        try {

            /* CANCELAR AUTORIZACION */

            if ($accion === 'cancelar') {

                unset($_SESSION['login_pendiente']);

                header('Location: login.php');
                exit;
            }

            /* PRIMERA ETAPA:
               CORREO Y CONTRASENA */

            if ($accion === 'login') {

                unset($_SESSION['login_pendiente']);

                $pendiente = null;

                $correo = strtolower(
                    trim(datoLogin('correo'))
                );

                $contrasena = datoLogin('contrasena');

                if (
                    strlen($correo) > 100 ||
                    !filter_var(
                        $correo,
                        FILTER_VALIDATE_EMAIL
                    ) ||
                    $contrasena === '' ||
                    strlen($contrasena) > 72
                ) {

                    $error = 'Revisa tus datos de acceso.';

                } else {

                    /* LIMITAR INTENTOS RECIENTES */

                    $stmt = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM historial_accesos
                         WHERE resultado = 'Fallido'
                         AND fecha >= DATE_SUB(
                             NOW(), INTERVAL 15 MINUTE
                         )
                         AND (
                             correo = ?
                             OR direccion_ip = ?
                         )"
                    );

                    $stmt->execute([
                        $correo,
                        $_SERVER['REMOTE_ADDR'] ?? ''
                    ]);

                    $intentos = (int)$stmt->fetchColumn();

                    if ($intentos >= 10) {

                        $error =
                            'Demasiados intentos. Intenta nuevamente más tarde.';

                    } else {

                        $stmt = $pdo->prepare(
                            "SELECT *
                             FROM usuarios
                             WHERE correo = ?
                             AND id_empresa = 1
                             LIMIT 1"
                        );

                        $stmt->execute([$correo]);

                        $usuario = $stmt->fetch(
                            PDO::FETCH_ASSOC
                        );

                        if (
                            !$usuario ||
                            !password_verify(
                                $contrasena,
                                $usuario['contrasena']
                            )
                        ) {

                            registrarAcceso(
                                $pdo,
                                $usuario['id_usuario'] ?? null,
                                $correo,
                                'Fallido',
                                'Credenciales incorrectas'
                            );

                            $error =
                                'Correo o contraseña incorrectos.';

                        } elseif (
                            (int)$usuario['activo'] !== 1
                        ) {

                            registrarAcceso(
                                $pdo,
                                $usuario['id_usuario'],
                                $correo,
                                'Bloqueado',
                                'Cuenta bloqueada'
                            );

                            $error =
                                'Cuenta bloqueada. Contacta al administrador.';

                        } elseif (
                            (int)$usuario['cuenta_activada'] !== 1
                        ) {

                            registrarAcceso(
                                $pdo,
                                $usuario['id_usuario'],
                                $correo,
                                'Bloqueado',
                                'Cuenta pendiente de activacion'
                            );

                            $error =
                                'Debes activar tu cuenta primero.';

                        } elseif (
                            !in_array(
                                $usuario['rol'],
                                ['Administrador', 'Empleado'],
                                true
                            )
                        ) {

                            $error = 'Acceso no autorizado.';

                        } elseif (
                            $usuario['rol'] === 'Empleado' &&
                            (int)$usuario['requiere_codigo'] === 1
                        ) {

                            /* NO INICIAR SESION TODAVIA */

                            session_regenerate_id(true);

                            $_SESSION['login_pendiente'] = [

                                'id_usuario' =>
                                    (int)$usuario['id_usuario'],

                                'id_empresa' =>
                                    (int)$usuario['id_empresa'],

                                'correo' =>
                                    $usuario['correo'],

                                'nombre' =>
                                    $usuario['nombre'],

                                'expira' =>
                                    time() + 900
                            ];

                            $_SESSION['csrf'] =
                                bin2hex(random_bytes(32));

                            header('Location: login.php');

                            exit;

                        } else {

                            /* ACCESO SIN CODIGO ADICIONAL */

                            registrarAcceso(
                                $pdo,
                                $usuario['id_usuario'],
                                $correo,
                                'Exitoso',
                                'Inicio de sesion con contrasena'
                            );

                            iniciarSesionEscudo($usuario);
                        }
                    }
                }
            }

            /* SEGUNDA ETAPA:
               VALIDAR CODIGO DEL ADMINISTRADOR */

            if ($accion === 'verificar_codigo') {

                if (!$pendiente) {

                    $error =
                        'La solicitud expiró. Inicia sesión nuevamente.';

                } else {

                    $codigo = strtoupper(
                        trim(datoLogin('codigo'))
                    );

                    if (!preg_match(
                        '/^[A-F0-9]{12}$/D',
                        $codigo
                    )) {

                        $error =
                            'Introduce un código válido de 12 caracteres.';

                    } else {

                        $pdo->beginTransaction();

                        /* REVALIDAR EMPLEADO */

                        $stmt = $pdo->prepare(
                            "SELECT *
                             FROM usuarios
                             WHERE id_usuario = ?
                             AND id_empresa = ?
                             AND rol = 'Empleado'
                             AND activo = 1
                             AND cuenta_activada = 1
                             AND requiere_codigo = 1
                             LIMIT 1
                             FOR UPDATE"
                        );

                        $stmt->execute([
                            $pendiente['id_usuario'],
                            $pendiente['id_empresa']
                        ]);

                        $usuario = $stmt->fetch(
                            PDO::FETCH_ASSOC
                        );

                        if (!$usuario) {

                            $pdo->rollBack();

                            unset(
                                $_SESSION['login_pendiente']
                            );

                            $pendiente = null;

                            $error =
                                'La cuenta o sus permisos cambiaron. Inicia sesión nuevamente.';

                        } else {

                            /* BUSCAR CODIGO AUTORIZADO */

                            $stmt = $pdo->prepare(
                                "SELECT c.id_codigo,
                                        c.codigo_hash,
                                        c.intentos
                                 FROM codigos_acceso c
                                 INNER JOIN usuarios a
                                    ON a.id_usuario = c.generado_por
                                 WHERE c.id_usuario = ?
                                 AND c.tipo = 'Inicio_sesion'
                                 AND c.utilizado = 0
                                 AND c.revocado = 0
                                 AND c.intentos < 5
                                 AND c.fecha_expiracion > NOW()
                                 AND a.rol = 'Administrador'
                                 AND a.activo = 1
                                 AND a.cuenta_activada = 1
                                 AND a.id_empresa = ?
                                 ORDER BY c.id_codigo DESC
                                 LIMIT 1
                                 FOR UPDATE"
                            );

                            $stmt->execute([
                                $usuario['id_usuario'],
                                $usuario['id_empresa']
                            ]);

                            $registro = $stmt->fetch(
                                PDO::FETCH_ASSOC
                            );

                            if (!$registro) {

                                registrarAcceso(
                                    $pdo,
                                    $usuario['id_usuario'],
                                    $usuario['correo'],
                                    'Bloqueado',
                                    'No existe codigo vigente'
                                );

                                $pdo->commit();

                                $error =
                                    'No tienes un código vigente. Solicita uno al administrador.';

                            } elseif (!password_verify(
                                $codigo,
                                $registro['codigo_hash']
                            )) {

                                $intentos =
                                    (int)$registro['intentos'] + 1;

                                $stmt = $pdo->prepare(
                                    "UPDATE codigos_acceso
                                     SET intentos = ?,
                                         revocado = ?
                                     WHERE id_codigo = ?"
                                );

                                $stmt->execute([
                                    $intentos,
                                    $intentos >= 5 ? 1 : 0,
                                    $registro['id_codigo']
                                ]);

                                registrarAcceso(
                                    $pdo,
                                    $usuario['id_usuario'],
                                    $usuario['correo'],
                                    'Fallido',
                                    'Codigo de acceso incorrecto'
                                );

                                $pdo->commit();

                                $error = $intentos >= 5

                                    ? 'Código bloqueado. Solicita uno nuevo.'

                                    : 'Código incorrecto. Intentos restantes: ' .
                                      (5 - $intentos);

                            } else {

                                /* INVALIDAR CODIGO USADO */

                                $stmt = $pdo->prepare(
                                    "UPDATE codigos_acceso
                                     SET utilizado = 1,
                                         fecha_uso = NOW()
                                     WHERE id_codigo = ?
                                     AND utilizado = 0
                                     AND revocado = 0
                                     AND intentos < 5
                                     AND fecha_expiracion > NOW()"
                                );

                                $stmt->execute([
                                    $registro['id_codigo']
                                ]);

                                if ($stmt->rowCount() !== 1) {

                                    throw new RuntimeException(
                                        'Codigo no disponible'
                                    );
                                }

                                /* REGISTRAR ACCESO EXITOSO */

                                registrarAcceso(
                                    $pdo,
                                    $usuario['id_usuario'],
                                    $usuario['correo'],
                                    'Exitoso',
                                    'Acceso autorizado mediante codigo'
                                );

                                $pdo->commit();

                                iniciarSesionEscudo(
                                    $usuario,
                                    true
                                );
                            }
                        }
                    }
                }
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {

                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error =
                'No se pudo completar el acceso. Intenta nuevamente.';
        }
    }
}

$pendiente =
    $_SESSION['login_pendiente'] ?? null;

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Escudo360 PYME | Iniciar sesión</title>

<link rel="stylesheet"
      href="estilos-v4.css?v=<?= filemtime(__DIR__.'/estilos-v4.css') ?>">

<style>

.login-card-v4 .empresa-login {

    color: #7dd3fc;
    font-size: 13px;
    margin-bottom: 20px;
}

.login-card-v4 .codigo-login {

    text-transform: uppercase;
    font-family: Consolas, monospace;
    letter-spacing: 2px;
}

.login-card-v4 .aviso-autorizacion {

    padding: 16px;
    margin-bottom: 22px;

    border: 1px solid #24618d;
    border-radius: 10px;

    background: #103452;
    color: #a9c9e6;

    font-size: 13px;
    line-height: 1.6;
}

.login-card-v4 .aviso-autorizacion strong {

    color: #7dd3fc;
}

.login-card-v4 .icono-autorizacion {

    display: grid;
    place-items: center;

    width: 65px;
    height: 65px;

    background: #103452;
    color: #38bdf8;

    border: 1px solid #24618d;
    border-radius: 15px;

    margin-bottom: 20px;
}

.login-card-v4 .activar-enlace {

    display: block;
    text-align: center;

    color: #7dd3fc;
    font-size: 13px;

    margin-top: 20px;

    text-decoration: none;
}

.login-card-v4 .activar-enlace:hover {

    text-decoration: underline;
}

.login-card-v4 .cancelar-login {

    display: block;
    width: 100%;

    padding: 13px;

    background: #17273d;
    color: #cbd5e1;

    border: 1px solid #304b67;
    border-radius: 9px;

    font-size: 13px;
    font-weight: 600;

    cursor: pointer;

    margin-top: 15px;
}

.login-card-v4 .ayuda-codigo {

    color: #94a3b8;
    font-size: 12px;
    line-height: 1.6;
}

</style>

</head>

<body class="login-v4">

<main class="login-layout-v4">

    <!-- MARCA -->

    <section class="login-brand-v4">

        <div class="brand-lockup-v4">

            <img src="logo-v4.svg"
                 alt="Escudo360"
                 width="104"
                 height="104">

            <div>

                Escudo360 <span>PYME</span>

            </div>

        </div>

        <p>

            Gestión de ciberseguridad empresarial

        </p>

        <p style="color:#7dd3fc">

            Logística Nova México

        </p>

        <div class="brand-line-v4"></div>

        <h1>

            Identifica riesgos.<br>
            Protege tu empresa.

        </h1>

    </section>

    <!-- TARJETA DE ACCESO -->

    <section class="login-card-v4"
             aria-labelledby="login-heading">

        <?php if ($pendiente): ?>

            <!-- AUTORIZACION POR CODIGO -->

            <div class="icono-autorizacion">

                <svg viewBox="0 0 24 24"
                     width="34"
                     height="34"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7">

                    <circle cx="8" cy="15" r="5"/>

                    <path d="m12 11 9-9
                             M17 6l3 3
                             M14 9l3 3"/>

                </svg>

            </div>

            <h2 id="login-heading">

                Autorización de acceso

            </h2>

            <p>

                Hola, <?= e4login(
                    $pendiente['nombre']
                ) ?>.

            </p>

            <div class="aviso-autorizacion">

                <strong>

                    Código obligatorio

                </strong>

                <br>

                Tu administrador debe autorizar
                este inicio de sesión mediante
                un código de seguridad.

            </div>

            <?php if ($error !== ''): ?>

                <div class="login-error-v4"
                     role="alert">

                    <?= e4login($error) ?>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="login.php">

                <input type="hidden"
                       name="csrf"
                       value="<?= e4login(
                           $_SESSION['csrf']
                       ) ?>">

                <input type="hidden"
                       name="accion"
                       value="verificar_codigo">

                <label for="codigo">

                    Código del administrador

                </label>

                <input type="text"
                       id="codigo"
                       name="codigo"
                       class="codigo-login"
                       minlength="12"
                       maxlength="12"
                       pattern="[A-Fa-f0-9]{12}"
                       placeholder="Código de acceso"
                       autocomplete="one-time-code"
                       spellcheck="false"
                       required>

                <p class="ayuda-codigo">

                    Introduce el código de 12 caracteres
                    proporcionado por tu administrador.

                    Tiene una vigencia de 15 minutos
                    desde su generación y es de un solo uso.

                </p>

                <button class="login-submit-v4"
                        type="submit">

                    Verificar y acceder

                </button>

            </form>

            <form method="POST"
                  action="login.php">

                <input type="hidden"
                       name="csrf"
                       value="<?= e4login(
                           $_SESSION['csrf']
                       ) ?>">

                <input type="hidden"
                       name="accion"
                       value="cancelar">

                <button type="submit"
                        class="cancelar-login">

                    Cancelar y volver

                </button>

            </form>

        <?php else: ?>

            <!-- INICIO DE SESION NORMAL -->

            <h2 id="login-heading">

                Iniciar sesión

            </h2>

            <p>

                Ingresa tus datos para continuar.

            </p>

            <p class="empresa-login">

                Logística Nova México

            </p>

            <?php if ($error !== ''): ?>

                <div class="login-error-v4"
                     role="alert">

                    <?= e4login($error) ?>

                </div>

            <?php endif; ?>

            <form method="POST"
                  action="login.php">

                <input type="hidden"
                       name="csrf"
                       value="<?= e4login(
                           $_SESSION['csrf']
                       ) ?>">

                <input type="hidden"
                       name="accion"
                       value="login">

                <label for="correo">

                    Correo electrónico

                </label>

                <input id="correo"
                       name="correo"
                       type="email"
                       maxlength="100"
                       autocomplete="username"
                       placeholder="usuario@empresa.com"
                       value="<?= e4login($correo) ?>"
                       required>

                <label for="password">

                    Contraseña

                </label>

                <div class="password-v4">

                    <input id="password"
                           name="contrasena"
                           type="password"
                           maxlength="72"
                           autocomplete="current-password"
                           placeholder="Tu contraseña"
                           required>

                    <button type="button"
                            id="toggle-password"
                            aria-label="Mostrar contraseña"
                            aria-pressed="false">

                        <svg viewBox="0 0 24 24"
                             width="21"
                             height="21"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <path d="M2 12s4-7 10-7
                                     10 7 10 7-4 7-10 7
                                     S2 12 2 12Z"/>

                            <circle cx="12"
                                    cy="12"
                                    r="3"/>

                            <path id="eye-slash"
                                  d="M3 3l18 18"
                                  style="display:none"/>

                        </svg>

                    </button>

                </div>

                <button class="login-submit-v4"
                        type="submit">

                    Iniciar sesión

                </button>

            </form>

            <a href="activar_cuenta.php"
               class="activar-enlace">

                ¿Tienes un código de activación?
                Activa tu cuenta

            </a>

            <p class="login-note-v4">

                Acceso exclusivo para usuarios autorizados.

            </p>

        <?php endif; ?>

    </section>

</main>

<footer class="login-footer-v4">

    Escudo360 PYME · V4.1 |
    Seguridad empresarial

</footer>

<script>

const p = document.getElementById(
    'password'
);

const b = document.getElementById(
    'toggle-password'
);

if (p && b) {

    b.addEventListener('click', function(){

        const show = p.type === 'password';

        p.type = show
            ? 'text'
            : 'password';

        b.setAttribute(
            'aria-pressed',
            String(show)
        );

        b.setAttribute(
            'aria-label',
            show
                ? 'Ocultar contraseña'
                : 'Mostrar contraseña'
        );

        document.getElementById(
            'eye-slash'
        ).style.display = show
            ? 'block'
            : 'none';
    });
}

</script>

</body>

</html>
