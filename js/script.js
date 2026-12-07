// Referencias compartidas de la pantalla de autenticacion.
const VAR_ESTADO_MODO = { modo: "login" };
const VAR_TARJETA_AUTENTICACION = document.getElementById("auth-card");
const VAR_FORMULARIO_AUTENTICACION = document.getElementById("auth-form");
const VAR_TITULO_FORMULARIO = document.getElementById("form-title");
const VAR_BOTON_ENVIO = document.getElementById("submit-btn");
const VAR_TEXTO_CAMBIO_MODO = document.getElementById("switch-text");
const VAR_BOTON_CAMBIO_MODO = document.getElementById("switch-mode-btn");
const VAR_CAMPOS_REGISTRO = document.getElementById("register-fields");
const VAR_CAMPOS_FINALES_REGISTRO = document.getElementById("register-tail");
const VAR_OPCIONES_INICIO_SESION = document.getElementById("login-options");
const VAR_MENSAJE_ESTADO = document.getElementById("status-banner");
const VAR_VALOR_ENVIO_REGISTRO = document.getElementById("register-submit-value");

const VAR_CAMPO_CONTRASENA = document.getElementById("password");
const VAR_CAMPO_CONFIRMACION_CONTRASENA = document.getElementById("verified-password");
const VAR_CAMPO_NOMBRE = document.getElementById("nombre");
const VAR_CAMPO_CEDULA = document.getElementById("cedula");
const VAR_CAMPO_FECHA_NACIMIENTO = document.getElementById("fechaNac");
const VAR_CAMPO_TELEFONO = document.getElementById("telefono");
const VAR_CAMPO_PREFERENCIAS = document.getElementById("preferencias");
const VAR_CAMPO_CORREO = document.getElementById("email");
const VAR_CASILLA_TERMINOS = document.getElementById("terminos");
const VAR_OPCIONES_GENEROS = Array.from(
  document.querySelectorAll('input[name="genre-option"]')
);

document
  .querySelectorAll("form[data-confirm-delete]")
  .forEach(function FNC_VINCULAR_CONFIRMACION_ELIMINAR(VAR_FORMULARIO) {
    VAR_FORMULARIO.addEventListener("submit", function FNC_CONFIRMAR_ENVIO(VAR_EVENTO) {
      if (!window.confirm(VAR_FORMULARIO.dataset.confirmDelete)) {
        VAR_EVENTO.preventDefault();
      }
    });
  });

// Limpia el error visual asociado al campo indicado.
function FNC_LIMPIAR_ERROR(VAR_ID_CAMPO) {
  const VAR_CAMPO = document.getElementById(VAR_ID_CAMPO);
  if (!VAR_CAMPO) return;
  VAR_CAMPO.setAttribute("aria-invalid", "false");

  const VAR_CONTENEDOR = VAR_CAMPO.closest(
    ".input-group, .gender-group, .fieldset-group, .terms-group"
  );
  if (VAR_CONTENEDOR) VAR_CONTENEDOR.classList.remove("has-error");

  let VAR_MENSAJE_ERROR = document.querySelector(
    `[data-error-for="${VAR_ID_CAMPO}"]`
  );
  if (!VAR_MENSAJE_ERROR) {
    VAR_MENSAJE_ERROR = VAR_CAMPO.parentElement?.querySelector(
      ".input-error, .terms-error"
    );
  }
  if (VAR_MENSAJE_ERROR) VAR_MENSAJE_ERROR.textContent = "";
}

// Muestra un error al lado del campo y devuelve su elemento para enfocarlo.
function FNC_MOSTRAR_ERROR_CAMPO(VAR_ID_CAMPO, VAR_TEXTO_ERROR) {
  const VAR_CAMPO = document.getElementById(VAR_ID_CAMPO);
  if (!VAR_CAMPO) return null;
  VAR_CAMPO.setAttribute("aria-invalid", "true");

  const VAR_CONTENEDOR = VAR_CAMPO.closest(
    ".input-group, .gender-group, .fieldset-group, .terms-group"
  );
  if (VAR_CONTENEDOR) VAR_CONTENEDOR.classList.add("has-error");

  const VAR_MENSAJE_ERROR = document.querySelector(
    `[data-error-for="${VAR_ID_CAMPO}"]`
  );
  if (VAR_MENSAJE_ERROR) VAR_MENSAJE_ERROR.textContent = VAR_TEXTO_ERROR;
  return VAR_CAMPO;
}

// Elimina todos los errores visibles antes de volver a validar.
function FNC_LIMPIAR_TODOS_LOS_ERRORES() {
  document.querySelectorAll(".input-error, .terms-error").forEach(
    function FNC_LIMPIAR_TEXTO_ERROR(VAR_ELEMENTO) {
      VAR_ELEMENTO.textContent = "";
    }
  );
  document
    .querySelectorAll(".input-group, .gender-group, .fieldset-group, .terms-group")
    .forEach(function FNC_QUITAR_ESTILO_ERROR(VAR_ELEMENTO) {
      VAR_ELEMENTO.classList.remove("has-error");
    });
  if (VAR_MENSAJE_ESTADO) {
    VAR_MENSAJE_ESTADO.hidden = true;
    VAR_MENSAJE_ESTADO.textContent = "";
  }
}

// Limita la fecha de nacimiento al rango que valida el servidor.
function FNC_CONFIGURAR_LIMITE_FECHA() {
  if (!VAR_CAMPO_FECHA_NACIMIENTO) return;

  const VAR_FECHA_HOY = new Date();
  const VAR_ANO_ACTUAL = VAR_FECHA_HOY.getFullYear();
  const VAR_MES_ACTUAL = String(VAR_FECHA_HOY.getMonth() + 1).padStart(2, "0");
  const VAR_DIA_ACTUAL = String(VAR_FECHA_HOY.getDate()).padStart(2, "0");
  VAR_CAMPO_FECHA_NACIMIENTO.max =
    `${VAR_ANO_ACTUAL}-${VAR_MES_ACTUAL}-${VAR_DIA_ACTUAL}`;

  const VAR_FECHA_MINIMA = new Date(VAR_FECHA_HOY);
  VAR_FECHA_MINIMA.setFullYear(VAR_ANO_ACTUAL - 120);
  VAR_CAMPO_FECHA_NACIMIENTO.min =
    `${VAR_FECHA_MINIMA.getFullYear()}-${String(
      VAR_FECHA_MINIMA.getMonth() + 1
    ).padStart(2, "0")}-${String(VAR_FECHA_MINIMA.getDate()).padStart(2, "0")}`;
}

