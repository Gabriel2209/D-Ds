<?php
require_once __DIR__ . '/seguridad.php';
FNC_INICIAR_SESION();
$varTokenCsrf = FNC_OBTENER_TOKEN_CSRF();


$prefillEmail = '';
if (isset($_GET['email']) && is_string($_GET['email'])) {
    $candidateEmail = trim($_GET['email']);
    if (filter_var($candidateEmail, FILTER_VALIDATE_EMAIL) !== false) {
        $prefillEmail = $candidateEmail;
    }
}

$varLoginErr = '';
$varEmailLogin = $prefillEmail;
$varPasswordLogin = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $varEmailLogin = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $varPasswordLogin = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (filter_var($varEmailLogin, FILTER_VALIDATE_EMAIL) === false || $varPasswordLogin === '') {
        $varLoginErr = 'Correo o contraseña incorrectos';
    }
}

$varUsuarioAutenticado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $varLoginErr === '') {
    try {
        require_once __DIR__ . '/conn.php';
        $pdo = new Conn();
        $sql = 'SELECT id_persona, nombre_completo, correo, contrasena, rol FROM t_clientes_datospersonales WHERE correo = :correo LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':correo' => $varEmailLogin]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario === false || !password_verify($varPasswordLogin, $usuario['contrasena'])) {
            $varLoginErr = 'Correo o contraseña incorrectos.';
        } else {
            $varUsuarioAutenticado = $usuario;
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $varLoginErr = 'No se pudo Iniciar Sesion. Intentelo mas tarde.';
    }
}
if ($varUsuarioAutenticado !== null){
    session_regenerate_id(true);

    $_SESSION['id_persona'] = (int) $varUsuarioAutenticado['id_persona'];
    $_SESSION['nombre_completo'] = $varUsuarioAutenticado['nombre_completo'];
    $_SESSION['rol'] = $varUsuarioAutenticado['rol'];

    if ($_SESSION['rol'] === 'admin'){
        header('Location: admin.php');
        exit();
    }
    if ($_SESSION['rol'] === 'user'){
        header('Location: user.php');
        exit();
    }
    $_SESSION = [];
    $varLoginErr = 'No se pudo iniciar sesion.';
}

?>


<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Netflix - Iniciar sesión o registrarse</title>
    <link rel="stylesheet" href="./css/styles.css">
</head>

