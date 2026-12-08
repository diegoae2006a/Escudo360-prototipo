
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

header('Cache-Control: no-store');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$correo = '';

function eActivacion($valor) {

    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function datoActivacion($campo) {

    $valor = $_POST[$campo] ?? '';

    return is_string($valor) ? $valor : '';
}

/* PROCESAR ACTIVACION */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = strtolower(
        trim(datoActivacion('correo'))
    );

    $codigo = strtoupper(
        trim(datoActivacion('codigo'))
    );

    $contrasena = datoActivacion('contrasena');

    $confirmar = datoActivacion('confirmar');

    $csrf = datoActivacion('csrf');

    if (!hash_equals($_SESSION['csrf'], $csrf)) {

        $error = 'Solicitud no válida.';

    } elseif (
        strlen($correo) > 100 ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL)
    ) {

        $error = 'Introduce un correo válido.';

    } elseif (!preg_match('/^[A-F0-9]{12}$/D', $codigo)) {

        $error = 'Introduce un código de 12 caracteres.';

    } elseif (
        strlen($contrasena) < 12 ||
        strlen($contrasena) > 72 ||
        strpos($contrasena, "\0") !== false
    ) {

        $error = 'La contraseña debe tener al menos 12 caracteres y un máximo de 72 bytes.';

    } elseif ($contrasena !== $confirmar) {

        $error = 'Las contraseñas no coinciden.';

    } else {

        try {

            $pdo->beginTransaction();

            /* BUSCAR EMPLEADO */

            $stmt = $pdo->prepare(
                "SELECT id_usuario,
                        id_empresa,
                        activo,
                        cuenta_activada
                 FROM usuarios
                 WHERE correo = ?
                 AND rol = 'Empleado'
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->execute([$correo]);

            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$usuario ||
                (int)$usuario['activo'] !== 1 ||
                (int)$usuario['cuenta_activada'] !== 0
            ) {

                $pdo->rollBack();

                $error = 'No se pudo activar la cuenta. Verifica tus datos o contacta al administrador.';

            } else {

                /* BUSCAR CODIGO VIGENTE */

                $stmt = $pdo->prepare(
                    "SELECT c.id_codigo,
                            c.codigo_hash,
                            c.intentos
                     FROM codigos_acceso c
                     INNER JOIN usuarios a
                        ON a.id_usuario = c.generado_por
                     WHERE c.id_usuario = ?
                     AND c.tipo = 'Activacion'
                     AND c.utilizado = 0
                     AND c.revocado = 0
                     AND c.intentos < 5
                     AND c.fecha_expiracion > NOW()
                     AND a.rol = 'Administrador'
                     AND a.activo = 1
                     AND a.id_empresa = ?
                     ORDER BY c.id_codigo DESC
                     LIMIT 1
                     FOR UPDATE"
                );

                $stmt->execute([
                    $usuario['id_usuario'],
                    $usuario['id_empresa']
                ]);

                $registroCodigo = $stmt->fetch(
                    PDO::FETCH_ASSOC
                );

                if (!$registroCodigo) {

                    $pdo->rollBack();

                    $error = 'Código no disponible. Solicita uno nuevo al administrador.';

                } elseif (!password_verify(
                    $codigo,
                    $registroCodigo['codigo_hash']
                )) {

                    /* REGISTRAR INTENTO FALLIDO */

                    $intentos =
                        (int)$registroCodigo['intentos'] + 1;

                    $stmt = $pdo->prepare(
                        "UPDATE codigos_acceso
                         SET intentos = ?,
                             revocado = ?
                         WHERE id_codigo = ?"
                    );

                    $stmt->execute([
                        $intentos,
                        $intentos >= 5 ? 1 : 0,
                        $registroCodigo['id_codigo']
                    ]);

                    $pdo->commit();

                    $error = $intentos >= 5
                        ? 'Código bloqueado. Solicita otro al administrador.'
                        : 'Código incorrecto.';

                } else {

                    /* MARCAR CODIGO COMO UTILIZADO */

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
                        $registroCodigo['id_codigo']
                    ]);

                    if ($stmt->rowCount() !== 1) {

                        throw new RuntimeException(
                            'El código ya no está disponible.'
                        );
                    }

                    /* PROTEGER CONTRASENA */

                    $hash = password_hash(
                        $contrasena,
                        PASSWORD_DEFAULT
                    );

                    /* ACTIVAR CUENTA */

                    $stmt = $pdo->prepare(
                        "UPDATE usuarios
                         SET contrasena = ?,
                             cuenta_activada = 1
                         WHERE id_usuario = ?
                         AND id_empresa = ?
                         AND activo = 1
                         AND rol = 'Empleado'
                         AND cuenta_activada = 0"
                    );

                    $stmt->execute([
                        $hash,
                        $usuario['id_usuario'],
                        $usuario['id_empresa']
                    ]);

                    if ($stmt->rowCount() !== 1) {

                        throw new RuntimeException(
                            'No se pudo activar la cuenta.'
                        );
                    }

                    /* REVOCAR OTROS CODIGOS DE ACTIVACION */

                    $stmt = $pdo->prepare(
                        "UPDATE codigos_acceso
                         SET revocado = 1
                         WHERE id_usuario = ?
                         AND tipo = 'Activacion'
                         AND utilizado = 0"
                    );

                    $stmt->execute([
                        $usuario['id_usuario']
                    ]);

                    /* GUARDAR ACTIVACION */

                    $pdo->commit();

                    $_SESSION['cuenta_activada_ok'] = true;

                    header(
                        'Location: activar_cuenta.php?activada=ok'
                    );

                    exit;
                }
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {

                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'No se pudo completar la activación. Solicita ayuda al administrador.';
        }
    }
}

