const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
let registrosAuditoria = [];
let solicitudesUsuarios = [];
let reportesRecibidos = [];
let usuariosRegistrados = [];
let reporteChatAbierto = null;
let catalogoTramites = [];
let tabActual = 'resumen';

const etiquetasEvento = {
  generar_comprobante: 'Comprobante generado',
  descargar_qr_png: 'QR descargado (PNG)',
  abrir_comprobante: 'Comprobante abierto',
  escanear_qr: 'QR escaneado desde el celular',
  descargar_comprobante_qr: 'PDF descargado desde el celular',
  enviar_reporte_problema: 'Reporte enviado desde el portal',
  enviar_reporte_qr: 'Reporte enviado desde el QR',
  responder_reporte: 'Mensaje enviado en el chat del reporte'
};

const fechaCorta = (valor) => String(valor || '').replace('T', ' ').slice(0, 19) || '—';

const $ = (id) => document.getElementById(id);

async function api(url, options = {}) {
  const res = await fetch(url, options);
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || `Error ${res.status}`);
  return data;
}

document.querySelectorAll('.tab').forEach((tab) => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach((t) => t.classList.toggle('active', t === tab));
    document.querySelectorAll('.admin-panel').forEach((p) => p.classList.add('hidden'));
    tabActual = tab.dataset.tab;
    $('tab-' + tabActual)?.classList.remove('hidden');

    if (tabActual === 'resumen') cargarResumen();
    if (tabActual === 'tramites') cargarListaTramites();
    if (tabActual === 'solicitudes') cargarSolicitudes();
    if (tabActual === 'usuarios') cargarUsuarios();
    if (tabActual === 'reportes') cargarReportes();
    if (tabActual === 'simulacion') cargarSimulacion();
    if (tabActual === 'auditoria') cargarAuditoria();
  });
});

async function cargarResumen() {
  try {
    const [tramites, simulacion, auditoria, solicitudes, usuarios, reportes] = await Promise.all([
      api('../api/tramites.php'),
      api('../api/simulacion.php'),
      api('../api/auditoria.php'),
      api('../api/solicitudes.php'),
      api('../api/usuarios.php'),
      api('../api/reportes.php')
    ]);
    $('stat-tramites').textContent = tramites.tramites?.length ?? 0;
    $('stat-casos').textContent = simulacion.resumen?.casos ?? 0;
    $('stat-eventos').textContent = auditoria.registros?.length ?? 0;
    $('stat-solicitudes').textContent = solicitudes.solicitudes?.length ?? 0;
    $('stat-usuarios').textContent = usuarios.usuarios?.length ?? 0;
    const pendientes = (reportes.reportes || []).filter((r) => r.estado === 'Pendiente').length;
    $('stat-reportes').textContent = pendientes;
    $('reportes-contador').textContent = pendientes;
  } catch (e) {
    $('stat-eventos').textContent = '—';
  }
}

$('form-tramite').addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = $('admin-msg');
  msg.textContent = 'Guardando...';
  const payload = Object.fromEntries(new FormData(e.target).entries());
  try {
    await api('../api/tramites.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    msg.innerHTML = '<span class="tag-ok">✓ Trámite guardado y versionado. El cambio quedó registrado.</span>';
    e.target.reset();
    await cargarListaTramites();
  } catch (err) {
    msg.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  }
});

async function cargarListaTramites() {
  const contenedor = $('lista-admin-tramites');
  try {
    const data = await api('../api/tramites.php');
    contenedor.innerHTML = '';
    for (const t of data.tramites || []) {
      const fila = document.createElement('div');
      fila.className = 'tramite-admin-item';
      fila.innerHTML = `
        <div><strong>${escapeHtml(t.titulo)}</strong><br><span class="meta">${escapeHtml(t.institucion)} · ${escapeHtml(t.categoria)}</span></div>
        <div class="row"><span class="pill pill-administrador">${escapeHtml(t.version || 'v1.0')}</span>
        <button type="button" class="btn btn-ghost btn-sm">Editar</button></div>
      `;
      fila.querySelector('button').addEventListener('click', () => {
        const form = $('form-tramite');
        form.elements.id.value = t.id;
        form.elements.titulo.value = t.titulo;
        form.elements.institucion.value = t.institucion;
        form.elements.categoria.value = t.categoria;
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        $('admin-msg').textContent = `Editando ${t.titulo}. Cambia los datos y guarda para generar una versión nueva.`;
      });
      contenedor.appendChild(fila);
    }
    if (!contenedor.children.length) contenedor.innerHTML = '<p class="muted">Aún no hay trámites publicados.</p>';
  } catch (e) {
    contenedor.innerHTML = `<p class="tag-warn">${escapeHtml(e.message)}</p>`;
  }
}

