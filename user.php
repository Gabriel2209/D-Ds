<?php
session_start();
$varIdPersonaSesion = filter_var(
    $_SESSION['id_persona'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if (
    $varIdPersonaSesion === false ||
    !isset($_SESSION['rol']) ||
    $_SESSION['rol'] !== 'user'
) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/conn.php';
try {
    $pdo = new Conn();
    $varVerificarUsuario = $pdo->prepare(
        "SELECT 1 FROM t_clientes_datospersonales WHERE id_persona = :id AND rol = 'user' LIMIT 1"
    );
    $varVerificarUsuario->execute([':id' => $varIdPersonaSesion]);

    if ($varVerificarUsuario->fetchColumn() === false) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/styles.css">
    <title>Panel de usuario</title>
</head>

<body class="user-panel">
    <header class="user-navbar">
        <a href="./user.php" aria-label="Ir al inicio del panel">
            <img src="./utilidades/img/logo_netflix.png" alt="Netflix Clone">
        </a>
        <a class="user-cerrar-sesion" href="./logout.php">Cerrar sesión</a>
    </header>
    <main class="user-main-container">
        <div class="header-main">
            <h2 class="section-title">Catálogo Disponible</h2>
            <div class="user-search-box">
                <label class="visually-hidden" for="searchInput">Buscar películas</label>
                <input type="search" name="searchBox" id="searchInput" placeholder="Buscar películas">
            </div>
        </div>
        <p id="statusMessage" class="status-msg" role="status" aria-live="polite">Cargando películas…</p>
        <div class="movies-grid" id="moviesGrid"></div>
    </main>
    <footer>
        <div class="Flinks">
            <a href="https://help.netflix.com/support/412">Preguntas frecuentes</a>
            <a href="https://help.netflix.com/">Centro de ayuda</a>
            <a href="https://www.netflix.com/youraccount">Cuenta</a>
            <a href="https://media.netflix.com/">Prensa</a>
        </div>

        <div class="Flinks">
            <a href="https://help.netflix.com/contactus">Contacto</a>
            <a href="https://jobs.netflix.com/jobs">Empleo</a>
            <a href="https://help.netflix.com/legal/privacy">Privacidad</a>
            <a href="https://help.netflix.com/legal/termsofuse">Términos de uso</a>
        </div>

        <div class="Flinks">
            <a href="https://www.netflix.com/watch">Formas de ver</a>
            <a href="https://help.netflix.com/legal/corpinfo">Información corporativa</a>
            <a href="https://www.netflix.com/pa/browse/genre/839338">Solo en Netflix</a>
        </div>

        <p class="Fcopy">© 2026 Netflix Clone</p>
    </footer>
    <script src="./js/script.js"></script>
</body>

</html>