/* MENSAJE DE ACTIVACION EXITOSA */

$activada =
    !empty($_SESSION['cuenta_activada_ok']);

unset($_SESSION['cuenta_activada_ok']);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Activar cuenta | Escudo360 PYME</title>

<style>

* {

    box-sizing: border-box;
}

body {

    margin: 0;
    min-height: 100vh;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 25px;

    font-family: 'Segoe UI', Arial, sans-serif;

    color: #f1f5f9;

    background:

        radial-gradient(
            ellipse at top right,
            #103452,
            transparent 50%
        ),

        radial-gradient(
            ellipse at bottom left,
            #10284a,
            transparent 45%
        ),

        #080f1d;
}

.activacion {

    width: 100%;
    max-width: 480px;

    padding: 35px;

    background: linear-gradient(
        145deg,
        #102035,
        #0b1627
    );

    border: 1px solid #304b67;
    border-radius: 20px;

    box-shadow: 0 20px 70px #0006;
}

.marca {

    text-align: center;
}

.marca img {

    width: 80px;
    height: 80px;

    margin-bottom: 10px;
}

.marca h1 {

    margin: 0;
    font-size: 29px;
}

.marca h1 span {

    color: #38bdf8;
}

.empresa {

    color: #94a3b8;
    font-size: 13px;

    margin-top: 6px;
}

.separador {

    border: 0;
    border-top: 1px solid #263d58;

    margin: 24px 0;
}

.titulo {

    text-align: center;

    margin: 0 0 10px;

    font-size: 24px;
}

.descripcion {

    text-align: center;

    font-size: 13px;
    line-height: 1.6;

    color: #94a3b8;

    margin-bottom: 25px;
}

.campo {

    margin-bottom: 18px;
}

.campo label {

    display: block;

    color: #cbd5e1;

    font-size: 13px;
    font-weight: 600;

    margin-bottom: 8px;
}

.entrada {

    display: flex;
    align-items: center;

    gap: 12px;

    background: #091525;

    border: 1px solid #30465f;
    border-radius: 10px;

    padding: 0 13px;

    min-height: 49px;
}

.entrada:focus-within {

    border-color: #38bdf8;

    box-shadow: 0 0 0 3px #38bdf815;
}

.entrada svg {

    width: 20px;
    height: 20px;

    color: #94a3b8;

    flex-shrink: 0;
}

.entrada input {

    width: 100%;
    min-width: 0;

    background: transparent;

    color: #f1f5f9;

    border: 0;
    outline: 0;

    padding: 15px 0;

    font-family: inherit;
    font-size: 14px;
}

.entrada input::placeholder {

    color: #64748b;
}

#codigo {

    text-transform: uppercase;

    font-family: Consolas, monospace;

    letter-spacing: 1.5px;
}

.mostrar {

    background: transparent;

    border: 0;

    color: #94a3b8;

    cursor: pointer;

    padding: 4px;
}

.mostrar:hover {

    color: #38bdf8;
}

.ayuda {

    font-size: 11px;

    color: #94a3b8;

    line-height: 1.6;

    margin: 8px 0 0;
}