async function cargarSolicitudes() {
  try {
    const [data, catalogo] = await Promise.all([
      api('../api/solicitudes.php'),
      api('../api/tramites.php')
    ]);
    solicitudesUsuarios = data.solicitudes || [];
    catalogoTramites = catalogo.tramites || [];
    renderSolicitudes();
    $('sol-estado-msj').textContent = `${solicitudesUsuarios.length} trámite(s) registrado(s). Puedes modificar cualquiera con Editar.`;
  } catch (e) {
    $('solicitudes-cuerpo').innerHTML = `<tr><td colspan="8" class="tag-warn">${escapeHtml(e.message)}</td></tr>`;
  }
}

function renderSolicitudes() {
  const busqueda = $('sol-buscar').value.trim().toLowerCase();
  const estado = $('sol-estado').value;
  const filtradas = solicitudesUsuarios.filter((s) => {
    if (estado && s.estado_admin !== estado) return false;
    if (!busqueda) return true;
    return JSON.stringify(s).toLowerCase().includes(busqueda);
  });

  $('solicitudes-cuerpo').innerHTML = filtradas.length ? filtradas.map((s) => {
    const actividades = Array.isArray(s.actividades) ? s.actividades : (s.ultima_actividad ? [s.ultima_actividad] : []);
    const ultima = s.ultima_actividad || actividades[actividades.length - 1];
    const escaneos = actividades.filter((a) => a.accion === 'escanear_qr').length;
    return `
    <tr>
      <td><strong>${escapeHtml(s.folio)}</strong></td>
      <td>${escapeHtml(fechaCorta(s.fecha))}</td>
      <td>${escapeHtml(s.tramite?.titulo || '')}<br><span class="meta">${escapeHtml(s.tramite?.version || '')}</span></td>
      <td>${escapeHtml(s.nombre_ciudadano || 'Ciudadano en consulta')}<br><span class="meta">${escapeHtml(s.doc_id || '-')}${s.registro_usuario === 'Usuario registrado' ? ' · Usuario registrado' : ''}</span></td>
      <td>${(s.requisitos || []).length}</td>
      <td><span class="pill pill-administrador">${escapeHtml(s.estado_admin || 'Registrada')}</span></td>
      <td>${ultima ? escapeHtml(etiquetasEvento[ultima.accion] || ultima.accion) + `<br><span class="meta">${escapeHtml(fechaCorta(ultima.fecha))}</span>` : '<span class="meta">Sin acciones</span>'}<br><span class="meta">${escaneos} escaneo(s)</span></td>
      <td><div class="row">
        <button type="button" class="btn btn-ghost btn-sm" data-accion="ver" data-folio="${escapeHtml(s.folio)}">Ver</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="editar" data-folio="${escapeHtml(s.folio)}">Editar</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="eliminar" data-folio="${escapeHtml(s.folio)}">Eliminar</button>
      </div></td>
    </tr>`;
  }).join('') : '<tr><td colspan="8" class="muted">No hay trámites con ese filtro.</td></tr>';

  $('solicitudes-cuerpo').querySelectorAll('button[data-accion]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const s = solicitudesUsuarios.find((x) => x.folio === btn.dataset.folio);
      if (!s) return;
      if (btn.dataset.accion === 'ver') verSolicitud(s);
      if (btn.dataset.accion === 'editar') editarSolicitud(s);
      if (btn.dataset.accion === 'eliminar') eliminarSolicitud(s);
    });
  });
}

