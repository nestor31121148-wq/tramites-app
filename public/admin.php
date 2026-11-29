<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';

// Credenciales de demostración: cámbialas antes de publicar en producción.
$adminUser = 'admin';
$adminHash = password_hash('Admin1234!', PASSWORD_DEFAULT);

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $tokenOk = verify_csrf($_POST['csrf_token'] ?? null);

    if (isset($_POST['logout'])) {
        if (!$tokenOk) {
            $error = 'Sesión no válida. Recarga la página e inténtalo de nuevo.';
        } else {
            registrar_auditoria('cerro_sesion', [], 'administrador');
            $_SESSION = [];
            session_destroy();
            header('Location: admin.php');
            exit;
        }
    }

    if (isset($_POST['login'])) {
        if (!$tokenOk) {
            $error = 'Token de seguridad inválido. Recarga la página.';
        } else {
            $u = trim((string)($_POST['usuario'] ?? ''));
            $p = (string)($_POST['password'] ?? '');
            if ($u === $adminUser && password_verify($p, $adminHash)) {
                session_regenerate_id(true);
                $_SESSION['admin_user'] = $u;
                registrar_auditoria('inicio_sesion', ['usuario' => $u], 'administrador');
                header('Location: admin.php');
                exit;
            }
            registrar_auditoria('inicio_sesion_fallido', ['usuario' => mb_substr($u, 0, 40)], 'sistema');
            $error = 'Credenciales inválidas.';
        }
    }
}