// Activa o desactiva la visibilidad de un campo de contraseña.
function FNC_CONFIGURAR_VISIBILIDAD_CONTRASENA(VAR_ID_BOTON, VAR_CAMPO) {
  const VAR_BOTON = document.getElementById(VAR_ID_BOTON);
  if (!VAR_BOTON || !VAR_CAMPO) return;

  VAR_BOTON.addEventListener(
    "click",
    function FNC_CAMBIAR_VISIBILIDAD_CONTRASENA() {
      const VAR_ESTA_VISIBLE = VAR_CAMPO.type === "text";
      VAR_CAMPO.type = VAR_ESTA_VISIBLE ? "password" : "text";
      VAR_BOTON.textContent = VAR_ESTA_VISIBLE ? "Mostrar" : "Ocultar";
      VAR_BOTON.setAttribute(
        "aria-label",
        VAR_ESTA_VISIBLE ? "Mostrar contraseña" : "Ocultar contraseña"
      );
    }
  );
}

// Comprueba que la fecha exista y esté dentro del intervalo permitido.
function FNC_VALIDAR_FECHA(VAR_VALOR_FECHA) {
  if (!VAR_VALOR_FECHA) return false;

  const VAR_PARTES_FECHA = VAR_VALOR_FECHA.split("-").map(Number);
  if (VAR_PARTES_FECHA.length !== 3) return false;
  const VAR_FECHA = new Date(
    VAR_PARTES_FECHA[0],
    VAR_PARTES_FECHA[1] - 1,
    VAR_PARTES_FECHA[2]
  );
  if (
    Number.isNaN(VAR_FECHA.getTime()) ||
    VAR_FECHA.getFullYear() !== VAR_PARTES_FECHA[0] ||
    VAR_FECHA.getMonth() !== VAR_PARTES_FECHA[1] - 1 ||
    VAR_FECHA.getDate() !== VAR_PARTES_FECHA[2]
  ) {
    return false;
  }

  const VAR_FECHA_HOY = new Date();
  VAR_FECHA_HOY.setHours(0, 0, 0, 0);
  if (VAR_FECHA > VAR_FECHA_HOY) return false;

  const VAR_FECHA_MINIMA = new Date(VAR_FECHA_HOY);
  VAR_FECHA_MINIMA.setFullYear(VAR_FECHA_HOY.getFullYear() - 120);
  return VAR_FECHA >= VAR_FECHA_MINIMA;
}

// Une los géneros marcados en el único texto preferencias del formulario.
function FNC_UNIR_GENEROS_SELECCIONADOS(VAR_EVENTO) {
  if (!VAR_CAMPO_PREFERENCIAS) return "";
  const VAR_TEXTO_PREFERENCIAS = VAR_OPCIONES_GENEROS
    .filter(function FNC_ES_GENERO_SELECCIONADO(VAR_OPCION) {
      return VAR_OPCION.checked;
    })
    .map(function FNC_OBTENER_NOMBRE_GENERO(VAR_OPCION) {
      return VAR_OPCION.value;
    })
    .join(", ");

  if (VAR_TEXTO_PREFERENCIAS.length > 35) {
    if (VAR_EVENTO?.target) VAR_EVENTO.target.checked = false;
    FNC_MOSTRAR_ERROR_CAMPO(
      "favorite-genres",
      "Las preferencias permiten hasta 35 caracteres."
    );
    return VAR_CAMPO_PREFERENCIAS.value;
  }

  VAR_CAMPO_PREFERENCIAS.value = VAR_TEXTO_PREFERENCIAS;
  FNC_LIMPIAR_ERROR("favorite-genres");
  return VAR_TEXTO_PREFERENCIAS;
}

// Valida los campos del registro antes de enviarlos al procesamiento PHP.
function FNC_VALIDAR_REGISTRO() {
  FNC_LIMPIAR_TODOS_LOS_ERRORES();

  let VAR_PRIMER_CAMPO_INVALIDO = null;
  function FNC_MARCAR_CAMPO_INVALIDO(VAR_ID_CAMPO, VAR_TEXTO_ERROR) {
    const VAR_CAMPO = FNC_MOSTRAR_ERROR_CAMPO(
      VAR_ID_CAMPO,
      VAR_TEXTO_ERROR
    );
    if (!VAR_PRIMER_CAMPO_INVALIDO && VAR_CAMPO) {
      VAR_PRIMER_CAMPO_INVALIDO = VAR_CAMPO;
    }
  }

  if (VAR_CAMPO_NOMBRE) {
    const VAR_NOMBRE = VAR_CAMPO_NOMBRE.value.trim();
    if (!/^[\p{L}\p{M} '-]{2,60}$/u.test(VAR_NOMBRE)) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "nombre",
        "El nombre no tiene un formato válido."
      );
    }
  }

  if (VAR_CAMPO_CEDULA) {
    const VAR_CEDULA = VAR_CAMPO_CEDULA.value.trim();
    const VAR_FORMATO_CEDULA =
      /^(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})$/i;
    if (!VAR_FORMATO_CEDULA.test(VAR_CEDULA)) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "cedula",
        "La cédula no tiene un formato válido."
      );
    }
  }

  if (
    VAR_CAMPO_FECHA_NACIMIENTO &&
    !FNC_VALIDAR_FECHA(VAR_CAMPO_FECHA_NACIMIENTO.value)
  ) {
    FNC_MARCAR_CAMPO_INVALIDO(
      "fechaNac",
      "La fecha de nacimiento no es válida."
    );
  }

  const VAR_GENERO_SELECCIONADO =
    VAR_FORMULARIO_AUTENTICACION?.querySelector(
      'input[name="genero"]:checked'
    );
  if (!VAR_GENERO_SELECCIONADO) {
    FNC_MARCAR_CAMPO_INVALIDO("genero", "Selecciona una opción.");
  }

  if (VAR_CAMPO_TELEFONO) {
    const VAR_TELEFONO = VAR_CAMPO_TELEFONO.value.trim();
    if (!/^\+?[0-9]{6,15}$/.test(VAR_TELEFONO)) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "telefono",
        "El teléfono no tiene un formato válido."
      );
    }
  }

  FNC_UNIR_GENEROS_SELECCIONADOS();
  if (
    VAR_CAMPO_PREFERENCIAS &&
    VAR_CAMPO_PREFERENCIAS.value.trim().length > 35
  ) {
    FNC_MARCAR_CAMPO_INVALIDO(
      "favorite-genres",
      "Las preferencias permiten hasta 35 caracteres."
    );
  }

  if (VAR_CAMPO_CORREO) {
    const VAR_CORREO = VAR_CAMPO_CORREO.value.trim();
    const VAR_VALIDAR_CORREO = document.createElement("input");
    VAR_VALIDAR_CORREO.type = "email";
    VAR_VALIDAR_CORREO.value = VAR_CORREO;
    if (!VAR_CORREO || !VAR_VALIDAR_CORREO.validity.valid) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "email",
        "El correo no tiene un formato válido."
      );
    }
  }

  if (VAR_CAMPO_CONTRASENA) {
    if (!VAR_CAMPO_CONTRASENA.value) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "password",
        "La contraseña es obligatoria."
      );
    } else if (Array.from(VAR_CAMPO_CONTRASENA.value).length < 8 || Array.from(VAR_CAMPO_CONTRASENA.value).length > 128) {
      FNC_MARCAR_CAMPO_INVALIDO("password", "La contraseña debe tener entre 8 y 128 caracteres.");
    } else if (
      VAR_CAMPO_CONFIRMACION_CONTRASENA &&
      VAR_CAMPO_CONTRASENA.value !== VAR_CAMPO_CONFIRMACION_CONTRASENA.value
    ) {
      FNC_MARCAR_CAMPO_INVALIDO(
        "password",
        "Las contraseñas no coinciden."
      );
      FNC_MARCAR_CAMPO_INVALIDO(
        "verified-password",
        "Las contraseñas no coinciden."
      );
    }
  }

  if (
    VAR_CAMPO_CONFIRMACION_CONTRASENA &&
    !VAR_CAMPO_CONFIRMACION_CONTRASENA.value
  ) {
    FNC_MARCAR_CAMPO_INVALIDO(
      "verified-password",
      "Debes completar ambos campos de contraseña."
    );
  }

  if (VAR_CASILLA_TERMINOS && !VAR_CASILLA_TERMINOS.checked) {
    FNC_MARCAR_CAMPO_INVALIDO(
      "terminos",
      "Debes aceptar los términos."
    );
  }

  if (VAR_PRIMER_CAMPO_INVALIDO) {
    VAR_PRIMER_CAMPO_INVALIDO.focus();
    return false;
  }
  return true;
}