async function verSolicitud(s) {
  $('sol-detalle').innerHTML = `<div class="detalle-caso"><p class="muted">Cargando dibujo y acciones de ${escapeHtml(s.folio)}...</p></div>`;
  let auditoria = [];
  let reportes = [];
  try {
    const [aud, rep] = await Promise.all([
      api('../api/auditoria.php?folio=' + encodeURIComponent(s.folio)),
      api('../api/reportes.php')
    ]);
    auditoria = aud.registros || [];
    reportes = (rep.reportes || []).filter((r) => r.folio === s.folio);
  } catch (e) {
    $('sol-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }

  const actividades = Array.isArray(s.actividades) ? s.actividades : (s.ultima_actividad ? [s.ultima_actividad] : []);
  const vistos = new Set();
  const eventos = [];
  for (const a of actividades) {
    const clave = a.fecha + '|' + a.accion;
    if (vistos.has(clave)) continue;
    vistos.add(clave);
    eventos.push({
      fecha: a.fecha,
      texto: etiquetasEvento[a.accion] || a.etiqueta || a.accion,
      extra: a.dispositivo || ''
    });
  }
  for (const r of auditoria) {
    const clave = r.fecha + '|' + r.accion;
    if (vistos.has(clave)) continue;
    vistos.add(clave);
    eventos.push({
      fecha: r.fecha,
      texto: etiquetasEvento[r.accion] || r.accion,
      extra: Object.entries(r.detalles || {}).map(([k, v]) => `${k}: ${v}`).join(' · ')
    });
  }
  eventos.sort((a, b) => String(a.fecha).localeCompare(String(b.fecha)));

  $('sol-detalle').innerHTML = `
    <div class="detalle-caso">
      <h3>${escapeHtml(s.folio)} · ${escapeHtml(s.tramite?.titulo || '')}</h3>
      <div class="admin-detalle-grid">
        <div>
          <p class="muted">Ciudadano: <strong>${escapeHtml(s.nombre_ciudadano || 'Ciudadano en consulta')}</strong> · Identificador: ${escapeHtml(s.doc_id || '-')}</p>
          <p class="muted">Soporte: ${escapeHtml(s.soporte || '-')} · Estado: ${escapeHtml(s.estado_admin || 'Registrada')}${s.nota_admin ? ' · ' + escapeHtml(s.nota_admin) : ''}</p>
          ${s.modificado_por_admin ? `<p class="muted">Modificado por el administrador: ${escapeHtml(s.modificado_por_admin)}</p>` : ''}
          <p><strong>Documentos pedidos:</strong></p>
          <ul>${(s.requisitos || []).map((r) => `<li>${escapeHtml(r.nombre)} — ${escapeHtml(r.estado)} (${escapeHtml(r.origen)})</li>`).join('') || '<li>Sin requisitos registrados</li>'}</ul>
          <p class="muted">Resumen actual: ${escapeHtml(s.resumen || '')}</p>
          ${s.qr_url ? `<p><a href="${escapeHtml(s.qr_url)}" target="_blank" rel="noopener">Abrir página del QR</a></p>` : ''}
        </div>
        <div class="documento-dibujo">
          <img src="../api/dibujo.php?folio=${encodeURIComponent(s.folio)}" alt="Dibujo del documento con los datos del ciudadano" />
          <p class="muted">Este dibujo solo se ve al escanear el QR desde el teléfono.</p>
        </div>
      </div>
      <h4>Acciones registradas en este trámite</h4>
      <ul class="timeline">${eventos.length ? eventos.map((e) => `
        <li><strong>${escapeHtml(fechaCorta(e.fecha))}</strong> · ${escapeHtml(e.texto)}${e.extra ? `<br><span class="meta">${escapeHtml(e.extra)}</span>` : ''}</li>
      `).join('') : '<li class="muted">Sin acciones registradas todavía.</li>'}</ul>
      <h4>Reportes ligados a este folio</h4>
      ${reportes.length ? `<ul class="timeline">${reportes.map((r) => `
        <li><strong>${escapeHtml(fechaCorta(r.fecha))}</strong> · ${escapeHtml(r.categoria || 'Otro')} · ${escapeHtml(r.estado || 'Pendiente')}<br>${escapeHtml(r.descripcion || '')}</li>
      `).join('')}</ul>` : '<p class="muted">No hay reportes para este trámite.</p>'}
    </div>`;
  $('sol-detalle').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function filaRequisito(r = {}, indice = 0) {
  const estados = ['Validado por Estado', 'Aportado por ciudadano', 'Pendiente de aportar'];
  const origen = r.origen || 'Ciudadano';
  return `
    <div class="requisito-editor-row">
      <label>Nombre<input type="text" class="req-edit-nombre" value="${escapeHtml(r.nombre || '')}" placeholder="Documento solicitado" /></label>
      <label>Estado<select class="req-edit-estado">${estados.map((e) => `<option ${e === r.estado ? 'selected' : ''}>${e}</option>`).join('')}</select></label>
      <label>Origen<select class="req-edit-origen"><option ${origen === 'Estado' ? 'selected' : ''}>Estado</option><option ${origen === 'Ciudadano' ? 'selected' : ''}>Ciudadano</option></select></label>
      <button type="button" class="btn btn-ghost btn-sm" data-quitar="${indice}">Quitar</button>
    </div>`;
}

function editarSolicitud(s) {
  const estados = ['Registrada', 'En revisión', 'Aprobada', 'Rechazada'];
  const idActual = s.tramite?.id || '';
  const enCatalogo = catalogoTramites.some((t) => t.id === idActual);
  const opcionActual = enCatalogo ? '' : `<option value="${escapeHtml(idActual)}" selected>${escapeHtml(s.tramite?.titulo || idActual)} (actual)</option>`;
  const opciones = catalogoTramites.map((t) => `
    <option value="${escapeHtml(t.id)}" data-titulo="${escapeHtml(t.titulo)}" data-version="${escapeHtml(t.version || 'v1.0')}" ${t.id === idActual ? 'selected' : ''}>${escapeHtml(t.titulo)}</option>
  `).join('');

  $('sol-detalle').innerHTML = `
    <form id="form-editar-solicitud" class="detalle-caso admin-edit-form">
      <h3>Editar ${escapeHtml(s.folio)}</h3>
      <p class="muted">Puedes cambiar cualquier dato del trámite solicitado. Todo queda registrado en la auditoría y se refleja al escanear el QR.</p>
      <div class="admin-form-grid">
        <label>Trámite<select id="sol-tramite">${opcionActual + opciones}</select></label>
        <label>ID del trámite<input type="text" id="sol-tramite-id" value="${escapeHtml(idActual)}" /></label>
        <label>Título<input type="text" id="sol-tramite-titulo" value="${escapeHtml(s.tramite?.titulo || '')}" /></label>
        <label>Versión<input type="text" id="sol-tramite-version" value="${escapeHtml(s.tramite?.version || '')}" /></label>
        <label>Nombre del ciudadano<input type="text" id="sol-ciudadano" value="${escapeHtml(s.nombre_ciudadano || 'Ciudadano en consulta')}" /></label>
        <label>Identificador<input type="text" id="sol-doc-id" value="${escapeHtml(s.doc_id || '')}" /></label>
        <label>Soporte<input type="text" id="sol-soporte" value="${escapeHtml(s.soporte || '')}" /></label>
        <label>Estado<select id="sol-nuevo-estado">${estados.map((e) => `<option ${e === s.estado_admin ? 'selected' : ''}>${e}</option>`).join('')}</select></label>
        <label style="grid-column:1/-1">Nota institucional<input type="text" id="sol-nueva-nota" value="${escapeHtml(s.nota_admin || '')}" placeholder="Nota interna / respuesta" /></label>
      </div>
      <h4>Documentos solicitados (editables)</h4>
      <div id="sol-requisitos">${(s.requisitos || []).map((r, i) => filaRequisito(r, i)).join('')}</div>
      <button type="button" id="sol-agregar-req" class="btn btn-ghost btn-sm">+ Agregar documento</button>
      <div class="actions" style="margin-top:.9rem">
        <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
        <button type="button" id="sol-cancelar" class="btn btn-ghost btn-sm">Cancelar</button>
      </div>
    </form>`;

  $('sol-tramite').addEventListener('change', (e) => {
    const op = e.target.selectedOptions[0];
    if (!op) return;
    $('sol-tramite-id').value = op.value;
    $('sol-tramite-titulo').value = op.dataset.titulo || '';
    $('sol-tramite-version').value = op.dataset.version || '';
  });
  $('sol-agregar-req').addEventListener('click', () => {
    const contenedor = $('sol-requisitos');
    contenedor.insertAdjacentHTML('beforeend', filaRequisito({}, contenedor.children.length));
  });
  $('sol-requisitos').addEventListener('click', (e) => {
    const boton = e.target.closest('button[data-quitar]');
    if (boton) boton.closest('.requisito-editor-row')?.remove();
  });
  $('sol-cancelar').addEventListener('click', () => { $('sol-detalle').innerHTML = ''; });

  $('form-editar-solicitud').addEventListener('submit', async (e) => {
    e.preventDefault();
    const requisitos = [...document.querySelectorAll('#sol-requisitos .requisito-editor-row')].map((fila) => ({
      nombre: fila.querySelector('.req-edit-nombre').value.trim(),
      estado: fila.querySelector('.req-edit-estado').value,
      origen: fila.querySelector('.req-edit-origen').value
    })).filter((r) => r.nombre !== '');
    try {
      await api('../api/solicitudes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          csrf_token: csrfToken,
          accion: 'actualizar',
          folio: s.folio,
          tramite_id: $('sol-tramite-id').value,
          tramite_titulo: $('sol-tramite-titulo').value,
          tramite_version: $('sol-tramite-version').value,
          nombre_ciudadano: $('sol-ciudadano').value,
          doc_id: $('sol-doc-id').value,
          soporte: $('sol-soporte').value,
          estado_admin: $('sol-nuevo-estado').value,
          nota_admin: $('sol-nueva-nota').value,
          requisitos
        })
      });
      $('sol-estado-msj').innerHTML = '<span class="tag-ok">✓ Trámite modificado por el administrador. El QR y el dibujo ya muestran los cambios.</span>';
      await cargarSolicitudes();
      const actualizada = solicitudesUsuarios.find((x) => x.folio === s.folio);
      if (actualizada) await verSolicitud(actualizada);
    } catch (err) {
      $('sol-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
    }
  });
}

async function eliminarSolicitud(s) {
  if (!window.confirm(`¿Eliminar el trámite ${s.folio}? La acción quedará registrada.`)) return;
  try {
    await api('../api/solicitudes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion: 'eliminar', folio: s.folio })
    });
    $('sol-detalle').innerHTML = '';
    $('sol-estado-msj').innerHTML = '<span class="tag-ok">✓ Trámite eliminado.</span>';
    await cargarSolicitudes();
  } catch (e) {
    $('sol-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

$('sol-buscar').addEventListener('input', renderSolicitudes);
$('sol-estado').addEventListener('change', renderSolicitudes);
$('sol-refrescar').addEventListener('click', cargarSolicitudes);

/* ---------- Usuarios registrados (sección independiente) ---------- */
async function cargarUsuarios() {
  try {
    const data = await api('../api/usuarios.php');
    usuariosRegistrados = data.usuarios || [];
    $('usuarios-contador').textContent = usuariosRegistrados.length;
    $('stat-usuarios').textContent = usuariosRegistrados.length;
    renderUsuarios();
    $('usr-estado-msj').textContent = `${usuariosRegistrados.length} cuenta(s) registrada(s).`;
  } catch (e) {
    $('usr-cuerpo').innerHTML = `<tr><td colspan="8" class="tag-warn">${escapeHtml(e.message)}</td></tr>`;
  }
}

function renderUsuarios() {
  const busqueda = $('usr-buscar').value.trim().toLowerCase();
  const estado = $('usr-estado').value;
  const filtrados = usuariosRegistrados.filter((u) => {
    if (estado === 'activo' && !u.activo) return false;
    if (estado === 'inactivo' && u.activo) return false;
    if (!busqueda) return true;
    return JSON.stringify(u).toLowerCase().includes(busqueda);
  });

  $('usr-cuerpo').innerHTML = filtrados.length ? filtrados.map((u) => `
    <tr>
      <td><strong>${escapeHtml(u.usuario)}</strong>${u.demo ? '<br><span class="meta">DEMO</span>' : ''}</td>
      <td>${escapeHtml(u.nombre || '-')}</td>
      <td>${escapeHtml(u.doc_id || '-')}</td>
      <td>${escapeHtml(u.email || 'Sin correo')}</td>
      <td><span class="pill ${u.activo ? 'pill-ciudadano' : 'pill-sistema'}">${u.activo ? 'Activa' : 'Desactivada'}</span></td>
      <td>${(u.tramites || []).length}</td>
      <td>${escapeHtml(fechaCorta(u.ultimo_acceso))}</td>
      <td><div class="row">
        <button type="button" class="btn btn-ghost btn-sm" data-accion="ver" data-id="${escapeHtml(u.id)}">Ver</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="estado" data-id="${escapeHtml(u.id)}">${u.activo ? 'Desactivar' : 'Activar'}</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="eliminar" data-id="${escapeHtml(u.id)}">Eliminar</button>
      </div></td>
    </tr>`).join('') : '<tr><td colspan="8" class="muted">No hay cuentas con ese filtro.</td></tr>';

  $('usr-cuerpo').querySelectorAll('button[data-accion]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const u = usuariosRegistrados.find((x) => x.id === btn.dataset.id);
      if (!u) return;
      if (btn.dataset.accion === 'ver') verUsuario(u);
      else if (btn.dataset.accion === 'estado') cambiarEstadoUsuario(u, !u.activo);
      else eliminarUsuario(u);
    });
  });
}

