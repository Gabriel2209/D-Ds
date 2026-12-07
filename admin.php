<?php
require_once __DIR__ . '/seguridad.php';
FNC_INICIAR_SESION();
if (!isset($_SESSION['id_persona'], $_SESSION['rol'])) {
    header('Location: login.php');
    exit();
}
if ($_SESSION['rol'] !== 'admin') {
    header('Location: user.php');
    exit();
}

require_once __DIR__ . '/conn.php';
$varTokenCsrf = FNC_OBTENER_TOKEN_CSRF();
$varUsuariosAdmin = [];
$varDatosEdicionAdmin = [];
$varErroresEdicionAdmin = [];
$varMostrarModalEdicion = false;
$varEsCrearCuentaAdmin = false;
$pdo = null;
$varErrorAdmin = '';
$varErrorCargaAdmin = false;
$varMensajeAdmin = '';
$varBusquedaAdmin = isset($_GET['buscar']) && is_string($_GET['buscar'])
    ? trim($_GET['buscar'])
    : '';
$varPaginaAdmin = isset($_GET['pagina']) && is_string($_GET['pagina'])
    ? filter_var($_GET['pagina'], FILTER_VALIDATE_INT)
    : 1;
$varPaginaAdmin = $varPaginaAdmin === false || $varPaginaAdmin < 1 ? 1 : $varPaginaAdmin;
$varFilasPorPagina = 5;
$varTotalUsuariosAdmin = 0;
$varTotalPaginasAdmin = 1;

function FNC_VALIDAR_FECHA_ADMIN(string $varFecha, int $varEdadMaxima = 120): bool
{
    $varZonaHoraria = new DateTimeZone('America/Panama');
    $varFechaConvertida = DateTimeImmutable::createFromFormat('!Y-m-d', $varFecha, $varZonaHoraria);
    if ($varFechaConvertida === false || $varFechaConvertida->format('Y-m-d') !== $varFecha) {
        return false;
    }

    $varHoy = new DateTimeImmutable('today', $varZonaHoraria);
    $varFechaMinima = $varHoy->modify("-{$varEdadMaxima} years");
    return $varFechaConvertida <= $varHoy && $varFechaConvertida >= $varFechaMinima;
}

if (isset($_GET['msg']) && is_string($_GET['msg'])) {
    $varMensajeAdmin = match ($_GET['msg']) {
        'actualizado' => 'Los datos del usuario se actualizaron correctamente.',
        'eliminado' => 'La cuenta se eliminó correctamente.',
        'creado' => 'La cuenta se creó correctamente.',
        default => ''
    };
}

try {
    $pdo = new Conn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $varErrorAdmin = 'No se pudo conectar con el servicio. Inténtalo más tarde.';
    $varErrorCargaAdmin = true;
}

$VAR_NOMBRE_ADMIN = isset($_SESSION['nombre_completo']) && is_string($_SESSION['nombre_completo'])
    ? trim($_SESSION['nombre_completo'])
    : 'Administrador';
