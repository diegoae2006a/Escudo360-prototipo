
<?php

require_once __DIR__ . '/seguridad.php';

$paginaActual = basename($_SERVER["SCRIPT_NAME"]);

/* ICONOS SVG */

function iconoMenu360($nombre) {

    $iconos = [

        "shield" => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',

        "dashboard" => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',

        "monitor" => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>',

        "scan" => '<path d="M4 9V4h5m6 0h5v5m0 6v5h-5m-6 0H4v-5M7 12h10"/>',

        "warning" => '<path d="M10.3 4 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0z"/><path d="M12 9v4m0 4h.01"/>',

        "bolt" => '<path d="m13 2-9 12h7l-1 8 10-12h-7l1-8z"/>',

        "report" => '<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h7"/>',

        "settings" => '<circle cx="12" cy="12" r="3"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4M5 5l3 3m8 8 3 3M5 19l3-3m8-8 3-3"/><circle cx="12" cy="12" r="8"/>',

        "logout" => '<path d="M10 17l5-5-5-5m5 5H3M14 3h7v18h-7"/>',

        "user" => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

        "users" => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a4 4 0 0 1 0 8M18 15a6 6 0 0 1 4 6"/>',

        "history" => '<path d="M3 12a9 9 0 1 1 9 9M3 4v8h8M12 7v5l3 2"/>',

        "home" => '<path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-7h6v7"/>',

        "menu" => '<path d="M4 6h16M4 12h16M4 18h16"/>',

        "chevron" => '<path d="m9 18 6-6-6-6"/>'

    ];

    return '<svg viewBox="0 0 24 24"
        width="22"
        height="22"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . ($iconos[$nombre] ?? $iconos["shield"])
        . '</svg>';
}

/* MODULOS DEL ADMINISTRADOR */

$modulos = [

    "index.php" =>
        ["dashboard", "Dashboard"],

    "activos.php" =>
        ["monitor", "Activos digitales"],

    "diagnostico.php" =>
        ["scan", "Diagnóstico"],

    "riesgos.php" =>
        ["warning", "Riesgos"],

    "prevencion.php" =>
        ["shield", "Prevención"],

    "incidentes.php" =>
        ["bolt", "Incidentes"],

    "reportes.php" =>
        ["report", "Reportes"],

    "empleados.php" =>
        ["users", "Gestión de empleados"],

    "bitacora.php" =>
        ["history", "Bitácora de seguridad"],

    "configuracion.php" =>
        ["settings", "Configuración"]

];

/* NAVEGACION INFERIOR PARA CELULAR */

$accesosInferiores = [

    "index.php" =>
        ["home", "Inicio"],

    "activos.php" =>
        ["monitor", "Activos"],

    "riesgos.php" =>
        ["warning", "Riesgos"],

    "reportes.php" =>
        ["report", "Reportes"]

];

/* MENU SEGUN EL ROL DEL USUARIO */

if (!esAdministrador()) {

    $permitidosMenu = array_flip([

        "index.php",

        "activos.php",

        "riesgos.php",

        "prevencion.php",

        "incidentes.php"

    ]);

    $modulos = array_intersect_key(
        $modulos,
        $permitidosMenu
    );

    $accesosInferiores = array_intersect_key(
        $accesosInferiores,
        $permitidosMenu
    );

    $accesosInferiores["incidentes.php"] = [
        "bolt",
        "Incidentes"
    ];
}

?>

<style>

/* =====================================
   ESCUDO360 PYME - MENU V4.1
===================================== */

#sidebar .logo {

    gap: 10px;
    margin-bottom: 24px;
}

#sidebar .logo-escudo {

    display: flex;
    align-items: center;
    justify-content: center;

    width: 44px;
    height: 44px;

    flex-shrink: 0;

    color: #22d3ee;
    background: #00d9ff12;

    border: 1px solid #00d9ff35;
    border-radius: 12px;

    box-shadow: 0 0 20px #00d9ff12;
}

