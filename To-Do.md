Corregir lo que puede impedir que funcione
Arreglar las rutas de archivos y navegación. Los archivos están en la raíz y en css/, js/ y utilidades/, pero las páginas apuntan a carpetas ../php/ y ../html/ que no aparecen en el proyecto. También hay enlaces a recursos con rutas relativas que no corresponden a su ubicación. Unifica las rutas de index.html y form.php con la estructura real.

Listo cuando: CSS, imágenes, JavaScript y navegación cargan correctamente desde ambas páginas.✅

Evitar el error de JavaScript en la página principal. script.js busca campos del formulario de registro y agrega listeners de inmediato. Al cargarse desde index.html, esos elementos no existen y el script puede detenerse con un error. Inicializa esa lógica solo cuando el formulario esté presente, o carga scripts específicos por página.

Listo cuando: la consola del navegador no muestra errores al abrir ninguna página.✅

Hacer que el formulario principal complete su propósito. El campo de email de index.html envía a form.php, pero form.php no usa ese email para rellenar el registro.
Se modifico para que el usuario no pueda cambiar su cedula ni su email pero esto y hay que adpatarlo para cuando tengamos un rol de admin ☑️
Listo cuando: al continuar desde la portada, el email se conserva y se muestra en el formulario.✅

P1 — Seguridad y manejo correcto de datos🔄️
No publicar datos personales en el dump de la base. clientes.sql incluye registros con datos personales y hashes de contraseñas. Para una entrega, conserva el esquema y reemplaza los datos por registros ficticios; si alguno fuera real, elimínalo del repositorio y toma medidas para proteger las cuentas afectadas.
Proteger las operaciones de escritura. Eliminar registros se ejecuta mediante GET, y las operaciones de registro/edición no muestran protección CSRF. Usa POST para eliminar y agrega tokens CSRF a las operaciones que modifican datos.
Validar todos los campos en el servidor. Las comprobaciones de form.php son principalmente de longitud o presencia. Valida formato y rangos —incluida fecha, email, cédula, teléfono y género— en PHP; la validación del navegador debe ser solo una ayuda de UX.
Evitar revelar detalles internos al usuario. conn.php y form.php imprimen mensajes de excepciones de base de datos. Registra el detalle en el servidor y muestra al usuario un mensaje genérico, sin revelar consultas, configuración ni información del sistema.
Validar rigurosamente IDs y resultados de consultas. Convierte y valida los IDs de edición/eliminación, y gestiona explícitamente el caso de registro inexistente antes de acceder a sus datos.
Mantener la salida escapada de forma consistente. Escapa los valores dinámicos al renderizarlos en HTML, usando el charset apropiado y escape de comillas, incluidos valores insertados en atributos.
El proyecto almacena hashes con password_hash, lo cual es una buena base. Aun así, actualmente el registro no equivale a un sistema de autenticación: no se ve un flujo de inicio de sesión ni de autorización.

P2 — Calidad del CRUD y experiencia🔄️
Corregir la validación inicial del navegador. Al cargar la página, script.js marca cédula, email y teléfono como válidos si no están vacíos, aunque no cumplan sus formatos. Reutiliza las mismas reglas de validación durante la carga y al editar.
Dar retroalimentación clara al fallar una validación. En algunos errores el servidor solo imprime texto y no conserva los valores del formulario. Muestra mensajes junto al campo correspondiente y conserva los datos ingresados sin mostrar secretos.
Usar confirmación y mensajes coherentes con acciones protegidas. Mantén la confirmación de eliminación, pero envía la operación mediante POST y conserva mensajes claros para éxito y error.
Agregar paginación y búsqueda al listado. El listado de form.php obtiene todos los registros en cada carga. Para pocos datos escolares puede bastar inicialmente; para crecer, agrega búsqueda y paginación.
Mejorar semántica y accesibilidad. En index.html, define el idioma español. En ambas páginas, revisa nombres accesibles, foco visible, mensajes de error asociados a sus campos y estructura semántica de la tabla.

P3 — Mantenibilidad y presentación🔄️
Separar responsabilidades sin añadir frameworks. Gradualmente separa conexión/configuración, validación, operaciones CRUD y renderizado. No hace falta introducir una arquitectura compleja para este proyecto.
Centralizar la configuración de base de datos. conn.php contiene usuario y contraseña directamente en el código. Usa configuración local fuera del repositorio y agrega valores de ejemplo sin credenciales reales.
Añadir restricciones de base de datos explícitas. Ya existen claves únicas para cédula y correo en clientes.sql; documenta esa decisión y maneja el conflicto mostrando un error entendible.
Completar documentación y pruebas manuales. Documenta requisitos, importación de la base y ejecución en XAMPP. Añade una lista de pruebas para registro, edición, eliminación, duplicados, datos inválidos y errores de conexión.
Revisar el uso de marca y recursos. Si el proyecto se publica, deja claro que es un ejercicio educativo no oficial y considera reemplazar logos o recursos de marca por alternativas propias.

Orden sugerido: primero P0; después datos y seguridad de P1; luego validaciones y UX de P2; finalmente estructura, documentación y pulido visual de P3. Para implementar estos cambios, puedes cambiar a un agente con permisos de edición