$isLogged = !empty($_SESSION['admin_user']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
  <title>Backoffice Institucional — Área restringida</title>
  <link rel="stylesheet" href="assets/styles.css?v=11" />
</head>
<body>
  <header class="topbar admin">
    <div class="brand">
      <?php include __DIR__ . '/partials/entes-gobierno.php'; ?>
      <div>
        <p class="eyebrow">Backoffice institucional · Área restringida</p>
        <h1>Panel de administración</h1>
        <p class="lead">Configuración de trámites, simulación interna y registro de actividad.</p>
      </div>
    </div>
    <div class="topbar-actions">
      <a class="btn btn-sm" href="index.php">Portal ciudadano</a>
      <?php if ($isLogged): ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <button type="submit" name="logout" value="1" class="btn btn-sm">Cerrar sesión</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <main class="container">
    <?php if (!$isLogged): ?>
      <section class="card login-card">
        <div class="section-head">
          <span class="section-index paso-color-4">🔒</span>
          <div>
            <h2>Ingreso exclusivo para administradores</h2>
            <p class="muted">Esta área no está enlazada desde el portal ciudadano. Todo intento de acceso queda registrado.</p>
          </div>
        </div>
        <?php if ($error !== ''): ?><p class="tag-warn"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post" class="login-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <label>
            <span class="muted">Usuario</span>
            <input type="text" name="usuario" placeholder="admin" autocomplete="username" required />
          </label>
          <label>
            <span class="muted">Contraseña</span>
            <input type="password" name="password" placeholder="Contraseña de administrador" autocomplete="current-password" required />
          </label>
          <button type="submit" name="login" value="1" class="btn btn-primary">Entrar al backoffice</button>
        </form>
      </section>
    <?php else: ?>
      <div class="card">
        <div class="tabs" role="tablist" aria-label="Secciones del backoffice">
          <button type="button" class="tab active" data-tab="resumen" role="tab">Resumen</button>
          <button type="button" class="tab" data-tab="tramites" role="tab">Trámites</button>
          <button type="button" class="tab" data-tab="solicitudes" role="tab">Trámites de usuarios</button>
          <button type="button" class="tab" data-tab="usuarios" role="tab">Usuarios registrados <span id="usuarios-contador" class="badge-count">0</span></button>
          <button type="button" class="tab" data-tab="reportes" role="tab">Reportes de problemas <span id="reportes-contador" class="badge-count">0</span></button>
          <button type="button" class="tab" data-tab="simulacion" role="tab">Simulación (datos ficticios)</button>
          <button type="button" class="tab" data-tab="auditoria" role="tab">Registro de actividad</button>
        </div>
      </div>

      <section class="admin-panel card" id="tab-resumen" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-1">★</span>
          <div><h2>Resumen institucional</h2><p class="muted">Estado actual del catálogo y de la actividad registrada.</p></div>
        </div>
        <div class="admin-grid">
          <div class="stat-card"><div class="stat-value" id="stat-tramites">—</div><div class="stat-label">Trámites publicados</div></div>
          <div class="stat-card"><div class="stat-value" id="stat-casos">—</div><div class="stat-label">Casos simulados (internos)</div></div>
          <div class="stat-card"><div class="stat-value" id="stat-eventos">—</div><div class="stat-label">Eventos en la auditoría</div></div>
          <div class="stat-card"><div class="stat-value" id="stat-solicitudes">—</div><div class="stat-label">Trámites de usuarios</div></div>
          <div class="stat-card"><div class="stat-value" id="stat-usuarios">—</div><div class="stat-label">Usuarios registrados</div></div>
          <div class="stat-card"><div class="stat-value" id="stat-reportes">—</div><div class="stat-label">Reportes pendientes</div></div>
        </div>
        <div class="consejo" style="margin-top:1rem">
          <div class="consejo-badge">💡</div>
          <div class="consejo-body">
            <h3>Consejo para el administrador</h3>
            <p>Usa <strong>Trámites</strong> para publicar cambios, <strong>Trámites de usuarios</strong> para ver y gestionar los comprobantes, <strong>Usuarios registrados</strong> para administrar las cuentas ciudadanas por separado, <strong>Reportes de problemas</strong> para atender lo que envían desde el portal o al escanear el QR, <strong>Simulación</strong> para revisar los casos ficticios y <strong>Registro de actividad</strong> para ver todo lo que ocurre. Estas secciones solo existen dentro de tu sesión.</p>
          </div>
        </div>
      </section>

      <section class="admin-panel card hidden" id="tab-tramites" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-2">✎</span>
          <div><h2>Crear o actualizar un trámite</h2><p class="muted">Completa los datos y guarda: el sistema crea una nueva versión y registra el cambio.</p></div>
        </div>
        <form id="form-tramite" class="admin-form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <label>ID (dejar vacío para crear nuevo)<input type="text" name="id" placeholder="Ej. pasaporte-ordinario" /></label>
          <label>Título *<input type="text" name="titulo" placeholder="Nombre del trámite" required /></label>
          <label>Institución *<input type="text" name="institucion" placeholder="Órgano responsable" required /></label>
          <label>Categoría
            <select name="categoria">
              <option value="Identidad">Identidad</option>
              <option value="Vivienda">Vivienda</option>
              <option value="General">General</option>
            </select>
          </label>
          <label>Nuevo requisito (opcional)<input type="text" name="nuevo_requisito" placeholder="Ej. Fotografía reciente" /></label>
          <label>Tiempo de respuesta<input type="text" name="tiempo_respuesta" placeholder="Ej. 5 días hábiles" /></label>
          <label>Costo<input type="text" name="costo" placeholder="Ej. Gratuito" /></label>
          <label>Vigencia<input type="text" name="vigencia" placeholder="Ej. 6 meses" /></label>
          <label>Canal<input type="text" name="canal" placeholder="Ej. En línea / Presencial" /></label>
          <label>Oficinas<input type="text" name="oficinas" placeholder="Ej. Sede principal" /></label>
          <button type="submit" class="btn btn-primary">Guardar y versionar</button>
        </form>
        <p id="admin-msg" class="admin-msg muted"></p>

        <h3>Catálogo publicado</h3>
        <p class="form-help">Toca un trámite para cargar su ID en el formulario y editarlo.</p>
        <div id="lista-admin-tramites" class="lista-tramites"></div>
      </section>

      <section class="admin-panel card hidden" id="tab-solicitudes" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-3">▦</span>
          <div>
            <h2>Trámites de los usuarios</h2>
            <p class="muted">Control total: ves el dibujo con los datos del ciudadano, cada acción hecha sobre el QR o el PDF, y puedes modificar cualquier dato del trámite solicitado.</p>
          </div>
        </div>
        <div class="filtros-admin">
          <input type="search" id="sol-buscar" placeholder="Buscar por folio, trámite o identificador..." />
          <select id="sol-estado" aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <option value="Registrada">Registrada</option>
            <option value="En revisión">En revisión</option>
            <option value="Aprobada">Aprobada</option>
            <option value="Rechazada">Rechazada</option>
          </select>
          <button type="button" id="sol-refrescar" class="btn btn-ghost btn-sm">Actualizar</button>
        </div>
        <div class="tabla-wrap">
          <table class="tabla">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Trámite</th><th>Ciudadano</th><th>Documentos</th><th>Estado</th><th>Actividad</th><th>Acciones</th></tr></thead>
            <tbody id="solicitudes-cuerpo"><tr><td colspan="8" class="muted">Cargando trámites...</td></tr></tbody>
          </table>
        </div>
        <div id="sol-detalle" class="detalle-casos"></div>
        <p id="sol-estado-msj" class="admin-msg muted"></p>
      </section>

      <section class="admin-panel card hidden" id="tab-usuarios" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-4">👤</span>
          <div>
            <h2>Usuarios registrados</h2>
            <p class="muted">Sección independiente del resto del backoffice: aquí se administran las cuentas que los ciudadanos crean en <a href="mi-cuenta.php">Mi cuenta</a>. Los trámites que generen aparecen ligados a su registro.</p>
          </div>
        </div>
        <div class="filtros-admin">
          <input type="search" id="usr-buscar" placeholder="Buscar por usuario, nombre, identificador o correo..." />
          <select id="usr-estado" aria-label="Filtrar cuentas">
            <option value="">Todas las cuentas</option>
            <option value="activo">Activas</option>
            <option value="inactivo">Desactivadas</option>
          </select>
          <button type="button" id="usr-refrescar" class="btn btn-ghost btn-sm">Actualizar</button>
        </div>
        <div class="tabla-wrap">
          <table class="tabla">
            <thead><tr><th>Usuario</th><th>Nombre</th><th>Identificador</th><th>Contacto</th><th>Estado</th><th>Trámites</th><th>Último acceso</th><th>Acciones</th></tr></thead>
            <tbody id="usr-cuerpo"><tr><td colspan="8" class="muted">Cargando usuarios...</td></tr></tbody>
          </table>
        </div>
        <div id="usr-detalle" class="detalle-casos"></div>
        <p id="usr-estado-msj" class="admin-msg muted"></p>
      </section>

      <section class="admin-panel card hidden" id="tab-reportes" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-3">!</span>
          <div>
            <h2>Reportes de problemas recibidos</h2>
            <p class="muted">Cada reporte llega con el trámite que el ciudadano estaba haciendo. Puedes validarlo o rechazarlo; la decisión también actualiza el trámite ligado al folio.</p>
          </div>
        </div>
        <div class="filtros-admin">
          <input type="search" id="rep-buscar" placeholder="Buscar por ID, folio, trámite o problema..." />
          <select id="rep-estado" aria-label="Filtrar reportes por estado">
            <option value="">Todos los estados</option>
            <option value="Pendiente">Pendiente</option>
            <option value="Validado">Validado</option>
            <option value="Rechazado">Rechazado</option>
          </select>
          <button type="button" id="rep-refrescar" class="btn btn-ghost btn-sm">Actualizar</button>
        </div>
        <div class="tabla-wrap">
          <table class="tabla">
            <thead><tr><th>ID</th><th>Fecha</th><th>Folio</th><th>Trámite en curso</th><th>Problema</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody id="reportes-cuerpo"><tr><td colspan="7" class="muted">Cargando reportes...</td></tr></tbody>
          </table>
        </div>
        <div id="rep-detalle" class="detalle-casos"></div>
        <p id="rep-estado-msj" class="admin-msg muted"></p>
      </section>

      <section class="admin-panel card hidden" id="tab-simulacion" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-3">▤</span>
          <div><h2>Simulación con datos ficticios</h2><p class="muted">Información de uso interno. No aparece en el portal ciudadano.</p></div>
        </div>
        <div class="report-box">
          <strong id="sim-aviso">DATOS FICTICIOS PARA SIMULACIÓN. No son personas ni documentos reales.</strong>
          <p class="muted" id="sim-generada"></p>
        </div>
        <div class="admin-grid" id="sim-resumen"></div>
        <div id="sim-casos" class="tabla-wrap" style="margin-top:1rem"></div>
        <div class="actions" style="margin-top:1rem">
          <button type="button" id="btn-ver-informe" class="btn btn-ghost btn-sm">Ver informe completo</button>
        </div>
        <pre id="sim-informe" class="hidden" style="white-space:pre-wrap;font-size:.8rem;background:#f8faff;padding:1rem;border-radius:12px;overflow:auto"></pre>
        <p id="sim-estado" class="admin-msg muted"></p>
      </section>

      <section class="admin-panel card hidden" id="tab-auditoria" role="tabpanel">
        <div class="section-head">
          <span class="section-index paso-color-4">◷</span>
          <div><h2>Registro de actividad</h2><p class="muted">Lo que hacen los ciudadanos y los administradores. Visible únicamente en esta área.</p></div>
        </div>
        <div class="filtros-admin">
          <select id="audit-tipo" aria-label="Filtrar por tipo de actor">
            <option value="">Todos los actores</option>
            <option value="ciudadano">Ciudadanos</option>
            <option value="administrador">Administradores</option>
            <option value="sistema">Sistema</option>
          </select>
          <input type="search" id="audit-buscar" placeholder="Buscar acción o detalle..." />
          <button type="button" id="audit-refrescar" class="btn btn-ghost btn-sm">Actualizar</button>
        </div>
        <div class="tabla-wrap">
          <table class="tabla">
            <thead><tr><th>Fecha</th><th>Actor</th><th>Acción</th><th>Detalles</th></tr></thead>
            <tbody id="audit-cuerpo"><tr><td colspan="4" class="muted">Cargando registro...</td></tr></tbody>
          </table>
        </div>
        <p id="audit-estado" class="admin-msg muted"></p>
      </section>

      <script src="assets/admin.js?v=4" defer></script>
    <?php endif; ?>
  </main>
</body>
</html>
