# Portal Único de Requisitos y Trámites (`tramites-app`)

Prototipo funcional en **PHP 8.0+ / HTML5 / CSS / JavaScript**.

Ubicación original: `C:\Users\nstor\Documents\Proyecto predeterminado\tramites-app`

## Novedades de esta versión

* **Multi-entorno**: corre igual con el servidor embebido de PHP en Windows o Linux y con
  XAMPP/Apache. La URL del QR se detecta sola (IP de la LAN, puerto y subcarpeta).
* **Interfaz guiada y llamativa**: barra de pasos con colores que cambian según la etapa,
  tarjetas por categoría, opciones en botones de color y un panel de *Consejo del sistema*
  que dice qué hacer en cada momento.
* **Trámite sencillo**: 4 pasos (elegir → responder → requisitos → comprobante),
  con validación del Estado opcional y comprobante QR/PDF en un clic.
* **Cuenta ciudadana registrada**: `public/mi-cuenta.php` permite crear una cuenta con
  contraseña hasheada, entrar, editar los datos y generar comprobantes con QR ligados a esa
  cuenta. Es independiente del acceso administrador y también funciona en consulta pública.
* **Usuarios registrados en el backoffice**: pestaña propia, separada de trámites, reportes y
  auditoría, con alta, baja, activación/desactivación y los trámites vinculados a cada cuenta.
* **Trámites de usuarios bajo control administrativo**: el backoffice lista, consulta,
  cambia de estado, anota y elimina los comprobantes que generan los ciudadanos.
* **QR descargable y verificable**: el QR se genera en un canvas, se puede bajar como PNG
  con un clic y también va dentro del PDF. Al escanearlo se abre una página con el trámite
  que el ciudadano está haciendo, su progreso y el listado exacto de documentos solicitados.
* **Reporte de problemas con contexto y chat**: desde el portal o desde la página del QR se envía
  un reporte al backoffice junto con el trámite en curso (folio, respuestas, requisitos y progreso),
  y ciudadano y administrador pueden escribirse en una conversación ligada a ese reporte.
  El administrador puede **validarlo o rechazarlo**, con nota y actualización del trámite ligado.
* **Simulación fuera del portal ciudadano**: ya no hay enlace público a la simulación.
  Solo se consulta desde **Backoffice institucional → Simulación**, después de iniciar sesión como administrador.
* **Aislamiento admin/ciudadano**: el portal no enlaza ni muestra nada del backoffice;
  las rutas internas (`data/`, `docs/`, `config/`, `scripts/`) están bloqueadas por `.htaccess` y por `router.php`.
* **Registro de actividad**: cada acción relevante queda en `data/auditoria.json` y se consulta
  únicamente desde **Backoffice → Registro de actividad** con sesión de administrador.

## Estructura

