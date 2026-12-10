"use strict";

/**
 * validaciones.js
 *
 * Validación de formularios en el cliente para el Club de Taekwondo Nonote.
 * Cada formulario se identifica con data-validar="nombre".
 * La validación real y definitiva debe repetirse siempre en el servidor.
 */

// ============================================================
// EXPRESIONES REGULARES (adaptadas de la práctica de JavaScript)
// ============================================================
const LETRA = "A-Za-záéíóúüñÁÉÍÓÚÜÑ";
const RE_NOMBRE = new RegExp(`^[${LETRA}]+(?: [${LETRA}]+)*$`);
const RE_USUARIO = /^[A-Za-z][A-Za-z0-9]{4,19}$/;
const RE_PASSWORD = /^[A-Za-z][A-Za-z0-9_]{7,15}$/;
// Acepta 600111222, 600 111 222 y +34 600 111 222
const RE_TELEFONO = /^(?:\+34 ?)?[6-9]\d{2}(?: ?\d{3}){2}$/;
const RE_IMAGEN = /^img\/[\w\-\/]+\.(?:jpe?g|png|webp)$/i;
const RE_DNI = /^\d{8}[A-Za-z]$/;
const RE_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// ============================================================
// FUNCIONES AUXILIARES
// ============================================================

/** Quita espacios exteriores y reduce los repetidos a uno. */
function normalizarEspacios(texto) {
  return texto.replace(/^ +| +$/g, "").replace(/ {2,}/g, " ");
}

/** Devuelve la fecha local de hoy en formato AAAA-MM-DD. */
function hoyISO() {
  const d = new Date();
  const mes = String(d.getMonth() + 1).padStart(2, "0");
  const dia = String(d.getDate()).padStart(2, "0");
  return `${d.getFullYear()}-${mes}-${dia}`;
}

/** Comprueba que la longitud del texto esté entre min y max. */
function longitudEntre(texto, min, max) {
  const n = texto.trim().length;
  return n >= min && n <= max;
}

// ============================================================
// REGLAS: cada función devuelve "" si es válido o el mensaje de error
// ============================================================
const nombre = c => {
  const n = normalizarEspacios(c.value);
  if (n.length < 4 || n.length > 50) return "El nombre debe tener entre 4 y 50 caracteres.";
  return RE_NOMBRE.test(n) ? "" : "Solo letras y un espacio entre palabras.";
};

const edad = c => {
  const n = Number(c.value);
  return Number.isInteger(n) && n >= 4 && n <= 99 ? "" : "La edad debe estar entre 4 y 99 años.";
};

const usuario = c =>
  RE_USUARIO.test(c.value.trim())
    ? "" : "5 a 20 caracteres: empieza por letra y solo letras o cifras.";

const password = c => {
  if (c.value === "" && !c.required) return "";
  return RE_PASSWORD.test(c.value)
    ? "" : "8 a 16 caracteres: empieza por letra; letras, cifras o guion bajo.";
};

const telefono = c =>
  RE_TELEFONO.test(c.value.trim())
    ? "" : "Teléfono no válido. Ejemplo: 600 111 222.";

const dni = c => 
  RE_DNI.test(c.value.trim())
    ? "" : "DNI no válido. Ejemplo: 12345678A.";

const email = c => 
  RE_EMAIL.test(c.value.trim())
    ? "" : "Email no válido.";

const imagen = c =>
  RE_IMAGEN.test(c.value.trim())
    ? "" : "Ruta no válida. Ejemplo: img/socios/antonio.jpg";

const seleccion = c => (c.value !== "" ? "" : "Selecciona una opción.");

const texto = (min, max) => c =>
  longitudEntre(c.value, min, max)
    ? "" : `Debe tener entre ${min} y ${max} caracteres.`;

const numeroEntre = (min, max, unidad) => c => {
  const n = Number(c.value);
  return c.value !== "" && n >= min && n <= max
    ? "" : `Debe estar entre ${min} y ${max} ${unidad}.`;
};

const fechaObligatoria = c => (c.value !== "" ? "" : "Indica una fecha.");

const fechaNoFutura = c => {
  if (c.value === "") return "Indica una fecha.";
  return c.value <= hoyISO() ? "" : "La fecha no puede ser futura.";
};

const fechaNoPasada = c => {
  if (c.value === "") return "Indica una fecha.";
  return c.value >= hoyISO() ? "" : "No se puede elegir una fecha pasada.";
};

const hora = c => (c.value !== "" ? "" : "Indica una hora.");

// ============================================================
// REGLAS POR FORMULARIO (clave = id del campo)
// ============================================================
const REGLAS = {
  socio: { nombre, dni, edad, usuario, password, telefono, email, foto: imagen },
  misdatos: { telefono, foto: imagen, password },
  servicio: {
    descripcion: texto(3, 100),
    duracion: numeroEntre(10, 240, "minutos"),
    precio: numeroEntre(1, 500, "euros"),
  },
  testimonio: { autor: seleccion, contenido: texto(10, 500), fecha: fechaNoFutura },
  noticia: {
    titulo: texto(5, 150),
    contenido: texto(20, 2000),
    imagen,
    fecha_publicacion: fechaObligatoria,
  },
  cita: { socio: seleccion, servicio: seleccion, fecha: fechaNoPasada, hora },
  contacto: { nombre, telefono, mensaje: texto(10, 300) },
};

// ============================================================
// GESTIÓN DE ERRORES EN PANTALLA
// ============================================================

/** Muestra u oculta el mensaje de error junto al campo. */
function mostrarError(campo, mensaje) {
  const idError = `error-${campo.id}`;
  let salida = document.getElementById(idError);

  if (!salida) {
    salida = document.createElement("small");
    salida.id = idError;
    salida.className = "error-campo";
    campo.insertAdjacentElement("afterend", salida);
    campo.setAttribute("aria-describedby", idError);
  }

  salida.textContent = mensaje;
  campo.setAttribute("aria-invalid", String(mensaje !== ""));
}

/** Valida un campo; devuelve true si es correcto. */
function validarCampo(campo, regla) {
  const mensaje = regla(campo);
  mostrarError(campo, mensaje);
  return mensaje === "";
}

// ============================================================
// INICIALIZACIÓN
// ============================================================
function iniciarFormulario(form) {
  const reglas = REGLAS[form.dataset.validar];
  if (!reglas) return;

  // Desactivamos los mensajes nativos para usar los propios.
  form.noValidate = true;

  const campos = Object.keys(reglas)
    .map(id => form.querySelector(`#${id}`))
    .filter(Boolean);

  // En las citas, el navegador ya impide elegir días pasados.
  if (form.dataset.validar === "cita") {
    const fecha = form.querySelector("#fecha");
    if (fecha) fecha.min = hoyISO();
  }

  let intentado = false;

  form.addEventListener("submit", evento => {
    intentado = true;
    let primero = null;

    for (const campo of campos) {
      if (!validarCampo(campo, reglas[campo.id]) && !primero) primero = campo;
    }

    if (primero) {
      evento.preventDefault();
      primero.focus();
    }
  });

  // Tras el primer intento, se revalida mientras el usuario escribe.
  form.addEventListener("input", evento => {
    if (intentado && campos.includes(evento.target)) {
      validarCampo(evento.target, reglas[evento.target.id]);
    }
  });
  form.addEventListener("change", evento => {
    if (intentado && campos.includes(evento.target)) {
      validarCampo(evento.target, reglas[evento.target.id]);
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("form[data-validar]").forEach(iniciarFormulario);
});