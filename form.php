<?php
require_once __DIR__ . '/seguridad.php';
FNC_INICIAR_SESION();
if (!isset($_SESSION['id_persona'], $_SESSION['rol'])){
    header('Location: login.php');
    exit();
}
if ($_SESSION['rol'] !== 'admin'){
    header('Location: user.php');
    exit();
}
require_once __DIR__ . '/conn.php';
$varTokenCsrf = FNC_OBTENER_TOKEN_CSRF();
$varErrores = [];
$pdo = null;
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

// ----------- INSERTAR / ACTUALIZAR -----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnRegistrarse'])) {

    // variables vacías
    $varNombre = "";
    $varCedula = "";
    $varEmail = "";
    $varPassword = "";
    $varVerifiedPassword = "";
    $varFechaNacimiento = "";
    $varTelefono = "";
    $varPreferencias = "";
    $varGenero = "";
    $varIdPersona = 0;
    $varTerminos = "";
    $varPatronNombre = '/\A[\p{L}\p{M} \'-]{2,60}\z/u';

    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrores['general'] = 'La solicitud venció o no es válida. Recarga la página e inténtalo de nuevo.';
    }

    // capturar datos del formulario
    if (isset($_POST['id_persona']) && is_string($_POST['id_persona'])) {
        $idValidado = filter_var($_POST['id_persona'], FILTER_VALIDATE_INT);
        if ($idValidado !== false && $idValidado >= 0) {
            $varIdPersona = $idValidado;
        } else {
            $varErrores['id_persona'] = 'Error el id no es valido';
        }
    } else {
        $varErrores['id_persona'] = 'Error el id no es valido';
    }
    if (isset($_POST['nombre']) && is_string($_POST['nombre'])) {
        if (preg_match($varPatronNombre, trim($_POST['nombre']))) {
            $varNombre = trim($_POST['nombre']);
        } else {
            $varErrores['nombre'] = 'Error el nombre debe ser texto';
        }
    } else {
        $varErrores['nombre'] = 'Error el nombre de ser texo';
    }
    if (isset($_POST['cedula']) && is_string($_POST['cedula'])) {
        $varFormato = '/^(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})$/i';
        if (preg_match($varFormato, trim($_POST['cedula']))) {
            $varCedula = trim($_POST['cedula']);
        } else {
            $varErrores['cedula'] = 'Error en el formato de cedula';
        }
    } else {
        $varErrores['cedula'] = 'Error en el formato de cedula';
    }
    if (isset($_POST['email']) && is_string($_POST['email'])) {
        $varEmail = trim($_POST['email']);
        if (filter_var($varEmail, FILTER_VALIDATE_EMAIL) === false) {
            $varErrores['email'] = 'Correo invalido';
        }
    } else {
        $varErrores['email'] = 'Correo invalido';
    }
    if (isset($_POST['password'], $_POST['verified-password']) && is_string($_POST['password']) && is_string($_POST['verified-password'])) {
        if ($_POST['password'] !== $_POST['verified-password']) {
            $varErrores['password'] = 'Error las contraseñas no coinciden';
        }
        $varPassword = $_POST['password'];
        $varVerifiedPassword = $_POST['verified-password'];
    } else {
        $varErrores['password'] = 'Error en las contraseñas';
    }
    if (isset($_POST['fechaNac']) && is_string($_POST['fechaNac'])) {
        $varFechaNacimiento = $_POST['fechaNac'];
        if (!validarFecha($varFechaNacimiento)) {
            $varErrores['fechaNac'] = 'Error en la fecha de nacimiento';
        }
    } else {
        $varErrores['fechaNac'] = 'Error en la fecha de nacimiento';
    }
    if (isset($_POST['telefono']) && is_string($_POST['telefono'])) {
        if (preg_match('/\A\+?[0-9]{6,15}\z/', trim($_POST['telefono']))) {
            $varTelefono = trim($_POST['telefono']);
        } else {
            $varErrores['telefono'] = 'Error en el formato de telefono';
        }
    } else {
        $varErrores['telefono'] = 'Error en el formato de telefono';
    }
    if (isset($_POST['preferencias'])) {
        if (is_string($_POST['preferencias'])) {
            $preferencias = trim($_POST['preferencias']);
            if (mb_strlen($preferencias, 'UTF-8') <= 35) {
                $varPreferencias = $preferencias;
            } else {
                $varErrores['preferencias'] = 'Error la longitud maxima es de 35 caracteres';
            }
        } else {
            $varErrores['preferencias'] = 'Error el valor preferencias no es valido';
        }
    }
    if (isset($_POST['genero']) && is_string($_POST['genero'])) {
        if (in_array(strtolower($_POST['genero']), ['masculino', 'femenino'], true)) {
            $varGenero = $_POST['genero'];
        } else {
            $varErrores['genero'] = 'Error seleccione un genero valido';
        }
    } else {
        $varErrores['genero'] = 'Error seleccione un genero valido';
    }
    if (isset($_POST['terminos']) && is_string($_POST['terminos']) && $_POST['terminos'] === 'aceptado') {
        $varTerminos = $_POST['terminos'];
    } else {
        $varErrores['terminos'] = 'Debes aceptar los términos.';
    }

    if ($varIdPersona === 0 && $varPassword === '') {
        $varErrores['password'] = 'La contraseña es obligatoria.';
    } elseif ($varPassword !== $varVerifiedPassword) {
        $varErrores['password'] = 'Las contraseñas no coinciden.';
    } elseif ($varPassword !== '' && (mb_strlen($varPassword, 'UTF-8') < 8 || mb_strlen($varPassword, 'UTF-8') > 128)) {
        $varErrores['password'] = 'La contraseña debe tener entre 8 y 128 caracteres.';
    }

    // validación básica
    if (strlen(trim($varNombre)) < 5 || strlen(trim($varCedula)) < 7 || $varEmail === '' || $varFechaNacimiento === '' || $varTelefono === '' || $varGenero === '' || $varTerminos !== 'aceptado') {
        $varErrores['general'] = 'Revisa los campos obligatorios antes de guardar.';
    }

    if (empty($varErrores) && $pdo instanceof PDO) {

        // -------- INSERT --------
        // validar contraseña
        if ($varIdPersona === 0) {
            try {
                $sql = "INSERT INTO t_clientes_datospersonales 
                (nombre_completo, cedula, correo, contrasena, fecha_nacimiento, telefono, genero, generos_fav )
                VALUES(:nombre, :cedula, :email, :contrasena, :fecha_nacimiento, :telefono, :genero, :generos_fav )";

                $passwordHash = password_hash($varPassword, PASSWORD_DEFAULT); // encriptar contraseña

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

                // redirección
                header("Location: form.php?msg=creado");
                exit();

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $varErrores['general'] = 'No se pudo crear el registro. Intentalo de nuevo';
            }

            // -------- UPDATE --------
        } elseif ($varIdPersona > 0) {

            try {
                $sqlUpt = "UPDATE t_clientes_datospersonales 
                SET nombre_completo = :nombre_completo, 
                cedula = :cedula, 
                correo = :correo, 
                contrasena = :contrasena, 
                fecha_nacimiento = :fecha_nacimiento, 
                telefono = :telefono, 
                genero = :genero, 
                generos_fav = :generos_fav
                WHERE id_persona = :id_persona";

                $consultaPersona = $pdo->prepare('SELECT contrasena FROM t_clientes_datospersonales WHERE id_persona = :id LIMIT 1');
                $consultaPersona->execute([':id' => $varIdPersona]);
                $varPersonaActualizada = $consultaPersona->fetch(PDO::FETCH_ASSOC);
                if ($varPersonaActualizada === false) {
                    $varErrores['id_persona'] = 'No se encontró el registro que intentas actualizar.';
                } elseif ($varPassword !== '') {
                    $passwordHash = password_hash($varPassword, PASSWORD_DEFAULT);
                } else {
                    $passwordHash = $varPersonaActualizada['contrasena'];
                }

                if (empty($varErrores)) {
                    $stmt = $pdo->prepare($sqlUpt);
                    $stmt->execute([
                        ':id_persona' => $varIdPersona,
                        ':nombre_completo' => $varNombre,
                        ':cedula' => $varCedula,
                        ':correo' => $varEmail,
                        ':contrasena' => $passwordHash,
                        ':fecha_nacimiento' => $varFechaNacimiento,
                        ':telefono' => $varTelefono,
                        ':genero' => $varGenero,
                        ':generos_fav' => $varPreferencias
                    ]);

                    // redirección
                    header("Location: form.php?msg=actualizado");
                    exit();
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $varErrores['general'] = 'No se pudo actualizar el registro. Inténtalo de nuevo.';
            }
        }
    }
}
// ----------- EDITAR -----------
if (isset($_GET['editar']) && $pdo instanceof PDO) {
    $idRecibido = $_GET['editar'];
    $idValidado = is_string($idRecibido) ? filter_var($idRecibido, FILTER_VALIDATE_INT) : false;

    if ($idValidado === false || $idValidado <= 0) {
        $varErrores['editar'] = 'El id no es valido';
    } else {
        try {
            $sql = "SELECT id_persona, nombre_completo, cedula, correo, fecha_nacimiento, telefono, genero, generos_fav FROM t_clientes_datospersonales WHERE id_persona = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $idValidado); // enlazamos el parámetro
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC); // obtenemos los datos
            if ($resultado === false) {
                $varErrores['editar'] = 'No se encontro el registro';
            } else {
                $persona = $resultado;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $varErrores['general'] = 'Error no se pudo cargar el registro';
        }
    }
}

