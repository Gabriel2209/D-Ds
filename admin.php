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
$varTokenCsrf = FNC_OBTENER_TOKEN_CSRF();

require_once __DIR__ . '/conn.php';
$varUsuariosAdmin = [];
$pdo = null;
$varErrorAdmin = '';
$varMensajeAdmin = (
    isset($_GET['msg']) &&
    is_string($_GET['msg']) &&
    $_GET['msg'] === 'actualizado'
) ? 'Los cambios se guardaron exitosamente' : '';
try {
    $pdo = new Conn();
    $sql = 'SELECT id_persona, nombre_completo, correo, rol FROM t_clientes_datospersonales WHERE rol = "user" ORDER BY nombre_completo asc;';
    $varResultado = $pdo->query($sql);
    $varUsuariosAdmin = $varResultado->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $varErrorAdmin = 'No se pudieron cargar los usuarios. Intentalo mas tarde.';
}
// Conserva los datos disponibles de la sesión para personalizar el perfil administrativo.
$VAR_NOMBRE_ADMIN = isset($_SESSION['nombre_completo']) && is_string($_SESSION['nombre_completo'])
    ? trim($_SESSION['nombre_completo'])
    : 'Administrador';
$VAR_NOMBRE_ADMIN = $VAR_NOMBRE_ADMIN !== '' ? $VAR_NOMBRE_ADMIN : 'Administrador';
$VAR_ROL_ADMIN = 'Administrador';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnActualizar'])) {
    if (!FNC_VALIDAR_TOKEN_CSRF($_POST['token_csrf'] ?? null)) {
        $varErrorAdmin = 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif (!($pdo instanceof PDO)) {
        $varErrorAdmin = 'No se pudo actualizar el usuario. Inténtalo más tarde.';
    } else {
        $varNombreRecibido = $_POST['nombre'] ?? null;
        $varEmailRecibido = $_POST['email'] ?? null;
        $varRolRecibido = $_POST['rol'] ?? null;
        $varIdRecibido = $_POST['id_persona'] ?? null;
        $varIdPersona = is_string($varIdRecibido) ? filter_var($varIdRecibido, FILTER_VALIDATE_INT) : false;
        $varUpdNombre = is_string($varNombreRecibido) ? trim($varNombreRecibido) : '';
        $varUpdEmail = is_string($varEmailRecibido) ? trim($varEmailRecibido) : '';
        $varUpdRol = is_string($varRolRecibido) ? strtolower($varRolRecibido) : '';
        $varPatronNombre = '/\A[\p{L}\p{M} \'-]{2,60}\z/u';

        if ($varIdPersona === false || $varIdPersona <= 0) {
            $varErrorAdmin = 'El usuario seleccionado no es válido.';
        } elseif (
            !preg_match($varPatronNombre, $varUpdNombre) ||
            filter_var($varUpdEmail, FILTER_VALIDATE_EMAIL) === false ||
            !in_array($varUpdRol, ['user', 'admin'], true)
        ) {
            $varErrorAdmin = 'Revisa el nombre, el correo y el rol.';
        } else {
            try {
                $varConsultaUsuario = $pdo->prepare(
                    'SELECT 1 FROM t_clientes_datospersonales WHERE id_persona = :id AND rol = :rol LIMIT 1'
                );
                $varConsultaUsuario->execute([':id' => $varIdPersona, ':rol' => 'user']);

                if ($varConsultaUsuario->fetchColumn() === false) {
                    $varErrorAdmin = 'No se encontró el usuario seleccionado.';
                } else {
                    $varConsultaCorreo = $pdo->prepare(
                        'SELECT 1 FROM t_clientes_datospersonales WHERE correo = :correo AND id_persona <> :id LIMIT 1'
                    );
                    $varConsultaCorreo->execute([':correo' => $varUpdEmail, ':id' => $varIdPersona]);

                    if ($varConsultaCorreo->fetchColumn() !== false) {
                        $varErrorAdmin = 'Ese correo ya pertenece a otra cuenta.';
                    } else {
                        $varActualizar = $pdo->prepare(
                            'UPDATE t_clientes_datospersonales SET nombre_completo = :nombre, correo = :correo, rol = :rol WHERE id_persona = :id AND rol = :rol_actual'
                        );
                        $varActualizar->execute([
                            ':nombre' => $varUpdNombre,
                            ':correo' => $varUpdEmail,
                            ':rol' => $varUpdRol,
                            ':id' => $varIdPersona,
                            ':rol_actual' => 'user'
                        ]);
                        header('Location: admin.php?msg=actualizado');
                        exit();
                    }
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $varErrorAdmin = 'No se pudo actualizar el usuario. Inténtalo de nuevo.';
            }
        }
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
                    <label class="admin-buscador" for="adminSearch">
                        <span class="admin-visualmente-oculto">Buscar por nombre o correo</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" id="adminSearch" placeholder="Buscar por nombre o correo">
                    </label>
                </div>
            </header>

            <main class="admin-principal">
                <div class="admin-encabezado">
                    <div>
                        <h1>Usuarios</h1>
                        <p>Administración de cuentas de la plataforma.</p>
                    </div>
                </div>
                <?php if($varMensajeAdmin !== ''): ?>
                    <div class="admin-notificacion admin-notificacion--exito" role="status">
                        <?= htmlspecialchars($varMensajeAdmin, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <section class="admin-tabla-contenedor" aria-labelledby="adminTablaTitulo">
                    <h2 id="adminTablaTitulo" class="admin-visualmente-oculto">Lista de usuarios</h2>
                    <div class="admin-tabla-responsiva">
                        <table class="admin-tabla">
                            <thead>
                                <tr>
                                    <th scope="col">Usuario</th>
                                    <th scope="col">Correo electrónico</th>
                                    <th scope="col">Rol</th>
                                    <th scope="col" class="admin-tabla__acciones">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="adminUsersTableBody">
                                <?php if ($varErrorAdmin !== ''): ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="admin-vacio" role="status">
                                                <?= htmlspecialchars($varErrorAdmin, ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php elseif (count($varUsuariosAdmin) === 0): ?>
                                    <tr>
                                        <td colspan="4">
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
                                            <td><?= htmlspecialchars($varUsuario['correo'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($varUsuario['rol'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="admin-tabla__acciones">
                                                <button type="button" class="admin-button admin-boton--secundario"
                                                    data-admin-edit-user
                                                    data-nombre="<?= htmlspecialchars($varUsuario['nombre_completo'], ENT_QUOTES, "UTF-8") ?>"
                                                    data-correo="<?= htmlspecialchars($varUsuario['correo'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-rol="<?= htmlspecialchars($varUsuario['rol'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-id="<?= (int) $varUsuario['id_persona'] ?>">
                                                    Editar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <div class="admin-modal" id="adminEditModal" role="dialog" aria-modal="true" aria-labelledby="adminEditModalTitle"
        hidden>
        <div class="admin-modal__caja" role="document">
            <div class="admin-modal__encabezado">
                <h2 id="adminEditModalTitle">Editar usuario</h2>
                <button type="button" class="admin-modal__cerrar" id="adminCloseEditModal"
                    aria-label="Cerrar modal">&times;</button>
            </div>
            <form id="adminEditForm" method="POST" action="./admin.php" novalidate>
                <input type="hidden" name="id_persona" id="adminEditId">
                <input type="hidden" name="token_csrf"
                    value="<?= htmlspecialchars($varTokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <div class="admin-form__grupo">
                    <label for="adminEditName">Nombre completo</label>
                    <input type="text" name="nombre" id="adminEditName" autocomplete="name">
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditEmail">Correo electrónico</label>
                    <input type="email" name="email" id="adminEditEmail" autocomplete="email">
                </div>
                <div class="admin-form__grupo">
                    <label for="adminEditRole">Rol</label>
                    <select id="adminEditRole" name="rol">
                        <option value="user">Usuario</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                <div class="admin-modal__acciones">
                    <button type="submit" class="admin-boton admin-boton--secundario" name="btnActualizar" value="1">
                        Guardar cambios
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