#sidebar .logo-escudo svg {

    width: 29px;
    height: 29px;
}

#sidebar .logo small {

    font-size: 8px;
    letter-spacing: 1.5px;
}

#sidebar .avatar {

    color: #22d3ee;
    background: #103448;

    border: 1px solid #00d9ff30;
}

#sidebar .perfil-menu {

    background: linear-gradient(
        135deg,
        #13283c,
        #101c2e
    );
}

#sidebar nav {

    gap: 5px;
}

#sidebar nav a {

    display: flex;
    align-items: center;

    gap: 12px;
    padding: 12px;

    min-height: 44px;

    font-size: 14px;

    border-radius: 10px;
}

#sidebar nav a.activo {

    color: #22d3ee;

    background: linear-gradient(
        90deg,
        #123448,
        #112135
    );

    border-left: 3px solid #22d3ee;
}

#sidebar .icono-menu {

    display: flex;
    align-items: center;
    justify-content: center;

    width: 23px;
    flex-shrink: 0;
}

#sidebar .flecha-menu {

    margin-left: auto;
    opacity: 0.5;
}

#sidebar .flecha-menu svg {

    width: 14px;
    height: 14px;
}

#sidebar nav a.salir {

    color: #f87171;
    margin-top: 10px;
}

#sidebar .version {

    padding-top: 15px;
}

/* BOTON MENU */

#menuBoton svg {

    width: 24px;
    height: 24px;
}

/* NAVEGACION INFERIOR */

#barraInferior360 {

    display: none;
}

body.dashboard-v3 nav.navegacion-v3 {

    display: none !important;
}

/* =====================================
   VERSION PARA CELULAR
===================================== */

@media screen and (max-width: 768px) {

    body .contenido {

        padding-bottom: calc(
            95px + env(safe-area-inset-bottom, 0px)
        );
    }

    #sidebar {

        padding: 14px 12px;

        height: 100vh;
        height: 100dvh;

        overflow-y: auto;
    }

    #sidebar .logo {

        margin-top: 45px;
        margin-bottom: 15px;
    }

    #sidebar .perfil-menu {

        margin-bottom: 12px;
        padding: 10px;
    }

    #sidebar .titulo-menu {

        margin-bottom: 8px;
    }

    #sidebar nav {

        gap: 4px;
    }

    #sidebar nav a {

        padding: 9px 10px;

        min-height: 44px;

        font-size: 13px;
    }

    #sidebar .version {

        padding-bottom: 15px;
    }

    #barraInferior360 {

        position: fixed;

        bottom: 0;
        left: 0;
        right: 0;

        z-index: 900;

        display: grid;

        grid-template-columns:
            repeat(5, minmax(0, 1fr));

        gap: 3px;

        padding: 6px 8px
            calc(
                6px + env(safe-area-inset-bottom, 0px)
            );

        background: #0b1726;

        border-top: 1px solid #235166;

        box-shadow: 0 -8px 30px #0006;
    }

    #barraInferior360 a,
    #barraInferior360 button {

        display: flex;
        flex-direction: column;

        align-items: center;
        justify-content: center;

        gap: 5px;

        min-height: 50px;

        padding: 6px 2px;

        background: transparent;

        color: #94a3b8;

        border: none;
        border-radius: 10px;

        font-family: inherit;
        font-size: 11px;
        line-height: 1.2;

        text-decoration: none;

        cursor: pointer;
    }

    #barraInferior360 svg {

        width: 23px;
        height: 23px;
    }

    #barraInferior360 .seleccionado {

        background: #123448;
        color: #22d3ee;
    }

    #barraInferior360 a:active,
    #barraInferior360 button:active {

        background: #19364a;
    }
}

/* OCULTAR MENUS AL IMPRIMIR */

@media print {

    #barraInferior360,
    #menuBoton,
    #sidebar,
    #menuFondo {

        display: none !important;
    }

    body .contenido {

        margin-left: 0 !important;
        padding-bottom: 0 !important;
    }
}

