# Handoff — Proyecto Netflix Clone

## Objetivo del proyecto

Aplicación académica local con HTML, CSS, JavaScript, PHP y MySQL/MariaDB, sin framework de backend. Se ejecuta en XAMPP. Incluye portada, registro e inicio de sesión, un panel provisional de usuario y un dashboard administrativo para cuentas.

El usuario está aprendiendo y prefiere explicaciones claras, en español, con ejemplos concretos. Mantener el prefijo `var` en variables y nombres de funciones en mayúsculas. En esta etapa autorizó revisar y documentar las incidencias de la auditoría, no realizar una migración completa del CRUD.

## Estado actual del proyecto

- `index.html` envía el correo a `login.php`; el flujo de autenticación puede precargarlo al cambiar a registro.
- `registro.php` registra cuentas con rol `user`, valida los datos en PHP, revisa duplicados y usa `password_hash()`.
- `login.php` verifica contraseñas con `password_verify()`, regenera el ID de sesión y redirige según el rol.
- `user.php`, `admin.php` y `form.php` controlan la sesión y el rol que pueden acceder.
- `admin.php` lista usuarios y actualiza nombre, correo y rol desde un modal mediante POST.
- `form.php` conserva el CRUD anterior. Sus escrituras usan POST y token CSRF; el borrado permanece en esta página, no en el dashboard.
- `seguridad.php` centraliza inicio de sesión y creación/validación de tokens CSRF.
- `conn.php` conecta con PDO y especifica `charset=utf8mb4`, pero conserva su configuración directamente en el archivo.
- El bloque P1 anterior de `To-Do.md` está marcado como completado. La auditoría adjunta añade observaciones que requieren decisiones y pruebas adicionales.

## Informe de auditoría y cómo interpretar sus hallazgos

El archivo revisado es `Informe_Netflix_.pdf` (19 páginas, 28 observaciones). El propio informe indica que las observaciones proceden de un documento de evidencias de un compañero, pero que no adjunta capturas ni resultados reproducibles individuales. Por eso no hay que describir las 28 como vulnerabilidades ya confirmadas.

La comparación con el código actual fue estática. `To-Do.md` contiene el estado de cada INC-001 a INC-028 y distingue entre:

- Corrección presente en código, con prueba manual todavía pendiente.
- Corrección parcial, decisión funcional por tomar o endurecimiento pendiente.
- Observación revisada que no aplica a las operaciones actuales, salvo que el flujo cambie.

No se han ejecutado pruebas en navegador/base de datos ni pruebas de carga. No se usaron datos reales.

## Incidencias ya atendidas en el código

La revisión actual encuentra correcciones para control de acceso a páginas y operaciones (INC-002, INC-003 e INC-006), CSRF/POST (INC-004), validación del servidor y del género (INC-023, INC-027), consistencia de cédula (INC-011), codificación PDO (INC-024), consulta protegida de datos personales (INC-021), fecha con año de cuatro dígitos (INC-013), encabezados antes de renderizar (INC-025), guardas del JavaScript ante elementos ausentes (INC-017, INC-018) y transferencia del correo desde la portada (INC-028).

El teléfono internacional fue una decisión expresa del proyecto: JavaScript y PHP admiten `+` opcional y de 6 a 15 dígitos (INC-010). El SELECT de actualización tiene un uso actual para confirmar que el usuario existe y conservar el hash si la contraseña queda vacía (INC-016). Las operaciones de escritura actuales son sentencias individuales, así que no se identificó una secuencia multi-escritura que requiera transacción hoy (INC-015).

Estos estados significan que la corrección está en el código; no sustituyen la evidencia manual que pide el informe.

## Pendientes principales

- **INC-001 — Configuración sensible:** sacar la conexión de `conn.php`, dejar un ejemplo de configuración y revisar el historial antes de publicar.
- **INC-005, INC-008, INC-012 e INC-019 — Decisiones de producto/UX:** acordar política de contraseña; explicar la contraseña vacía al editar; revisar por qué términos aparece marcado al editar; confirmar si preferencias se quedan en 35 caracteres.
- **INC-007, INC-009, INC-014 e INC-022 — Endurecimiento y mantenimiento:** comparar `msg` estrictamente contra lista permitida; sincronizar el aviso de contraseñas en vivo; fijar/proteger SweetAlert2 con SRI o servirlo local; quitar eventos inline.
- **INC-020 e INC-026 — Solo antes de exposición pública:** decidir control contra registros automatizados y configurar HTTPS más cookies seguras. XAMPP local no prueba una exposición pública sin cifrar.
- **INC-002 a INC-004, INC-006, INC-010, INC-011, INC-013, INC-017, INC-018, INC-021, INC-023 a INC-025, INC-027 e INC-028:** conservar pruebas manuales que demuestren los rechazos/recorridos esperados con cuentas y datos ficticios.
- **INC-015 e INC-016:** reevaluar solo si aparecen escrituras dependientes o mediciones que justifiquen optimizar la consulta.

La lista completa, notas por incidencia y estados se mantienen en `To-Do.md`.

## Siguiente plan de trabajo

1. Acordar la política de contraseña y las reglas de términos/preferencias (INC-005, INC-012, INC-019) antes de cambiar la experiencia.
2. Mover la configuración de conexión a un archivo local no versionado y revisar el historial Git (INC-001).
3. Completar mejoras pequeñas de código: salida `msg` estricta, mensaje de contraseña vacía, validación visual en vivo, protección/versionado de CDN y listeners externos (INC-007, INC-008, INC-009, INC-014, INC-022).
4. Hacer una matriz de QA local con usuarios descartables: acceso por rol, edición de otro usuario, CSRF ausente/inválido, valores manipulados, duplicados, privacidad anónima, UTF-8, redirects y traspaso de correo. Guardar solicitud, respuesta y resultado esperado/observado.
5. Antes de cualquier publicación, revisar HTTPS/cookies y protección frente a automatización de registros (INC-020, INC-026).
6. Después, continuar las tareas generales P2/P3 de `To-Do.md`, incluida la decisión sobre retirar o migrar el CRUD de `form.php`.

## Archivos activos relevantes

- Páginas: `index.html`, `login.php`, `registro.php`, `user.php`, `admin.php`, `form.php`, `logout.php`.
- Seguridad y conexión: `seguridad.php`, `conn.php`.
- Frontend compartido: `css/styles.css`, `js/script.js`; el CRUD heredado usa `css/form.css`.
- Base de datos: `utilidades/clientes_esquema.sql`, solo esquema.
- Seguimiento: `To-Do.md`, `AVANCE_PROYECTO.MD` y este `handoff.md`.

## Nota de verificación

Se leyó visualmente el informe de auditoría y se contrastó con el código actual. La clasificación es estática; no se afirman resultados de pruebas que no se hayan ejecutado. Para cerrar una incidencia, guardar evidencia de una prueba local que cumpla el criterio indicado en el PDF y resumido en `To-Do.md`.