```
tramites-app/
├── config/
│   ├── auth.php          # Sesiones, CSRF, headers, autorización y auditoría
│   ├── solicitudes.php   # Lectura/escritura con bloqueo de los trámites de usuarios
│   ├── reportes.php      # Almacén con bloqueo de los reportes de problemas
│   ├── usuarios.php      # Cuentas ciudadanas: hash de contraseña y sesión propia
│   ├── public_url.php    # URL base detectada/configurable que viaja dentro del QR
│   ├── dibujos.php       # Dibujos SVG de los cinco documentos solicitados
│   └── .htaccess         # Bloqueo de acceso web
├── api/
│   ├── tramites.php      # Catálogo, reglas condicionales y CRUD versionado
│   ├── interop.php       # Consulta de interoperabilidad (datos ficticios)
│   ├── auditoria.php     # Escritura pública / lectura (con filtro por folio) solo admin
│   ├── solicitudes.php   # Creación ciudadana / consulta y edición total del admin
│   ├── usuarios.php      # Registro, login y perfil ciudadano / gestión admin (tab separada)
│   ├── mis-tramites.php  # Solo los comprobantes de la cuenta en sesión
│   ├── reportes.php      # Reportes ciudadanos / validar y rechazar (admin)
│   ├── eventos.php       # Escaneos, descargas y reportes ligados al folio
│   ├── dibujo.php        # Entrega el SVG con datos del ciudadano al panel admin
│   └── simulacion.php    # Informe de simulación solo admin
├── public/
│   ├── index.php         # Portal ciudadano (sin enlaces al backoffice)
│   ├── admin.php         # Backoffice autenticado
│   ├── mi-cuenta.php     # Registro, acceso y panel del ciudadano registrado
│   ├── partials/
│   │   ├── portal-main.php     # Guía de 4 pasos compartida por portal y Mi cuenta
│   │   └── entes-gobierno.php  # Encabezado Venezuela (escudo DEMO) + 5 insignias de entes
│   ├── verificar.php     # Página pública que muestra los documentos del QR
│   └── assets/
│       ├── app.js        # Flujo guiado, checklist, QR descargable, PDF y reportes
│       ├── mi-cuenta.js  # Auth ciudadana, generación de trámites y su QR/PDF
│       ├── verificar.js  # PDF sin dibujo, reporte y registro del escaneo del QR
│       ├── admin.js      # Dibujo, cronología, edición total, reportes y auditoría (solo logueado)
│       ├── styles.css    # Diseño responsivo y sistema de colores
│       └── vendor/       # qrcode.min.js y jspdf.umd.min.js (sin CDN)
│           ├── qrcode.min.js
│           └── jspdf.umd.min.js
├── data/
│   ├── .htaccess         # Bloquea todo el directorio (incluidos los JSON)
│   ├── store.json        # Catálogo + 3 trámites DEMO
│   ├── interop.json      # Ciudadanos ficticios consultables por la API
│   ├── simulacion.json   # Registro de los 6 casos simulados (solo admin)
│   ├── solicitudes.json  # Trámites generados por los usuarios (solo admin)
│   ├── reportes.json     # Reportes de problemas (1 ejemplo DEMO, solo admin)
│   ├── usuarios.json     # Cuentas ciudadanas con hash de contraseña (solo admin)
│   └── auditoria.json    # Registro de actividad (solo admin)
├── docs/
│   ├── .htaccess         # Bloquea el informe de simulación
│   ├── simulacion.md     # Informe legible (solo se sirve por api/simulacion.php)
│   └── 20260712_231800.jpg
├── scripts/
│   ├── configurar-entorno.ps1
│   ├── iniciar.ps1       # Arranca PHP con router.php en Windows
│   ├── iniciar.sh        # Arranca PHP con router.php en Linux/macOS
│   ├── verificar.ps1     # Comprueba rutas en Windows (embebido o XAMPP)
│   ├── verificar.sh      # Comprueba rutas en Linux/macOS (embebido o XAMPP)
│   └── simular.py        # Genera los casos ficticios
├── router.php            # Bloqueo de rutas internas en el servidor de PHP
└── readme_md.md
```

## Puesta en marcha en Windows

Abrir una terminal nueva (para que vea PHP y Node en el PATH) y ejecutar desde la raíz:

```
.\scripts\configurar-entorno.ps1   # solo la primera vez
.\scripts\iniciar.ps1              # deja el servidor corriendo con router.php
.\scripts\verificar.ps1            # en otra terminal, comprueba las rutas
```

Si usas XAMPP en Windows, no arranques `iniciar.ps1`; verifica con:

```
.\scripts\verificar.ps1 -BaseUrl 'http://localhost/tramites-app' -Modo apache
```

También se puede arrancar manualmente:

```
php -S 0.0.0.0:8000 -t . router.php
```

> Usa siempre `router.php`. Sin él, el servidor embebido de PHP serviría
> `docs/simulacion.md` o `data/*.json` directamente, aunque Apache sí los bloquee.

## Puesta en marcha en Linux

Instalar dependencias (PHP 8.0+ con `mbstring`, Node.js, Python y curl):

**Debian / Ubuntu / Kali / Linux Mint:** `sudo apt install -y php php-cli php-mbstring nodejs npm python3 curl`
**Fedora / RHEL:** `sudo dnf install -y php php-cli php-mbstring nodejs npm python3 curl`
**Arch:** `sudo pacman -Syu php nodejs npm python curl`

