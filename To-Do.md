# Seguimiento del proyecto Netflix Clone

## Cómo leer los estados

- ✅ Corregido o atendido en el código actual. La prueba de aceptación puede seguir pendiente.
- 🟡 Parcial, depende de una decisión del proyecto o necesita comprobación adicional.
- ⏳ Pendiente de implementar o de comprobar en el entorno que corresponda.
- ➖ No aplica a las operaciones actuales, según la revisión estática; reevaluar si cambia el flujo.

El informe de auditoría enumera 28 observaciones y señala que no adjunta evidencia reproducible individual. Por eso, los estados siguientes comparan las recomendaciones con el código actual y no presentan como vulnerabilidades confirmadas los casos que aún no se han reproducido. La validación final debe conservar pasos, solicitud, respuesta y resultado esperado/observado.

## Problemas funcionales y de navegación

- ✅ Se corrigieron rutas de páginas, estilos, JavaScript e imágenes para la estructura actual del proyecto.
- ✅ La portada envía el correo a `login.php` y el flujo de autenticación conserva el valor.
- ✅ El JavaScript compartido condiciona la lógica a los elementos disponibles en cada página.
- ⏳ Hacer una comprobación manual final en el navegador de las páginas y los flujos principales, y guardar evidencia.

## P1 — Seguridad y manejo correcto de datos ✅

- ✅ `utilidades/clientes_esquema.sql` contiene el esquema sin registros personales ni hashes.
- ✅ Las escrituras del registro, CRUD heredado y dashboard administrativo usan POST y token CSRF; el borrado heredado ya no usa GET.
- ✅ El servidor valida datos de registro, edición y actualización, incluidos formato de correo, cédula, fecha, teléfono, contraseña, preferencias, términos y género.
- ✅ Los IDs se validan y las consultas manejan registros inexistentes antes de usar sus datos.
- ✅ Las excepciones se registran con `error_log()` y se muestran mensajes generales al usuario.
- ✅ Las salidas dinámicas HTML se escapan con `htmlspecialchars()`, `ENT_QUOTES` y UTF-8.
- ✅ El registro e inicio de sesión usan `password_hash()` y `password_verify()`; los paneles verifican el rol.

## Incidencias del informe de auditoría

Estados de revisión estática del código actual. Los casos que dicen “QA pendiente” necesitan comprobarse con cuentas/datos ficticios en local, sin usar datos reales.