// Cambia la interfaz entre el modo de inicio y el modo de registro.
function FNC_CAMBIAR_MODO_AUTENTICACION(VAR_NUEVO_MODO) {
  VAR_ESTADO_MODO.modo = VAR_NUEVO_MODO;
  const VAR_ES_REGISTRO = VAR_NUEVO_MODO === "register";
  if (VAR_FORMULARIO_AUTENTICACION) {
    VAR_FORMULARIO_AUTENTICACION.action = VAR_ES_REGISTRO
      ? "./registro.php"
      : "./login.php";
  }
  if (!document.querySelector(".registro-page")) FNC_LIMPIAR_TODOS_LOS_ERRORES();
  if (VAR_TARJETA_AUTENTICACION) {
    VAR_TARJETA_AUTENTICACION.classList.toggle(
      "auth-card--register",
      VAR_ES_REGISTRO
    );
  }
  if (VAR_TITULO_FORMULARIO) {
    VAR_TITULO_FORMULARIO.textContent = VAR_ES_REGISTRO
      ? "Crear cuenta"
      : "Iniciar sesión";
  }
  if (VAR_BOTON_ENVIO) {
    VAR_BOTON_ENVIO.textContent = VAR_ES_REGISTRO
      ? "Completar registro"
      : "Iniciar sesión";
    if (VAR_ES_REGISTRO) {
      VAR_BOTON_ENVIO.setAttribute("name", "btnRegistrarse");
      VAR_BOTON_ENVIO.setAttribute("value", "1");
    } else {
      VAR_BOTON_ENVIO.removeAttribute("name");
      VAR_BOTON_ENVIO.removeAttribute("value");
    }
  }
  if (VAR_TEXTO_CAMBIO_MODO) {
    VAR_TEXTO_CAMBIO_MODO.textContent = VAR_ES_REGISTRO
      ? "¿Ya tienes una cuenta?"
      : "¿Primera vez en Netflix?";
  }
  if (VAR_BOTON_CAMBIO_MODO) {
    VAR_BOTON_CAMBIO_MODO.textContent = VAR_ES_REGISTRO
      ? "Inicia sesión aquí"
      : "Suscríbete ahora";
  }
  if (VAR_CAMPOS_REGISTRO) VAR_CAMPOS_REGISTRO.hidden = !VAR_ES_REGISTRO;
  if (VAR_CAMPOS_FINALES_REGISTRO) {
    VAR_CAMPOS_FINALES_REGISTRO.hidden = !VAR_ES_REGISTRO;
  }
  if (VAR_OPCIONES_INICIO_SESION) {
    VAR_OPCIONES_INICIO_SESION.hidden = VAR_ES_REGISTRO;
  }
  if (VAR_VALOR_ENVIO_REGISTRO) {
    VAR_VALOR_ENVIO_REGISTRO.disabled = !VAR_ES_REGISTRO;
  }

  if (VAR_CAMPO_CONTRASENA) {
    VAR_CAMPO_CONTRASENA.setAttribute(
      "autocomplete",
      VAR_ES_REGISTRO ? "new-password" : "current-password"
    );
  }
  FNC_CONFIGURAR_LIMITE_FECHA();
}

// Alterna los dos modos al activar el enlace de cambio de pantalla.
if (VAR_BOTON_CAMBIO_MODO) {
  VAR_BOTON_CAMBIO_MODO.addEventListener(
    "click",
    function FNC_ACTIVAR_CAMBIO_MODO() {
      FNC_CAMBIAR_MODO_AUTENTICACION(
        VAR_ESTADO_MODO.modo === "login" ? "register" : "login"
      );
    }
  );
}

FNC_CONFIGURAR_VISIBILIDAD_CONTRASENA(
  "toggle-password",
  VAR_CAMPO_CONTRASENA
);
FNC_CONFIGURAR_VISIBILIDAD_CONTRASENA(
  "toggle-verified-password",
  VAR_CAMPO_CONFIRMACION_CONTRASENA
);
FNC_CONFIGURAR_LIMITE_FECHA();

VAR_OPCIONES_GENEROS.forEach(function FNC_VINCULAR_CAMBIO_GENERO(VAR_OPCION) {
  VAR_OPCION.addEventListener("change", FNC_UNIR_GENEROS_SELECCIONADOS);
});

