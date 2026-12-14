// Página a la que vuelve la clienta después de Webpay. El backend (pago_retorno.php) ya confirmó
// el pago con Transbank y la manda aquí con ?codigo=SA-AAAA-NNNN&resultado=aprobado|rechazado|cancelado|error.
// Esta página solo informa: el estado real del pedido lo decide el servidor, no la dirección.
const $ = (selector) => document.querySelector(selector);

const MENSAJES = {
  aprobado: {
    rotulo: "¡Gracias por tu compra!",
    titulo: "Pago aprobado",
    texto: "Recibimos tu pago. Astrid ya puede preparar tu pedido y te avisará cuando esté en camino."
  },
  rechazado: {
    rotulo: "El pago no se realizó",
    titulo: "Pago rechazado",
    texto: "Tu banco no aprobó el pago y no se te cobró. Puedes intentarlo con otra tarjeta o coordinar el pago con Astrid por WhatsApp.",
    ayuda: true
  },
  cancelado: {
    rotulo: "El pago no se realizó",
    titulo: "Cancelaste el pago",
    texto: "No se hizo ningún cobro. Tu pedido quedó registrado: si quieres pagarlo, escríbele a Astrid por WhatsApp.",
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
  const resultado = MENSAJES[params.get("resultado")] ? params.get("resultado") : "error";
  const codigo = /^SA-\d{4}-\d{4,}$/.test(params.get("codigo") || "") ? params.get("codigo") : "";
  const m = MENSAJES[resultado];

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
      const info = await (await fetch(API + "info_publica.php")).json();
      if (info.whatsapp) {
        const mensaje = `Hola Astrid, tuve un problema con el pago${codigo ? " del pedido " + codigo : ""}. ¿Me ayudas?`;
        $("#resultado_whatsapp").href = `https://wa.me/${info.whatsapp}?text=${encodeURIComponent(mensaje)}`;
        $("#resultado_whatsapp").hidden = false;
      }
    } catch { /* sin conexión: queda el botón de volver al catálogo */ }
  }
})();