Arrancar desde la raíz del proyecto:

```
cd /ruta/a/tramites-app
bash scripts/iniciar.sh
# equivalente: php -S 0.0.0.0:8000 -t . router.php
```

En otra terminal:

```
bash scripts/verificar.sh
```

Para usar otro puerto:

```
bash scripts/iniciar.sh 8080
bash scripts/verificar.sh http://localhost:8080
```

> El script usa `0.0.0.0` para que el celular pueda entrar por IP de la LAN.
> Apache no interviene aquí: el bloqueo lo hace `router.php`.

## Puesta en marcha en XAMPP (Windows o Linux)

1. Copia la carpeta **completa** a `C:\xampp\htdocs\tramites-app`
   (en Linux: `/opt/lampp/htdocs/tramites-app`). No copies solo `public/`.
2. Inicia Apache desde el panel de XAMPP.
3. Abre:
   * Portal: `http://localhost/tramites-app/public/index.php`
   * Backoffice: `http://localhost/tramites-app/public/admin.php`
4. No uses `router.php` ni `iniciar.ps1` / `iniciar.sh`: con Apache aplican los `.htaccess`.
5. Verificación (en Apache `assets/admin.js` sí da 200, a diferencia del router):

   Windows:
   ```
   .\scripts\verificar.ps1 -BaseUrl 'http://localhost/tramites-app' -Modo apache
   ```

   Linux:
   ```
   bash scripts/verificar.sh http://localhost/tramites-app apache
   ```

Comprueba que `AllowOverride All` esté activo en Apache para que los `.htaccess` bloqueen
`data/`, `config/`, `docs/` y `scripts/`. En XAMPP normalmente ya viene activo.

## URLs y credenciales de prueba

* Portal ciudadano: `http://localhost:8000/public/index.php` (embebido) o
  `http://localhost/tramites-app/public/index.php` (XAMPP)
* Backoffice: `http://localhost:8000/public/admin.php` (embebido) o
  `http://localhost/tramites-app/public/admin.php` (XAMPP)
* Mi cuenta (registro ciudadano): `http://localhost:8000/public/mi-cuenta.php` (embebido) o
  `http://localhost/tramites-app/public/mi-cuenta.php` (XAMPP)
* Administrador: `admin` / `Admin1234!` (**cambiar antes de publicar**)
* Ciudadano registrado DEMO: `ciudadano.demo` / `Demo1234!` (identificador `V-12345678`)
* Interoperabilidad: `V-12345678` y `V-87654321`

## Uso del portal (ciudadano)

1. Busca un trámite y toca su tarjeta: el color indica la categoría.
2. Toca las opciones de tu situación: cambian de color y recalculan tus requisitos.
3. Opcionalmente valida tu identificador con el Estado (los requisitos validados se ponen verdes).
4. Marca tus requisitos, sube un soporte si quieres y genera el QR + PDF.
5. Usa **Descargar QR (PNG)** para guardar el código, **Abrir comprobante** para verlo,
   o el formulario **¿Tienes algún problema?** para enviar un reporte al administrador.

El panel *Consejo del sistema* indica en cada paso qué hacer y tiene un botón para ir al siguiente.
El botón **👤 Mi cuenta (registro)** de la cabecera lleva al panel de la cuenta ciudadana.
Todas las vistas comparten un encabezado con franja tricolor, un escudo de armas venezolano
estilizado en SVG y el texto **Gobierno Bolivariano de Venezuela / República Bolivariana de Venezuela**,
seguido de las cinco insignias DEMO de los entes.
Al final de la guía hay una tarjeta **Entes gubernamentales vinculados** con fichas y una tabla
de los cinco organismos de referencia (RV, MPPIJP, SAIME, SENIAT y Registro Civil SIMULADO).

## Cuenta ciudadana registrada (`Mi cuenta`)

El portal público sigue funcionando sin registro. Si el ciudadano quiere un panel propio:

1. Entra a `mi-cuenta.php` y elige **Crear cuenta**: usuario, nombre, identificador, correo
   opcional y contraseña (mínimo 8 caracteres). La contraseña se guarda como hash con
   `password_hash()`; **nunca** se envía ni se muestra desde la API.
2. Ya autenticado puede editar nombre, identificador, correo y contraseña, y cerrar sesión.
3. La cuenta registrada muestra **la misma interfaz guiada de 4 pasos del portal**
   (`Elegir → Tu situación → Requisitos → Comprobante`), con el identificador de la cuenta ya
   completado. El administrador ve el resultado igual que cualquier otro trámite.
   El HTML de esa guía está en `public/partials/portal-main.php` y lo comparten
   `index.php` y `mi-cuenta.php`, así que ambas vistas son idénticas.
4. En **Mis trámites** ve solo los suyos, con estado y nota del administrador. **Ver QR** dibuja
   el código en el panel, permite bajarlo como PNG, abrir `verificar.php` y descargar el PDF.
   Al generar un comprobante en la guía, la tabla se actualiza sola.

Datos y seguridad:

* `data/usuarios.json` guarda `id`, `usuario`, `nombre`, `doc_id`, `email`,
  `password_hash`, `activo`, `fecha` y `ultimo_acceso`.
* No se puede suplantar a otro usuario: el `usuario_id` del comprobante **siempre** se toma de
  la sesión, nunca del navegador. El identificador de cada cuenta es único.
* La sesión ciudadana (`usuario_id`) es independiente de la sesión admin (`admin_user`);
  iniciar sesión en una no afecta a la otra.
* Cada registro, acceso, fallo de acceso, cambio de perfil y cierre de sesión queda en
  `data/auditoria.json`.

## QR: descarga y verificación del trámite en curso

El QR ya no codifica solo un resumen: apunta a `public/verificar.php?folio=PRE-...`.

* **Descarga**: después de generar el comprobante aparece **Descargar QR (PNG)**, que baja
  el mismo canvas del QR con el nombre `<folio>-QR.png`. El QR también se inserta en el PDF
  para que el comprobante sea verificable sin necesidad de otra imagen.
* **URL del QR**: se calcula sola en `config/public_url.php`. Detecta la IP de la LAN, el puerto
  del servidor embebido (`:8000`) o la carpeta de XAMPP (`/tramites-app`) y reemplaza
  `localhost` por la IP. Ejemplos: `http://192.168.1.10:8000/public/verificar.php?folio=PRE-...`
  y `http://192.168.1.10/tramites-app/public/verificar.php?folio=PRE-...`.
  Para forzarla, define `TRAMITES_QR_BASE` (URL completa) o `TRAMITES_QR_HOST` (host:puerto),
  o fija la constante `URL_QR_BASE`. La URL también se muestra debajo del resumen.
* Los comprobantes ya generados guardan la URL con la que se crearon. Si cambias de entorno,
  genera un QR nuevo para que apunte al servidor correcto.
* **QR en la verificación**: la propia página `verificar.php` dibuja el QR del folio y permite
  descargarlo como PNG, para volver a escanearlo o reenviarlo desde cualquier dispositivo.
* **Escaneo desde el celular**: al leer el QR se abre `verificar.php` y, como primer contenido,
  muestra el trámite en curso y un **dibujo del documento que el ciudadano está pidiendo**:
  pasaporte, constancia de vivienda, cédula de identidad, permiso de circulación o registro de
  nacimiento. El dibujo lleva impresos los datos del trámite: folio, ciudadano, identificador,
  estado y fecha. Debajo se conservan el nombre y el estado exactos del requisito, sin
  renombrarlo ni reinterpretarlo. Más abajo aparecen el soporte, el progreso y el resumen original.
* El dibujo aparece **únicamente al escanear el QR desde el teléfono** (y en el panel del
  administrador). No se muestra en el portal de la PC ni se inserta en ninguno de los PDF.
  Los SVG están definidos en `config/dibujos.php` y se sirven por `api/dibujo.php`.