// Valida el registro y deja el inicio de sesión en modo exclusivamente visual.
if (VAR_FORMULARIO_AUTENTICACION) {
  VAR_FORMULARIO_AUTENTICACION.addEventListener(
    "submit",
    function FNC_PROCESAR_ENVIO_FORMULARIO(VAR_EVENTO) {
      const VAR_ES_PAGINA_REGISTRO = Boolean(
        document.querySelector(".registro-page")
      );
      const VAR_ES_MODO_REGISTRO =
        VAR_ESTADO_MODO.modo === "register" ||
        VAR_ES_PAGINA_REGISTRO ||
        Boolean(VAR_CAMPOS_REGISTRO && !VAR_CAMPOS_REGISTRO.hidden);

      if (VAR_ES_MODO_REGISTRO) {
        VAR_EVENTO.preventDefault();
        if (FNC_VALIDAR_REGISTRO()) {
          FNC_UNIR_GENEROS_SELECCIONADOS();
          VAR_FORMULARIO_AUTENTICACION.submit();
        }
        return;
      }

      FNC_LIMPIAR_TODOS_LOS_ERRORES();
      let VAR_PRIMER_CAMPO_INVALIDO = null;
      if (VAR_CAMPO_CORREO && !VAR_CAMPO_CORREO.value.trim()) {
        VAR_PRIMER_CAMPO_INVALIDO = FNC_MOSTRAR_ERROR_CAMPO(
          "email",
          "El correo es obligatorio."
        );
      }
      if (VAR_CAMPO_CONTRASENA && !VAR_CAMPO_CONTRASENA.value) {
        const VAR_ERROR_CONTRASENA = FNC_MOSTRAR_ERROR_CAMPO(
          "password",
          "La contraseña es obligatoria."
        );
        if (!VAR_PRIMER_CAMPO_INVALIDO) {
          VAR_PRIMER_CAMPO_INVALIDO = VAR_ERROR_CONTRASENA;
        }
      }
      if (VAR_PRIMER_CAMPO_INVALIDO) {
        VAR_EVENTO.preventDefault();
        VAR_PRIMER_CAMPO_INVALIDO.focus();
      }
    }
  );
}

// Recupera por URL el correo introducido en la página principal.
if (VAR_CAMPO_CORREO) {
  const VAR_PARAMETROS_URL = new URLSearchParams(window.location.search);
  const VAR_CORREO_URL = VAR_PARAMETROS_URL.get("email");
  if (!VAR_CAMPO_CORREO.value && VAR_CORREO_URL) {
    VAR_CAMPO_CORREO.value = VAR_CORREO_URL;
  }
}

[
  VAR_CAMPO_NOMBRE,
  VAR_CAMPO_CEDULA,
  VAR_CAMPO_FECHA_NACIMIENTO,
  VAR_CAMPO_TELEFONO,
  VAR_CAMPO_CORREO,
  VAR_CAMPO_CONTRASENA,
  VAR_CAMPO_CONFIRMACION_CONTRASENA,
  VAR_CASILLA_TERMINOS,
].forEach(function FNC_VINCULAR_LIMPIEZA_ERROR(VAR_CAMPO) {
  if (!VAR_CAMPO) return;
  const VAR_EVENTO_CAMBIO =
    VAR_CAMPO.type === "checkbox" || VAR_CAMPO.type === "radio"
      ? "change"
      : "input";
  VAR_CAMPO.addEventListener(VAR_EVENTO_CAMBIO, function FNC_LIMPIAR_ERROR_AL_EDITAR() {
    FNC_LIMPIAR_ERROR(VAR_CAMPO.id);
  });
});

document.querySelectorAll('input[name="genero"]').forEach(
  function FNC_VINCULAR_LIMPIEZA_GENERO(VAR_OPCION) {
    VAR_OPCION.addEventListener("change", function FNC_LIMPIAR_ERROR_GENERO() {
      FNC_LIMPIAR_ERROR("genero");
    });
  }
);

// Selecciona el modo solicitado y enfoca el primer error PHP al cargar.
window.addEventListener("load", function FNC_CONFIGURAR_PANTALLA_CARGADA() {
  const VAR_PARAMETROS_URL = new URLSearchParams(window.location.search);
  if (
    VAR_PARAMETROS_URL.get("mode") === "register" &&
    !document.querySelector(".registro-page")
  ) {
    FNC_CAMBIAR_MODO_AUTENTICACION("register");
  } else if (document.querySelector(".registro-page")) {
    FNC_CAMBIAR_MODO_AUTENTICACION("register");
  } else {
    FNC_CAMBIAR_MODO_AUTENTICACION("login");
  }

  if (VAR_CAMPO_PREFERENCIAS && !VAR_CAMPO_PREFERENCIAS.value) {
    FNC_UNIR_GENEROS_SELECCIONADOS();
  }

  if (!document.querySelector(".registro-page")) return;
  const VAR_ERROR_SERVIDOR = Array.from(
    document.querySelectorAll(".input-error, .terms-error")
  ).find(function FNC_ES_ERROR_VISIBLE(VAR_ELEMENTO) {
    return VAR_ELEMENTO.textContent.trim() !== "";
  });
  if (!VAR_ERROR_SERVIDOR) return;

  const VAR_CONTENEDOR_ERROR = VAR_ERROR_SERVIDOR.closest(
    ".input-group, .gender-group, .fieldset-group, .terms-group"
  );
  if (VAR_CONTENEDOR_ERROR) {
    VAR_CONTENEDOR_ERROR.classList.add("has-error");
  }

  const VAR_CAMPO_ERROR =
    VAR_CONTENEDOR_ERROR?.querySelector("input, textarea, select") ||
    document.getElementById("nombre");
  if (VAR_CAMPO_ERROR) VAR_CAMPO_ERROR.focus();
});