<body class="auth-page">
    <div class="auth-backdrop">
        <header class="auth-topbar">
            <a href="./index.html" aria-label="Ir al inicio">
                <img src="./utilidades/img/logo_netflix.png" alt="Netflix">
            </a>
        </header>

        <main class="auth-wrapper">
            <section id="auth-card" class="auth-card" aria-live="polite">
                <h1 id="form-title" class="auth-card__title">Iniciar sesión</h1>
                <div id="status-banner" class="status-banner" role="status" hidden></div>

                <form id="auth-form" class="auth-form" action="./login.php" method="POST" novalidate>
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div id="register-fields" class="register-fields" hidden>
                        <div class="form-grid">
                            <div class="input-group">
                                <input type="text" id="nombre" name="nombre" placeholder=" " autocomplete="name"
                                    required>
                                <label for="nombre">Nombre completo</label>
                                <span class="input-error" data-error-for="nombre"></span>
                            </div>

                            <div class="input-group">
                                <input type="text" id="cedula" name="cedula" placeholder=" " autocomplete="off"
                                    required>
                                <label for="cedula">Cédula</label>
                                <span class="input-error" data-error-for="cedula"></span>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="input-group">
                                <input type="date" id="fechaNac" name="fechaNac" autocomplete="bday" required>
                                <label for="fechaNac" class="label--pinned">Fecha de nacimiento</label>
                                <span class="input-error" data-error-for="fechaNac"></span>
                            </div>

                            <fieldset id="genero" class="gender-group" tabindex="-1">
                                <legend>Género</legend>
                                <div class="gender-options">
                                    <label for="generoM">
                                        <input type="radio" id="generoM" name="genero" value="Masculino" required>
                                        Masculino
                                    </label>
                                    <label for="generoF">
                                        <input type="radio" id="generoF" name="genero" value="Femenino">
                                        Femenino
                                    </label>
                                </div>
                                <span class="input-error" data-error-for="genero"></span>
                            </fieldset>
                        </div>

                        <div class="form-grid">
                            <div class="input-group">
                                <input type="tel" id="telefono" name="telefono" placeholder=" " autocomplete="tel"
                                    minlength="6" maxlength="16" required>
                                <label for="telefono">Teléfono</label>
                                <span class="input-error" data-error-for="telefono"></span>
                            </div>
                        </div>

                        <fieldset id="favorite-genres" class="fieldset-group" tabindex="-1">
                            <legend class="fieldset-label">Géneros favoritos</legend>
                            <div class="genre-chips">
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Acción"><span>Acción</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Drama"><span>Drama</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Comedia"><span>Comedia</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Ciencia ficción"><span>Ciencia ficción</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Terror"><span>Terror</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Suspenso"><span>Suspenso</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Documental"><span>Documental</span></label>
                                <label class="chip"><input type="checkbox" name="genre-option"
                                        value="Animación"><span>Animación</span></label>
                            </div>
                            <input type="hidden" id="preferencias" name="preferencias" value="">
                            <span class="input-error" data-error-for="favorite-genres"></span>
                        </fieldset>
                    </div>

                    <div class="input-group">
                        <input type="email" id="email" name="email" placeholder=" "
                            value="<?= htmlspecialchars($prefillEmail, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email"
                            required>
                        <label for="email">Correo electrónico</label>
                        <span class="input-error" data-error-for="email"></span>
                    </div>

                    <div class="input-group">
                        <input type="password" id="password" name="password" placeholder=" "
                            autocomplete="current-password" required>
                        <label for="password">Contraseña</label>
                        <button type="button" id="toggle-password" class="password-toggle"
                            aria-label="Mostrar contraseña" aria-controls="password">Mostrar</button>
                        <span class="input-error" data-error-for="password"></span>
                    </div>

                    <div id="register-tail" class="register-tail" hidden>
                        <div class="input-group">
                            <input type="password" id="verified-password" name="verified-password" placeholder=" "
                                autocomplete="new-password" required>
                            <label for="verified-password">Verificar contraseña</label>
                            <button type="button" id="toggle-verified-password" class="password-toggle"
                                aria-label="Mostrar contraseña de verificación"
                                aria-controls="verified-password">Mostrar</button>
                            <span class="input-error" data-error-for="verified-password"></span>
                        </div>

                        <div id="terms-group" class="terms-group">
                            <label class="checkbox-label" for="terminos">
                                <input type="checkbox" id="terminos" name="terminos" value="aceptado" required>
                                <span>Acepto los <a href="https://help.netflix.com/legal/termsofuse">términos y
                                        condiciones</a> y la política de <a
                                        href="https://help.netflix.com/legal/privacy">privacidad</a>.</span>
                            </label>
                            <span class="terms-error" data-error-for="terminos"></span>
                        </div>
                    </div>

                    <input type="hidden" id="register-submit-value" name="btnRegistrarse" value="1">
                    <button type="submit" id="submit-btn" class="btn" name="btnRegistrarse" value="1">
                        Iniciar sesión
                    </button>
                    <span class="login-server-error"><?= $varLoginErr !== '' ? htmlspecialchars($varLoginErr, ENT_QUOTES, 'UTF-8') : '' ?></span>

                    <div id="login-options" class="form-meta">
                        <label class="checkbox-label" for="remember-me">
                            <input type="checkbox" id="remember-me" name="remember-me" checked>
                            <span>Recuérdame</span>
                        </label>
                        <a href="#ayuda" class="help-link" id="forgot-link">¿Necesitas ayuda?</a>
                    </div>
                </form>

                <div class="auth-switch">
                    <span id="switch-text">¿Primera vez en Netflix?</span>
                    <button type="button" id="switch-mode-btn" class="link-btn">
                        Suscríbete ahora
                    </button>
                </div>
            </section>
        </main>

        <footer class="auth-footer">
            <div class="Flinks">
                <a href="https://help.netflix.com/support/412">Preguntas frecuentes</a>
                <a href="https://help.netflix.com/">Centro de ayuda</a>
                <a href="https://help.netflix.com/legal/privacy">Privacidad</a>
                <a href="https://help.netflix.com/legal/termsofuse">Términos de uso</a>
            </div>
        </footer>
    </div>
    <script src="./js/script.js"></script>
</body>

</html>
