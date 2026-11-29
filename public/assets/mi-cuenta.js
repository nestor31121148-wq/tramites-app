// Se aísla en un IIFE para poder convivir con app.js en la misma página.
(function () {
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const baseUrl = document.body.dataset.baseUrl || '';
const $ = (id) => document.getElementById(id);

let perfil = null;
let catalogo = [];
let misTramites = [];
let tramiteActivo = null;
let qrPng = null;

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

async function api(url, options = {}) {
  const res = await fetch(url, options);
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || `Error ${res.status}`);
  return data;
}

function mensaje(id, texto, tipo = '') {
  const destino = $(id);
  if (!destino) return;
  const clase = tipo === 'ok' ? 'tag-ok' : tipo === 'warn' ? 'tag-warn' : 'muted';
  destino.innerHTML = `<span class="${clase}">${escapeHtml(texto)}</span>`;
}

function registrarEvento(accion, folio) {
  if (!csrfToken || !folio) return;
  fetch('../api/eventos.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: csrfToken, accion, folio, dispositivo: 'escritorio' }),
    keepalive: true
  }).catch(() => {});
}

/* ---------- Acceso y registro ---------- */
document.querySelectorAll('.auth-tab').forEach((boton) => {
  boton.addEventListener('click', () => {
    document.querySelectorAll('.auth-tab').forEach((b) => b.classList.toggle('active', b === boton));
    $('form-login-ciudadano')?.classList.toggle('hidden', boton.dataset.form !== 'login');
    $('form-registro-ciudadano')?.classList.toggle('hidden', boton.dataset.form !== 'registro');
    mensaje('estado-auth', '');
  });
});

async function enviarAuth(accion, datos) {
  try {
    await api('../api/usuarios.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion, ...datos })
    });
    window.location.reload();
  } catch (e) {
    mensaje('estado-auth', e.message, 'warn');
  }
}

$('form-login-ciudadano')?.addEventListener('submit', (e) => {
  e.preventDefault();
  enviarAuth('login', {
    usuario: $('login-usuario').value.trim(),
    password: $('login-password').value
  });
});

$('form-registro-ciudadano')?.addEventListener('submit', (e) => {
  e.preventDefault();
  enviarAuth('registrar', {
    usuario: $('reg-usuario').value.trim(),
    nombre: $('reg-nombre').value.trim(),
    doc_id: $('reg-doc').value.trim(),
    email: $('reg-email').value.trim(),
    password: $('reg-password').value
  });
});

/* ---------- Panel de la cuenta ---------- */
async function cargarPerfil() {
  try {
    const data = await api('../api/usuarios.php');
    perfil = data.perfil;
    // La guía de 4 pasos trae el identificador de la cuenta ya completado.
    if (perfil && document.getElementById('doc-id') && !document.getElementById('doc-id').value) {
      document.getElementById('doc-id').value = perfil.doc_id || '';
    }
  } catch (e) {
    mensaje('estado-perfil', e.message, 'warn');
  }
}

$('btn-cerrar-sesion-ciudadano')?.addEventListener('click', async () => {
  try {
    await api('../api/usuarios.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion: 'logout' })
    });
    window.location.reload();
  } catch (e) {
    mensaje('estado-perfil', e.message, 'warn');
  }
});

$('btn-mostrar-perfil')?.addEventListener('click', () => {
  $('form-perfil-ciudadano')?.classList.toggle('hidden');
});

$('form-perfil-ciudadano')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const data = await api('../api/usuarios.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'actualizar',
        nombre: $('perfil-nombre').value.trim(),
        doc_id: $('perfil-doc').value.trim(),
        email: $('perfil-email').value.trim(),
        password: $('perfil-password').value
      })
    });
    perfil = data.perfil;
    mensaje('estado-perfil', 'Datos actualizados correctamente.', 'ok');
    setTimeout(() => window.location.reload(), 700);
  } catch (err) {
    mensaje('estado-perfil', err.message, 'warn');
  }
});