.boton {

    display: flex;

    align-items: center;
    justify-content: center;

    width: 100%;

    min-height: 50px;

    padding: 13px;

    margin-top: 20px;

    background: linear-gradient(
        135deg,
        #0d8aec,
        #135ac5
    );

    border: 1px solid #2994f4;
    border-radius: 10px;

    font-family: inherit;
    font-size: 14px;
    font-weight: 600;

    color: white;

    cursor: pointer;

    text-decoration: none;

    transition: .2s;
}

.boton:hover {

    filter: brightness(1.15);

    box-shadow: 0 0 20px #0ea5e925;
}

.volver {

    display: block;

    margin-top: 20px;

    text-align: center;

    color: #7dd3fc;

    font-size: 13px;

    text-decoration: none;
}

.volver:hover {

    text-decoration: underline;
}

.error {

    padding: 13px;

    background: #482333;

    color: #fda4af;

    border: 1px solid #fb718550;
    border-radius: 9px;

    font-size: 13px;

    line-height: 1.5;

    margin-bottom: 20px;
}

.exito {

    text-align: center;
}

.icono-exito {

    width: 85px;
    height: 85px;

    margin: 0 auto 20px;

    display: grid;
    place-items: center;

    background: #103d36;

    border: 1px solid #34d399;

    border-radius: 50%;

    color: #34d399;

    font-size: 42px;
}

.exito p {

    color: #94a3b8;

    font-size: 14px;

    line-height: 1.7;
}

.seguridad {

    display: flex;
    align-items: center;

    gap: 10px;

    padding: 13px;

    margin-top: 20px;

    background: #103452;

    border: 1px solid #24618d;

    border-radius: 9px;

    color: #a9c9e6;

    font-size: 11px;

    line-height: 1.5;
}

.seguridad svg {

    width: 24px;
    height: 24px;

    color: #38bdf8;

    flex-shrink: 0;
}

.pie {

    text-align: center;

    font-size: 11px;

    color: #7890aa;

    margin-top: 24px;
}

@media (max-width: 480px) {

    body {

        padding: 14px;
    }

    .activacion {

        padding: 23px;
    }

    .marca h1 {

        font-size: 25px;
    }
}

</style>

</head>

<body>

