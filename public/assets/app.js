const state = {
  tramites: [],
  seleccionado: null,
  respuestas: {},
  interop: { verificados: {}, ciudadano: null, doc_id: null },
  marcados: new Set(),
  archivoValido: null,
  folioActual: null,
  paso: 1
};

const el = {
  buscador: document.getElementById('buscador'),
  categoria: document.getElementById('filtro-categoria'),
  catalogo: document.getElementById('catalogo'),
  panelFicha: document.getElementById('panel-ficha'),
  fichaContenido: document.getElementById('ficha-contenido'),
  panelCaso: document.getElementById('panel-caso'),
  docId: document.getElementById('doc-id'),
  btnInterop: document.getElementById('btn-interoperar'),
  estadoInterop: document.getElementById('estado-interop'),
  cuestionario: document.getElementById('cuestionario'),
  panelChecklist: document.getElementById('panel-checklist'),
  listaRequisitos: document.getElementById('lista-requisitos'),
  progresoRequisitos: document.getElementById('progreso-requisitos-fill'),
  archivo: document.getElementById('archivo-soporte'),
  estadoArchivo: document.getElementById('estado-archivo'),
  btnComprobante: document.getElementById('btn-generar-comprobante'),
  panelComprobante: document.getElementById('panel-comprobante'),
  comprobante: document.getElementById('comprobante'),
  resumenTexto: document.getElementById('resumen-texto'),
  qrCanvas: document.getElementById('qr-canvas'),
  btnDescargarQr: document.getElementById('btn-descargar-qr'),
  btnAbrirQr: document.getElementById('btn-abrir-qr'),
  urlQrTexto: document.getElementById('url-qr-texto'),
  estadoComprobante: document.getElementById('estado-comprobante'),
  panelReporte: document.getElementById('panel-reporte'),
  formReporte: document.getElementById('form-reporte'),
  estadoReporte: document.getElementById('estado-reporte'),
  pasos: document.getElementById('pasos'),
  progreso: document.getElementById('progreso'),
  consejoTexto: document.getElementById('consejo-texto'),
  consejoBoton: document.getElementById('consejo-boton'),
  consejo: document.getElementById('consejo')
};

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

/** Cada acción del ciudadano queda registrada; el administrador la ve en su auditoría. */
function registrar(accion, detalles = {}) {
  if (!csrfToken) return;
  fetch('../api/auditoria.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: csrfToken, accion, detalles }),
    keepalive: true
  }).catch(() => {});
}

/** Las acciones ligadas a un folio se guardan para que el administrador las vea en el trámite. */
function registrarEvento(accion, folio) {
  if (!csrfToken || !folio) return;
  const dispositivo = /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent) ? 'celular' : 'escritorio';
  fetch('../api/eventos.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: csrfToken, accion, folio, dispositivo }),
    keepalive: true
  }).catch(() => {});
}

function setPaso(numero) {
  state.paso = numero;
  document.body.dataset.paso = String(numero);
  el.progreso.style.width = `${((numero - 1) / 3) * 100}%`;
  el.pasos.querySelectorAll('.step').forEach((step) => {
    const n = Number(step.dataset.paso);
    step.classList.toggle('active', n === numero);
    step.classList.toggle('done', n < numero);
  });
}

function darConsejo(texto, boton) {
  el.consejoTexto.textContent = texto;
  el.consejoBoton.classList.toggle('hidden', !boton);
  el.consejoBoton.onclick = boton?.accion || null;
  if (boton) el.consejoBoton.textContent = boton.texto;
  el.consejo.classList.remove('consejo-pulse');
  void el.consejo.offsetWidth;
  el.consejo.classList.add('consejo-pulse');
}

