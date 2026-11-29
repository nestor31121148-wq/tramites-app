const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const form = document.getElementById('form-reporte-qr');
const estado = document.getElementById('estado-reporte-qr');

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

/** Cada acción hecha desde el QR queda ligada al folio para que el admin la vea. */
function registrarEvento(accion, folio) {
  if (!csrfToken || !folio) return;
  const desdeCelular = datosSolicitud()?.vista_celular || /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent);
  const dispositivo = desdeCelular ? 'celular' : 'escritorio';
  fetch('../api/eventos.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: csrfToken, accion, folio, dispositivo }),
    keepalive: true
  }).catch(() => {});
}

function datosSolicitud() {
  const nodo = document.getElementById('datos-solicitud');
  if (!nodo) return null;
  try {
    return JSON.parse(nodo.textContent);
  } catch (e) {
    return null;
  }
}

/** Genera el comprobante en el propio celular usando los datos guardados del QR. */
const botonPdf = document.getElementById('btn-descargar-comprobante');
const estadoPdf = document.getElementById('estado-comprobante-qr');
botonPdf?.addEventListener('click', async () => {
  const datos = datosSolicitud();
  if (!datos) {
    estadoPdf.innerHTML = '<span class="tag-warn">No hay datos guardados para este comprobante.</span>';
    return;
  }
  if (!window.jspdf?.jsPDF) {
    estadoPdf.innerHTML = '<span class="tag-warn">El generador de PDF no está disponible. Intenta de nuevo en unos segundos.</span>';
    return;
  }
  registrarEvento('descargar_comprobante_qr', datos.folio);

  try {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const folio = datos.folio || 'SIN-FOLIO';
    const titulo = datos.tramite?.titulo || 'Trámite';
    const version = datos.tramite?.version || '';

    doc.setFillColor(79, 70, 229);
    doc.rect(0, 0, 210, 30, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(16);
    doc.text('Comprobante de Pre-validación', 14, 19);

    doc.setTextColor(30, 41, 59);
    doc.setFontSize(11);
    doc.text(`Folio: ${folio}`, 14, 42);
    doc.text(`Trámite: ${titulo} (${version})`, 14, 50);
    doc.text(`ID Ciudadano: ${datos.doc_id || 'No indicado'}`, 14, 58);
    doc.text(`Progreso: ${datos.progreso?.listos ?? 0} de ${datos.progreso?.total ?? 0} requisito(s)`, 14, 66);
    doc.text(`Estado institucional: ${datos.estado_admin || 'Registrada'}`, 14, 74);

    doc.setFontSize(12);
    doc.text('Documentos solicitados:', 14, 88);
    doc.setFontSize(10);
    const requisitos = Array.isArray(datos.requisitos) ? datos.requisitos : [];
    let y = 98;
    if (!requisitos.length) {
      doc.text('No se registraron documentos.', 16, y);
      y += 8;
    }
    requisitos.forEach((req, i) => {
      const nombre = doc.splitTextToSize(`${i + 1}. ${req.nombre || '-'}`, 108);
      doc.text(nombre, 16, y);
      const estadoReq = req.estado || '-';
      doc.setTextColor(79, 70, 229);
      doc.text(doc.splitTextToSize(estadoReq, 42), 128, y);
      doc.setTextColor(30, 41, 59);
      y += Math.max(10, nombre.length * 5 + 3);
    });

    doc.setTextColor(100, 116, 139);
    doc.setFontSize(8);
    doc.text(`Soporte adjunto: ${datos.soporte || 'No adjuntado'}`, 14, y + 4);
    doc.text(`Generado el ${String(datos.fecha || '').replace('T', ' ')}`, 14, y + 10);
    doc.save(`${folio}-comprobante.pdf`);
    estadoPdf.innerHTML = `<span class="tag-ok">✓ Comprobante ${escapeHtml(folio)} descargado.</span>`;
  } catch (err) {
    estadoPdf.innerHTML = `<span class="tag-warn">No se pudo generar el PDF: ${escapeHtml(err.message)}</span>`;
  }
});

form?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const folio = document.getElementById('reporte-qr-folio').value.trim();
  const categoria = document.getElementById('reporte-qr-categoria').value;
  const descripcion = document.getElementById('reporte-qr-descripcion').value.trim();
  const boton = document.getElementById('reporte-qr-enviar');

  if (descripcion.length < 5) {
    estado.innerHTML = '<span class="tag-warn">Escribe al menos 5 caracteres para describir el problema.</span>';
    return;
  }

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
        origen: 'qr',
        categoria,
        descripcion
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo enviar el reporte');
    estado.innerHTML = `<span class="tag-ok">✓ Reporte ${escapeHtml(data.id)} enviado. El administrador ya tiene este trámite en curso.</span>`;
    registrarEvento('enviar_reporte_qr', folio);
    document.getElementById('reporte-qr-descripcion').value = '';
    await cargarChatQr();
  } catch (err) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  } finally {
    boton.disabled = false;
    boton.textContent = 'Enviar reporte al administrador';
  }
});

