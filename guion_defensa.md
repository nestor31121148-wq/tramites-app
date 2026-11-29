# Guion de defensa — Portal Único de Requisitos y Trámites (`tramites-app`)

**Duración sugerida:** 9–10 minutos de exposición + 3 minutos de preguntas.
**Formato:** demostración en vivo + explicación técnica breve.
**Consejo general:** no leas literalmente; usa las frases entre comillas como guía, mira al jurado y haz pausas después de cada cambio de pantalla.

---

## 0. Apertura (20 segundos)

> «Buenos días. Voy a presentar **tramites-app**, un portal de fuente única de requisitos que resuelve un problema muy concreto: el ciudadano no sabe qué documentos debe presentar, y la institución no tiene un lugar ordenado para publicar los requisitos y revisar lo que ocurre. Hoy lo veremos desde los dos lados: el recorrido del ciudadano y el backoffice del administrador. La novedad principal de esta versión es que la interfaz guía al usuario, la simulación dejó de ser pública y todo lo que se hace queda registrado para el administrador.»

---

## 1. El problema que atacamos (1 minuto)

> «Antes de este trabajo había tres problemas. Primero, el ciudadano entraba a un catálogo plano, respondía unas preguntas y tenía que adivinar qué requisitos le correspondían. Segundo, el enlace a la simulación con datos ficticios estaba a la vista de cualquiera en el portal, y el backoffice también estaba enlazado desde la portada. Tercero, no había ningún registro de lo que hacía cada persona: si algo fallaba, no había forma de reconstruir lo ocurrido.»

> «Además, la interfaz era funcional pero poco atractiva: todo del mismo color, sin indicación de progreso y sin pistas sobre qué hacer después. Eso es lo que cambiamos.»

---

## 2. La propuesta en una frase (40 segundos)

> «La propuesta es un recorrido de cuatro pasos —elegir trámite, contar tu situación, revisar requisitos y generar comprobante— en el que el propio sistema te dice qué hacer, los colores muestran en qué etapa estás y el Estado valida lo que puede, para no pedir papeles de más. Toda la parte interna —simulación y registro de actividad— vive dentro del backoffice, detrás de un login de administrador.»

---

## 3. Demo del portal ciudadano (3 minutos)

**Acción:** abrir `http://localhost:8000/public/index.php`.

### Paso 1 — Elegir
**Acción:** escribir «pasaporte» en el buscador y tocar la tarjeta.

> «Fíjense en la cabecera: hay una barra con cuatro pasos. El primero está en azul y, a medida que avancemos, el color cambiará. La tarjeta del pasaporte aparece con borde violeta porque es de la categoría Identidad: el color nos ayuda a ubicarnos sin leer. El panel de abajo, *Consejo del sistema*, ya nos dice qué hacer y tiene un botón para ir al siguiente paso.»

### Paso 2 — Tu situación
**Acción:** tocar las opciones «renovacion», «mayor» y «no».

> «Estas ya no son listas desplegables: son botones. Al tocar uno cambia de color —azul, rosa, cian o violeta según la pregunta— y el checklist se recalcula en el mismo instante. Si digo que es renovación, aparece el requisito del pasaporte anterior; si digo menor, aparece el acta de nacimiento. El sistema no muestra una lista fija, muestra *tu* lista exacta.**

**Acción:** escribir `V-12345678` y pulsar «Validar con el Estado».

> «Ahora validamos con interoperabilidad. El identificador es ficticio, de prueba. El resultado en verde nos dice cuántos datos se validaron, y esos requisitos pasan automáticamente al checklist como “Estado”, sin que el ciudadano tenga que subir una copia.»

### Paso 3 — Requisitos
**Acción:** marcar el requisito pendiente; añadir un PDF pequeño si se tiene a mano.

> «El checklist usa tres colores: verde para lo que validó el Estado, azul para lo que aportó el ciudadano y ámbar para lo que falta. La barrita interna sube y, cuando todo está completo, el botón final se habilita solo. El consejo del sistema cambia el mensaje: primero dice cuántos faltan y después felicita y manda a generar.»

### Paso 4 — Comprobante
**Acción:** pulsar «Generar QR y comprobante PDF».

> «Un clic genera el folio, descarga el PDF y crea el QR. Ese QR ya no guarda solo un texto: apunta a una página de verificación. Al escanearlo se abre el listado exacto de documentos que pedimos —con su nombre y su estado, sin que el sistema los renombre ni los cambie—. El mismo listado va en el PDF, así que el comprobante y lo que ve el lector del QR coinciden siempre. Si no hay conexión con las librerías externas, el sistema avisa en lugar de fallar silenciosamente.»

