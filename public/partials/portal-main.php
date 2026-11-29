
    <div class="card progress-card">
      <div class="steps" id="pasos" aria-label="Progreso del trámite">
        <div class="step active" data-paso="1"><span class="step-dot">1</span><span>Elegir</span></div>
        <div class="step" data-paso="2"><span class="step-dot">2</span><span>Tu situación</span></div>
        <div class="step" data-paso="3"><span class="step-dot">3</span><span>Requisitos</span></div>
        <div class="step" data-paso="4"><span class="step-dot">4</span><span>Comprobante</span></div>
      </div>
      <div class="progress-track"><div class="progress-fill" id="progreso"></div></div>
    </div>

    <section class="card" id="paso-1">
      <div class="section-head">
        <span class="section-index paso-color-1">1</span>
        <div>
          <h2>¿Qué trámite quieres realizar?</h2>
          <p class="muted">Busca por nombre o institución y toca la tarjeta. El color indica la categoría.</p>
        </div>
      </div>
      <div class="filters">
        <input type="search" id="buscador" placeholder="Ej. pasaporte, residencia, cédula..." aria-label="Buscar trámite" />
        <select id="filtro-categoria" aria-label="Filtrar por categoría">
          <option value="">Todas las categorías</option>
          <option value="Identidad">Identidad</option>
          <option value="Vivienda">Vivienda</option>
          <option value="General">General</option>
        </select>
      </div>
      <div id="catalogo" class="grid"></div>
    </section>

    <aside class="consejo" id="consejo" aria-live="polite">
      <div class="consejo-badge" aria-hidden="true">💡</div>
      <div class="consejo-body">
        <h3>Consejo del sistema</h3>
        <p id="consejo-texto">Escribe lo que necesitas en el buscador y elige la tarjeta que mejor coincida.</p>
        <button type="button" id="consejo-boton" class="btn btn-ghost hidden">Ir al siguiente paso →</button>
      </div>
    </aside>

    <section class="card hidden" id="panel-ficha">
      <div class="section-head">
        <span class="section-index paso-color-2">i</span>
        <div><h2>Ficha rápida del trámite</h2><p class="muted">Antes de continuar, revisa tiempo, costo y canal.</p></div>
      </div>
      <div id="ficha-contenido" class="ficha-grid"></div>
    </section>

    <section class="card hidden" id="panel-caso">
      <div class="section-head">
        <span class="section-index paso-color-2">2</span>
        <div>
          <h2>Cuéntanos tu situación</h2>
          <p class="muted">Toca una opción: cambiará de color y ajustaremos los requisitos al instante.</p>
        </div>
      </div>
      <div id="cuestionario" class="preguntas"></div>

      <div class="interop-box">
        <div>
          <h3>¿Tienes identificador ciudadano?</h3>
          <p class="muted">Lo consultamos con el Estado para no pedirte documentos de más. Ejemplos de prueba: V-12345678 o V-87654321.</p>
        </div>
        <div class="row">
          <input type="text" id="doc-id" placeholder="Ej. V-12345678" aria-label="Identificador ciudadano" />
          <button type="button" id="btn-interoperar" class="btn btn-primary">Validar con el Estado</button>
        </div>
        <div id="estado-interop" class="badge-box"></div>
      </div>
    </section>

    <section class="card hidden" id="panel-checklist">
      <div class="section-head">
        <span class="section-index paso-color-3">3</span>
        <div>
          <h2>Tus requisitos exactos</h2>
          <p class="muted">Los validados por el Estado están en verde; marca los que tú aportas.</p>
        </div>
      </div>
      <div class="mini-progress"><div id="progreso-requisitos-fill"></div></div>
      <ul id="lista-requisitos" class="checklist"></ul>

      <div class="upload-box">
        <label for="archivo-soporte"><strong>Sube un soporte</strong> <span class="muted">(opcional · PDF, JPG o PNG · máx. 2 MB)</span></label>
        <input type="file" id="archivo-soporte" accept=".pdf,.jpg,.jpeg,.png" />
        <p id="estado-archivo" class="muted"></p>
      </div>
    </section>

    <section class="card hidden" id="panel-comprobante">
      <div class="section-head">
        <span class="section-index paso-color-4">4</span>
        <div>
          <h2>Genera tu comprobante</h2>
          <p class="muted">Un solo clic y lo tienes listo para presentar en taquilla.</p>
        </div>
      </div>
      <div class="actions">
        <button type="button" id="btn-generar-comprobante" class="btn btn-primary btn-lg">Generar QR y comprobante PDF</button>
        <a id="btn-descargar-qr" class="btn btn-ghost hidden" download="comprobante-QR.png" href="#">⬇ Descargar QR (PNG)</a>
        <a id="btn-abrir-qr" class="btn btn-ghost hidden" target="_blank" rel="noopener" href="#">Abrir comprobante ↗</a>
      </div>
      <p class="muted">La URL del QR se detecta sola: usa la IP de la red y añade el puerto o la carpeta según el servidor (PHP embebido o XAMPP). Para forzarla, define `TRAMITES_QR_BASE` o `TRAMITES_QR_HOST` en el entorno o en `config/public_url.php`.</p>
      <div id="comprobante" class="comprobante hidden">
        <div>
          <h3>Resumen de pre-validación</h3>
          <p id="resumen-texto"></p>
          <p class="muted">Enlace que contiene el QR: <a id="url-qr-texto" class="url-qr" target="_blank" rel="noopener"></a></p>
        </div>
        <canvas id="qr-canvas" aria-label="Código QR del comprobante"></canvas>
      </div>
      <p id="estado-comprobante" class="muted"></p>
    </section>

    <section class="card hidden" id="panel-reporte">
      <div class="section-head">
        <span class="section-index paso-color-3">!</span>
        <div>
          <h2>¿Tienes algún problema con tu trámite?</h2>
          <p class="muted">Cuéntanos qué te pasó. El administrador recibirá tu reporte junto con el trámite que estás haciendo y podrá validarlo o rechazarlo.</p>
        </div>
      </div>
      <form id="form-reporte" class="reporte-form">
        <label>
          <span class="muted">Tipo de problema</span>
          <select id="reporte-categoria" name="categoria">
            <option value="No entiendo los requisitos">No entiendo los requisitos</option>
            <option value="El QR no funciona">El QR no funciona</option>
            <option value="El PDF no se descarga">El PDF no se descarga</option>
            <option value="Datos incorrectos">Datos incorrectos</option>
            <option value="Otro" selected>Otro</option>
          </select>
        </label>
        <label>
          <span class="muted">Describe lo que te ocurrió</span>
          <textarea id="reporte-descripcion" name="descripcion" rows="3" maxlength="1000" placeholder="Ej. No puedo descargar el QR o no entiendo el requisito..." required></textarea>
        </label>
        <button type="submit" class="btn btn-primary" id="reporte-enviar">Enviar reporte al administrador</button>
      </form>
      <p id="estado-reporte" class="muted"></p>
      <div id="chat-ciudadano" class="hidden chat-reporte">
        <div class="chat-cabecera">
          <strong>Conversación con el administrador</strong>
          <select id="chat-ciudadano-reporte" aria-label="Elegir reporte"></select>
        </div>
        <div id="chat-ciudadano-mensajes" class="chat-mensajes"></div>
        <form id="form-chat-ciudadano" class="chat-form">
          <textarea id="chat-ciudadano-mensaje" rows="2" maxlength="1000" placeholder="Escribe tu mensaje al administrador..." required></textarea>
          <button type="submit" class="btn btn-primary btn-sm">Enviar mensaje</button>
        </form>
        <p id="estado-chat-ciudadano" class="muted"></p>
      </div>
    </section>

    <section class="card" id="entes-informacion">
      <div class="section-head">
        <span class="section-index paso-color-2">RV</span>
        <div>
          <h2>Entes gubernamentales vinculados</h2>
          <p class="muted">Información de referencia <strong>SIMULADA</strong>: los trámites, las validaciones y los documentos de esta demo no se envían a organismos reales.</p>
        </div>
      </div>
      <div class="entes-info-grid">
        <article class="ente-info">
          <span class="ente-logo ente-rv" role="img" aria-label="República Bolivariana de Venezuela"><b>RV</b><small>Bolivariana</small></span>
          <h3>República Bolivariana de Venezuela</h3>
          <p>Marco constitucional que organiza los servicios públicos, la identidad civil y el registro de las personas.</p>
          <p class="muted"><strong>En la demo:</strong> da nombre e identidad visual a la cabecera institucional.</p>
        </article>
        <article class="ente-info">
          <span class="ente-logo ente-mppijp" role="img" aria-label="Ministerio del Poder Popular de Interior, Justicia y Paz"><b>MPPIJP</b><small>Interior · Justicia · Paz</small></span>
          <h3>Ministerio del Poder Popular de Interior, Justicia y Paz</h3>
          <p>Ente rector de la política de interior, justicia y paz; agrupa los servicios de identificación, migración y registro civil.</p>
          <p class="muted"><strong>En la demo:</strong> aparece como organismo superior de los trámites de identidad.</p>
        </article>
        <article class="ente-info">
          <span class="ente-logo ente-saime" role="img" aria-label="SAIME"><b>SAIME</b><small>Identificación · Migración</small></span>
          <h3>SAIME</h3>
          <p>Servicio Administrativo de Identificación, Migración y Extranjería. Gestiona cédula de identidad, pasaporte y datos migratorios.</p>
          <p class="muted"><strong>En la demo:</strong> es el ente que "valida" el identificador del ciudadano en el paso 2.</p>
        </article>
        <article class="ente-info">
          <span class="ente-logo ente-seniat" role="img" aria-label="SENIAT"><b>SENIAT</b><small>Tributos · Aduanas</small></span>
          <h3>SENIAT</h3>
          <p>Servicio Nacional Integrado de Administración Aduanera y Tributaria. Administra tributos, aduanas y obligaciones fiscales.</p>
          <p class="muted"><strong>En la demo:</strong> se asocia al permiso de circulación como referencia tributaria.</p>
        </article>
        <article class="ente-info">
          <span class="ente-logo ente-rc" role="img" aria-label="Registro Civil"><b>RC</b><small>Registro Civil</small></span>
          <h3>Registro Civil y Vivienda (SIMULADO)</h3>
          <p>Área encargada de los asientos civiles, las constancias de residencia y la información de vivienda del ciudadano.</p>
          <p class="muted"><strong>En la demo:</strong> respalda la constancia de residencia y vivienda.</p>
        </article>
      </div>
      <table class="tabla-entes">
        <thead>
          <tr><th>Trámite de la demo</th><th>Ente vinculado</th><th>Dato que se usa</th></tr>
        </thead>
        <tbody>
          <tr><td>Pasaporte</td><td>SAIME · MPPIJP</td><td>Identificador validado por el Estado (ficticio)</td></tr>
          <tr><td>Cédula de identidad</td><td>SAIME</td><td>Número de identidad de la cuenta registrada</td></tr>
          <tr><td>Constancia de residencia</td><td>Registro Civil (SIMULADO)</td><td>Domicilio declarado por el ciudadano</td></tr>
          <tr><td>Permiso de circulación</td><td>SENIAT · Tránsito (SIMULADO)</td><td>Referencia tributaria y del vehículo</td></tr>
        </tbody>
      </table>
      <p class="muted">Los nombres, siglas y funciones se muestran con fines didácticos y no sustituyen la información oficial de cada organismo.</p>
    </section>