function verUsuario(u) {
  $('usr-detalle').innerHTML = `
    <div class="detalle-caso">
      <h3>${escapeHtml(u.usuario)} · ${escapeHtml(u.nombre || 'Sin nombre')}</h3>
      <p class="muted">ID interno: ${escapeHtml(u.id)} · Identificador: ${escapeHtml(u.doc_id || '-')} · Correo: ${escapeHtml(u.email || 'Sin correo')}</p>
      <p>Estado de la cuenta: <strong>${u.activo ? 'Activa' : 'Desactivada'}</strong> · Registrada el ${escapeHtml(fechaCorta(u.fecha))} · Último acceso: ${escapeHtml(fechaCorta(u.ultimo_acceso))}</p>
      <p><strong>Trámites generados con esta cuenta (${(u.tramites || []).length}):</strong></p>
      <ul>${(u.tramites || []).map((t) => `<li>${escapeHtml(t.folio)} — ${escapeHtml(t.titulo || '-')} · ${escapeHtml(t.estado || 'Registrada')} (${escapeHtml(fechaCorta(t.fecha))})</li>`).join('') || '<li>Sin trámites todavía</li>'}</ul>
      <p class="muted">La contraseña nunca se muestra ni se entrega desde la API.</p>
      <div class="row">
        <button type="button" id="usr-cambiar-estado" class="btn btn-primary btn-sm">${u.activo ? 'Desactivar cuenta' : 'Activar cuenta'}</button>
        <button type="button" id="usr-eliminar" class="btn btn-ghost btn-sm">Eliminar registro</button>
      </div>
    </div>`;
  $('usr-cambiar-estado').addEventListener('click', () => cambiarEstadoUsuario(u, !u.activo));
  $('usr-eliminar').addEventListener('click', () => eliminarUsuario(u));
  $('usr-detalle').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

async function cambiarEstadoUsuario(u, activar) {
  const verbo = activar ? 'activar' : 'desactivar';
  if (!window.confirm(`¿${verbo} la cuenta ${u.usuario}?`)) return;
  try {
    await api('../api/usuarios.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion: activar ? 'activar' : 'desactivar', id: u.id })
    });
    $('usr-estado-msj').innerHTML = `<span class="tag-ok">✓ Cuenta ${escapeHtml(u.usuario)} ${verbo}da.</span>`;
    await cargarUsuarios();
    const actualizado = usuariosRegistrados.find((x) => x.id === u.id);
    if (actualizado && !$('usr-detalle').classList.contains('hidden')) verUsuario(actualizado);
  } catch (e) {
    $('usr-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

async function eliminarUsuario(u) {
  if (!window.confirm(`¿Eliminar el registro de ${u.usuario}? Sus trámites guardados no se borrarán.`)) return;
  try {
    await api('../api/usuarios.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion: 'eliminar', id: u.id })
    });
    $('usr-detalle').innerHTML = '';
    $('usr-estado-msj').innerHTML = `<span class="tag-ok">✓ Registro de ${escapeHtml(u.usuario)} eliminado.</span>`;
    await cargarUsuarios();
  } catch (e) {
    $('usr-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

$('usr-buscar').addEventListener('input', renderUsuarios);
$('usr-estado').addEventListener('change', renderUsuarios);
$('usr-refrescar').addEventListener('click', cargarUsuarios);

async function cargarReportes() {
  try {
    const data = await api('../api/reportes.php');
    reportesRecibidos = data.reportes || [];
    actualizarContadorReportes();
    renderReportes();
    $('rep-estado-msj').textContent = `${reportesRecibidos.length} reporte(s) recibido(s).`;
  } catch (e) {
    $('reportes-cuerpo').innerHTML = `<tr><td colspan="7" class="tag-warn">${escapeHtml(e.message)}</td></tr>`;
  }
}

function actualizarContadorReportes() {
  const pendientes = reportesRecibidos.filter((r) => r.estado === 'Pendiente').length;
  $('stat-reportes').textContent = pendientes;
  $('reportes-contador').textContent = pendientes;
}

function renderReportes() {
  const busqueda = $('rep-buscar').value.trim().toLowerCase();
  const estado = $('rep-estado').value;
  const filtrados = reportesRecibidos.filter((r) => {
    if (estado && r.estado !== estado) return false;
    if (!busqueda) return true;
    return JSON.stringify(r).toLowerCase().includes(busqueda);
  });

  $('reportes-cuerpo').innerHTML = filtrados.length ? filtrados.map((r) => `
    <tr>
      <td><strong>${escapeHtml(r.id)}</strong></td>
      <td>${escapeHtml((r.fecha || '').replace('T', ' ').slice(0, 19))}</td>
      <td>${escapeHtml(r.folio || '-')}</td>
      <td>${escapeHtml(r.tramite?.titulo || '-')}<br><span class="meta">${escapeHtml(r.tramite?.estado || '')} · ${escapeHtml(r.tramite?.doc_id || '')}</span></td>
      <td>${escapeHtml(r.categoria || 'Otro')}<br><span class="meta">${escapeHtml((r.descripcion || '').slice(0, 90))}</span></td>
      <td><span class="pill ${r.estado === 'Validado' ? 'pill-ciudadano' : r.estado === 'Rechazado' ? 'pill-sistema' : 'pill-administrador'}">${escapeHtml(r.estado || 'Pendiente')}</span></td>
      <td><div class="row">
        <button type="button" class="btn btn-ghost btn-sm" data-accion="ver" data-id="${escapeHtml(r.id)}">Ver</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="validar" data-id="${escapeHtml(r.id)}">Validar</button>
        <button type="button" class="btn btn-ghost btn-sm" data-accion="rechazar" data-id="${escapeHtml(r.id)}">Rechazar</button>
      </div></td>
    </tr>`).join('') : '<tr><td colspan="7" class="muted">No hay reportes con ese filtro.</td></tr>';

  $('reportes-cuerpo').querySelectorAll('button[data-accion]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const r = reportesRecibidos.find((x) => x.id === btn.dataset.id);
      if (!r) return;
      if (btn.dataset.accion === 'ver') verReporte(r);
      else resolverReporte(r, btn.dataset.accion);
    });
  });
}

function verReporte(r) {
  reporteChatAbierto = r.id;
  const progreso = r.progreso || {};
  const respuestas = Object.entries(r.respuestas || {});
  $('rep-detalle').innerHTML = `
    <div class="detalle-caso">
      <h3>${escapeHtml(r.id)} · ${escapeHtml(r.tramite?.titulo || 'Trámite en curso')}</h3>
      <p class="muted">Folio: ${escapeHtml(r.folio || '-')} · Estado del trámite al reportar: ${escapeHtml(r.tramite?.estado || '-')} · Ciudadano: ${escapeHtml(r.tramite?.doc_id || 'No indicado')}</p>
      <p class="tag-warn"><strong>Problema (${escapeHtml(r.categoria || 'Otro')}):</strong> ${escapeHtml(r.descripcion || '')}</p>
      <p><strong>Trámite en curso:</strong> ${escapeHtml(r.tramite?.titulo || '-')} ${escapeHtml(r.tramite?.version || '')} · Progreso ${Number(progreso.listos) || 0}/${Number(progreso.total) || 0} · Soporte: ${escapeHtml(r.soporte || '-')}</p>
      ${respuestas.length ? `<p><strong>Situación elegida:</strong> ${respuestas.map(([k, v]) => `${escapeHtml(k)}: ${escapeHtml(v)}`).join(' · ')}</p>` : ''}
      <p><strong>Documentos del trámite (sin cambios):</strong></p>
      <ul>${(r.requisitos || []).map((req) => `<li>${escapeHtml(req.nombre)} — ${escapeHtml(req.estado)} (${escapeHtml(req.origen)})</li>`).join('') || '<li>Sin requisitos registrados</li>'}</ul>
      ${r.qr_url ? `<p><a href="${escapeHtml(r.qr_url)}" target="_blank" rel="noopener">Abrir comprobante del QR</a></p>` : ''}
      <p class="muted">Estado actual del reporte: <strong>${escapeHtml(r.estado || 'Pendiente')}</strong>${r.resuelto_por ? ' · Resuelto por ' + escapeHtml(r.resuelto_por) : ''}</p>

      <div class="chat-reporte">
        <div class="chat-cabecera">
          <strong>Conversación con el ciudadano</strong>
          <button type="button" id="rep-chat-actualizar" class="btn btn-ghost btn-sm">Actualizar</button>
        </div>
        <div id="rep-mensajes" class="chat-mensajes"></div>
        <form id="rep-chat-form" class="chat-form">
          <textarea id="rep-chat-mensaje" rows="2" maxlength="1000" placeholder="Escribe tu respuesta al ciudadano..." required></textarea>
          <button type="submit" class="btn btn-primary btn-sm">Enviar mensaje</button>
        </form>
        <p id="rep-chat-estado" class="muted"></p>
      </div>

      <div class="row">
        <label style="flex:1;min-width:180px">Nota para el ciudadano<input type="text" id="rep-nota" value="${escapeHtml(r.nota_admin || '')}" placeholder="Nota interna / respuesta" /></label>
        <button type="button" id="rep-validar" class="btn btn-primary btn-sm">Validar</button>
        <button type="button" id="rep-rechazar" class="btn btn-ghost btn-sm">Rechazar</button>
      </div>
    </div>`;

  renderMensajesChat(r);
  $('rep-chat-actualizar').addEventListener('click', () => actualizarChatReporte(r.id));
  $('rep-chat-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = $('rep-chat-mensaje');
    const mensaje = input.value.trim();
    if (mensaje.length < 2) {
      $('rep-chat-estado').innerHTML = '<span class="tag-warn">Escribe al menos 2 caracteres.</span>';
      return;
    }
    try {
      await api('../api/reportes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: csrfToken, accion: 'mensaje_admin', id: r.id, mensaje })
      });
      input.value = '';
      $('rep-chat-estado').innerHTML = '<span class="tag-ok">✓ Mensaje enviado al ciudadano.</span>';
      await actualizarChatReporte(r.id);
      await cargarReportes();
    } catch (err) {
      $('rep-chat-estado').innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
    }
  });

  $('rep-validar').addEventListener('click', () => resolverReporte(r, 'validar', $('rep-nota').value));
  $('rep-rechazar').addEventListener('click', () => resolverReporte(r, 'rechazar', $('rep-nota').value));
  $('rep-detalle').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function renderMensajesChat(r) {
  const contenedor = $('rep-mensajes');
  if (!contenedor || !r) return;
  const mensajes = r.mensajes?.length ? r.mensajes : [{ autor: 'ciudadano', texto: r.descripcion || '', fecha: r.fecha || '', por: '' }];
  contenedor.innerHTML = mensajes.map((m) => `
    <div class="chat-burbuja ${m.autor === 'admin' ? 'chat-mio' : 'chat-otro'}">
      <span class="chat-autor">${m.autor === 'admin' ? 'Administrador' : 'Ciudadano'}${m.por ? ' · ' + escapeHtml(m.por) : ''}</span>
      <p>${escapeHtml(m.texto || '')}</p>
      <small>${escapeHtml(fechaCorta(m.fecha))}</small>
    </div>`).join('');
  contenedor.scrollTop = contenedor.scrollHeight;
}

async function actualizarChatReporte(id) {
  try {
    const data = await api('../api/reportes.php');
    const fresco = (data.reportes || []).find((x) => x.id === id);
    if (!fresco) return;
    const indice = reportesRecibidos.findIndex((x) => x.id === id);
    if (indice >= 0) reportesRecibidos[indice] = fresco;
    if (reporteChatAbierto === id) renderMensajesChat(fresco);
  } catch (e) {
    const estado = $('rep-chat-estado');
    if (estado) estado.innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

async function resolverReporte(r, accion, nota = '') {
  const verbo = accion === 'validar' ? 'Validar' : 'Rechazar';
  if (!window.confirm(`¿${verbo} el reporte ${r.id}? El trámite ${r.folio} también cambiará de estado.`)) return;
  try {
    await api('../api/reportes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion,
        id: r.id,
        nota_admin: nota
      })
    });
    $('rep-estado-msj').innerHTML = `<span class="tag-ok">✓ Reporte ${escapeHtml(r.id)} ${accion === 'validar' ? 'validado' : 'rechazado'} por el administrador.</span>`;
    await actualizarChatReporte(r.id);
    await cargarReportes();
    await cargarResumen();
  } catch (e) {
    $('rep-estado-msj').innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

$('rep-buscar').addEventListener('input', renderReportes);
$('rep-estado').addEventListener('change', renderReportes);
$('rep-refrescar').addEventListener('click', cargarReportes);

async function cargarSimulacion() {
  const estado = $('sim-estado');
  try {
    const data = await api('../api/simulacion.php');
    $('sim-aviso').textContent = data.aviso || '';
    $('sim-generada').textContent = `Generada: ${data.generada || '-'} · Consulta restringida a administradores.`;

    $('sim-resumen').innerHTML = [
      ['Casos', data.resumen.casos],
      ['Validados', data.resumen.validados],
      ['Aportados', data.resumen.aportados],
      ['Pendientes', data.resumen.pendientes]
    ].map(([label, valor]) => `<div class="stat-card"><div class="stat-value">${Number(valor) || 0}</div><div class="stat-label">${label}</div></div>`).join('');

    $('sim-casos').innerHTML = `
      <table class="tabla">
        <thead><tr><th>Folio</th><th>Ciudadano ficticio</th><th>Trámite</th><th>Validados</th><th>Aportados</th><th>Pendientes</th></tr></thead>
        <tbody>${(data.casos || []).map((c) => `
          <tr>
            <td>${escapeHtml(c.folio)}</td>
            <td>${escapeHtml(c.ciudadano)}</td>
            <td>${escapeHtml(c.tramite?.titulo || '')}</td>
            <td>${Number(c.validados_estado) || 0}</td>
            <td>${Number(c.aportados_ciudadano) || 0}</td>
            <td>${(c.pendientes || []).length ? escapeHtml(c.pendientes.join(', ')) : '—'}</td>
          </tr>`).join('')}</tbody>
      </table>
    `;
    $('sim-informe').textContent = data.informe || 'Sin informe disponible.';
    estado.textContent = 'Registro de datos ficticios. No contiene ciudadanos reales.';
  } catch (e) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(e.message)}</span>`;
  }
}

$('btn-ver-informe').addEventListener('click', () => {
  $('sim-informe').classList.toggle('hidden');
});

async function cargarAuditoria() {
  try {
    const data = await api('../api/auditoria.php');
    registrosAuditoria = data.registros || [];
    renderAuditoria();
    $('audit-estado').textContent = `${registrosAuditoria.length} evento(s) registrado(s).`;
  } catch (e) {
    $('audit-cuerpo').innerHTML = `<tr><td colspan="4" class="tag-warn">${escapeHtml(e.message)}</td></tr>`;
  }
}

function renderAuditoria() {
  const tipo = $('audit-tipo').value;
  const busqueda = $('audit-buscar').value.trim().toLowerCase();
  const filtrados = registrosAuditoria.filter((r) => {
    if (tipo && r.tipo !== tipo) return false;
    if (!busqueda) return true;
    return JSON.stringify(r).toLowerCase().includes(busqueda);
  });

  $('audit-cuerpo').innerHTML = filtrados.length ? filtrados.map((r) => `
    <tr>
      <td>${escapeHtml((r.fecha || '').replace('T', ' ').slice(0, 19))}</td>
      <td><span class="pill pill-${escapeHtml(r.tipo || 'sistema')}">${escapeHtml(r.actor || '-')}</span></td>
      <td>${escapeHtml(r.accion || '-')}</td>
      <td>${escapeHtml(Object.entries(r.detalles || {}).map(([k, v]) => `${k}: ${v}`).join(' · ') || '—')}</td>
    </tr>`).join('') : '<tr><td colspan="4" class="muted">No hay eventos con ese filtro.</td></tr>';
}

$('audit-tipo').addEventListener('change', renderAuditoria);
$('audit-buscar').addEventListener('input', renderAuditoria);
$('audit-refrescar').addEventListener('click', cargarAuditoria);
setInterval(() => { if (tabActual === 'auditoria') cargarAuditoria(); }, 30000);
setInterval(() => { if (tabActual === 'usuarios') cargarUsuarios(); }, 30000);
setInterval(() => {
  if (tabActual === 'reportes') {
    cargarReportes();
    if (reporteChatAbierto) actualizarChatReporte(reporteChatAbierto);
  }
}, 20000);
setInterval(() => {
  if (tabActual === 'solicitudes' && !$('sol-detalle').querySelector('form')) cargarSolicitudes();
}, 30000);

cargarResumen();

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}