/* =====================================
   IDENTIDAD VISUAL ESCUDO360 V4.1
===================================== */

@media screen {

    body #sidebar {

        background: #101722;

        border-right: 1px solid #273444;

        box-shadow: none;

        scrollbar-color: #344153 #101722;
    }

    body #sidebar .logo {

        align-items: center;
        gap: 10px;

        color: #f1f5f9;
    }

    body #sidebar .logo-escudo {

        width: 48px;
        height: 48px;

        background: transparent;

        border: 0;
        box-shadow: none;
    }

    #sidebar .logo-escudo img {

        display: block;

        width: 46px;
        height: 46px;

        object-fit: contain;
    }

    #sidebar .marca-menu-v4 {

        font-size: 20px;
        font-weight: 750;
        line-height: 1.15;

        letter-spacing: -.4px;

        color: #f1f5f9;
    }

    body #sidebar .logo small {

        display: block;

        color: #2689ff;

        font-size: 13px;
        font-weight: 700;

        letter-spacing: 1px;

        margin-top: 4px;
    }

    body #sidebar .perfil-menu {

        background: #151e2b;

        border: 1px solid #2b394a;

        box-shadow: none;
    }

    body #sidebar .avatar {

        background: #1c2d43;

        color: #77b7ff;

        border: 1px solid #344153;

        box-shadow: none;
    }

    body #sidebar .perfil-menu strong {

        color: #f1f5f9;
    }

    body #sidebar .perfil-menu small,
    body #sidebar .titulo-menu,
    body #sidebar .version small {

        color: #aab8c9;
    }

    body #sidebar nav a {

        color: #aab8c9;

        background: transparent;

        border-left: 3px solid transparent;

        box-shadow: none;

        border-radius: 8px;
    }

    body #sidebar nav a:hover {

        color: #ffffff;

        background: #23344b;

        box-shadow: none;
    }

    body #sidebar nav a.activo,
    body #sidebar nav a[aria-current="page"],
    body.dashboard-v4 #sidebar nav a.activo {

        background: #1467d2;

        color: #ffffff;

        border-left-color: #77b7ff;

        box-shadow: none;
    }

    body #sidebar nav a.salir {

        color: #fa7884;
    }

    body #sidebar nav a.salir:hover {

        background: #351e28;
    }

    body #menuBoton {

        background: #151e2b;

        color: #f1f5f9;

        border-color: #344153;

        box-shadow: none;
    }

    body #sidebar a:focus-visible,
    body #menuBoton:focus-visible,
    body #barraInferior360 a:focus-visible,
    body #barraInferior360 button:focus-visible {

        outline: 2px solid #77b7ff;
        outline-offset: -2px;
    }
}

/* NAVEGACION MOVIL V4.1 */

@media screen and (max-width: 768px) {

    body #barraInferior360 {

        background: #101722;

        border-top: 1px solid #273444;

        box-shadow: none;
    }

    body #barraInferior360 .seleccionado {

        color: #77b7ff;

        background: #1c2d43;

        box-shadow: none;
    }

    body #barraInferior360 a:active,
    body #barraInferior360 button:active {

        background: #23344b;
    }
}

/* EVITAR LOGOTIPO DUPLICADO */

@media screen and (min-width: 769px) {

    body.dashboard-v4 .v4-top .v4-brand {

        display: none;
    }

    body.dashboard-v4 .v4-top {

        justify-content: flex-end;
    }
}

</style>

<!-- BOTON MENU PARA CELULAR -->

<button class="menu-movil"
        id="menuBoton"
        type="button"
        aria-label="Abrir menú"
        aria-controls="sidebar"
        aria-expanded="false">

    <?= iconoMenu360("menu") ?>

</button>

<!-- =================================
     MENU LATERAL
================================== -->

