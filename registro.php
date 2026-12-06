<?php
require_once __DIR__ . '/seguridad.php';
FNC_INICIAR_SESION();
$varTokenCsrf = FNC_OBTENER_TOKEN_CSRF();
require_once __DIR__ . '/conn.php';

$pdo = null;
$varErrores = [];
try {
    $pdo = new Conn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $varErrores['general'] = 'No se pudo conectar con el servicio. Inténtalo más tarde.';
}

function validarFecha(
    string $fecha,
    string $formato = 'Y-m-d',
    int $maximo = 120
): bool {
    $zona = new DateTimeZone('America/Panama');
    $dateTime = DateTimeImmutable::createFromFormat($formato, $fecha, $zona);
    //validar el formato y si es una fecha real 
    if ($dateTime === false || $dateTime->format($formato) !== $fecha) {
        return false;
    }
    $fechaIngresada = $dateTime->setTime(0, 0, 0);
    $hoy = new DateTimeImmutable('today', $zona);
    $fechaMinima = $hoy->modify("-{$maximo} years");

    return $fechaIngresada <= $hoy && $fechaIngresada >= $fechaMinima;
}

// ----------- REGISTRO -----------
$varNombre = '';
$varCedula = '';
$varEmail = '';
$varPassword = '';
$varVerifiedPassword = '';
$varFechaNacimiento = '';
$varTelefono = '';
$varPreferencias = '';
$varGenero = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnRegistrarse'])) {
    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrores['general'] = 'La solicitud venció o no es válida. Recarga la página e inténtalo de nuevo.';
    }

    if (isset($_POST['nombre']) && is_string($_POST['nombre'])) {
        $varNombre = trim($_POST['nombre']);

        if (!preg_match('/\A[\p{L}\p{M} \'-]{2,60}\z/u', $varNombre)) {
            $varErrores['nombre'] = 'El nombre no tiene un formato válido.';
        }
    } else {
        $varErrores['nombre'] = 'El nombre es obligatorio.';
    }

    if (isset($_POST['cedula']) && is_string($_POST['cedula'])) {
        $varCedula = trim($_POST['cedula']);
        $formatoCedula = '/\A(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})\z/i';

        if (!preg_match($formatoCedula, $varCedula)) {
            $varErrores['cedula'] = 'La cédula no tiene un formato válido.';
        }
    } else {
        $varErrores['cedula'] = 'La cédula es obligatoria.';
    }

    if (isset($_POST['email']) && is_string($_POST['email'])) {
        $varEmail = trim($_POST['email']);

        if (filter_var($varEmail, FILTER_VALIDATE_EMAIL) === false) {
            $varErrores['email'] = 'El correo no tiene un formato válido.';
        }
    } else {
        $varErrores['email'] = 'El correo es obligatorio.';
    }

    if (
        isset($_POST['password'], $_POST['verified-password'])
        && is_string($_POST['password'])
        && is_string($_POST['verified-password'])
    ) {
        $varPassword = $_POST['password'];
        $varVerifiedPassword = $_POST['verified-password'];

        if ($varPassword === '') {
            $varErrores['password'] = 'La contraseña es obligatoria.';
        } elseif ($varPassword !== $varVerifiedPassword) {
            $varErrores['password'] = 'Las contraseñas no coinciden.';
        } elseif (mb_strlen($varPassword, 'UTF-8') < 8 || mb_strlen($varPassword, 'UTF-8') > 128) {
            $varErrores['password'] = 'La contraseña debe tener entre 8 y 128 caracteres.';
        }
    } else {
        $varErrores['password'] = 'Debes completar ambos campos de contraseña.';
    }

    if (isset($_POST['fechaNac']) && is_string($_POST['fechaNac'])) {
        $varFechaNacimiento = $_POST['fechaNac'];

        if (!validarFecha($varFechaNacimiento)) {
            $varErrores['fechaNac'] = 'La fecha de nacimiento no es válida.';
        }
    } else {
        $varErrores['fechaNac'] = 'La fecha de nacimiento es obligatoria.';
    }

    if (isset($_POST['telefono']) && is_string($_POST['telefono'])) {
        $varTelefono = trim($_POST['telefono']);

        if (!preg_match('/\A\+?[0-9]{6,15}\z/', $varTelefono)) {
            $varErrores['telefono'] = 'El teléfono no tiene un formato válido.';
        }
    } else {
        $varErrores['telefono'] = 'El teléfono es obligatorio.';
    }

    if (isset($_POST['preferencias']) && is_string($_POST['preferencias'])) {
        $varPreferencias = trim($_POST['preferencias']);

        if (mb_strlen($varPreferencias, 'UTF-8') > 35) {
            $varErrores['preferencias'] = 'Las preferencias permiten hasta 35 caracteres.';
        }
    }

    if (isset($_POST['genero']) && is_string($_POST['genero'])) {
        $generoRecibido = strtolower($_POST['genero']);

        if (in_array($generoRecibido, ['masculino', 'femenino'], true)) {
            $varGenero = ucfirst($generoRecibido);
        } else {
            $varErrores['genero'] = 'Selecciona una opción válida.';
        }
    } else {
        $varErrores['genero'] = 'Selecciona una opción.';
    }

    if (!isset($_POST['terminos']) || !is_string($_POST['terminos']) || $_POST['terminos'] !== 'aceptado') {
        $varErrores['terminos'] = 'Debes aceptar los términos.';
    }
    if ($pdo instanceof PDO && !isset($varErrores['cedula']) && $varCedula !== '') {
        try {
            $sql = 'SELECT 1 FROM t_clientes_datospersonales WHERE cedula = :cedula LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':cedula' => $varCedula]);
            if ($stmt->fetchColumn() !== false) {
                $varErrores['cedula'] = 'Esa cedual ya se encuentra registrada';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $varErrores['general'] = 'No se pudo validar la cedula. Intentelo de nuevo';
        }
    }
    if ($pdo instanceof PDO && !isset($varErrores['email']) && $varEmail !== '') {
        try {
            $sql = 'SELECT 1 FROM t_clientes_datospersonales WHERE correo = :email LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $varEmail]);

            if ($stmt->fetchColumn() !== false) {
                $varErrores['email'] = 'Ese correo ya está registrado.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $varErrores['general'] = 'No se pudo validar el correo. Inténtalo de nuevo.';
        }
    }

    // Crear la cuenta solo si todos los campos son válidos.
    if (empty($varErrores)) {
        try {
            $sql = "INSERT INTO t_clientes_datospersonales
                (nombre_completo, cedula, correo, contrasena, fecha_nacimiento, telefono, genero, generos_fav)
                VALUES
                (:nombre, :cedula, :email, :contrasena, :fecha_nacimiento, :telefono, :genero, :generos_fav)";

            $passwordHash = password_hash($varPassword, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre' => $varNombre,
                ':cedula' => $varCedula,
                ':email' => $varEmail,
                ':contrasena' => $passwordHash,
                ':fecha_nacimiento' => $varFechaNacimiento,
                ':telefono' => $varTelefono,
                ':genero' => $varGenero,
                ':generos_fav' => $varPreferencias
            ]);

            header('Location: registro.php?msg=creado');
            exit();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $varErrores['general'] = 'No se pudo completar el registro. Inténtalo de nuevo.';
        }
    }
}