1. **INC-001 — Credenciales en el código fuente (crítica).** ⏳ `conn.php` todavía contiene la configuración de conexión en el archivo. Moverla a configuración local fuera del directorio público/repositorio, añadir un ejemplo sin secretos y revisar el historial antes de publicar. No incluir ni copiar valores de credenciales en evidencia.
2. **INC-002 — Acceso a registros ajenos (IDOR).** ✅ `form.php` exige sesión de administrador; `admin.php` solo permite cambiar cuentas que existen y tienen rol `user`. QA pendiente: probar dos cuentas ficticias y demostrar que un usuario sin rol admin no puede leer ni cambiar registros ajenos.
3. **INC-003 — Borrado por GET / CSRF.** ✅ El borrado del CRUD heredado ahora usa POST, exige rol administrador y valida CSRF. QA pendiente: comprobar método, token ausente/inválido y resultado con un registro descartable.
4. **INC-004 — CSRF en operaciones de escritura.** ✅ Registro, edición, borrado y actualización del dashboard tienen token generado por sesión y validación del lado servidor. QA pendiente: confirmar rechazo de token ausente e incorrecto para cada flujo.
5. **INC-005 — Política de contraseña incompleta.** 🟡 El servidor exige actualmente entre 8 y 128 caracteres y contraseñas iguales. El informe menciona mayúsculas y caracteres especiales, pero también pide acordar requisitos antes de imponerlos. Definir la política del proyecto y hacer coincidir interfaz, JavaScript y PHP.
6. **INC-006 — Paneles sin autenticación de sesión.** ✅ `form.php`, `admin.php` y `user.php` verifican sesión y rol antes de mostrar o ejecutar operaciones. QA pendiente: abrir cada ruta en una sesión cerrada y con cada rol.
7. **INC-007 — Posible XSS reflejado por `msg`.** 🟡 Los mensajes actuales son textos fijos seleccionados por valores permitidos; no se inserta directamente el contenido de `msg` en JavaScript. Endurecer `form.php` usando comparación estricta y comprobar que valores de URL arbitrarios no alteren el HTML ni ejecuten código.
8. **INC-008 — Contraseña vacía al editar.** 🟡 En el CRUD heredado, dejarla vacía conserva la contraseña existente; la interfaz no explica claramente ese comportamiento. Añadir una indicación visible y confirmar el resultado con una cuenta ficticia.
9. **INC-009 — Validación en vivo de confirmación de contraseña.** 🟡 JavaScript comprueba la coincidencia al enviar y PHP vuelve a validarla; no actualiza el aviso mientras se modifica cualquiera de los dos campos. Añadir la sincronización visual y verificar que el servidor rechaza valores distintos.
10. **INC-010 — Formato telefónico permisivo.** ✅ El requisito acordado para este proyecto es aceptar teléfonos internacionales: servidor y JavaScript permiten `+` opcional y de 6 a 15 dígitos. Mantener ambas reglas iguales y comprobar entradas válidas e inválidas; no cambiarlo a formato panameño sin cambiar el requisito.
11. **INC-011 — Validación de cédula distinta entre cliente y servidor.** ✅ Las expresiones de JavaScript y PHP tienen las mismas alternativas y longitudes. QA pendiente: comparar varios ejemplos ficticios válidos e inválidos en ambos lados.
12. **INC-012 — Términos marcados automáticamente al editar.** ⏳ En `form.php` la casilla aparece marcada cuando se carga una persona. Revisar el propósito de esa casilla y quitar el marcado automático si se debe solicitar una confirmación voluntaria en cada edición.
13. **INC-013 — Año de fecha mostrado con dos dígitos.** ✅ El listado actual muestra el valor DATE de la base de datos con año de cuatro dígitos, sin el formato anterior de dos dígitos.
14. **INC-014 — SweetAlert2 desde CDN sin SRI.** ⏳ `form.php` carga SweetAlert2 desde CDN sin atributos de integridad. Fijar una versión y añadir SRI/crossorigin o servir una copia local revisada.
15. **INC-015 — Falta de transacciones.** ➖ Las operaciones actuales de alta, edición y borrado ejecutan una sola sentencia de escritura; no se identificó una secuencia de varias escrituras que requiera atomicidad. Revaluar si se agregan operaciones dependientes.
16. **INC-016 — SELECT previo en actualización.** 🟡 El SELECT actual comprueba que el registro exista y obtiene el hash que se conserva cuando no se cambia la contraseña; cumple una función, no es simplemente una consulta sin uso. No optimizar sin medir; si se cambia, mantener las mismas garantías.
17. **INC-017 — Excepciones JavaScript por campos ausentes.** ✅ El script compartido comprueba la presencia de campos antes de usarlos y limita la inicialización del dashboard a esa página. QA pendiente: abrir portada, login, registro y admin y revisar consola.
18. **INC-018 — Calendario sin campo de fecha.** ✅ `FNC_CONFIGURAR_LIMITE_FECHA()` termina si no existe el campo de fecha. QA pendiente: comprobar páginas que no incluyen `fechaNac`.
19. **INC-019 — Preferencias limitadas a 35 caracteres.** 🟡 PHP y la interfaz aplican 35 caracteres, que es la regla actual del proyecto. El informe aclara que ampliar a 255 depende de un requisito de uso. Confirmar si se mantiene o se aumenta el límite y alinear HTML, JavaScript, PHP y base de datos.
20. **INC-020 — Sin límite de frecuencia/CAPTCHA en registro.** ⏳ No hay control de frecuencia. Para el uso académico local no ejecutar pruebas de carga ni añadir un proveedor externo sin necesidad; decidir e implementar controles antes de publicar el formulario en Internet.
21. **INC-021 — Datos personales visibles a visitantes.** ✅ El listado sensible está en páginas protegidas para administradores. QA pendiente: comprobar con una sesión anónima que no se muestra el listado ni se ejecutan operaciones.
22. **INC-022 — Manejadores `onclick`/`onsubmit` en línea.** ⏳ Siguen presentes en `index.html` y `form.php`. Mover esos eventos a `js/script.js`; es una mejora de mantenimiento y no una vulnerabilidad confirmada por sí sola.
23. **INC-023 — Bypass de validación frontend.** ✅ PHP valida los campos relevantes en registro, CRUD y dashboard; la validación JavaScript no autoriza escrituras. QA pendiente: enviar datos inválidos directamente al servidor con cuentas y datos descartables.
24. **INC-024 — Charset ausente en PDO.** ✅ El DSN de `conn.php` usa `charset=utf8mb4`. QA pendiente: comprobar lectura y escritura de tildes, `ñ` y caracteres multibyte.
25. **INC-025 — `header()` después de salida.** ✅ La lógica de POST y las redirecciones de `form.php` ocurren antes de renderizar HTML. QA pendiente: recorrer altas, cambios y borrados y confirmar que no hay advertencia de headers.
26. **INC-026 — HTTP sin cifrado en despliegue.** ⏳ XAMPP local no demuestra una transmisión pública sin cifrar. Antes de cualquier despliegue, configurar HTTPS, cookies `Secure`/`HttpOnly` y verificar la redirección; no afirmar que el sitio público está protegido hasta probarlo.
27. **INC-027 — Género con valores arbitrarios.** ✅ PHP restringe el género a las opciones permitidas y lo exige en los formularios actuales. QA pendiente: enviar un valor arbitrario y confirmar rechazo.
28. **INC-028 — El correo no pasa de portada a autenticación/registro.** ✅ `index.html` envía el correo a `login.php`, que lo valida y precarga; el modo registro conserva el campo en el flujo actual. QA pendiente: recorrer el flujo con un correo ficticio y capturar origen/destino.

