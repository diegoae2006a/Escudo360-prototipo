
<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        empty($_SESSION["csrf"]) ||
        !hash_equals(
            $_SESSION["csrf"],
            (string)($_POST["csrf"] ?? "")
        )
    ) {
        http_response_code(403);
        exit("Solicitud no valida.");
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();

    header("Location: login.php");
    exit;
}

if (empty($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cerrar sesión</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>
<main style="max-width:450px;margin:80px auto;">
    <section class="panel">
        <h2>¿Deseas cerrar sesión?</h2>

        <form method="POST">
            <input type="hidden" name="csrf"
            value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="boton">
                Cerrar sesión
            </button>

            <a href="index.php">Cancelar</a>
        </form>
    </section>
</main>
</body>
</html>