* Cada acción sobre el comprobante —generar QR, descargar PNG, abrir enlace, escanear en el
  celular, descargar el PDF y enviar reportes— se guarda con el folio en `data/solicitudes.json`
  y en la auditoría, y se muestra al administrador dentro del detalle del trámite.
* **Comprobante en el celular**: en esa misma página hay **Descargar comprobante (PDF)**, que
  reconstruye el comprobante desde el folio guardado, sin depender del PDF generado en la PC.
* **Sin internet**: `qrcode` y `jspdf` se sirven desde `public/assets/vendor/`, así que el QR
  y el PDF funcionan sin CDN. Si por alguna razón no cargan, aparece un aviso en
  `#estado-comprobante` en vez de fallar silenciosamente.

La propia página del QR tiene un formulario de **Reportar un problema** que envía el folio
al backoffice; la API reconstruye el trámite a partir del comprobante guardado.

## Reportes de problemas (ciudadano → administrador)

Hay dos puntos de envío: el portal, en la sección **¿Tienes algún problema?** (aparece al
elegir un trámite, incluso antes de generar el comprobante), y la página del QR.
Cada reporte se guarda en `data/reportes.json` con:

* ID `REP-AAAAAMMDD-XXXX`, fecha, categoría y descripción del problema.
* Trámite en curso: ID, título, versión, identificador y estado (`En curso` o `Comprobante generado`).
* Folio (si ya se generó), respuestas elegidas, requisitos con su estado original, soporte,
  progreso y texto del resumen.
* Estado del reporte: `Pendiente`, `Validado` o `Rechazado`, con nota y usuario administrador que resolvió.
* `mensajes`: hilo de conversación con autor (`ciudadano` o `admin`), texto, fecha y usuario.
* `token_ciudadano`: clave secreta que se devuelve al crear el reporte; se guarda en el
  navegador (`localStorage`) para que el ciudadano pueda seguir escribiendo. En la página del QR
  el folio hace las veces de credencial, igual que para ver el comprobante.

Todo envío queda registrado en la auditoría. El archivo `reportes.json` está bloqueado para
acceso web; la API solo entrega el listado completo a sesiones admin. La clave privada
`token_ciudadano` nunca se envía en las respuestas.

### Chat ciudadano ↔ administrador

Después de enviar un reporte aparece una conversación en la misma pantalla:

* En el **portal**, el ciudadano elige entre sus reportes guardados en ese navegador y escribe
  usando su clave secreta. No necesita iniciar sesión.
* En la **página del QR**, la conversación se carga por folio, así funciona también desde el
  celular aunque el reporte se haya creado en otro dispositivo.
* En el **backoffice**, al abrir un reporte con **Ver** se muestra el hilo y un campo para
  responder. La respuesta llega al ciudadano en los dos lugares anteriores.
* Al validar o rechazar, la decisión (y su nota) también se agrega como mensaje del
  administrador, para que el ciudadano vea el cierre en el chat.
* Ambos lados se actualizan solos: el admin cada 20 segundos y el ciudadano cada 15 segundos,
  además del botón **Actualizar**.

## Trámites de usuarios (control absoluto del administrador)

En `admin.php`, pestaña **Trámites de usuarios**, el administrador ve todos los
comprobantes generados en `data/solicitudes.json`. Puede:

* **Ver** el dibujo con los datos del ciudadano, el detalle completo, la cronología de acciones
  (incluidos escaneos y descargas desde el celular) y los reportes ligados al folio.
* **Editar cualquier dato del trámite solicitado**: tipo de trámite, título, versión, nombre del
  ciudadano, identificador, soporte, documentos solicitados (nombre, estado y origen), estado
  (`Registrada`, `En revisión`, `Aprobada`, `Rechazada`) y nota institucional. Los cambios se
  reflejan en la página que abre el QR y en el resumen guardado.
* **Eliminar** un trámite, previa confirmación.
* **Filtrar** por folio, trámite, identificador o estado, y actualizar la lista (también se
  refresca sola mientras la pestaña está abierta).