## P2 — Calidad del CRUD y experiencia

- 🟡 Revisar la sincronización de errores de contraseña en vivo (INC-009); el servidor ya rechaza contraseñas distintas.
- ⏳ Mostrar los errores del servidor junto al campo correspondiente y conservar valores no sensibles cuando falla el CRUD heredado.
- ✅ La eliminación usa POST, confirmación y token CSRF; completar la comprobación manual de mensajes de éxito/error.
- ⏳ Añadir paginación al listado heredado si el volumen lo requiere. El dashboard actual tiene búsqueda local, no paginación.
- ⏳ Revisar accesibilidad, foco, estructura de tabla y etiquetas de errores en todas las páginas.
- ⏳ Quitar el marcado automático de términos al editar después de confirmar el flujo esperado (INC-012).

## P3 — Mantenibilidad, configuración y presentación

- ⏳ Separar gradualmente validación, operaciones CRUD y renderizado; decidir el retiro o integración del CRUD heredado de `form.php`.
- ⏳ Sacar la configuración de conexión de `conn.php` y revisar el historial antes de publicar (INC-001).
- ✅ La base tiene índices únicos para cédula y correo. ⏳ Documentar y mejorar el mensaje de conflicto por duplicados.
- ⏳ Completar guía de instalación en XAMPP y una lista de pruebas manuales con resultados/evidencias.
- ⏳ Resolver carga de SweetAlert2 (INC-014) y eventos inline (INC-022).
- ⏳ Preparar HTTPS y controles de frecuencia antes de cualquier despliegue público (INC-020, INC-026).
- ⏳ Aclarar que es un ejercicio educativo no oficial y revisar recursos de marca antes de compartirlo públicamente.

## Orden recomendado

1. Completar las decisiones pendientes de contraseña, términos y preferencias (INC-005, INC-012, INC-019).
2. Mover las credenciales de conexión fuera del proyecto y revisar el historial (INC-001).
3. Cerrar los ajustes de interfaz y mantenimiento (INC-007, INC-008, INC-009, INC-014, INC-022).
4. Ejecutar la matriz de QA local de seguridad/funcionalidad para los hallazgos corregidos y guardar evidencia.
5. Antes de publicar, configurar HTTPS y decidir protección contra registros automatizados (INC-020, INC-026).

## Alcance de la auditoría

El informe dice que las 28 observaciones se basan en un documento de evidencias remitido por un compañero, pero que no incluye capturas, resultados reproducibles ni fragmentos completos que permitan confirmar cada caso. Por ello, este To-Do distingue entre corrección observada en código, decisiones pendientes y comprobación de QA. No se realizaron pruebas de carga ni pruebas contra datos reales.
