# Proyecto Netflix Clone — Contexto y avance

## Proyecto

Aplicación académica local hecha con HTML, CSS, JavaScript y PHP, sin framework de backend. Se ejecuta con XAMPP y administra MySQL/MariaDB mediante phpMyAdmin.

## Objetivo

Construir una página principal, un flujo de registro e inicio de sesión, un panel provisional para usuarios y un panel administrativo para gestionar cuentas.

## Estructura actual

- `index.html`: portada; el correo ingresado puede continuar al flujo de autenticación.
- `login.php`: inicio de sesión, verificación con `password_verify()` y redirección según rol.
- `registro.php`: registro público; valida datos en PHP, comprueba correo/cédula duplicados y guarda la contraseña con `password_hash()`.
- `user.php`: panel provisional, protegido para sesiones con rol `user`.
- `admin.php`: protegido para rol `admin`; lista cuentas `user` desde la base de datos y ofrece búsqueda y un modal visual para editar.
- `form.php`: contiene el CRUD anterior, aún separado del nuevo dashboard y con código heredado de registro/edición/eliminación. Está protegido para administradores.
- `logout.php`: cierra la sesión y vuelve a `login.php`.
- `conn.php`: conexión PDO a la base de datos `clientes`.
- `css/styles.css` y `js/script.js`: archivos compartidos por las páginas actuales; el JavaScript de administración está condicionado a la página admin.
- `css/form.css`: estilos usados por el CRUD anterior en `form.php`.
- `utilidades/img/`: imágenes utilizadas por las páginas.
- `utilidades/clientes_esquema.sql`: esquema de la tabla, sin registros personales.
- `utilidades/estilos_admin/` y `utilidades/estilos_form/`: prototipos visuales de referencia, no necesarios para que las páginas activas carguen.

## Base de datos y roles

La tabla `t_clientes_datospersonales` contiene datos de personas y una columna `rol` con los valores `user` y `admin`; los registros nuevos usan `user` por defecto. El formulario público no permite elegir el rol. El esquema actual tiene claves únicas para correo y cédula.

## Trabajo completado

- Se corrigieron las rutas de páginas, hojas de estilo, JavaScript e imágenes.
- La portada conserva el correo al continuar al flujo de autenticación.
- Se integró el diseño de login/registro con estilos y JavaScript compartidos.
- `registro.php` valida en el servidor nombre, cédula, correo, fecha, teléfono, preferencias, género, contraseña y aceptación de términos; también comprueba duplicados.
- El inicio de sesión verifica la contraseña, regenera el ID de sesión y guarda ID, nombre y rol en `$_SESSION`.
- `admin.php` y `user.php` tienen comprobaciones de sesión y rol.
- El cierre de sesión funciona desde los paneles.
- El dashboard administrativo muestra datos reales básicos (nombre, correo y rol) y filtra la tabla con su buscador. El modal abre y carga datos, pero todavía no guarda cambios.
- El archivo SQL actual contiene estructura, no datos personales.

## Próximo paso sugerido

Conectar el modal de `admin.php` al flujo PHP de actualización. Hacerlo gradualmente, reutilizando las validaciones existentes y evitando duplicar el CRUD que todavía está en `form.php`.

## Pendientes conocidos

- Agregar tokens CSRF a las operaciones que modifican datos.
- Terminar la separación del CRUD heredado de `form.php`; eliminar o transformar el flujo de registro duplicado allí.
- `form.php` todavía tiene validaciones y manejo de errores que necesitan revisión; algunos valores dinámicos tampoco usan siempre `htmlspecialchars()` con `ENT_QUOTES` y `UTF-8`.
- El modal del dashboard es solo visual: no guarda cambios ni implementa eliminación.
- Revisar el acceso directo a páginas, búsqueda, retroalimentación de errores y accesibilidad en todas las pantallas.
- Centralizar la configuración local de la base de datos y documentar la importación y ejecución en XAMPP.
- Actualizar `To-Do.md` cuando se completen nuevas tareas.

## Preferencias de trabajo y nomenclatura

- Avanzar poco a poco, una tarea por vez, con ejemplos breves y explicación clara.
- El usuario quiere aprender y aplicar los cambios por sí mismo; evitar entregar demasiados cambios juntos.
- Los nombres de variables comienzan con `var` (por ejemplo, `$varNombre`); los nombres de funciones van en mayúsculas, siguiendo el estilo existente.
- Mantener los textos de interfaz y comentarios nuevos en español.