---

## 4. Demo del backoffice (2,5 minutos)

**Acción:** abrir `http://localhost:8000/public/admin.php` e iniciar sesión con `admin` / `Admin1234!`.

> «Fíjense en un detalle importante: en el portal ciudadano **no hay ningún enlace a esta pantalla**, ni al informe de simulación. Se accede por URL y se pide sesión.»

**Acción:** mostrar las cinco pestañas.

> «Dentro del backoffice hay cinco áreas. *Resumen* muestra el estado del catálogo y la actividad. *Trámites* permite crear o editar: al guardar se genera una versión nueva y el cambio queda registrado.»

**Acción:** abrir «Trámites de usuarios».

> «Esta pestaña es nueva: aquí aparece todo lo que han generado los ciudadanos. El administrador tiene control absoluto: puede ver el detalle con los documentos pedidos sin modificaciones, cambiar el estado a *En revisión*, *Aprobada* o *Rechazada*, añadir una nota interna y hasta eliminar el trámite. Cada una de esas acciones queda registrada con el nombre del administrador que la hizo. El ciudadano, en cambio, nunca ve esta pantalla ni puede cambiar esos datos.»

**Acción:** abrir «Simulación (datos ficticios)».

> «Aquí está la simulación que antes estaba en la portada. Ahora solo aparece después de iniciar sesión como administrador. Se muestran los seis casos ficticios, sus validaciones y el informe completo. El archivo `simulacion.md` ya no se sirve como enlace público: intentar abrirlo devuelve 403, y la API devuelve 401 sin sesión. Si alguien intenta acceder, ese intento también se registra.»

**Acción:** abrir «Registro de actividad».

> «Esta es la última pieza: el registro de lo que hace la gente. Vemos fecha, actor, acción y detalles. Hay acciones de ciudadanos —búsquedas, consultas, requisitos marcados, comprobantes— y acciones administrativas —inicios de sesión, guardado de trámites, consultas a la simulación—. El identificador ciudadano aparece enmascarado, por ejemplo `V-***678`, para no exponer datos. Se puede filtrar por tipo de actor y buscar texto; se actualiza solo cada 30 segundos mientras la pestaña está abierta.»

---

## 5. Arquitectura y seguridad (1,5 minutos)

> «Técnicamente es PHP 8 con HTML, CSS y JavaScript, sin base de datos: el catálogo, la interoperabilidad simulada, los trámites de los usuarios y el registro viven en archivos JSON dentro de `data/`. El servidor se levanta con `php -S localhost:8000 router.php`. El `router.php` es clave: bloquea `data/`, `docs/`, `config/`, `scripts/` y el JavaScript del backoffice, porque el servidor embebido de PHP no respeta los `.htaccess`, que sí protegen en Apache. La página pública `verificar.php` lee el comprobante por folio y muestra los documentos exactamente como se guardaron; no recalcula nada.»

> «La seguridad se apoya en cuatro capas: sesiones con cookie `HttpOnly` y `SameSite=Strict`, tokens CSRF en todos los formularios y llamadas de escritura, contraseñas con `password_hash` y ésas sí, comprobación de rol de administrador en cada endpoint sensible. El registro se escribe con bloqueo exclusivo de archivo para no perder eventos si llegan varias peticiones a la vez, y se limita a los últimos 2000 eventos.»

> «La lógica de la interfaz está separada: `app.js` es del ciudadano y `admin.js` solo se carga dentro del backoffice autenticado, así que el usuario normal no recibe ni el código de las herramientas administrativas.»

---

## 6. Verificación (30 segundos)

> «Validamos el programa con 45 comprobaciones automáticas: sintaxis de PHP y JavaScript, carga del portal, bloqueo de rutas internas, respuestas 401 y 403 según el rol, creación de solicitudes, lectura del QR con los documentos exactos, control administrativo —actualizar y eliminar—, registro correcto de acciones y enmascaramiento del identificador. Todas pasaron. Los archivos de registro se entregan vacíos para que arranque limpio.»

---

## 7. Limitaciones y trabajo futuro (40 segundos)

