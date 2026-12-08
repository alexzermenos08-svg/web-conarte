/* Chatbot de ConArte — widget flotante. Sin dependencias.
   Todo el texto se inserta con textContent (nunca innerHTML) para evitar XSS. */
(function () {
  var raiz = document.getElementById('conarte-chatbot');
  if (!raiz) return;

  var urlBase = raiz.getAttribute('data-url');
  var CLAVE = 'conarte_chat_v1';
  var historial = [];
  var iniciado = false;

  function el(tag, clase, texto) {
    var e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto !== undefined) e.textContent = texto;
    return e;
  }

  // ----- Estructura -----
  var boton = el('button', 'cb-lanzador');
  boton.type = 'button';
  boton.setAttribute('aria-label', 'Abrir asistente virtual');
  boton.appendChild(el('i', 'bi bi-chat-dots-fill'));

  var ventana = el('section', 'cb-ventana');
  ventana.setAttribute('role', 'dialog');
  ventana.setAttribute('aria-label', 'Asistente virtual de ConArte');
  ventana.hidden = true;

  var cab = el('header', 'cb-cabecera');
  var titulos = el('div');
  titulos.appendChild(el('strong', null, 'Asistente ConArte'));
  titulos.appendChild(el('span', null, 'Respuestas al instante'));
  var cerrar = el('button', 'cb-cerrar');
  cerrar.type = 'button';
  cerrar.setAttribute('aria-label', 'Cerrar');
  cerrar.appendChild(el('i', 'bi bi-x-lg'));
  cab.appendChild(titulos);
  cab.appendChild(cerrar);

  var cuerpo = el('div', 'cb-cuerpo');
  cuerpo.setAttribute('aria-live', 'polite');

  var form = el('form', 'cb-form');
  var campo = el('input', 'cb-campo');
  campo.type = 'text';
  campo.maxLength = 300;
  campo.placeholder = 'Escribe tu pregunta…';
  campo.setAttribute('aria-label', 'Escribe tu pregunta');
  campo.autocomplete = 'off';
  var enviar = el('button', 'cb-enviar');
  enviar.type = 'submit';
  enviar.setAttribute('aria-label', 'Enviar');
  enviar.appendChild(el('i', 'bi bi-send-fill'));
  form.appendChild(campo);
  form.appendChild(enviar);

  ventana.appendChild(cab);
  ventana.appendChild(cuerpo);
  ventana.appendChild(form);
  raiz.appendChild(ventana);
  raiz.appendChild(boton);

  // ----- Utilidades de mensajes -----
  function bajar() { cuerpo.scrollTop = cuerpo.scrollHeight; }

  function burbuja(texto, quien) {
    var b = el('div', 'cb-msg cb-' + quien, texto);
    cuerpo.appendChild(b);
    bajar();
    return b;
  }

  function chips(lista) {
    if (!lista || !lista.length) return;
    var caja = el('div', 'cb-chips');
    lista.forEach(function (t) {
      var c = el('button', 'cb-chip', t);
      c.type = 'button';
      c.addEventListener('click', function () { caja.remove(); preguntar(t); });
      caja.appendChild(c);
    });
    cuerpo.appendChild(caja);
    bajar();
  }

  function botonesContacto(c) {
    if (!c) return;
    var caja = el('div', 'cb-contacto');
    var w = el('a', 'cb-enlace cb-wa', ' Escribir por WhatsApp');
    w.insertBefore(el('i', 'bi bi-whatsapp'), w.firstChild);
    w.href = c.whatsapp; w.target = '_blank'; w.rel = 'noopener';
    var f = el('a', 'cb-enlace', ' Dejar un mensaje');
    f.insertBefore(el('i', 'bi bi-envelope'), f.firstChild);
    f.href = c.formulario;
    caja.appendChild(w); caja.appendChild(f);
    cuerpo.appendChild(caja);
    bajar();
  }

  function guardar() {
    try { sessionStorage.setItem(CLAVE, JSON.stringify(historial.slice(-30))); } catch (e) {}
  }

  function mostrarBot(datos, registrar) {
    burbuja(datos.respuesta, 'bot');
    botonesContacto(datos.contacto);
    chips(datos.sugerencias);
    if (registrar) { historial.push({ r: 'bot', d: datos }); guardar(); }
  }

  // ----- Comunicación -----
  function escribiendo(on) {
    var previo = cuerpo.querySelector('.cb-escribiendo');
    if (previo) previo.remove();
    if (on) {
      var p = el('div', 'cb-msg cb-bot cb-escribiendo', '…');
      cuerpo.appendChild(p);
      bajar();
    }
  }

  function preguntar(texto) {
    texto = (texto || '').trim();
    if (!texto) return;
    burbuja(texto, 'usuario');
    historial.push({ r: 'usuario', t: texto });
    campo.value = '';
    escribiendo(true);
    enviar.disabled = true;

    fetch(urlBase + '/preguntar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'conarte-chat' },
      body: JSON.stringify({ mensaje: texto })
    })
      .then(function (r) { return r.json(); })
      .then(function (d) { escribiendo(false); mostrarBot(d, true); })
      .catch(function () {
        escribiendo(false);
        mostrarBot({
          respuesta: 'Tuve un problema para responder. Puedes escribirnos directamente:',
          contacto: { whatsapp: 'https://wa.me/523133290462', formulario: urlBase.replace(/\/chatbot$/, '') + '/contacto' }
        }, false);
      })
      .then(function () { enviar.disabled = false; campo.focus(); });
  }

  function iniciar() {
    if (iniciado) return;
    iniciado = true;
    var guardado = null;
    try { guardado = JSON.parse(sessionStorage.getItem(CLAVE) || 'null'); } catch (e) {}

    if (guardado && guardado.length) {
      historial = guardado;
      guardado.forEach(function (m) {
        if (m.r === 'usuario') burbuja(m.t, 'usuario'); else mostrarBot(m.d, false);
      });
      return;
    }
    fetch(urlBase + '/inicio')
      .then(function (r) { return r.json(); })
      .then(function (d) { mostrarBot(d, true); })
      .catch(function () { burbuja('¡Hola! Soy el asistente de ConArte.', 'bot'); });
  }

  // ----- Eventos -----
  function abrir() {
    ventana.hidden = false;
    boton.classList.add('cb-oculto');
    iniciar();
    setTimeout(function () { campo.focus(); }, 50);
  }
  function cerrarVentana() {
    ventana.hidden = true;
    boton.classList.remove('cb-oculto');
    boton.focus();
  }

  boton.addEventListener('click', abrir);
  cerrar.addEventListener('click', cerrarVentana);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !ventana.hidden) cerrarVentana();
  });
  form.addEventListener('submit', function (e) { e.preventDefault(); preguntar(campo.value); });
})();