// Inicializa únicamente los controles visuales del panel administrativo.
document.addEventListener(
  "DOMContentLoaded",
  function FNC_INICIALIZAR_CONTROLES_ADMINISTRATIVOS() {
    const VAR_PAGINA_ADMINISTRATIVA = document.body?.classList.contains(
      "admin-dashboard"
    );
    if (!VAR_PAGINA_ADMINISTRATIVA) return;

    const VAR_BARRA_LATERAL = document.getElementById("adminSidebar");
    const VAR_BOTON_BARRA_LATERAL = document.getElementById(
      "adminToggleSidebar"
    );

    // Contrae o expande la barra lateral sin afectar otras páginas.
    if (VAR_BARRA_LATERAL && VAR_BOTON_BARRA_LATERAL) {
      VAR_BOTON_BARRA_LATERAL.addEventListener(
        "click",
        function FNC_ALTERNAR_BARRA_ADMINISTRATIVA() {
          VAR_BARRA_LATERAL.classList.toggle("admin-sidebar--contraida");
          const VAR_ESTA_CONTRAIDA = VAR_BARRA_LATERAL.classList.contains(
            "admin-sidebar--contraida"
          );
          VAR_BOTON_BARRA_LATERAL.setAttribute(
            "aria-expanded",
            String(!VAR_ESTA_CONTRAIDA)
          );
        }
      );
    }

    const VAR_MODAL_EDICION = document.getElementById("adminEditModal");
    const VAR_BOTON_CERRAR_MODAL = document.getElementById(
      "adminCloseEditModal"
    );
    const VAR_BOTON_CANCELAR_MODAL = document.getElementById(
      "adminCancelEditModal"
    );
    const VAR_FORMULARIO_EDICION = document.getElementById("adminEditForm");
    const VAR_BOTON_CREAR_USUARIO = document.getElementById("adminCreateUserButton");
    const VAR_GRUPO_ROL_ADMIN = document.getElementById("adminRoleGroup");
    const VAR_GRUPO_TERMINOS_ADMIN = document.getElementById("adminTermsGroup");
    const VAR_CASILLA_TERMINOS_ADMIN = document.getElementById("adminTermsAccepted");
    const VAR_BOTON_GUARDAR_CAMBIOS = document.getElementById("adminUpdateUserButton");
    const VAR_BOTON_GUARDAR_NUEVO = document.getElementById("adminSaveNewUserButton");
    const VAR_TITULO_MODAL_ADMIN = document.getElementById("adminEditModalTitle");
    const VAR_CAMPO_ID_ADMIN = document.getElementById("adminEditId");
    const VAR_CAMPO_ROL_ADMIN = document.getElementById("adminEditRole");
    let VAR_ELEMENTO_QUE_ABRIO_MODAL = null;
    function FNC_CONFIGURAR_MODO_MODAL_ADMIN(VAR_MODO_CREACION) {
      if (!VAR_MODAL_EDICION) return;
      VAR_MODAL_EDICION.dataset.modo = VAR_MODO_CREACION ? "crear" : "editar";
      if (VAR_TITULO_MODAL_ADMIN) {
        VAR_TITULO_MODAL_ADMIN.textContent = VAR_MODO_CREACION
          ? "Crear cuenta de usuario"
          : "Editar datos del usuario";
      }
      if (VAR_GRUPO_ROL_ADMIN) VAR_GRUPO_ROL_ADMIN.hidden = VAR_MODO_CREACION;
      if (VAR_GRUPO_TERMINOS_ADMIN) VAR_GRUPO_TERMINOS_ADMIN.hidden = !VAR_MODO_CREACION;
      if (VAR_CASILLA_TERMINOS_ADMIN) {
        VAR_CASILLA_TERMINOS_ADMIN.required = VAR_MODO_CREACION;
        if (!VAR_MODO_CREACION) VAR_CASILLA_TERMINOS_ADMIN.checked = false;
      }
      if (VAR_BOTON_GUARDAR_CAMBIOS) VAR_BOTON_GUARDAR_CAMBIOS.hidden = VAR_MODO_CREACION;
      if (VAR_BOTON_GUARDAR_NUEVO) VAR_BOTON_GUARDAR_NUEVO.hidden = !VAR_MODO_CREACION;
      const VAR_CAMPO_PASSWORD_ADMIN = document.getElementById("adminEditPassword");
      const VAR_CAMPO_CONFIRMACION_ADMIN = document.getElementById("adminEditVerifiedPassword");
      if (VAR_CAMPO_PASSWORD_ADMIN) VAR_CAMPO_PASSWORD_ADMIN.required = VAR_MODO_CREACION;
      if (VAR_CAMPO_CONFIRMACION_ADMIN) VAR_CAMPO_CONFIRMACION_ADMIN.required = VAR_MODO_CREACION;
    }
    if (VAR_MODAL_EDICION) {
      FNC_CONFIGURAR_MODO_MODAL_ADMIN(VAR_MODAL_EDICION.dataset.modo === "crear");
    }
    if (VAR_MODAL_EDICION && !VAR_MODAL_EDICION.hidden) {
      document.body.style.overflow = "hidden";
      document.getElementById("adminEditName")?.focus();
    }

    // Abre la vista de edición sin ejecutar ningún proceso de guardado.
    function FNC_ABRIR_MODAL_EDICION(VAR_BOTON_EDITAR, VAR_MODO_CREACION = false) {
      if (!VAR_MODAL_EDICION) return;
      FNC_CONFIGURAR_MODO_MODAL_ADMIN(VAR_MODO_CREACION);
      VAR_ELEMENTO_QUE_ABRIO_MODAL = VAR_BOTON_EDITAR;
      VAR_MODAL_EDICION.hidden = false;
      document.body.style.overflow = "hidden";
      const VAR_CAMPO_INICIAL = document.getElementById("adminEditName");
      if (VAR_CAMPO_INICIAL) VAR_CAMPO_INICIAL.focus();
    }

    if (VAR_BOTON_CREAR_USUARIO && VAR_FORMULARIO_EDICION) {
      VAR_BOTON_CREAR_USUARIO.addEventListener("click", function FNC_PREPARAR_CREACION_USUARIO() {
        VAR_FORMULARIO_EDICION.reset();
        if (VAR_CAMPO_ID_ADMIN) VAR_CAMPO_ID_ADMIN.value = "0";
        if (VAR_CAMPO_ROL_ADMIN) VAR_CAMPO_ROL_ADMIN.value = "user";
        FNC_LIMPIAR_VALIDACION_ADMIN();
        FNC_ABRIR_MODAL_EDICION(VAR_BOTON_CREAR_USUARIO, true);
      });
    }

    // Cierra el modal y devuelve el foco al control que lo abrió.
    function FNC_CERRAR_MODAL_EDICION() {
      if (!VAR_MODAL_EDICION) return;
      VAR_MODAL_EDICION.hidden = true;
      document.body.style.overflow = "";
      if (VAR_ELEMENTO_QUE_ABRIO_MODAL) {
        VAR_ELEMENTO_QUE_ABRIO_MODAL.focus();
      }
      VAR_ELEMENTO_QUE_ABRIO_MODAL = null;
    }

    if (VAR_BOTON_CERRAR_MODAL) {
      VAR_BOTON_CERRAR_MODAL.addEventListener(
        "click",
        FNC_CERRAR_MODAL_EDICION
      );
    }
    if (VAR_BOTON_CANCELAR_MODAL) {
      VAR_BOTON_CANCELAR_MODAL.addEventListener(
        "click",
        FNC_CERRAR_MODAL_EDICION
      );
    }
    if (VAR_MODAL_EDICION) {
      VAR_MODAL_EDICION.addEventListener(
        "click",
        function FNC_CERRAR_AL_PULSAR_FONDO(VAR_EVENTO) {
          if (VAR_EVENTO.target === VAR_MODAL_EDICION) {
            FNC_CERRAR_MODAL_EDICION();
          }
        }
      );
    }

    document.addEventListener(
      "keydown",
      function FNC_CERRAR_MODAL_CON_ESCAPE(VAR_EVENTO) {
        // Mantenemos el foco dentro del cuadro mientras esté abierto.
        if (VAR_EVENTO.key === "Tab" && VAR_MODAL_EDICION && !VAR_MODAL_EDICION.hidden) {
          const VAR_CONTROLES = VAR_MODAL_EDICION.querySelectorAll('button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), a[href]');
          const VAR_PRIMERO = VAR_CONTROLES[0];
          const VAR_ULTIMO = VAR_CONTROLES[VAR_CONTROLES.length - 1];
          if (VAR_EVENTO.shiftKey && document.activeElement === VAR_PRIMERO) {
            VAR_EVENTO.preventDefault();
            VAR_ULTIMO.focus();
          } else if (!VAR_EVENTO.shiftKey && document.activeElement === VAR_ULTIMO) {
            VAR_EVENTO.preventDefault();
            VAR_PRIMERO.focus();
          }
        }
        if (
          VAR_EVENTO.key === "Escape" &&
          VAR_MODAL_EDICION &&
          !VAR_MODAL_EDICION.hidden
        ) {
          FNC_CERRAR_MODAL_EDICION();
        }
      }
    );

    // Permite conectar futuros botones de edición sin incluir datos simulados.
    document.querySelectorAll("[data-admin-edit-user]").forEach(
      function FNC_VINCULAR_BOTON_EDICION(VAR_BOTON_EDITAR) {
        VAR_BOTON_EDITAR.addEventListener(
          "click",
          function FNC_PROCESAR_APERTURA_EDICION() {
            const varDatosUsuario = VAR_BOTON_EDITAR.dataset;
              FNC_CONFIGURAR_MODO_MODAL_ADMIN(false);
              document.getElementById("adminEditName").value = varDatosUsuario.nombre || "";
              document.getElementById("adminEditCedula").value = varDatosUsuario.cedula || "";
              document.getElementById("adminEditEmail").value = varDatosUsuario.correo || "";
              document.getElementById("adminEditDate").value = varDatosUsuario.fechaNac || "";
              document.getElementById("adminEditPhone").value = varDatosUsuario.telefono || "";
              document.getElementById("adminEditGender").value = varDatosUsuario.genero || "";
              document.getElementById("adminEditPreferences").value = varDatosUsuario.preferencias || "";
              document.getElementById("adminEditRole").value = varDatosUsuario.rol || "user";
              document.getElementById("adminEditId").value = varDatosUsuario.id || "";
              document.getElementById("adminEditPassword").value = "";
              document.getElementById("adminEditVerifiedPassword").value = "";
            FNC_LIMPIAR_VALIDACION_ADMIN();
            FNC_ABRIR_MODAL_EDICION(VAR_BOTON_EDITAR);
          }
        );
      }
    );

    const VAR_CAMPOS_ADMIN = {
      nombre: document.getElementById("adminEditName"),
      cedula: document.getElementById("adminEditCedula"),
      email: document.getElementById("adminEditEmail"),
      fecha: document.getElementById("adminEditDate"),
      telefono: document.getElementById("adminEditPhone"),
      genero: document.getElementById("adminEditGender"),
      preferencias: document.getElementById("adminEditPreferences"),
      password: document.getElementById("adminEditPassword"),
      confirmarPassword: document.getElementById("adminEditVerifiedPassword"),
      rol: VAR_CAMPO_ROL_ADMIN,
      terminos: VAR_CASILLA_TERMINOS_ADMIN
    };

    function FNC_VALIDAR_CAMPO_ADMIN(VAR_CLAVE, VAR_MOSTRAR_ERROR = true) {
      const VAR_CAMPO = VAR_CAMPOS_ADMIN[VAR_CLAVE];
      if (!VAR_CAMPO) return true;
      const VAR_ES_CREACION = VAR_MODAL_EDICION?.dataset.modo === "crear";
      const VAR_VALOR = VAR_CAMPO.value.trim();
      let VAR_MENSAJE = "";

      if (VAR_CLAVE === "nombre" && !/^[\p{L}\p{M} '-]{2,60}$/u.test(VAR_VALOR)) {
        VAR_MENSAJE = "Escribe un nombre de 2 a 60 caracteres.";
      } else if (VAR_CLAVE === "cedula" && !/^(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})$/i.test(VAR_VALOR)) {
        VAR_MENSAJE = "Escribe una cédula panameña válida.";
      } else if (VAR_CLAVE === "email" && (!VAR_CAMPO.validity.valid || VAR_VALOR === "")) {
        VAR_MENSAJE = "Escribe un correo válido.";
      } else if (VAR_CLAVE === "fecha") {
        const VAR_HOY = new Date();
        const VAR_HOY_ISO = `${VAR_HOY.getFullYear()}-${String(VAR_HOY.getMonth() + 1).padStart(2, "0")}-${String(VAR_HOY.getDate()).padStart(2, "0")}`;
        const VAR_FECHA_MINIMA = `${VAR_HOY.getFullYear() - 120}-${String(VAR_HOY.getMonth() + 1).padStart(2, "0")}-${String(VAR_HOY.getDate()).padStart(2, "0")}`;
        const VAR_FECHA_LEIDA = new Date(`${VAR_VALOR}T00:00:00`);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(VAR_VALOR) || VAR_VALOR > VAR_HOY_ISO || VAR_VALOR < VAR_FECHA_MINIMA || Number.isNaN(VAR_FECHA_LEIDA.getTime()) || VAR_FECHA_LEIDA.toISOString().slice(0, 10) !== VAR_VALOR) {
          VAR_MENSAJE = "Elige una fecha real, no futura y dentro del rango permitido.";
        }
      } else if (VAR_CLAVE === "telefono" && !/^\+?[0-9]{6,15}$/.test(VAR_VALOR)) {
        VAR_MENSAJE = "Usa de 6 a 15 dígitos y, si quieres, un + al inicio.";
      } else if (VAR_CLAVE === "genero" && !["Masculino", "Femenino"].includes(VAR_VALOR)) {
        VAR_MENSAJE = "Selecciona un género.";
      } else if (VAR_CLAVE === "preferencias" && Array.from(VAR_CAMPO.value.trim()).length > 35) {
        VAR_MENSAJE = "Escribe hasta 35 caracteres.";
      } else if ((VAR_CLAVE === "password" || VAR_CLAVE === "confirmarPassword") && (VAR_ES_CREACION || VAR_CAMPOS_ADMIN.password.value || VAR_CAMPOS_ADMIN.confirmarPassword.value)) {
        const VAR_PASSWORD = VAR_CAMPOS_ADMIN.password.value;
        const VAR_CONFIRMACION = VAR_CAMPOS_ADMIN.confirmarPassword.value;
        if (VAR_PASSWORD.length < 8 || VAR_PASSWORD.length > 128) {
          VAR_MENSAJE = "La contraseña debe tener entre 8 y 128 caracteres.";
        } else if (VAR_PASSWORD !== VAR_CONFIRMACION) {
          VAR_MENSAJE = VAR_CLAVE === "confirmarPassword" ? "Las contraseñas no coinciden." : "Confirma la misma contraseña.";
        }
      } else if (VAR_CLAVE === "rol" && !["user", "admin"].includes(VAR_VALOR)) {
        VAR_MENSAJE = "Selecciona un rol válido.";
      } else if (VAR_CLAVE === "terminos" && VAR_ES_CREACION && !VAR_CAMPO.checked) {
        VAR_MENSAJE = "Confirma que la persona aceptó los términos.";
      }

      const VAR_GRUPO = VAR_CAMPO.closest(".admin-form__grupo, .admin-terminos");
      const VAR_SALIDA = VAR_GRUPO?.querySelector(".admin-error");
      if (VAR_MOSTRAR_ERROR && VAR_SALIDA) VAR_SALIDA.textContent = VAR_MENSAJE;
      VAR_CAMPO.setAttribute("aria-invalid", String(VAR_MENSAJE !== ""));
      VAR_CAMPO.classList.toggle("admin-campo--invalido", VAR_MENSAJE !== "");
      return VAR_MENSAJE === "";
    }

    function FNC_VALIDAR_FORMULARIO_ADMIN(VAR_MOSTRAR_ERRORES = true) {
      const VAR_ES_CREACION = VAR_MODAL_EDICION?.dataset.modo === "crear";
      const VAR_CLAVES = ["nombre", "cedula", "email", "fecha", "telefono", "genero", "preferencias", "password", "confirmarPassword"];
      if (!VAR_ES_CREACION) VAR_CLAVES.push("rol");
      else VAR_CLAVES.push("terminos");
      let VAR_PRIMER_CAMPO_INVALIDO = null;
      VAR_CLAVES.forEach(function FNC_REVISAR_CAMPO_ADMIN(VAR_CLAVE) {
        if (!FNC_VALIDAR_CAMPO_ADMIN(VAR_CLAVE, VAR_MOSTRAR_ERRORES) && !VAR_PRIMER_CAMPO_INVALIDO) {
          VAR_PRIMER_CAMPO_INVALIDO = VAR_CAMPOS_ADMIN[VAR_CLAVE];
        }
      });
      return VAR_PRIMER_CAMPO_INVALIDO;
    }

    function FNC_LIMPIAR_VALIDACION_ADMIN() {
      Object.values(VAR_CAMPOS_ADMIN).forEach(function FNC_LIMPIAR_ESTADO_CAMPO_ADMIN(VAR_CAMPO) {
        if (!VAR_CAMPO) return;
        VAR_CAMPO.setAttribute("aria-invalid", "false");
        VAR_CAMPO.classList.remove("admin-campo--invalido");
        const VAR_SALIDA = VAR_CAMPO.closest(".admin-form__grupo, .admin-terminos")?.querySelector(".admin-error");
        if (VAR_SALIDA) VAR_SALIDA.textContent = "";
      });
    }

    Object.entries(VAR_CAMPOS_ADMIN).forEach(function FNC_VINCULAR_VALIDACION_ADMIN([VAR_CLAVE, VAR_CAMPO]) {
      if (!VAR_CAMPO) return;
      const VAR_EVENTO = VAR_CAMPO.type === "checkbox" || VAR_CAMPO.tagName === "SELECT" ? "change" : "input";
      VAR_CAMPO.addEventListener(VAR_EVENTO, function FNC_VALIDAR_CAMPO_AL_CAMBIAR() {
        FNC_VALIDAR_CAMPO_ADMIN(VAR_CLAVE);
        if (VAR_CLAVE === "password") FNC_VALIDAR_CAMPO_ADMIN("confirmarPassword");
        if (VAR_CLAVE === "confirmarPassword") FNC_VALIDAR_CAMPO_ADMIN("password");
      });
      VAR_CAMPO.addEventListener("blur", function FNC_VALIDAR_CAMPO_AL_SALIR() {
        FNC_VALIDAR_CAMPO_ADMIN(VAR_CLAVE);
      });
    });

    if (VAR_FORMULARIO_EDICION) {
      VAR_FORMULARIO_EDICION.addEventListener("submit", function FNC_VALIDAR_ANTES_DE_GUARDAR(VAR_EVENTO) {
        const VAR_PRIMER_CAMPO_INVALIDO = FNC_VALIDAR_FORMULARIO_ADMIN(true);
        if (VAR_PRIMER_CAMPO_INVALIDO) {
          VAR_EVENTO.preventDefault();
          VAR_PRIMER_CAMPO_INVALIDO.focus();
        }
      });
    }

    if (VAR_MODAL_EDICION && !VAR_MODAL_EDICION.hidden) {
      FNC_VALIDAR_FORMULARIO_ADMIN(true);
    }
  }
);