function irA(id) {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function cargarCatalogo(registrarBusqueda = false) {
  const params = new URLSearchParams({
    q: el.buscador.value.trim(),
    categoria: el.categoria.value
  });
  const res = await fetch(`../api/tramites.php?${params.toString()}`);
  const data = await res.json();
  state.tramites = data.tramites || [];
  renderCatalogo();
  if (registrarBusqueda) registrar('buscar_catalogo', { termino: el.buscador.value.trim() || '(todos)' });
}

function renderCatalogo() {
  el.catalogo.innerHTML = '';
  if (!state.tramites.length) {
    el.catalogo.innerHTML = '<p class="empty">No encontramos trámites con ese criterio. Prueba con otra palabra.</p>';
    return;
  }

  for (const t of state.tramites) {
    const card = document.createElement('button');
    card.type = 'button';
    card.className = `tramite-item cat-${String(t.categoria || 'General').toLowerCase()}`;
    card.innerHTML = `
      <span class="tramite-top">
        <span class="cat-badge">${escapeHtml(t.categoria)}</span>
        <span class="version">${escapeHtml(t.version || '')}</span>
      </span>
      <strong>${escapeHtml(t.titulo)}</strong>
      <span class="meta">${escapeHtml(t.institucion)}</span>
      <span class="tramite-cta">Ver requisitos →</span>
    `;
    card.addEventListener('click', () => seleccionarTramite(t));
    el.catalogo.appendChild(card);
  }
}

function seleccionarTramite(tramite) {
  state.seleccionado = tramite;
  state.respuestas = {};
  state.marcados.clear();
  state.archivoValido = null;
  state.folioActual = null;
  state.interop = { verificados: {}, ciudadano: null, doc_id: null };
  el.estadoInterop.innerHTML = '';
  el.estadoArchivo.textContent = '';
  el.comprobante.classList.add('hidden');
  el.estadoComprobante.textContent = '';
  el.btnDescargarQr.classList.add('hidden');
  el.btnAbrirQr.classList.add('hidden');
  el.estadoReporte.textContent = '';

  for (const p of tramite.preguntas || []) {
    state.respuestas[p.id] = p.opciones[0];
  }

  renderFicha(tramite);
  renderCuestionario(tramite);
  renderChecklist();

  el.panelFicha.classList.remove('hidden');
  el.panelCaso.classList.remove('hidden');
  el.panelChecklist.classList.remove('hidden');
  el.panelComprobante.classList.remove('hidden');
  el.panelReporte.classList.remove('hidden');

  setPaso(2);
  darConsejo(
    'Cuéntanos tu situación tocando una opción. Después, si tienes identificador, valida con el Estado; es opcional pero evita pedir documentos de más.',
    { texto: 'Ir a mis respuestas →', accion: () => irA('panel-caso') }
  );
  registrar('seleccionar_tramite', { tramite_id: tramite.id, categoria: tramite.categoria });
  irA('panel-ficha');
}

function renderFicha(t) {
  const f = t.ficha || {};
  const datos = [
    ['⏱️', 'Tiempo', f.tiempo_respuesta],
    ['💳', 'Costo', f.costo],
    ['📅', 'Vigencia', f.vigencia],
    ['🌐', 'Canal', f.canal],
    ['🏢', 'Oficinas', f.oficinas]
  ];
  el.fichaContenido.innerHTML = datos.map(([icono, etiqueta, valor]) => `
    <div class="ficha-item">
      <span class="ficha-icon">${icono}</span>
      <div><span class="ficha-label">${etiqueta}</span><strong>${escapeHtml(valor || '-')}</strong></div>
    </div>
  `).join('');
}

function renderCuestionario(t) {
  el.cuestionario.innerHTML = '';
  const preguntas = t.preguntas || [];
  if (!preguntas.length) {
    el.cuestionario.innerHTML = '<p class="muted">Este trámite no requiere preguntas adicionales: pasa directo a revisar tus requisitos.</p>';
    return;
  }

  preguntas.forEach((p, indice) => {
    const wrap = document.createElement('div');
    wrap.className = 'pregunta';
    wrap.innerHTML = `
      <p class="pregunta-texto"><span class="pregunta-num">${indice + 1}</span>${escapeHtml(p.texto)}</p>
      <div class="opciones" role="group" aria-label="${escapeHtml(p.texto)}">
        ${p.opciones.map((op) => `
          <label class="opcion opcion-color-${(indice % 4) + 1}">
            <input type="radio" name="pregunta-${escapeHtml(p.id)}" value="${escapeHtml(op)}" ${state.respuestas[p.id] === op ? 'checked' : ''} />
            <span>${escapeHtml(op.replaceAll('_', ' '))}</span>
          </label>
        `).join('')}
      </div>
    `;
    wrap.querySelectorAll('input[type="radio"]').forEach((input) => {
      input.addEventListener('change', () => {
        state.respuestas[p.id] = input.value;
        renderChecklist();
      });
    });
    el.cuestionario.appendChild(wrap);
  });
}

el.btnInterop.addEventListener('click', async () => {
  const docId = el.docId.value.trim();
  if (!docId) {
    el.estadoInterop.innerHTML = '<p class="tag-warn">Escribe un identificador para poder validar.</p>';
    return;
  }
  el.btnInterop.disabled = true;
  el.btnInterop.textContent = 'Consultando...';
  try {
    const res = await fetch(`../api/interop.php?doc_id=${encodeURIComponent(docId)}`);
    const data = await res.json();
    if (!res.ok) {
      el.estadoInterop.innerHTML = `<p class="tag-warn">${escapeHtml(data.error || 'No se pudo consultar')}</p>`;
      return;
    }
    state.interop = data;
    const keys = Object.keys(data.verificados || {});
    el.estadoInterop.innerHTML = keys.length
      ? `<p class="tag-ok">✓ ${escapeHtml(data.ciudadano)}: ${keys.length} dato(s) validado(s) por el Estado. Marca los requisitos restantes.</p>`
      : '<p class="tag-warn">No hay datos verificados para ese identificador. Puedes continuar aportando tus documentos.</p>';
    renderChecklist();
    darConsejo(
      keys.length
        ? 'Ya validamos parte de tus requisitos. Revisa la lista en verde y marca los que debes aportar.'
        : 'No encontramos datos verificados. Marca los requisitos que tengas y continúa igual.',
      { texto: 'Ver mis requisitos →', accion: () => irA('panel-checklist') }
    );
    registrar('consultar_interoperabilidad', { doc_id: docId, validados: keys.length });
  } catch (e) {
    el.estadoInterop.innerHTML = '<p class="tag-warn">No se pudo conectar. Revisa tu conexión e inténtalo de nuevo.</p>';
  } finally {
    el.btnInterop.disabled = false;
    el.btnInterop.textContent = 'Validar con el Estado';
  }
});

function cumpleCondicion(condicion) {
  if (!condicion || typeof condicion !== 'object') return true;
  for (const [k, esperado] of Object.entries(condicion)) {
    if (state.respuestas[k] !== esperado) return false;
  }
  return true;
}

function aplicables() {
  if (!state.seleccionado) return [];
  return (state.seleccionado.requisitos || []).filter((r) => cumpleCondicion(r.condicion));
}

function renderChecklist() {
  if (!state.seleccionado) return;
  const lista = aplicables();
  el.listaRequisitos.innerHTML = '';

  for (const req of lista) {
    const interopInfo = req.interop_key ? state.interop.verificados?.[req.interop_key] : null;
    if (interopInfo) state.marcados.add(req.id);

    const li = document.createElement('li');
    li.className = `req-row ${interopInfo ? 'req-verified' : state.marcados.has(req.id) ? 'req-mine' : 'req-pending'}`;

    li.innerHTML = `
      <label>
        <input type="checkbox" data-reqid="${escapeHtml(req.id)}" ${state.marcados.has(req.id) ? 'checked' : ''} ${interopInfo ? 'disabled' : ''} />
        <span class="req-nombre"><strong>${escapeHtml(req.nombre)}</strong>
        ${interopInfo ? `<small>${escapeHtml(interopInfo.mensaje || 'Validado por Estado')}</small>` : ''}</span>
      </label>
      <span class="req-tag">${interopInfo ? '✓ Estado' : state.marcados.has(req.id) ? 'Aportado' : 'Pendiente'}</span>
    `;

    const cb = li.querySelector('input[type="checkbox"]');
    cb.addEventListener('change', () => {
      if (cb.checked) state.marcados.add(req.id);
      else state.marcados.delete(req.id);
      renderChecklist();
      registrar('marcar_requisito', { requisito_id: req.id, estado: cb.checked ? 'aportado' : 'pendiente' });
    });
    el.listaRequisitos.appendChild(li);
  }

  const listos = lista.filter((r) => state.marcados.has(r.id)).length;
  const pct = lista.length ? Math.round((listos / lista.length) * 100) : 0;
  el.progresoRequisitos.style.width = `${pct}%`;

  if (lista.length && listos === lista.length) {
    el.btnComprobante.removeAttribute('disabled');
    el.btnComprobante.classList.remove('btn-disabled');
    setPaso(4);
    darConsejo('¡Todo listo! Ya tienes todos los requisitos. Genera tu comprobante con el botón grande.', {
      texto: 'Generar comprobante →',
      accion: () => el.btnComprobante.click()
    });
  } else {
    el.btnComprobante.setAttribute('disabled', 'disabled');
    el.btnComprobante.classList.add('btn-disabled');
    if (lista.length) {
      darConsejo(`Te faltan ${lista.length - listos} requisito(s). Márcalos en la lista para desbloquear el comprobante.`, {
        texto: 'Revisar requisitos →',
        accion: () => irA('panel-checklist')
      });
    }
  }
}

el.archivo.addEventListener('change', () => {
  const file = el.archivo.files?.[0];
  state.archivoValido = null;
  if (!file) {
    el.estadoArchivo.textContent = '';
    return;
  }
  const allowed = ['application/pdf', 'image/jpeg', 'image/png'];
  const maxBytes = 2 * 1024 * 1024;
  if (!allowed.includes(file.type)) {
    el.estadoArchivo.innerHTML = '<span class="tag-warn">Formato no permitido. Usa PDF, JPG o PNG.</span>';
    return;
  }
  if (file.size > maxBytes) {
    el.estadoArchivo.innerHTML = '<span class="tag-warn">El archivo supera el límite de 2 MB.</span>';
    return;
  }
  state.archivoValido = { name: file.name, sizeKb: Math.round(file.size / 1024) };
  el.estadoArchivo.innerHTML = `<span class="tag-ok">✓ Archivo listo: ${escapeHtml(file.name)} (${state.archivoValido.sizeKb} KB)</span>`;
  registrar('cargar_soporte', { tipo: file.type, tamano_kb: state.archivoValido.sizeKb });
});

/** Construye la URL absoluta que viaja dentro del QR (configurable desde PHP). */
function construirUrlQr(folio) {
  const base = document.body.dataset.baseUrl || new URL('.', window.location.href).href;
  let url;
  try {
    url = new URL('verificar.php', base);
  } catch (e) {
    url = new URL('verificar.php', window.location.href);
  }
  url.searchParams.set('folio', folio);
  return url;
}

/** Los documentos se guardan tal como el usuario los pidió: sin renombrarlos ni reordenarlos. */
function documentosActuales() {
  return aplicables().map((r) => {
    const interopInfo = r.interop_key ? state.interop.verificados?.[r.interop_key] : null;
    return {
      nombre: r.nombre,
      origen: interopInfo ? 'Estado' : 'Ciudadano',
      estado: interopInfo
        ? 'Validado por Estado'
        : state.marcados.has(r.id) ? 'Aportado por ciudadano' : 'Pendiente de aportar'
    };
  });
}

el.btnComprobante.addEventListener('click', async () => {
  if (!state.seleccionado) return;
  const lista = aplicables();
  const pendientes = lista.filter((r) => !state.marcados.has(r.id));
  const folio = `PRE-${Date.now().toString(36).toUpperCase()}`;
  const documentos = documentosActuales();

  const texto = [
    `Folio: ${folio}`,
    `Trámite: ${state.seleccionado.titulo} (${state.seleccionado.version})`,
    `ID Ciudadano: ${state.interop.doc_id || 'No indicado'}`,
    `Requisitos listos/validados: ${state.marcados.size} de ${lista.length}`,
    `Pendientes por aportar: ${pendientes.length ? pendientes.map((p) => p.nombre).join(', ') : 'Ninguno'}`,
    `Soporte adjunto: ${state.archivoValido ? state.archivoValido.name : 'No adjuntado'}`,
    'Documentos solicitados:',
    ...documentos.map((d, i) => `${i + 1}. ${d.nombre} — ${d.estado}`)
  ].join(' | ');

  const qrUrl = construirUrlQr(folio);

  el.resumenTexto.textContent = texto;
  el.urlQrTexto.textContent = qrUrl.toString();
  el.urlQrTexto.href = qrUrl.toString();
  // El dibujo con datos del ciudadano NO se genera aquí: solo aparece al escanear el QR en el celular.
  el.comprobante.classList.remove('hidden');
  setPaso(4);

  const avisos = [];
  let qrPng = null;
  if (window.QRCode) {
    try {
      // Esperamos a que el canvas termine de dibujarse antes de descargarlo o insertarlo en el PDF.
      await window.QRCode.toCanvas(el.qrCanvas, qrUrl.toString(), {
        width: 160,
        color: { dark: '#312e81', light: '#ffffff' },
        margin: 1
      });
      qrPng = el.qrCanvas.toDataURL('image/png');
      el.btnDescargarQr.href = qrPng;
      el.btnDescargarQr.download = `${folio}-QR.png`;
      el.btnDescargarQr.classList.remove('hidden');
      el.btnAbrirQr.href = qrUrl.toString();
      el.btnAbrirQr.classList.remove('hidden');
    } catch (e) {
      avisos.push('No se pudo dibujar el QR: ' + e.message);
    }
  } else {
    avisos.push('QR no disponible sin conexión a la librería.');
  }

  if (window.jspdf?.jsPDF) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFillColor(79, 70, 229);
    doc.rect(0, 0, 210, 30, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(16);
    doc.text('Comprobante de Pre-validación', 14, 19);
    doc.setTextColor(30, 41, 59);
    doc.setFontSize(10);
    const lineas = doc.splitTextToSize(texto.replaceAll(' | ', '\n'), 140);
    doc.text(lineas, 14, 42);
    if (qrPng) {
      doc.addImage(qrPng, 'PNG', 158, 112, 34, 34);
      doc.setFontSize(8);
      doc.text('Escanea para ver tu trámite', 153, 152);
    }
    doc.save(`${folio}.pdf`);
  } else {
    avisos.push('PDF no disponible sin conexión a la librería.');
  }

  state.folioActual = folio;
  el.estadoComprobante.textContent = 'Guardando tu trámite...';
  try {
    const res = await fetch('../api/solicitudes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'crear',
        folio,
        tramite_id: state.seleccionado.id,
        tramite_titulo: state.seleccionado.titulo,
        tramite_version: state.seleccionado.version,
        doc_id: state.interop.doc_id || 'No indicado',
        nombre_ciudadano: state.interop.ciudadano || 'Ciudadano en consulta',
        requisitos: documentos,
        soporte: state.archivoValido ? state.archivoValido.name : 'No adjuntado',
        resumen: texto,
        qr_url: qrUrl.toString()
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo guardar el trámite');
    el.estadoComprobante.innerHTML = `<span class="tag-ok">✓ Trámite ${escapeHtml(data.folio)} guardado. Usa <strong>Descargar QR (PNG)</strong> o abre el comprobante para verlo al escanear.</span>${avisos.length ? ' <span class="tag-warn">' + escapeHtml(avisos.join(' ')) + '</span>' : ''}`;
    // Si la guía se usa desde Mi cuenta, refrescamos la tabla de trámites de esa cuenta.
    window.dispatchEvent(new CustomEvent('tramite-generado', { detail: { folio: data.folio } }));
  } catch (err) {
    el.estadoComprobante.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}${avisos.length ? ' · ' + escapeHtml(avisos.join(' ')) : ''}</span>`;
  }

  darConsejo('Descarga el QR en PNG o escanéalo: muestra el trámite que estás haciendo y sus documentos. Si algo falla, usa el formulario de reporte más abajo.');
  registrar('generar_comprobante', { folio, tramite_id: state.seleccionado.id });
  registrarEvento('generar_comprobante', folio);
});

el.btnDescargarQr.addEventListener('click', () => registrarEvento('descargar_qr_png', state.folioActual));
el.btnAbrirQr.addEventListener('click', () => registrarEvento('abrir_comprobante', state.folioActual));

el.formReporte.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!state.seleccionado) return;

  const descripcion = document.getElementById('reporte-descripcion').value.trim();
  const categoria = document.getElementById('reporte-categoria').value;
  if (descripcion.length < 5) {
    el.estadoReporte.innerHTML = '<span class="tag-warn">Escribe al menos 5 caracteres para describir el problema.</span>';
    return;
  }

  const boton = document.getElementById('reporte-enviar');
  const lista = aplicables();
  const documentos = documentosActuales();
  const folio = state.folioActual || '';
  const resumen = [
    `Trámite: ${state.seleccionado.titulo} (${state.seleccionado.version})`,
    `Folio: ${folio || 'Sin generar (trámite en curso)'}`,
    `ID Ciudadano: ${state.interop.doc_id || 'No indicado'}`,
    ...documentos.map((d, i) => `${i + 1}. ${d.nombre} — ${d.estado}`)
  ].join(' | ');
  const qrUrl = folio ? construirUrlQr(folio) : null;

  boton.disabled = true;
  boton.textContent = 'Enviando...';
  try {
    const res = await fetch('../api/reportes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'crear',
        folio,
        origen: 'portal',
        categoria,
        descripcion,
        tramite: {
          id: state.seleccionado.id,
          titulo: state.seleccionado.titulo,
          version: state.seleccionado.version,
          doc_id: state.interop.doc_id || 'No indicado',
          estado: folio ? 'Comprobante generado' : 'En curso'
        },
        respuestas: state.respuestas,
        requisitos: documentos,
        progreso: {
          listos: lista.filter((r) => state.marcados.has(r.id)).length,
          total: lista.length
        },
        soporte: state.archivoValido ? state.archivoValido.name : 'No adjuntado',
        resumen,
        qr_url: qrUrl ? qrUrl.toString() : ''
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo enviar el reporte');
    guardarChatCiudadano({ id: data.id, token: data.token || '', folio: data.folio || folio });
    el.estadoReporte.innerHTML = `<span class="tag-ok">✓ Reporte ${escapeHtml(data.id)} enviado. Ya puedes escribirle al administrador en la conversación de abajo.</span>`;
    e.target.reset();
    registrarEvento('enviar_reporte_problema', folio);
    await cargarChatCiudadano();
  } catch (err) {
    el.estadoReporte.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  } finally {
    boton.disabled = false;
    boton.textContent = 'Enviar reporte al administrador';
  }
});

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

/* ---------- Chat de reportes: el ciudadano también puede escribir al admin ---------- */
const CHAT_REPORTES_KEY = 'tramites-reportes-chat';

function chatsGuardados() {
  try {
    const valor = JSON.parse(localStorage.getItem(CHAT_REPORTES_KEY) || '[]');
    return Array.isArray(valor) ? valor : [];
  } catch {
    return [];
  }
}

function guardarChatCiudadano(datos) {
  if (!datos?.id) return;
  const lista = chatsGuardados().filter((x) => x.id !== datos.id);
  lista.push(datos);
  try {
    localStorage.setItem(CHAT_REPORTES_KEY, JSON.stringify(lista.slice(-20)));
  } catch {
    // Si el navegador bloquea localStorage, el chat sigue funcionando en la sesión.
  }
}

async function cargarChatCiudadano() {
  const panel = document.getElementById('chat-ciudadano');
  const selector = document.getElementById('chat-ciudadano-reporte');
  const guardados = chatsGuardados();
  if (!panel || !selector) return;
  if (!guardados.length) {
    panel.classList.add('hidden');
    return;
  }
  panel.classList.remove('hidden');
  selector.innerHTML = guardados.map((g) => `<option value="${escapeHtml(g.id)}">${escapeHtml(g.id)} · ${escapeHtml(g.folio || 'Sin folio')}</option>`).join('');
  await mostrarChatCiudadano(selector.value);
}

async function mostrarChatCiudadano(id) {
  const guardado = chatsGuardados().find((x) => x.id === id);
  const estado = document.getElementById('estado-chat-ciudadano');
  if (!guardado || !estado) return;
  try {
    const res = await fetch('../api/reportes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'listar_ciudadano',
        token: guardado.token || '',
        folio: guardado.folio || ''
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo cargar la conversación');
    const r = (data.reportes || []).find((x) => x.id === id) || (data.reportes || [])[0];
    if (!r) {
      estado.textContent = 'Este reporte ya no está disponible.';
      return;
    }

    const mensajes = r.mensajes?.length ? r.mensajes : [{ autor: 'ciudadano', texto: r.descripcion || '', fecha: r.fecha || '', por: '' }];
    const contenedor = document.getElementById('chat-ciudadano-mensajes');
    contenedor.innerHTML = mensajes.map((m) => `
      <div class="chat-burbuja ${m.autor === 'admin' ? 'chat-otro' : 'chat-mio'}">
        <span class="chat-autor">${m.autor === 'admin' ? 'Administrador' : 'Tú'}</span>
        <p>${escapeHtml(m.texto || '')}</p>
        <small>${escapeHtml(String(m.fecha || '').replace('T', ' ').slice(0, 19))}</small>
      </div>`).join('');
    contenedor.scrollTop = contenedor.scrollHeight;
    estado.innerHTML = `<span class="muted">Estado del reporte: <strong>${escapeHtml(r.estado || 'Pendiente')}</strong></span>`;
  } catch (err) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  }
}

document.getElementById('chat-ciudadano-reporte')?.addEventListener('change', (e) => mostrarChatCiudadano(e.target.value));
document.getElementById('form-chat-ciudadano')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const selector = document.getElementById('chat-ciudadano-reporte');
  const id = selector?.value || '';
  const guardado = chatsGuardados().find((x) => x.id === id);
  const input = document.getElementById('chat-ciudadano-mensaje');
  const mensaje = input?.value.trim() || '';
  const estado = document.getElementById('estado-chat-ciudadano');
  if (!guardado || mensaje.length < 2) {
    estado.innerHTML = '<span class="tag-warn">Escribe un mensaje de al menos 2 caracteres.</span>';
    return;
  }
  try {
    const res = await fetch('../api/reportes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'mensaje_ciudadano',
        id,
        token: guardado.token || '',
        folio: guardado.folio || '',
        mensaje
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo enviar el mensaje');
    input.value = '';
    await mostrarChatCiudadano(id);
    registrarEvento('responder_reporte', guardado.folio || '');
  } catch (err) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  }
});

setInterval(() => {
  const selector = document.getElementById('chat-ciudadano-reporte');
  if (selector && !selector.closest('.hidden')) mostrarChatCiudadano(selector.value);
}, 15000);

cargarChatCiudadano();

let temporizadorBusqueda;
el.buscador.addEventListener('input', () => {
  clearTimeout(temporizadorBusqueda);
  temporizadorBusqueda = setTimeout(() => cargarCatalogo(true), 220);
});
el.categoria.addEventListener('change', () => cargarCatalogo(true));

setPaso(1);
cargarCatalogo();