$VAR_NOMBRE_ADMIN = $VAR_NOMBRE_ADMIN !== '' ? $VAR_NOMBRE_ADMIN : 'Administrador';
$VAR_ROL_ADMIN = 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnEliminar'])) {
    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrorAdmin = 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif (!($pdo instanceof PDO)) {
        $varErrorAdmin = 'No se pudo eliminar la cuenta. Inténtalo más tarde.';
    } else {
        $varIdRecibido = $_POST['id_persona'] ?? null;
        $varIdPersona = is_string($varIdRecibido)
            ? filter_var($varIdRecibido, FILTER_VALIDATE_INT)
            : false;

        if ($varIdPersona === false || $varIdPersona <= 0) {
            $varErrorAdmin = 'La cuenta seleccionada no es válida.';
        } else {
            try {
                $varEliminarUsuario = $pdo->prepare(
                    "DELETE FROM t_clientes_datospersonales WHERE id_persona = :id AND rol = 'user'"
                );
                $varEliminarUsuario->execute([':id' => $varIdPersona]);

                if ($varEliminarUsuario->rowCount() === 1) {
                    header('Location: admin.php?msg=eliminado');
                    exit();
                }
                $varErrorAdmin = 'No se encontró una cuenta de usuario para eliminar.';
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $varErrorAdmin = 'No se pudo eliminar la cuenta. Inténtalo de nuevo.';
            }
        }
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    (isset($_POST['btnActualizar']) || isset($_POST['btnCrear']))
) {
    $varEsCrearCuentaAdmin = isset($_POST['btnCrear']);
    $varMostrarModalEdicion = true;
    $varCamposRecibidos = [
        'nombre' => 'nombre',
        'cedula' => 'cedula',
        'email' => 'email',
        'fechaNac' => 'fechaNac',
        'telefono' => 'telefono',
        'genero' => 'genero',
        'preferencias' => 'preferencias',
        'rol' => 'rol',
        'id_persona' => 'id_persona'
    ];
    foreach ($varCamposRecibidos as $varCampo => $varClave) {
        $varValor = $_POST[$varCampo] ?? '';
        $varDatosEdicionAdmin[$varClave] = is_string($varValor) ? trim($varValor) : '';
    }
    $varTerminosRecibidos = $_POST['terminos'] ?? '';
    $varDatosEdicionAdmin['terminos'] = is_string($varTerminosRecibidos) ? $varTerminosRecibidos : '';
    if ($varEsCrearCuentaAdmin) {
        $varDatosEdicionAdmin['id_persona'] = '0';
        $varDatosEdicionAdmin['rol'] = 'user';
    }
    $varPasswordAdmin = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password']
        : '';
    $varConfirmarPasswordAdmin = isset($_POST['verified-password']) && is_string($_POST['verified-password'])
        ? $_POST['verified-password']
        : '';

    $varIdPersona = $varEsCrearCuentaAdmin
        ? 0
        : filter_var($varDatosEdicionAdmin['id_persona'], FILTER_VALIDATE_INT);
    $varDatosEdicionAdmin['id_persona'] = $varIdPersona === false ? '' : (string) $varIdPersona;
    $varDatosEdicionAdmin['nombre'] = trim($varDatosEdicionAdmin['nombre']);
    $varDatosEdicionAdmin['cedula'] = trim($varDatosEdicionAdmin['cedula']);
    $varDatosEdicionAdmin['email'] = trim($varDatosEdicionAdmin['email']);
    $varDatosEdicionAdmin['telefono'] = trim($varDatosEdicionAdmin['telefono']);
    $varDatosEdicionAdmin['preferencias'] = trim($varDatosEdicionAdmin['preferencias']);
    $varDatosEdicionAdmin['rol'] = strtolower($varDatosEdicionAdmin['rol']);

    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrorAdmin = 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif (!($pdo instanceof PDO)) {
        $varErrorAdmin = 'No se pudieron guardar los cambios. Inténtalo más tarde.';
    } else {
        if ($varIdPersona === false || (!$varEsCrearCuentaAdmin && $varIdPersona <= 0)) {
            $varErroresEdicionAdmin['id_persona'] = 'La cuenta seleccionada no es válida.';
        }
        if (!preg_match('/\A[\p{L}\p{M} \'-]{2,60}\z/u', $varDatosEdicionAdmin['nombre'])) {
            $varErroresEdicionAdmin['nombre'] = 'Ingresa un nombre válido.';
        }
        if (!preg_match('/\A(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})\z/i', $varDatosEdicionAdmin['cedula'])) {
            $varErroresEdicionAdmin['cedula'] = 'Ingresa una cédula válida.';
        }
        if (filter_var($varDatosEdicionAdmin['email'], FILTER_VALIDATE_EMAIL) === false) {
            $varErroresEdicionAdmin['email'] = 'Ingresa un correo válido.';
        }
        if (!FNC_VALIDAR_FECHA_ADMIN($varDatosEdicionAdmin['fechaNac'])) {
            $varErroresEdicionAdmin['fechaNac'] = 'Ingresa una fecha válida, no futura y dentro del rango permitido.';
        }
        if (!preg_match('/\A\+?[0-9]{6,15}\z/', $varDatosEdicionAdmin['telefono'])) {
            $varErroresEdicionAdmin['telefono'] = 'Ingresa un teléfono válido.';
        }
        if (!in_array(strtolower($varDatosEdicionAdmin['genero']), ['masculino', 'femenino'], true)) {
            $varErroresEdicionAdmin['genero'] = 'Selecciona un género válido.';
        } else {
            $varDatosEdicionAdmin['genero'] = ucfirst(strtolower($varDatosEdicionAdmin['genero']));
        }
        if (mb_strlen($varDatosEdicionAdmin['preferencias'], 'UTF-8') > 35) {
            $varErroresEdicionAdmin['preferencias'] = 'Las preferencias permiten hasta 35 caracteres.';
        }
        if (!in_array($varDatosEdicionAdmin['rol'], ['user', 'admin'], true)) {
            $varErroresEdicionAdmin['rol'] = 'Selecciona un rol válido.';
        }
        if ($varEsCrearCuentaAdmin && $varPasswordAdmin === '') {
            $varErroresEdicionAdmin['password'] = 'La contraseña es obligatoria para crear la cuenta.';
        } elseif ($varPasswordAdmin !== '' || $varConfirmarPasswordAdmin !== '') {
            if ($varPasswordAdmin !== $varConfirmarPasswordAdmin) {
                $varErroresEdicionAdmin['password'] = 'Las contraseñas no coinciden.';
            } elseif (mb_strlen($varPasswordAdmin, 'UTF-8') < 8 || mb_strlen($varPasswordAdmin, 'UTF-8') > 128) {
                $varErroresEdicionAdmin['password'] = 'La contraseña debe tener entre 8 y 128 caracteres.';
            }
        }
        if (
            $varEsCrearCuentaAdmin &&
            (!isset($_POST['terminos']) || !is_string($_POST['terminos']) || $_POST['terminos'] !== 'aceptado')
        ) {
            $varErroresEdicionAdmin['terminos'] = 'Confirma que la persona aceptó los términos.';
        }

        if ($varErroresEdicionAdmin !== []) {
            $varErrorAdmin = 'Revisa los campos marcados y vuelve a intentarlo.';
        } else {
            try {
                if (!$varEsCrearCuentaAdmin) {
                    $varBuscarActual = $pdo->prepare(
                        "SELECT contrasena FROM t_clientes_datospersonales WHERE id_persona = :id AND rol = 'user' LIMIT 1"
                    );
                    $varBuscarActual->execute([':id' => $varIdPersona]);
                    $varDatosActuales = $varBuscarActual->fetch(PDO::FETCH_ASSOC);
                    if ($varDatosActuales === false) {
                        $varErrorAdmin = 'No se encontró la cuenta de usuario seleccionada.';
                    }
                } else {
                    $varDatosActuales = false;
                }

                foreach (['cedula' => 'cedula', 'email' => 'correo'] as $varCampoUnico => $varColumnaUnica) {
                    $varConsultaUnica = $pdo->prepare(
                        "SELECT 1 FROM t_clientes_datospersonales WHERE {$varColumnaUnica} = :valor AND id_persona <> :id LIMIT 1"
                    );
                    $varConsultaUnica->execute([
                        ':valor' => $varDatosEdicionAdmin[$varCampoUnico],
                        ':id' => $varIdPersona
                    ]);
                    if ($varConsultaUnica->fetchColumn() !== false) {
                        $varErroresEdicionAdmin[$varCampoUnico] = $varCampoUnico === 'cedula'
                            ? 'Esta cédula ya está registrada.'
                            : 'Este correo ya está registrado.';
                    }
                }

                if ($varErroresEdicionAdmin !== []) {
                    $varErrorAdmin = 'Revisa los campos marcados y vuelve a intentarlo.';
                } elseif ($varErrorAdmin === '') {
                    $varHashPassword = $varEsCrearCuentaAdmin || $varPasswordAdmin !== ''
                        ? password_hash($varPasswordAdmin, PASSWORD_DEFAULT)
                        : $varDatosActuales['contrasena'];

                    if ($varEsCrearCuentaAdmin) {
                        $varCrearUsuario = $pdo->prepare(
                            "INSERT INTO t_clientes_datospersonales (nombre_completo, cedula, correo, contrasena, fecha_nacimiento, telefono, genero, generos_fav, rol) VALUES (:nombre, :cedula, :correo, :contrasena, :fecha, :telefono, :genero, :preferencias, 'user')"
                        );
                        $varCrearUsuario->execute([
                            ':nombre' => $varDatosEdicionAdmin['nombre'],
                            ':cedula' => $varDatosEdicionAdmin['cedula'],
                            ':correo' => $varDatosEdicionAdmin['email'],
                            ':contrasena' => $varHashPassword,
                            ':fecha' => $varDatosEdicionAdmin['fechaNac'],
                            ':telefono' => $varDatosEdicionAdmin['telefono'],
                            ':genero' => $varDatosEdicionAdmin['genero'],
                            ':preferencias' => $varDatosEdicionAdmin['preferencias']
                        ]);
                        header('Location: admin.php?msg=creado');
                        exit();
                    }

                    $varActualizar = $pdo->prepare(
                        "UPDATE t_clientes_datospersonales SET nombre_completo = :nombre, cedula = :cedula, correo = :correo, contrasena = :contrasena, fecha_nacimiento = :fecha, telefono = :telefono, genero = :genero, generos_fav = :preferencias, rol = :rol WHERE id_persona = :id AND rol = 'user'"
                    );
                    $varActualizar->execute([
                        ':nombre' => $varDatosEdicionAdmin['nombre'],
                        ':cedula' => $varDatosEdicionAdmin['cedula'],
                        ':correo' => $varDatosEdicionAdmin['email'],
                        ':contrasena' => $varHashPassword,
                        ':fecha' => $varDatosEdicionAdmin['fechaNac'],
                        ':telefono' => $varDatosEdicionAdmin['telefono'],
                        ':genero' => $varDatosEdicionAdmin['genero'],
                        ':preferencias' => $varDatosEdicionAdmin['preferencias'],
                        ':rol' => $varDatosEdicionAdmin['rol'],
                        ':id' => $varIdPersona
                    ]);
                    header('Location: admin.php?msg=actualizado');
                    exit();
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $varErrorAdmin = 'No se pudieron guardar los cambios. Revisa si el correo o la cédula ya están registrados.';
            }
        }
    }
}

$VAR_NOMBRE_ADMIN = isset($_SESSION['nombre_completo']) && is_string($_SESSION['nombre_completo'])
    ? trim($_SESSION['nombre_completo'])
    : 'Administrador';
$VAR_NOMBRE_ADMIN = $VAR_NOMBRE_ADMIN !== '' ? $VAR_NOMBRE_ADMIN : 'Administrador';
$VAR_ROL_ADMIN = 'Administrador';

if ($pdo instanceof PDO) {
    try {
        $varFiltroBusqueda = $varBusquedaAdmin === ''
            ? " WHERE rol = 'user'"
            : " WHERE rol = 'user' AND (nombre_completo LIKE :nombre OR cedula LIKE :cedula OR correo LIKE :correo)";
        $varParametrosBusqueda = $varBusquedaAdmin === '' ? [] : [
            ':nombre' => '%' . $varBusquedaAdmin . '%',
            ':cedula' => '%' . $varBusquedaAdmin . '%',
            ':correo' => '%' . $varBusquedaAdmin . '%'
        ];
        $varContarUsuarios = $pdo->prepare(
            'SELECT COUNT(*) FROM t_clientes_datospersonales' . $varFiltroBusqueda
        );
        $varContarUsuarios->execute($varParametrosBusqueda);
        $varTotalUsuariosAdmin = (int) $varContarUsuarios->fetchColumn();
        $varTotalPaginasAdmin = max(1, (int) ceil($varTotalUsuariosAdmin / $varFilasPorPagina));
        $varPaginaAdmin = min($varPaginaAdmin, $varTotalPaginasAdmin);
        $varInicioAdmin = ($varPaginaAdmin - 1) * $varFilasPorPagina;
        $varListarUsuarios = $pdo->prepare(
            'SELECT id_persona, nombre_completo, cedula, correo, fecha_nacimiento, telefono, genero, generos_fav, rol FROM t_clientes_datospersonales' . $varFiltroBusqueda . ' ORDER BY nombre_completo, id_persona LIMIT :inicio, :cantidad'
        );
        foreach ($varParametrosBusqueda as $varClave => $varValor) {
            $varListarUsuarios->bindValue($varClave, $varValor);
        }
        $varListarUsuarios->bindValue(':inicio', $varInicioAdmin, PDO::PARAM_INT);
        $varListarUsuarios->bindValue(':cantidad', $varFilasPorPagina, PDO::PARAM_INT);
        $varListarUsuarios->execute();
        $varUsuariosAdmin = $varListarUsuarios->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $varErrorAdmin = 'No se pudo cargar la lista de usuarios. Inténtalo más tarde.';
        $varErrorCargaAdmin = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel administrativo</title>
    <link rel="stylesheet" href="./css/styles.css">
</head>

<body class="admin-dashboard">
    <div class="admin-app">
        <aside class="admin-sidebar" id="adminSidebar" aria-label="Navegación administrativa">
            <div class="admin-sidebar__header">
                <div class="admin-brand">
                    <span class="admin-brand__icon" aria-hidden="true">N</span>
                    <span class="admin-brand__text">Netflix<strong>Admin</strong></span>
                </div>
            </div>

            <nav class="admin-sidebar__nav">
                <span class="admin-nav__titulo">GESTIÓN</span>
                <ul class="admin-nav__lista">
                    <li class="admin-nav__item admin-nav__item--activo">
                        <a class="admin-nav__enlace" href="./admin.php" aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>Usuarios</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="admin-sidebar__footer">
                <div class="admin-perfil">
                    <?php
                    $VAR_INICIALES_ADMIN = '';
                    foreach (preg_split('/\s+/', $VAR_NOMBRE_ADMIN, -1, PREG_SPLIT_NO_EMPTY) as $VAR_PARTE_NOMBRE) {
                        $VAR_INICIALES_ADMIN .= mb_strtoupper(mb_substr($VAR_PARTE_NOMBRE, 0, 1, 'UTF-8'), 'UTF-8');
                        if (mb_strlen($VAR_INICIALES_ADMIN, 'UTF-8') >= 2) {
                            break;
                        }
                    }
                    ?>
                    <div class="admin-perfil__avatar" aria-hidden="true">
                        <?= htmlspecialchars($VAR_INICIALES_ADMIN, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="admin-perfil__info">
                        <span
                            class="admin-perfil__nombre"><?= htmlspecialchars($VAR_NOMBRE_ADMIN, ENT_QUOTES, 'UTF-8') ?></span>
                        <span
                            class="admin-perfil__rol"><?= htmlspecialchars($VAR_ROL_ADMIN, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
                <a class="admin-cerrar-sesion" href="./logout.php">Cerrar sesión</a>
            </div>
        </aside>

        <div class="admin-contenido">
            <header class="admin-topbar">
                <div class="admin-topbar__izquierda">
                    <button type="button" class="admin-boton-icono" id="adminToggleSidebar"
                        aria-label="Alternar menú lateral" aria-controls="adminSidebar" aria-expanded="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" aria-hidden="true">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <form class="admin-busqueda" action="./admin.php" method="GET">
                        <label class="admin-buscador" for="adminSearch">
                            <span class="admin-visualmente-oculto">Buscar por nombre, cédula o correo</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="search" id="adminSearch" name="buscar"
                                value="<?= htmlspecialchars($varBusquedaAdmin, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Buscar usuarios">
                        </label>
                        <button class="admin-boton admin-boton--secundario" type="submit">Buscar</button>
                        <?php if ($varBusquedaAdmin !== ''): ?>
                            <a class="admin-limpiar-busqueda" href="./admin.php">Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </header>

            <main class="admin-principal">
                <div class="admin-encabezado">
                    <div>
                        <h1>Usuarios</h1>
                        <p>Administración de cuentas de la plataforma.</p>
                    </div>
                    <button type="button" class="admin-boton admin-boton--primario" id="adminCreateUserButton">
                        Agregar usuario
                    </button>
                </div>
                <?php if($varMensajeAdmin !== ''): ?>
                    <div class="admin-notificacion admin-notificacion--exito" role="status">
                        <?= htmlspecialchars($varMensajeAdmin, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <?php if ($varErrorAdmin !== ''): ?>
                    <div class="admin-notificacion admin-notificacion--error" role="alert">
                        <?= htmlspecialchars($varErrorAdmin, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <section class="admin-tabla-contenedor" aria-labelledby="adminTablaTitulo">
                    <h2 id="adminTablaTitulo" class="admin-visualmente-oculto">Lista de usuarios</h2>
                    <div class="admin-tabla-responsiva">
                        <table class="admin-tabla">
                            <thead>
                                <tr>
                                    <th scope="col">Usuario</th>
                                    <th scope="col">Cédula</th>
                                    <th scope="col">Correo electrónico</th>
                                    <th scope="col">Fecha de nacimiento</th>
                                    <th scope="col">Teléfono</th>
                                    <th scope="col">Género</th>
                                    <th scope="col">Preferencias</th>
                                    <th scope="col">Rol</th>
                                    <th scope="col" class="admin-tabla__acciones">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="adminUsersTableBody">
                                <?php if ($varErrorCargaAdmin): ?>
                                    <tr>
                                        <td colspan="9">
                                            <div class="admin-vacio" role="status">
                                                No se pudo cargar la lista de usuarios.
                                            </div>
                                        </td>
                                    </tr>
                                <?php elseif (count($varUsuariosAdmin) === 0): ?>
                                    <tr>
                                        <td colspan="9">
                                            <div class="admin-vacio" role="status">
                                                <strong>No hay usuarios registrados</strong>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($varUsuariosAdmin as $varUsuario): ?>
                                        <tr data-admin-user-row>
                                            <td><?= htmlspecialchars($varUsuario['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td><?= htmlspecialchars($varUsuario['cedula'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['correo'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['telefono'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['genero'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['generos_fav'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['rol'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="admin-tabla__acciones">
                                                <button type="button" class="admin-boton admin-boton--secundario"
                                                    data-admin-edit-user
                                                    data-nombre="<?= htmlspecialchars($varUsuario['nombre_completo'], ENT_QUOTES, "UTF-8") ?>"
                                                    data-cedula="<?= htmlspecialchars($varUsuario['cedula'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-correo="<?= htmlspecialchars($varUsuario['correo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-fecha-nac="<?= htmlspecialchars($varUsuario['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-telefono="<?= htmlspecialchars($varUsuario['telefono'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-genero="<?= htmlspecialchars($varUsuario['genero'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-preferencias="<?= htmlspecialchars($varUsuario['generos_fav'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-rol="<?= htmlspecialchars($varUsuario['rol'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-id="<?= (int) $varUsuario['id_persona'] ?>">
                                                    Editar
                                                </button>
                                                <form method="POST" action="./admin.php"
                                                    data-confirm-delete="¿Seguro que quieres eliminar esta cuenta? Esta acción no se puede deshacer.">
                                                    <input type="hidden" name="token_csrf"
                                                        value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="id_persona"
                                                        value="<?= (int) $varUsuario['id_persona'] ?>">
                                                    <button type="submit" class="admin-boton admin-boton--peligro"
                                                        name="btnEliminar" value="1"
                                                        aria-label="Eliminar cuenta de <?= htmlspecialchars($varUsuario['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>">
                                                        Eliminar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($varTotalUsuariosAdmin > 0): ?>
                        <div class="admin-paginacion">
                            <span>Mostrando <?= count($varUsuariosAdmin) ?> de <?= $varTotalUsuariosAdmin ?> usuarios · Página <?= $varPaginaAdmin ?> de <?= $varTotalPaginasAdmin ?></span>
                            <nav aria-label="Páginas de usuarios">
                                <?php if ($varPaginaAdmin > 1): ?>
                                    <a href="?buscar=<?= urlencode($varBusquedaAdmin) ?>&amp;pagina=<?= $varPaginaAdmin - 1 ?>">Anterior</a>
                                <?php endif; ?>
                                <?php if ($varPaginaAdmin < $varTotalPaginasAdmin): ?>
                                    <a href="?buscar=<?= urlencode($varBusquedaAdmin) ?>&amp;pagina=<?= $varPaginaAdmin + 1 ?>">Siguiente</a>
                                <?php endif; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <div class="admin-modal" id="adminEditModal" role="dialog" aria-modal="true" aria-labelledby="adminEditModalTitle"
        data-modo="<?= $varEsCrearCuentaAdmin ? 'crear' : 'editar' ?>"
        <?= $varMostrarModalEdicion ? '' : 'hidden' ?>>
        <div class="admin-modal__caja" role="document">
            <div class="admin-modal__encabezado">
                <h2 id="adminEditModalTitle"><?= $varEsCrearCuentaAdmin ? 'Crear cuenta de usuario' : 'Editar datos del usuario' ?></h2>
                <button type="button" class="admin-modal__cerrar" id="adminCloseEditModal"
                    aria-label="Cerrar modal">&times;</button>
            </div>
            <form id="adminEditForm" method="POST" action="./admin.php" novalidate>
                <input type="hidden" name="id_persona" id="adminEditId"
                    value="<?= htmlspecialchars($varDatosEdicionAdmin['id_persona'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token_csrf"
                    value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <div class="admin-form__grupo">
                    <label for="adminEditName">Nombre completo</label>
                    <input type="text" name="nombre" id="adminEditName" autocomplete="name" minlength="2" maxlength="60" required
                        value="<?= htmlspecialchars($varDatosEdicionAdmin['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditCedula">Cédula</label>
                    <input type="text" name="cedula" id="adminEditCedula" required
                        value="<?= htmlspecialchars($varDatosEdicionAdmin['cedula'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['cedula'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditEmail">Correo electrónico</label>
                    <input type="email" name="email" id="adminEditEmail" autocomplete="email" required
                        value="<?= htmlspecialchars($varDatosEdicionAdmin['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditDate">Fecha de nacimiento</label>
                    <input type="date" name="fechaNac" id="adminEditDate" required
                        value="<?= htmlspecialchars($varDatosEdicionAdmin['fechaNac'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['fechaNac'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditPhone">Teléfono</label>
                    <input type="tel" name="telefono" id="adminEditPhone" minlength="6" maxlength="16" required
                        value="<?= htmlspecialchars($varDatosEdicionAdmin['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditGender">Género</label>
                    <select id="adminEditGender" name="genero" required>
                        <option value="">Selecciona una opción</option>
                        <option value="Masculino" <?= ($varDatosEdicionAdmin['genero'] ?? '') === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                        <option value="Femenino" <?= ($varDatosEdicionAdmin['genero'] ?? '') === 'Femenino' ? 'selected' : '' ?>>Femenino</option>
                    </select>
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['genero'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditPreferences">Géneros favoritos</label>
                    <textarea name="preferencias" id="adminEditPreferences" maxlength="35"><?= htmlspecialchars($varDatosEdicionAdmin['preferencias'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['preferencias'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditPassword">Nueva contraseña (opcional)</label>
                    <input type="password" name="password" id="adminEditPassword" minlength="8" maxlength="128" autocomplete="new-password">
                    <small>Déjala vacía para conservar la contraseña actual.</small>
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditVerifiedPassword">Confirmar nueva contraseña</label>
                    <input type="password" name="verified-password" id="adminEditVerifiedPassword" minlength="8" maxlength="128" autocomplete="new-password">
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['password'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div id="adminRoleGroup" class="admin-form__grupo" <?= $varEsCrearCuentaAdmin ? 'hidden' : '' ?>>
                    <label for="adminEditRole">Rol de la cuenta</label>
                    <select id="adminEditRole" name="rol" required>
                        <option value="user" <?= ($varDatosEdicionAdmin['rol'] ?? 'user') === 'user' ? 'selected' : '' ?>>Usuario</option>
                        <option value="admin" <?= ($varDatosEdicionAdmin['rol'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['rol'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div id="adminTermsGroup" class="admin-terminos" <?= $varEsCrearCuentaAdmin ? '' : 'hidden' ?>>
                    <label for="adminTermsAccepted">
                        <input type="checkbox" id="adminTermsAccepted" name="terminos" value="aceptado"
                            <?= $varEsCrearCuentaAdmin ? 'required' : '' ?>
                            <?= ($varDatosEdicionAdmin['terminos'] ?? '') === 'aceptado' ? 'checked' : '' ?>>
                        Confirmo que el usuario aceptó los términos y condiciones.
                    </label>
                    <span class="admin-error"><?= htmlspecialchars($varErroresEdicionAdmin['terminos'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="admin-modal__acciones">
                    <button type="submit" class="admin-boton admin-boton--secundario" name="btnActualizar" value="1"
                        id="adminUpdateUserButton" <?= $varEsCrearCuentaAdmin ? 'hidden' : '' ?>>
                        Guardar cambios
                    </button>
                    <button type="submit" class="admin-boton admin-boton--primario" name="btnCrear" value="1"
                        id="adminSaveNewUserButton" <?= $varEsCrearCuentaAdmin ? '' : 'hidden' ?>>
                        Crear cuenta
                    </button>
                    <button type="button" class="admin-boton admin-boton--secundario"
                        id="adminCancelEditModal">Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="./js/script.js"></script>
</body>

</html>