<aside class="sidebar" id="sidebar">

    <!-- LOGOTIPO -->

    <div class="logo">

        <div class="logo-escudo">

            <img src="logo-v4.svg"
                 alt=""
                 width="46"
                 height="46">

        </div>

        <div class="marca-menu-v4">

            Escudo360

            <small>PYME</small>

        </div>

    </div>

    <!-- PERFIL DEL USUARIO -->

    <div class="perfil-menu">

        <div class="avatar">

            <?= iconoMenu360("user") ?>

        </div>

        <div>

            <strong>

                <?= htmlspecialchars(
                    $_SESSION["nombre"] ?? "Usuario",
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </strong>

            <small>

                <?= htmlspecialchars(
                    $_SESSION["rol"] ?? "",
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </small>

        </div>

    </div>

    <!-- TITULO SEGUN EL ROL -->

    <div class="titulo-menu">

        <?= esAdministrador()
            ? 'PANEL DE CONTROL'
            : 'PANEL DEL EMPLEADO' ?>

    </div>

    <!-- MODULOS DISPONIBLES -->

    <nav aria-label="Menú principal">

        <?php foreach (
            $modulos as $archivo => $modulo
        ): ?>

            <a href="<?= $archivo ?>"

               class="<?= $paginaActual === $archivo
                   ? 'activo'
                   : '' ?>"

               <?= $paginaActual === $archivo
                   ? 'aria-current="page"'
                   : '' ?>>

                <span class="icono-menu">

                    <?= iconoMenu360($modulo[0]) ?>

                </span>

                <?= $modulo[1] ?>

                <span class="flecha-menu">

                    <?= iconoMenu360("chevron") ?>

                </span>

            </a>

        <?php endforeach; ?>

        <!-- CERRAR SESION -->

        <a href="logout.php" class="salir">

            <span class="icono-menu">

                <?= iconoMenu360("logout") ?>

            </span>

            Cerrar sesión

        </a>

    </nav>

    <!-- VERSION DEL SISTEMA -->

    <div class="version">

        <div class="conexion-online">

            <span class="punto-online"></span>

            SISTEMA DISPONIBLE

        </div>

        <small>

            ESCUDO360 PYME | V4.1

        </small>

    </div>

</aside>

<!-- FONDO DEL MENU -->

<div class="menu-fondo" id="menuFondo"></div>

<!-- =================================
     BARRA INFERIOR PARA CELULAR
================================== -->

<nav id="barraInferior360"
     aria-label="Navegación móvil">

    <?php foreach (
        $accesosInferiores as $archivo => $modulo
    ): ?>

        <a href="<?= $archivo ?>"

           class="<?= $paginaActual === $archivo
               ? 'seleccionado'
               : '' ?>"

           <?= $paginaActual === $archivo
               ? 'aria-current="page"'
               : '' ?>>

            <?= iconoMenu360($modulo[0]) ?>

            <span>

                <?= $modulo[1] ?>

            </span>

        </a>

    <?php endforeach; ?>

    <!-- BOTON MAS OPCIONES -->

    <button type="button"
            id="botonMas360"

            class="<?= !isset(
                $accesosInferiores[$paginaActual]
            ) ? 'seleccionado' : '' ?>"

            aria-label="Más opciones"
            aria-controls="sidebar"
            aria-expanded="false">

        <?= iconoMenu360("menu") ?>

        <span>Más</span>

    </button>

</nav>

<!-- JAVASCRIPT ORIGINAL -->

<script src="script.js" defer></script>

<script>

(function () {

    const botonMas =
        document.getElementById("botonMas360");

    const botonOriginal =
        document.getElementById("menuBoton");

    const sidebar =
        document.getElementById("sidebar");

    if (
        !botonMas ||
        !botonOriginal ||
        !sidebar
    ) {

        return;
    }

    botonMas.addEventListener(
        "click",
        function () {

            botonOriginal.click();

        }
    );

    const observador =
        new MutationObserver(function () {

            const abierto =
                sidebar.classList.contains("abierto");

            botonMas.setAttribute(

                "aria-expanded",

                abierto ? "true" : "false"
            );

        });

    observador.observe(sidebar, {

        attributes: true,

        attributeFilter: ["class"]

    });

})();

</script>