// Asociamos cada mensaje con su campo para lectores de pantalla.
document.querySelectorAll("[data-error-for]").forEach(function (varMensaje) {
  let varId = varMensaje.getAttribute("data-error-for");
  let varCampo = document.getElementById(varId);
  if (varCampo) {
    if (!varMensaje.id) varMensaje.id = "error-" + varId;
    varCampo.setAttribute("aria-describedby", varMensaje.id);
  }
});

// Avisamos al cambiar cualquiera de las contraseñas del registro.
function FNC_VALIDAR_CONTRASENAS_EN_VIVO() {
  if (!VAR_CAMPO_CONTRASENA || !VAR_CAMPO_CONFIRMACION_CONTRASENA || VAR_ESTADO_MODO.modo !== "register") return;
  if (VAR_CAMPO_CONFIRMACION_CONTRASENA.value === "" || VAR_CAMPO_CONTRASENA.value === VAR_CAMPO_CONFIRMACION_CONTRASENA.value) {
    FNC_LIMPIAR_ERROR("verified-password");
  } else {
    FNC_MOSTRAR_ERROR_CAMPO("verified-password", "Las contraseñas no coinciden.");
  }
}
if (VAR_FORMULARIO_AUTENTICACION && VAR_CAMPO_CONTRASENA && VAR_CAMPO_CONFIRMACION_CONTRASENA) {
  VAR_CAMPO_CONTRASENA.addEventListener("input", FNC_VALIDAR_CONTRASENAS_EN_VIVO);
  VAR_CAMPO_CONFIRMACION_CONTRASENA.addEventListener("input", FNC_VALIDAR_CONTRASENAS_EN_VIVO);
}