/* ---------- Generación de trámites ---------- */
async function cargarCatalogo() {
  // El catálogo lo carga app.js en la interfaz guiada; este formulario simple ya no existe.
  if (!$('mi-tramite-select')) return;
  try {
    const data = await api('../api/tramites.php');
    catalogo = data.tramites || [];
    $('mi-tramite-select').innerHTML = catalogo.length
      ? catalogo.map((t) => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.titulo)} (${escapeHtml(t.version || 'v1.0')})</option>`).join('')
      : '<option value="">No hay trámites publicados</option>';
  } catch (e) {
    mensaje('estado-generar', e.message, 'warn');
  }
}

$('form-generar-tramite')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const tramite = catalogo.find((t) => t.id === $('mi-tramite-select').value);
  const boton = $('btn-generar-tramite');
  if (!tramite) {
    mensaje('estado-generar', 'Elige un trámite del catálogo.', 'warn');
    return;
  }
  if (!perfil) await cargarPerfil();
  if (!perfil) {
    mensaje('estado-generar', 'No se pudo leer tu perfil. Recarga la página.', 'warn');
    return;
  }

  const requisitos = (tramite.requisitos || []).map((r) => ({
    nombre: r.nombre || '',
    estado: r.interop_key === 'identidad' ? 'Validado por Estado' : 'Pendiente de aportar',
    origen: r.interop_key === 'identidad' ? 'Estado' : 'Ciudadano'
  }));
  const folio = `PRE-${Date.now().toString(36).toUpperCase()}`;

  boton.disabled = true;
  boton.textContent = 'Generando...';
  try {
    const data = await api('../api/solicitudes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: csrfToken,
        accion: 'crear',
        folio,
        tramite_id: tramite.id,
        tramite_titulo: tramite.titulo,
        tramite_version: tramite.version || 'v1.0',
        doc_id: perfil.doc_id,
        nombre_ciudadano: perfil.nombre,
        requisitos,
        soporte: 'No adjuntado',
        resumen: ''
      })
    });
    mensaje('estado-generar', `✓ Trámite ${data.folio} generado y guardado en tu cuenta. Ya puedes descargar su QR.`, 'ok');
    registrarEvento('generar_comprobante', data.folio);
    await cargarMisTramites();
    await verTramite({
      folio: data.folio,
      fecha: new Date().toISOString(),
      tramite: { titulo: tramite.titulo, version: tramite.version || 'v1.0' },
      estado_admin: 'Registrada',
      nota_admin: '',
      resumen: data.resumen,
      qr_url: data.qr_url,
      requisitos
    });
  } catch (e) {
    mensaje('estado-generar', e.message, 'warn');
  } finally {
    boton.disabled = false;
    boton.textContent = 'Generar comprobante con QR';
  }
});

/* ---------- Mis trámites y QR ---------- */
async function cargarMisTramites() {
  try {
    const data = await api('../api/mis-tramites.php');
    misTramites = data.solicitudes || [];
    $('mis-tramites-cuerpo').innerHTML = misTramites.length ? misTramites.map((s) => `
      <tr>
        <td><strong>${escapeHtml(s.folio)}</strong></td>
        <td>${escapeHtml(String(s.fecha || '').replace('T', ' ').slice(0, 19))}</td>
        <td>${escapeHtml(s.tramite?.titulo || '-')}<br><span class="meta">${escapeHtml(s.tramite?.version || '')}</span></td>
        <td><span class="pill ${s.estado_admin === 'Aprobada' ? 'pill-ciudadano' : s.estado_admin === 'Rechazada' ? 'pill-sistema' : 'pill-administrador'}">${escapeHtml(s.estado_admin || 'Registrada')}</span>${s.nota_admin ? `<br><span class="meta">${escapeHtml(s.nota_admin)}</span>` : ''}</td>
        <td><button type="button" class="btn btn-ghost btn-sm" data-folio="${escapeHtml(s.folio)}">Ver QR</button></td>
      </tr>`).join('') : '<tr><td colspan="5" class="muted">Todavía no generaste trámites con esta cuenta.</td></tr>';

    $('mis-tramites-cuerpo').querySelectorAll('button[data-folio]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const s = misTramites.find((x) => x.folio === btn.dataset.folio);
        if (s) verTramite(s);
      });
    });
  } catch (e) {
    $('mis-tramites-cuerpo').innerHTML = `<tr><td colspan="5" class="tag-warn">${escapeHtml(e.message)}</td></tr>`;
  }
}

async function verTramite(s) {
  tramiteActivo = s;
  qrPng = null;
  $('mi-detalle').classList.remove('hidden');
  $('mi-detalle-folio').textContent = s.folio;
  $('mi-detalle-estado').textContent = `${s.tramite?.titulo || 'Trámite'} · Estado: ${s.estado_admin || 'Registrada'}${s.nota_admin ? ' · ' + s.nota_admin : ''}`;
  $('mi-detalle-resumen').textContent = s.resumen || 'Sin resumen guardado.';
  $('mi-descargar-qr').classList.add('hidden');
  $('mi-abrir-qr').classList.add('hidden');
  mensaje('estado-detalle', '');

  const url = s.qr_url || `${baseUrl}verificar.php?folio=${encodeURIComponent(s.folio)}`;
  try {
    if (!window.QRCode) throw new Error('Librería QR no disponible');
    await window.QRCode.toCanvas($('mi-qr-canvas'), url, {
      width: 180,
      color: { dark: '#312e81', light: '#ffffff' },
      margin: 1
    });
    qrPng = $('mi-qr-canvas').toDataURL('image/png');
    const descarga = $('mi-descargar-qr');
    descarga.href = qrPng;
    descarga.download = `${s.folio}-QR.png`;
    descarga.classList.remove('hidden');
    descarga.onclick = () => registrarEvento('descargar_qr_png', s.folio);

    const abrir = $('mi-abrir-qr');
    abrir.href = url;
    abrir.classList.remove('hidden');
    abrir.onclick = () => registrarEvento('abrir_comprobante', s.folio);
  } catch (e) {
    mensaje('estado-detalle', `No se pudo dibujar el QR: ${e.message}`, 'warn');
  }

  $('mi-detalle').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

$('mi-descargar-pdf')?.addEventListener('click', () => {
  if (!tramiteActivo) return;
  try {
    if (!window.jspdf?.jsPDF) throw new Error('Librería PDF no disponible');
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFillColor(79, 70, 229);
    doc.rect(0, 0, 210, 30, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(16);
    doc.text('Comprobante de Pre-validacion', 14, 19);
    doc.setTextColor(30, 41, 59);
    doc.setFontSize(10);
    doc.text(doc.splitTextToSize(String(tramiteActivo.resumen || '').replaceAll(' | ', '\n'), 140), 14, 42);
    if (qrPng) {
      doc.addImage(qrPng, 'PNG', 158, 112, 34, 34);
      doc.setFontSize(8);
      doc.text('Escanea para ver tu tramite', 153, 152);
    }
    doc.save(`${tramiteActivo.folio}.pdf`);
    registrarEvento('descargar_comprobante_qr', tramiteActivo.folio);
  } catch (e) {
    mensaje('estado-detalle', `No se pudo generar el PDF: ${e.message}`, 'warn');
  }
});

if (document.body.dataset.autenticado === '1') {
  cargarPerfil();
  cargarCatalogo();
  cargarMisTramites();
  // Cuando se genera un comprobante en la guía, se agrega solo a la tabla de la cuenta.
  window.addEventListener('tramite-generado', () => cargarMisTramites());
}

setInterval(() => {
  if (document.body.dataset.autenticado === '1' && $('mis-tramites-cuerpo')) {
    cargarMisTramites();
  }
}, 30000);
})();