> «Siendo honestos: es un prototipo. El almacenamiento en JSON es suficiente para una demostración, pero en producción debería ser SQLite o MySQL con control de concurrencia. Las librerías de QR y PDF vienen de CDN, así que conviene servirlas localmente. Falta el sistema de turnos y cola —tickets, monitor, alertas de proximidad y panel del operador—. Y, por supuesto, hay que cambiar la contraseña de demostración y publicar sobre HTTPS.»

---

## 8. Cierre (20 segundos)

> «Para resumir: convertimos un catálogo estático en un recorrido guiado y visualmente claro; sacamos la simulación del área pública y la dejamos bajo llave en el backoffice; y añadimos una auditoría que permite saber qué hizo cada usuario sin exponer datos sensibles. El resultado es un trámite más sencillo para la persona y una gestión más controlada para la institución. Gracias.»

---

## Posibles preguntas del jurado

**¿Por qué quitaron la simulación del portal?**
Porque era información de uso interno con datos ficticios que podía confundir al ciudadano y revelar cómo se prueban los trámites. Ahora se consulta solo con sesión admin, y el intento de acceso sin permiso queda registrado.

**¿Cómo garantizan que un usuario no vea lo que hace el administrador?**
El portal no enlaza el backoffice ni la simulación; las APIs de simulación y auditoría exigen `require_admin()`; los archivos internos están bloqueados por `.htaccess` y por `router.php`; y el JavaScript del backoffice solo se sirve a sesiones admin. Aun así, el ciudadano puede registrar sus propias acciones, pero nunca leer la auditoría.

**¿Qué pasa si cambia un requisito?**
El backoffice edita el trámite y el sistema incrementa la versión —por ejemplo, de v1.0 a v2.0— y guarda el cambio en el registro. El catálogo que ve el ciudadano se actualiza en la siguiente consulta.

**¿La interoperabilidad consulta datos reales?**
No. Usa un registro ficticio en `data/interop.json` con identificadores de prueba como `V-12345678`. Es una simulación del flujo, preparada para sustituirse por servicios estatales reales.

**¿Cómo se regenera la simulación?**
Con `python3 scripts/simular.py`. Ese script actualiza los seis casos, el informe y los trámites DEMO. Para verla hay que entrar al backoffice.

**¿Por qué JSON y no una base de datos?**
Porque es un MVP rápido de desplegar, sin instalación de BD. El propio código ya usa bloqueo de archivo para escrituras concurrentes, y el README indica la migración a SQLite/MySQL como siguiente paso.

**¿Qué ocurre si no hay internet?**
El trámite y el registro siguen funcionando en local. Solo las librerías de QR y PDF, que se cargan desde CDN, pueden no estar disponibles; en ese caso se muestra un aviso claro en lugar de romperse.

**¿Qué contiene exactamente el QR?**
Una URL a `public/verificar.php?folio=...`. Al escanearlo se abre una página con el folio, el trámite y el listado de documentos solicitados con su nombre y estado originales. No hay que teclear nada y funciona desde cualquier móvil con el servidor accesible. Si se quiere una copia física, el PDF descargado trae el mismo listado.

**¿El administrador puede alterar los documentos que pidió el ciudadano?**
No. Puede gestionar el trámite —cambiar el estado, añadir una nota o eliminarlo—, pero los nombres de los documentos y sus estados se guardan y se muestran tal como los generó el ciudadano. Esa es la garantía de “sin cambios” que pedimos.

**¿La auditoría guarda datos personales?**
Guarda la acción, la fecha, un hash corto de la sesión y detalles del trámite. El identificador ciudadano se enmascara antes de escribirse. Es información de uso institucional y solo la lee el administrador.

---

## Versión exprés (2 minutos, si el tiempo se acorta)

> «Este portal resuelve que el ciudadano sepa exactamente qué requisitos le tocan. Lo hicimos en cuatro pasos, con colores que muestran el avance y un consejo del sistema que dice qué hacer en cada momento. Las opciones responden al instante y la interoperabilidad valida lo que puede, evitando papeles innecesarios. Al final se genera un QR y un PDF en un clic; al escanear el QR aparecen los documentos pedidos, sin cambios. Del lado institucional, movimos la simulación al backoffice —ya no es pública—, dimos al administrador control total sobre los trámites de los usuarios y añadimos un registro de actividad que solo él puede consultar. Todo protegido con sesión, CSRF y bloqueo de rutas internas. Lo validamos con 45 pruebas automáticas. Lo que sigue es migrar el almacenamiento a base de datos y añadir el sistema de turnos. Gracias.»