// El CRUD anterior utiliza las mismas reglas al cargar y al escribir.
const VAR_FORMULARIO_EDICION = document.getElementById("form-edicion");
if (VAR_FORMULARIO_EDICION && !VAR_FORMULARIO_EDICION.hidden) {
  let varNombre = document.getElementById("nombre");
  let varCedula = document.getElementById("cedula");
  let varEmail = document.getElementById("email");
  let varTelefono = document.getElementById("telefono");
  let varPassword = document.getElementById("password");
  let varConfirmacion = document.getElementById("verified-password");
  let varBoton = document.getElementById("btnRegistrarse");

  function FNC_VALIDAR_EDICION(varMostrarErrores) {
    let varReglas = [
      [varNombre, "error-nombre", /^[\p{L}\p{M} '-]{2,60}$/u.test(varNombre.value.trim()), "Ingresa un nombre válido."],
      [varCedula, "error-cedula", /^(PE|E|N|[23456789](?:AV|PI)?|1[0123]?(?:AV|PI)?)-(\d{1,4})-(\d{1,6})$/i.test(varCedula.value.trim()), "Ingresa una cédula válida."],
      [varEmail, "error-email", varEmail.validity.valid && varEmail.value.trim() !== "", "Ingresa un correo válido."],
      [varTelefono, "error-telefono", /^\+?[0-9]{6,15}$/.test(varTelefono.value.trim()), "Ingresa un teléfono válido."]
    ];
    let varPasswordValida = (!varPassword.value && !varConfirmacion.value) ||
      (varPassword.value === varConfirmacion.value && Array.from(varPassword.value).length >= 8 && Array.from(varPassword.value).length <= 128);
    let varFormularioValido = varPasswordValida;
    varReglas.forEach(function (varRegla) {
      if (!varRegla[2]) varFormularioValido = false;
      if (varMostrarErrores) {
        document.getElementById(varRegla[1]).textContent = varRegla[2] ? "" : varRegla[3];
        varRegla[0].setAttribute("aria-invalid", String(!varRegla[2]));
      }
    });
    if (varMostrarErrores) {
      document.getElementById("error-pass").textContent = varPasswordValida ? "" : "Las contraseñas deben coincidir y tener entre 8 y 128 caracteres.";
      varPassword.setAttribute("aria-invalid", String(!varPasswordValida));
      varConfirmacion.setAttribute("aria-invalid", String(!varPasswordValida));
    }
    varBoton.disabled = !varFormularioValido;
  }

  FNC_VALIDAR_EDICION(false);
  [varNombre, varCedula, varEmail, varTelefono, varPassword, varConfirmacion].forEach(function (varCampo) {
    varCampo.addEventListener("input", function () { FNC_VALIDAR_EDICION(true); });
  });
}
const varMoviesGrid = document.getElementById("moviesGrid");
const varStatusMessage = document.getElementById("statusMessage");
const varSearchInput = document.getElementById("searchInput");

// La API y la búsqueda solo se inicializan dentro del panel de usuario.
if (varMoviesGrid && varStatusMessage && varSearchInput) {
  const varApiUrl = "https://devsapihub.com/api-movies";
  let varAllMovies = [];

  async function FNC_RECUPERAR_PELICULAS() {
    try {
      const varRespuesta = await fetch(varApiUrl);
      if (!varRespuesta.ok) {
        throw new Error("La API respondió con un error.");
      }

      const varDatos = await varRespuesta.json();
      if (!Array.isArray(varDatos)) {
        throw new Error("La respuesta de la API no tiene el formato esperado.");
      }

      varAllMovies = varDatos
        .filter(function FNC_ES_OBJETO_PELICULA(varPelicula) {
          return (
            varPelicula !== null &&
            typeof varPelicula === "object" &&
            !Array.isArray(varPelicula)
          );
        })
        .map(function FNC_NORMALIZAR_PELICULA(varPelicula) {
          return {
            imagen: typeof varPelicula.image_url === "string"
              ? varPelicula.image_url
              : "",
            titulo: typeof varPelicula.title === "string"
              ? varPelicula.title
              : "Sin título",
            descripcion: typeof varPelicula.description === "string"
              ? varPelicula.description
              : "",
            anio: String(varPelicula.year ?? ""),
            puntuacion: String(varPelicula.stars ?? "")
          };
        });

      FNC_RENDERIZAR_PELICULAS(varAllMovies);
    } catch (varError) {
      console.error("No se pudo cargar el catálogo.", varError);
      varMoviesGrid.replaceChildren();
      varStatusMessage.textContent = "No se pudieron cargar las películas. Inténtalo más tarde.";
      varStatusMessage.hidden = false;
    }
  }

  function FNC_RENDERIZAR_PELICULAS(varListaPeliculas) {
    varMoviesGrid.replaceChildren();
    if (varListaPeliculas.length === 0) {
      varStatusMessage.textContent = "No se encontraron películas.";
      varStatusMessage.hidden = false;
      return;
    }

    varStatusMessage.hidden = true;
    varListaPeliculas.forEach(function FNC_CREAR_TARJETA_PELICULA(varPelicula) {
      const varTarjeta = document.createElement("article");
      varTarjeta.classList.add("movie-card");

      const varMarcoImagen = document.createElement("div");
      varMarcoImagen.classList.add("movie-wrapper");
      const varImagen = document.createElement("img");
      varImagen.classList.add("movie-poster");
      varImagen.alt = `Póster de ${varPelicula.titulo}`;
      varImagen.loading = "lazy";

      try {
        const varUrlImagen = new URL(varPelicula.imagen);
        if (varUrlImagen.protocol === "https:") {
          varImagen.src = varUrlImagen.href;
          varMarcoImagen.appendChild(varImagen);
        }
      } catch {
        // Si la API devuelve una URL inválida, la tarjeta conserva su fondo.
      }

      const varInformacion = document.createElement("div");
      varInformacion.classList.add("movie-info");
      const varTitulo = document.createElement("h3");
      varTitulo.classList.add("movie-title");
      varTitulo.textContent = varPelicula.titulo;
      const varDescripcion = document.createElement("p");
      varDescripcion.classList.add("movie-desc");
      varDescripcion.textContent = varPelicula.descripcion;
      const varMetadatos = document.createElement("div");
      varMetadatos.classList.add("movie-meta");
      const varAnio = document.createElement("span");
      varAnio.textContent = varPelicula.anio
        ? `Año ${varPelicula.anio}`
        : "Año no disponible";
      const varPuntuacion = document.createElement("span");
      varPuntuacion.classList.add("movie-rating");
      varPuntuacion.textContent = varPelicula.puntuacion
        ? `⭐ ${varPelicula.puntuacion}`
        : "Sin puntuación";

      varMetadatos.append(varAnio, varPuntuacion);
      varInformacion.append(varTitulo, varDescripcion, varMetadatos);
      varTarjeta.append(varMarcoImagen, varInformacion);
      varMoviesGrid.appendChild(varTarjeta);
    });
  }

  varSearchInput.addEventListener("input", function FNC_FILTRAR_PELICULAS(varEvento) {
    const varTermino = varEvento.currentTarget.value.trim().toLocaleLowerCase();
    const varPeliculasFiltradas = varAllMovies.filter(
      function FNC_COINCIDE_CON_BUSQUEDA(varPelicula) {
        return `${varPelicula.titulo} ${varPelicula.descripcion}`
          .toLocaleLowerCase()
          .includes(varTermino);
      }
    );
    FNC_RENDERIZAR_PELICULAS(varPeliculasFiltradas);
  });

  FNC_RECUPERAR_PELICULAS();
}
