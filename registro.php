<?php
include "conn.php"; // conexión a la BD
$pdo = new Conn(); // instancia de la conexión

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
$varErrores = [];
$varNombre = '';
$varCedula = '';
$varEmail = '';
$varPassword = '';
$varVerifiedPassword = '';
$varFechaNacimiento = '';
$varTelefono = '';
$varPreferencias = '';
$varGenero = '';

if (isset($_POST['btnRegistrarse'])) {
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
    if (!isset($varErrores['email']) && $varEmail !== '') {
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

foreach ($varErrores as $error) {
    echo '<p>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
}
?>


<!DOCTYPE html>
<html>

<head>
    <title>Netflix</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/form.css">
</head>

<body>
    <header>
        <div class="logo-continer">
            <a href="./index.html">
                <img src="./utilidades/img/logo_netflix.png" alt="netflix">
            </a>
        </div>
    </header>
    <main>
        <form action="" method="POST">
            <h1>
                Formulario de Registro
            </h1>

            <label for="nombre">Nombre Completo:
                <input type="text" id="nombre" name="nombre"
                    value="<?= htmlspecialchars($varNombre, ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label for="cedula">Cedula:
                <input type="text" id="cedula" name="cedula"
                    value="<?= htmlspecialchars($varCedula, ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label for="email">Correo Electrónico:
                <input type="email" id="email" name="email"
                    value="<?= htmlspecialchars($varEmail, ENT_QUOTES, 'UTF-8') ?>" required>
                <p id="error-email"></p>
            </label>
            <label for="password">
                Contraseña:
                <input type="password" id="password" name="password">
            </label>
            <label for="verified-password">
                Confirmar contraseña:
                <input type="password" id="verified-password" name="verified-password">
                <p id="error-pass"></p>
            </label>
            <label for="fechaNac">Fecha de nacimiento:
                <input type="date" id="fechaNac" name="fechaNac"
                    value="<?= htmlspecialchars($varFechaNacimiento, ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label for="telefono">Teléfono:
                <input type="tel" id="telefono" name="telefono" required
                    value="<?= htmlspecialchars($varTelefono, ENT_QUOTES, 'UTF-8') ?>" maxlength="16" minlength="6">
            </label>
            <fieldset>
                <legend>Género</legend>
                <label for="generoM">
                    Masculino
                    <input type="radio" id="generoM" name="genero" value="Masculino"
                        <?= strtolower($varGenero) === 'masculino' ? 'checked' : '' ?> required>
                </label>
                <label for="generoF">
                    Femenino
                    <input type="radio" id="generoF" name="genero" value="Femenino"
                        <?= strtolower($varGenero) === 'femenino' ? 'checked' : '' ?>>
                </label>
            </fieldset>
            <label for="preferencias">
                Géneros favoritos:
                <textarea name="preferencias" id="preferencias" maxlength="35"
                    placeholder="Ej: Acción, Comedia, Drama.">
                    <?= htmlspecialchars($varPreferencias, ENT_QUOTES, 'UTF-8') ?>
                </textarea>
            </label>
            <label for="terminos">
                <input type="checkbox" id="terminos" name="terminos" value="aceptado" required>
                Aceptar Terminos y Condiciones
            </label>

            <button type="submit" id="btnRegistrarse" name="btnRegistrarse">
                Registrarse
            </button>
        </form>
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