// ----------- ELIMINAR -----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar'])) {
    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrores['eliminar'] = 'La solicitud venció o no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif (!($pdo instanceof PDO)) {
        $varErrores['eliminar'] = 'No se pudo eliminar el registro. Inténtalo más tarde.';
    } else {
    $idRecibido = $_POST['eliminar'];
    $idValidado = is_string($idRecibido) ? filter_var($idRecibido, FILTER_VALIDATE_INT) : false;
    if ($idValidado === false || $idValidado <= 0) {
        $varErrores['eliminar'] = 'El id no es valido';
    } else {
        try {
            $sql = "DELETE FROM t_clientes_datospersonales WHERE id_persona = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":id", $idValidado);
            $stmt->execute();
            if ($stmt->rowCount() === 1) {
                header("Location: form.php?msg=eliminado");
                exit();
            }
            $varErrores['eliminar'] = 'No se encontro el registro';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $varErrores['eliminar'] = 'Error no se pudo eliminar el registro';
        }

    }
    }
}

if (isset($persona['correo'])) {
    $varEmail = $persona['correo'];
} elseif (isset($_GET['email-port']) && is_string($_GET['email-port'])) {
    $varEmail = trim($_GET['email-port']);
}
if (!empty($varErrores)) {
    foreach ($varErrores as $error) {
        echo '<p>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
    }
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
        <form action="" method="POST" <?= !isset($persona) ? 'hidden' : '';?>>
            <h1>
                <?php echo isset($persona) ? "Actualizar Usuario" : "Formulario de Registro" ?>
            </h1>

            <label for="nombre">Nombre Completo:
                <input type="text" id="nombre" name="nombre"
                    value="<?= isset($persona) ? htmlspecialchars($persona['nombre_completo'], ENT_QUOTES, 'UTF-8') : '' ?>"
                    required>
                <input type="hidden" name="id_persona"
                    value="<?= isset($persona) ? (int) $persona['id_persona'] : 0 ?>">
                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label for="cedula">Cedula:
                <input type="text" id="cedula" name="cedula"
                    value="<?= isset($persona) ? htmlspecialchars($persona['cedula'], ENT_QUOTES, 'UTF-8') : '' ?>"
                    <?= isset($persona['cedula']) ? 'readonly' : '' ?> required>
            </label for="email">Correo Electrónico:
            <input type="email" id="email" name="email"
                value="<?= isset($varEmail) ? htmlspecialchars($varEmail, ENT_QUOTES, 'UTF-8') : '' ?>"
                <?= isset($persona['correo']) ? 'readonly' : '' ?> required>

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
                    value="<?= isset($persona) ? htmlspecialchars($persona['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') : '' ?>"
                    required>
            </label>
            <label for="telefono">Teléfono:
                <input type="tel" id="telefono" name="telefono" maxlength="16" minlength="6"
                    value="<?= isset($persona) ? htmlspecialchars($persona['telefono'], ENT_QUOTES, 'UTF-8') : '' ?>" required>
            </label>
            <fieldset>
                <legend>Género</legend>
                <label for="generoM">
                    Masculino
                    <input type="radio" id="generoM" name="genero" value="Masculino" <?php if (isset($persona) && $persona['genero'] == "Masculino")
                        echo "checked"; ?> required>
                </label>
                <label for="generoF">
                    Femenino
                    <input type="radio" id="generoF" name="genero" value="Femenino" <?php if (isset($persona) && $persona['genero'] == "Femenino")
                        echo "checked"; ?>>
                </label>
            </fieldset>
            <label for="preferencias">
                Géneros favoritos:
                <textarea name="preferencias" id="preferencias" maxlength="35"
                    placeholder="Ej: Acción, Comedia, Drama."><?= isset($persona) ? htmlspecialchars($persona['generos_fav'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
            </label>
            <label for="terminos">
                <input type="checkbox" id="terminos" name="terminos" value="aceptado" <?php if (isset($persona))
                    echo "checked" ?>
                        required>
                    Aceptar Terminos y Condiciones
                </label>

                <button type="submit" id="btnRegistrarse" name="btnRegistrarse">
                <?php echo isset($persona) ? "Actualizar" : "Registrarse"; ?>
            </button>
        </form>
    </main>

    <div class="table-cont">
        <table id="user-table" class="user-table">
            <tr>
                <th>&nbsp;</th>
                <th>Nombre Completo</th>
                <th>Cedula</th>
                <th>Correo Electrónico</th>
                <th>Fecha de Nacimiento</th>
                <th>Telefono</th>
                <th>Genero</th>
                <th>Preferencias</th>
                <th>&nbsp;</th>
            </tr>

            <?php
            $PERSONAS = [];
            if ($pdo instanceof PDO) {
                try {
                    $stmt = $pdo->query("SELECT id_persona, nombre_completo, cedula, correo, fecha_nacimiento, telefono, genero, generos_fav FROM t_clientes_datospersonales ORDER BY nombre_completo");
                    $PERSONAS = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    echo '<tr><td colspan="9">No se pudo cargar la lista. Inténtalo más tarde.</td></tr>';
                }
            }
            foreach ($PERSONAS as $PERSONA) {
                echo "<tr>";
                echo "<td><a href='?editar=" . (int) $PERSONA['id_persona'] . "'>Editar</a></td>";
                echo "<td data-label='Nombre'>" . htmlspecialchars($PERSONA['nombre_completo'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Cedula'>" . htmlspecialchars($PERSONA['cedula'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Correo'>" . htmlspecialchars($PERSONA['correo'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Fecha de nacimiento'>" . htmlspecialchars($PERSONA['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Telefono'>" . htmlspecialchars($PERSONA['telefono'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Genero'>" . htmlspecialchars($PERSONA['genero'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td data-label='Preferencias'>" . htmlspecialchars($PERSONA['generos_fav'], ENT_QUOTES, 'UTF-8') . "</td>";
                echo "<td>
                        <form method='POST' action='form.php' onsubmit=\"return confirm('Eliminar este registro?')\">
                            <input type='hidden' name='token_csrf' value='" . htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') . "'>
                            <input type='hidden' name='eliminar' value='" . (int) $PERSONA['id_persona'] . "'> 
                            <button type='submit'>Eliminar</button>
                        </form>
                    </td>";
                //echo "<td><a href='#' onclick='FNC_CONFIRMAR_ELIMINAR(" . $PERSONA['id_persona'] . ")' >Eliminar</a></td>";
                echo "</tr>";
            }
            ?>


        </table>
    </div>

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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- libreria para poner alerta bonitas que alert()  -->
    <script src="./js/script.js"></script>
    <script>
        <?php if (isset($_GET['msg'])) { ?>

            <?php if ($_GET['msg'] == "creado") { ?>
                Swal.fire("Listo", "Usuario registrado", "success");
            <?php } ?>

            <?php if ($_GET['msg'] == "actualizado") { ?>
                Swal.fire("Listo", "Datos actualizados", "success");
            <?php } ?>

            <?php if ($_GET['msg'] == "eliminado") { ?>
                Swal.fire("Eliminado", "Usuario eliminado", "warning");
            <?php } ?>

        <?php } ?>
    </script>
</body>


</html>
