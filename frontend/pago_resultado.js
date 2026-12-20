// El código identifica el pedido; el estado se consulta en el servidor.
const $ = (selector) => document.querySelector(selector);

const MENSAJES = {
  aprobado: {
    rotulo: "¡Gracias por tu compra!",
    titulo: "Pago aprobado",
    texto: "Recibimos tu pago. Guarda tu código de pedido y escríbele a Astrid por WhatsApp para coordinar la entrega o el retiro.",
    ayuda: true,
    botonWhatsapp: "Avisar a Astrid por WhatsApp",
    mensajeWhatsapp: (codigo) => `Hola Astrid, pagué con tarjeta${codigo ? " el pedido " + codigo : " mi pedido"}. ¿Coordinamos la entrega o el retiro?`
  },
  rechazado: {
    rotulo: "El pago no se realizó",
    titulo: "Pago rechazado o cancelado",
    texto: "Tu pedido sigue registrado. Puedes volver a intentar el pago con tarjeta.",
    ayuda: true
  },
  pendiente: {
    rotulo: "Tu pedido está registrado",
    titulo: "Pago pendiente de confirmación",
    texto: "Si acabas de pagar, recarga esta página para consultar el estado. Si sigue pendiente, escríbele a Astrid.",
    ayuda: true
  },
  por_iniciar: {
    rotulo: "Tu pedido está registrado",
    titulo: "Pago pendiente",
    texto: "Puedes abrir Webpay para pagar este mismo pedido.",
    ayuda: true
  },
  error: {
    rotulo: "Algo salió mal",
    titulo: "No pudimos confirmar el pago",
    texto: "Si te aparece un cobro en tu tarjeta, escríbele a Astrid por WhatsApp con tu código de pedido y lo revisamos.",
    ayuda: true
  }
};

(async function iniciar() {
  const params = new URLSearchParams(location.search);
  const codigo = /^SA-\d{4}-\d{4,}$/.test(params.get("codigo") || "") ? params.get("codigo") : "";
  let m = MENSAJES.error;
  if (codigo) {
    try {
      const respuesta = await fetch(API + `pago_iniciar.php?${new URLSearchParams({ codigo })}`);
      if (respuesta.ok) {
        const { estado, puede_reintentar } = await respuesta.json();
        if (estado === "aprobado") m = MENSAJES.aprobado;
        if (estado === "rechazado") m = MENSAJES.rechazado;
        if (estado === "pendiente") m = puede_reintentar ? MENSAJES.por_iniciar : MENSAJES.pendiente;
        $("#resultado_reintentar").hidden = !puede_reintentar;
      }
    } catch { /* se muestra el mensaje de confirmación no disponible */ }
  }

  $("#resultado_reintentar").addEventListener("click", async (evento) => {
    const boton = evento.currentTarget;
    const aviso = $("#resultado_aviso");
    boton.disabled = true;
    aviso.hidden = true;
    try {
      await irAWebpay(codigo);
    } catch (error) {
      aviso.textContent = error.message;
      aviso.hidden = false;
      boton.disabled = false;
    }
  });

  $("#resultado_rotulo").textContent = m.rotulo;
  $("#resultado_titulo").textContent = m.titulo;
  $("#resultado_texto").textContent = m.texto;
  document.title = m.titulo + " — Store Astrid";
  if (codigo) {
    $("#resultado_codigo").textContent = codigo;
    $("#resultado_codigo").hidden = false;
    $("#resultado_codigo_caja").hidden = false;
  }

  if (m.ayuda) {
    try {
      const info = await obtenerInfoPublica();
      if (info.whatsapp) {
        const mensaje = m.mensajeWhatsapp
          ? m.mensajeWhatsapp(codigo)
          : `Hola Astrid, tuve un problema con el pago${codigo ? " del pedido " + codigo : ""}. ¿Me ayudas?`;
        $("#resultado_whatsapp").textContent = m.botonWhatsapp || "Escribir a Astrid por WhatsApp";
        $("#resultado_whatsapp").href = `https://wa.me/${info.whatsapp}?text=${encodeURIComponent(mensaje)}`;
        $("#resultado_whatsapp").hidden = false;
      }
    } catch { /* sin conexión: queda el botón de volver al catálogo */ }
  }
})();