/* ---------- Chat del reporte: también funciona desde el celular ---------- */
async function cargarChatQr() {
  const folio = document.getElementById('reporte-qr-folio')?.value.trim() || '';
  const estado = document.getElementById('estado-chat-qr');
  const contenedor = document.getElementById('chat-qr-mensajes');
  if (!folio || !estado || !contenedor) return;

  try {
    const res = await fetch('../api/reportes.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf_token: csrfToken, accion: 'listar_ciudadano', folio })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo cargar la conversación');
    const r = (data.reportes || [])[0];
    document.getElementById('chat-qr-id').value = r?.id || '';

    const mensajes = r?.mensajes?.length
      ? r.mensajes
      : (r ? [{ autor: 'ciudadano', texto: r.descripcion || '', fecha: r.fecha || '', por: '' }] : []);
    contenedor.innerHTML = mensajes.map((m) => `
      <div class="chat-burbuja ${m.autor === 'admin' ? 'chat-otro' : 'chat-mio'}">
        <span class="chat-autor">${m.autor === 'admin' ? 'Administrador' : 'Tú'}</span>
        <p>${escapeHtml(m.texto || '')}</p>
        <small>${escapeHtml(String(m.fecha || '').replace('T', ' ').slice(0, 19))}</small>
      </div>`).join('') || '<p class="muted">Aún no hay reportes para este folio. Envía uno arriba para iniciar la conversación.</p>';
    contenedor.scrollTop = contenedor.scrollHeight;
    estado.innerHTML = r
      ? `Reporte <strong>${escapeHtml(r.id)}</strong> · Estado: <strong>${escapeHtml(r.estado || 'Pendiente')}</strong>`
      : '';
  } catch (err) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  }
}

document.getElementById('chat-qr-actualizar')?.addEventListener('click', cargarChatQr);
document.getElementById('form-chat-qr')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('chat-qr-id')?.value.trim() || '';
  const folio = document.getElementById('reporte-qr-folio')?.value.trim() || '';
  const input = document.getElementById('chat-qr-mensaje');
  const mensaje = input?.value.trim() || '';
  const estado = document.getElementById('estado-chat-qr');
  if (!id) {
    estado.innerHTML = '<span class="tag-warn">Primero envía un reporte para iniciar la conversación.</span>';
    return;
  }
  if (mensaje.length < 2) {
    estado.innerHTML = '<span class="tag-warn">Escribe al menos 2 caracteres.</span>';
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
        folio,
        mensaje
      })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo enviar el mensaje');
    input.value = '';
    await cargarChatQr();
    registrarEvento('responder_reporte', folio);
  } catch (err) {
    estado.innerHTML = `<span class="tag-warn">${escapeHtml(err.message)}</span>`;
  }
});

const datosIniciales = datosSolicitud();
if (datosIniciales?.folio) registrarEvento('escanear_qr', datosIniciales.folio);
cargarChatQr();
setInterval(cargarChatQr, 15000);

/** Dibuja el QR del folio también en la página de verificación. */
(async () => {
  const canvas = document.getElementById('qr-verificar-canvas');
  const enlace = document.getElementById('url-qr-verificar');
  const estadoQr = document.getElementById('estado-qr-verificar');
  const descarga = document.getElementById('btn-descargar-qr-verificar');
  if (!canvas || !enlace || !estadoQr) return;
  const url = (enlace.textContent || '').trim();
  if (!url) return;
  if (!window.QRCode) {
    estadoQr.innerHTML = '<span class="tag-warn">La librería QR no está disponible; usa el enlace de arriba.</span>';
    return;
  }
  try {
    await window.QRCode.toCanvas(canvas, url, {
      width: 160,
      color: { dark: '#312e81', light: '#ffffff' },
      margin: 1
    });
    if (descarga) {
      descarga.href = canvas.toDataURL('image/png');
      descarga.classList.remove('hidden');
    }
    estadoQr.textContent = 'QR listo para escanear o descargar.';
  } catch (e) {
    estadoQr.innerHTML = `<span class="tag-warn">No se pudo dibujar el QR: ${escapeHtml(e.message)}</span>`;
  }
})();