?>


<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Netflix - Crear cuenta</title>
    <link rel="stylesheet" href="./css/styles.css">
</head>

<body class="auth-page registro-page">
    <div class="auth-backdrop">
        <header class="auth-topbar">
            <a href="./index.html" aria-label="Ir al inicio">
                <img src="./utilidades/img/logo_netflix.png" alt="Netflix">
            </a>
        </header>

        <main class="auth-wrapper">
            <section class="auth-card auth-card--register" aria-live="polite">
                <h1 class="auth-card__title">Crear cuenta</h1>

                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'creado'): ?>
                    <div class="status-banner status-banner--success" role="status">
                        El registro se completó correctamente.
                    </div>
                <?php elseif (!empty($varErrores)): ?>
                    <div class="status-banner" role="alert">
                        <?php foreach ($varErrores as $error): ?>
                            <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form id="auth-form" class="auth-form" action="./registro.php" method="POST" novalidate>
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="register-fields">
                        <div class="form-grid">
                            <div class="input-group">
                                <input type="text" id="nombre" name="nombre" placeholder=" "
                                    value="<?= htmlspecialchars($varNombre, ENT_QUOTES, 'UTF-8') ?>" autocomplete="name"
                                    required>
                                <label for="nombre">Nombre completo</label>
                                <span
                                    class="input-error" id="error-nombre" data-error-for="nombre"><?= isset($varErrores['nombre']) ? htmlspecialchars($varErrores['nombre'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </div>

                            <div class="input-group">
                                <input type="text" id="cedula" name="cedula" placeholder=" "
                                    value="<?= htmlspecialchars($varCedula, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off"
                                    required>
                                <label for="cedula">Cédula</label>
                                <span
                                    class="input-error" id="error-cedula" data-error-for="cedula"><?= isset($varErrores['cedula']) ? htmlspecialchars($varErrores['cedula'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="input-group">
                                <input type="date" id="fechaNac" name="fechaNac"
                                    value="<?= htmlspecialchars($varFechaNacimiento, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="bday" required>
                                <label for="fechaNac" class="label--pinned">Fecha de nacimiento</label>
                                <span
                                    class="input-error" id="error-fechaNac" data-error-for="fechaNac"><?= isset($varErrores['fechaNac']) ? htmlspecialchars($varErrores['fechaNac'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </div>

                            <fieldset id="genero" class="gender-group" tabindex="-1">
                                <legend>Género</legend>
                                <div class="gender-options">
                                    <label for="generoM">
                                        <input type="radio" id="generoM" name="genero" value="Masculino"
                                            <?= strtolower($varGenero) === 'masculino' ? 'checked' : '' ?> required>
                                        Masculino
                                    </label>
                                    <label for="generoF">
                                        <input type="radio" id="generoF" name="genero" value="Femenino"
                                            <?= strtolower($varGenero) === 'femenino' ? 'checked' : '' ?>>
                                        Femenino
                                    </label>
                                </div>
                                <span class="input-error"
                                    data-error-for="genero"><?= isset($varErrores['genero']) ? htmlspecialchars($varErrores['genero'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </fieldset>
                        </div>

                        <div class="form-grid">
                            <div class="input-group">
                                <input type="tel" id="telefono" name="telefono" placeholder=" "
                                    value="<?= htmlspecialchars($varTelefono, ENT_QUOTES, 'UTF-8') ?>"
                                    autocomplete="tel" maxlength="16" minlength="6" required>
                                <label for="telefono">Teléfono</label>
                                <span
                                    class="input-error" id="error-telefono" data-error-for="telefono"><?= isset($varErrores['telefono']) ? htmlspecialchars($varErrores['telefono'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </div>
                        </div>

                        <?php $preferenciasSeleccionadas = array_filter(array_map('trim', explode(',', $varPreferencias))); ?>
                        <fieldset id="favorite-genres" class="fieldset-group" tabindex="-1">
                            <legend class="fieldset-label">Géneros favoritos</legend>
                            <div class="genre-chips">
                                <?php foreach (['Acción', 'Drama', 'Comedia', 'Ciencia ficción', 'Terror', 'Suspenso', 'Documental', 'Animación'] as $opcionGenero): ?>
                                    <label class="chip">
                                        <input type="checkbox" name="genre-option"
                                            value="<?= htmlspecialchars($opcionGenero, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= in_array($opcionGenero, $preferenciasSeleccionadas, true) ? 'checked' : '' ?>>
                                        <span><?= htmlspecialchars($opcionGenero, ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" id="preferencias" name="preferencias"
                                value="<?= htmlspecialchars($varPreferencias, ENT_QUOTES, 'UTF-8') ?>">
                            <span class="input-error"
                                data-error-for="favorite-genres"><?= isset($varErrores['preferencias']) ? htmlspecialchars($varErrores['preferencias'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                        </fieldset>
                    </div>

                    <div class="input-group">
                        <input type="email" id="email" name="email" placeholder=" "
                            value="<?= htmlspecialchars($varEmail, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email"
                            required>
                        <label for="email">Correo electrónico</label>
                        <span
                            class="input-error" id="error-email" data-error-for="email"><?= isset($varErrores['email']) ? htmlspecialchars($varErrores['email'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </div>

                    <div class="input-group">
                        <input type="password" id="password" name="password" placeholder=" " autocomplete="new-password"
                            required>
                        <label for="password">Contraseña</label>
                        <button type="button" id="toggle-password" class="password-toggle"
                            aria-label="Mostrar contraseña" aria-controls="password">Mostrar</button>
                        <span
                            class="input-error" id="error-password" data-error-for="password"><?= isset($varErrores['password']) ? htmlspecialchars($varErrores['password'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </div>

                    <div class="register-tail">
                        <div class="input-group">
                            <input type="password" id="verified-password" name="verified-password" placeholder=" "
                                autocomplete="new-password" required>
                            <label for="verified-password">Verificar contraseña</label>
                            <button type="button" id="toggle-verified-password" class="password-toggle"
                                aria-label="Mostrar contraseña de verificación"
                                aria-controls="verified-password">Mostrar</button>
                            <span class="input-error" id="error-verified-password" data-error-for="verified-password"></span>
                        </div>

                        <div id="terms-group" class="terms-group">
                            <label class="checkbox-label" for="terminos">
                                <input type="checkbox" id="terminos" name="terminos" value="aceptado" <?= isset($_POST['terminos']) && $_POST['terminos'] === 'aceptado' ? 'checked' : '' ?> required>
                                <span>Acepto los términos y condiciones y la política de privacidad.</span>
                            </label>
                            <span
                                class="terms-error" id="error-terminos" data-error-for="terminos"><?= isset($varErrores['terminos']) ? htmlspecialchars($varErrores['terminos'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                        </div>
                    </div>

                    <input type="hidden" name="btnRegistrarse" value="1">
                    <button type="submit" id="submit-btn" class="btn" name="btnRegistrarse" value="1">
                        Completar registro
                    </button>
                </form>
            </section>
        </main>

        <footer class="auth-footer">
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
    </div>
    <script src="./js/script.js"></script>
</body>

</html>