Cada cambio queda registrado en la auditoría con el usuario administrador que lo realizó.
El archivo `solicitudes.json` está bloqueado para acceso web; la API solo entrega el listado
a sesiones admin. Los comprobantes creados desde `Mi cuenta` se identifican como
`Usuario registrado` y muestran el nombre del titular de la cuenta.

## Usuarios registrados (sección independiente del backoffice)

En `admin.php`, pestaña **Usuarios registrados**, se administran las cuentas ciudadanas sin
mezclarlas con trámites, reportes ni auditoría:

* Lista usuario, nombre, identificador, correo, estado, cantidad de trámites y último acceso;
  busca por cualquier campo y filtra por activas/desactivadas.
* **Ver** muestra el detalle y los trámites generados con esa cuenta (folio, título, estado y fecha).
* **Desactivar / Activar** impide o permite el acceso, sin borrar los comprobantes.
* **Eliminar** borra solo el registro de la cuenta; los trámites guardados no se eliminan.

La API `api/usuarios.php` entrega los listados completos **solo** con sesión admin y nunca
incluye `password_hash`. La API `api/mis-tramites.php` solo devuelve los comprobantes de la
cuenta en sesión. Todo queda registrado en la auditoría.

## Atención de reportes (validar o rechazar)

En `admin.php`, pestaña **Reportes de problemas**, el administrador ve los reportes que
llegan desde el portal o desde el QR, con el trámite en curso del ciudadano: folio,
identificador, situación elegida, requisitos, soporte, progreso y descripción del problema.

* **Ver** abre el detalle completo, el chat con el ciudadano y permite responder o escribir una nota.
* **Validar** cambia el reporte a `Validado` y el trámite ligado al folio a `Aprobada`.
* **Rechazar** cambia el reporte a `Rechazado` y el trámite ligado al folio a `Rechazada`.
* La lista se actualiza sola cada 20 segundos mientras la pestaña esté abierta, y el
  contador de pendientes aparece en la pestaña y en el resumen.

`data/reportes.json` incluye un ejemplo **DEMO** con datos ficticios para probar la vista.
Toda decisión queda registrada en la auditoría.

## Simulación (solo administradores)

```
python3 scripts/simular.py
```

Genera 6 casos ficticios y actualiza `data/simulacion.json`, `docs/simulacion.md`,
`data/interop.json` y los trámites DEMO en `data/store.json`.

Para verla: entrar en `admin.php`, iniciar sesión y abrir la pestaña
**Simulación (datos ficticios)**. El enlace público que existía en el portal fue eliminado;
el archivo y la API están protegidos y solo responden a la sesión admin.

## Registro de actividad (solo administradores)

Se registran, entre otras: búsquedas y selección de trámites, consultas de interoperabilidad
(con identificador enmascarado), marcado de requisitos, carga de soportes, generación de
comprobantes, creación de solicitudes, reportes de problemas recibidos, validación o rechazo
de reportes, cambios de estado y eliminaciones hechas por el administrador, inicios de sesión
fallidos, guardado de trámites y accesos denegados.

Se consulta en **Backoffice → Registro de actividad**, con filtros por actor y búsqueda.
El archivo `data/auditoria.json` está bloqueado para acceso web y se limita a los últimos 2000 eventos.

## Qué falta para subirlo a un hosting

1. **PHP 8.0+ con `mbstring`**. Subir la carpeta completa (no solo `public/`).
2. **Permisos de escritura** en `data/` (775/777). En Nginx:
   `location ~ ^/(data|docs|config|scripts)/ { deny all; }`
3. **Cambiar** `admin` / `Admin1234!` en `public/admin.php`.
4. **QR y PDF** ya se sirven desde `public/assets/vendor/` (`qrcode.min.js` y `jspdf.umd.min.js`); no requieren CDN.
5. **`store.json` / `auditoria.json` / `solicitudes.json` / `reportes.json`** son archivos con bloqueo local; entre varios servidores usar SQLite/MySQL.
6. **HTTPS** y `display_errors=Off`.
7. Aún no incluye el sistema de turnos/cola (tickets, monitor, alertas de proximidad y panel del operador).