<main class="activacion">

    <div class="marca">

        <img src="logo-v4.svg"
             alt="Escudo360">

        <h1>

            Escudo360 <span>PYME</span>

        </h1>

        <p class="empresa">

            Logística Nova México

        </p>

    </div>

    <hr class="separador">

    <?php if ($activada): ?>

        <div class="exito">

            <div class="icono-exito">

                ✓

            </div>

            <h2>¡Cuenta activada!</h2>

            <p>

                Tu cuenta se activó correctamente.

                Ahora puedes iniciar sesión utilizando
                tu correo y tu nueva contraseña.

            </p>

            <p>

                Si tu administrador exige un código
                adicional para iniciar sesión, deberás
                solicitarlo.

            </p>

            <a href="login.php" class="boton">

                Ir al inicio de sesión

            </a>

        </div>

    <?php else: ?>

        <h2 class="titulo">

            Activa tu cuenta

        </h2>

        <p class="descripcion">

            Introduce el código proporcionado
            por tu administrador y establece
            tu contraseña personal.

        </p>

        <?php if ($error !== ''): ?>

            <div class="error" role="alert">

                <?= eActivacion($error) ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              action="activar_cuenta.php"
              id="formActivacion">

            <input type="hidden"
                   name="csrf"
                   value="<?= eActivacion($_SESSION['csrf']) ?>">

            <!-- CORREO -->

            <div class="campo">

                <label for="correo">

                    Correo electrónico

                </label>

                <div class="entrada">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7">

                        <rect x="3" y="5"
                              width="18" height="14"
                              rx="2"/>

                        <path d="m3 6 9 7 9-7"/>

                    </svg>

                    <input type="email"
                           id="correo"
                           name="correo"
                           maxlength="100"
                           placeholder="empleado@empresa.com"
                           autocomplete="username"
                           value="<?= eActivacion($correo) ?>"
                           required>

                </div>

            </div>

            <!-- CODIGO -->

            <div class="campo">

                <label for="codigo">

                    Código de activación

                </label>

                <div class="entrada">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7">

                        <circle cx="8" cy="15" r="5"/>

                        <path d="m12 11 9-9
                                 M17 6l3 3
                                 M14 9l3 3"/>

                    </svg>

                    <input type="text"
                           id="codigo"
                           name="codigo"
                           maxlength="12"
                           minlength="12"
                           pattern="[A-Fa-f0-9]{12}"
                           placeholder="Código de 12 caracteres"
                           autocomplete="one-time-code"
                           spellcheck="false"
                           required>

                </div>

                <p class="ayuda">

                    El código tiene una vigencia de
                    15 minutos desde su generación.

                </p>

            </div>

            <!-- CONTRASENA -->

            <div class="campo">

                <label for="contrasena">

                    Nueva contraseña

                </label>

                <div class="entrada">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7">

                        <rect x="4" y="10"
                              width="16" height="11"
                              rx="2"/>

                        <path d="M8 10V6
                                 a4 4 0 0 1 8 0v4
                                 M12 14v3"/>

                    </svg>

                    <input type="password"
                           id="contrasena"
                           name="contrasena"
                           minlength="12"
                           maxlength="72"
                           placeholder="Crea una contraseña"
                           autocomplete="new-password"
                           required>

                    <button type="button"
                            class="mostrar"
                            data-campo="contrasena"
                            aria-label="Mostrar contraseña">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <path d="M2 12s4-7 10-7
                                     10 7 10 7-4 7-10 7
                                     S2 12 2 12z"/>

                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

                <p class="ayuda">

                    Utiliza al menos 12 caracteres
                    y una contraseña que no uses
                    en otras cuentas.

                </p>

            </div>

            <!-- CONFIRMAR CONTRASENA -->

            <div class="campo">

                <label for="confirmar">

                    Confirmar contraseña

                </label>

                <div class="entrada">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7">

                        <rect x="4" y="10"
                              width="16" height="11"
                              rx="2"/>

                        <path d="M8 10V6
                                 a4 4 0 0 1 8 0v4"/>

                    </svg>

                    <input type="password"
                           id="confirmar"
                           name="confirmar"
                           minlength="12"
                           maxlength="72"
                           placeholder="Repite tu contraseña"
                           autocomplete="new-password"
                           required>

                    <button type="button"
                            class="mostrar"
                            data-campo="confirmar"
                            aria-label="Mostrar contraseña">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7">

                            <path d="M2 12s4-7 10-7
                                     10 7 10 7-4 7-10 7
                                     S2 12 2 12z"/>

                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

            </div>

            <button type="submit"
                    class="boton"
                    id="activarBoton">

                Activar mi cuenta

            </button>

        </form>

        <a class="volver" href="login.php">

            ← Volver al inicio de sesión

        </a>

        <div class="seguridad">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7">

                <path d="M12 2 3 6v6
                         c0 5 4 8 9 10
                         5-2 9-5 9-10V6z"/>

                <path d="m8 12 3 3 5-6"/>

            </svg>

            <span>

                Los códigos son personales,
                temporales y de un solo uso.
                No compartas tus credenciales.

            </span>

        </div>

    <?php endif; ?>

    <div class="pie">

        Escudo360 PYME · V4.1

        | Seguridad empresarial

    </div>

</main>

<script>

/* MOSTRAR U OCULTAR CONTRASENAS */

document.querySelectorAll('.mostrar')
    .forEach(function(boton){

        boton.addEventListener('click', function(){

            const campo = document.getElementById(
                boton.dataset.campo
            );

            const mostrar = campo.type === 'password';

            campo.type = mostrar
                ? 'text'
                : 'password';

            boton.setAttribute(
                'aria-label',
                mostrar
                    ? 'Ocultar contraseña'
                    : 'Mostrar contraseña'
            );
        });
    });

/* VALIDAR CONTRASENAS */

const formulario =
    document.getElementById('formActivacion');

if (formulario) {

    const contrasena =
        document.getElementById('contrasena');

    const confirmar =
        document.getElementById('confirmar');

    function validarContrasenas() {

        confirmar.setCustomValidity(
            confirmar.value === contrasena.value
                ? ''
                : 'Las contraseñas no coinciden.'
        );
    }

    contrasena.addEventListener(
        'input',
        validarContrasenas
    );

    confirmar.addEventListener(
        'input',
        validarContrasenas
    );

    formulario.addEventListener(
        'submit',
        function(e){

            validarContrasenas();

            if (!formulario.checkValidity()) {

                e.preventDefault();

                formulario.reportValidity();

                return;
            }

            const boton = document.getElementById(
                'activarBoton'
            );

            boton.disabled = true;

            boton.textContent = 'Activando cuenta...';
        }
    );
}

</script>

</body>
</html>
