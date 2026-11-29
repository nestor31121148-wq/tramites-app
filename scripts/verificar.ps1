param(
  [string]$BaseUrl = 'http://localhost:8000',
  [ValidateSet('embebido', 'apache')][string]$Modo = 'embebido'
)

# Comprueba rutas públicas y bloqueadas.
# Uso:
#   .\scripts\verificar.ps1
#   .\scripts\verificar.ps1 -BaseUrl 'http://localhost/tramites-app' -Modo apache
$BaseUrl = $BaseUrl.TrimEnd('/')
$raiz = Split-Path -Parent $PSScriptRoot
Set-Location $raiz

$script:errores = 0
function Test-Ruta([string]$url, [int[]]$esperados = @(200)) {
  try {
    $code = [int](Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10).StatusCode
  } catch {
    if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode }
    else { $code = 0 }
  }
  if ($esperados -contains $code) {
    $estado = 'OK'
  } else {
    $estado = 'ERROR'
    $script:errores = $script:errores + 1
  }
  "$estado  $code  $url  (esperado: $($esperados -join ','))"
}

$esperadoAdminJs = if ($Modo -eq 'apache') { @(200) } else { @(403) }

# La misma prueba por IP de LAN, tal como la llevará el QR.
$codigoIp = @'
require 'config/public_url.php';
$u = parse_url(getenv('TRAMITES_BASE'));
$ip = ip_lan_local();
if ($ip === '') { $ip = 'localhost'; }
$puerto = (isset($u['port']) && (int)$u['port'] !== 80 && (int)$u['port'] !== 443) ? ':' . $u['port'] : '';
$ruta = rtrim((string)($u['path'] ?? ''), '/');
echo ($u['scheme'] ?? 'http') . '://' . $ip . $puerto . $ruta;
'@
$env:TRAMITES_BASE = $BaseUrl
$salidaIp = & php -r $codigoIp
$ipBase = if ($salidaIp) { ($salidaIp -join '').Trim() } else { '' }
Remove-Item Env:TRAMITES_BASE -ErrorAction SilentlyContinue
if ($ipBase -eq '') { $ipBase = $BaseUrl }

"Base local: $BaseUrl"
"Base IP:    $ipBase"
"Modo:       $Modo"

Test-Ruta "$BaseUrl/public/index.php"
Test-Ruta "$BaseUrl/public/admin.php"
Test-Ruta "$BaseUrl/public/mi-cuenta.php"
Test-Ruta "$BaseUrl/api/tramites.php"
Test-Ruta "$BaseUrl/api/usuarios.php"
Test-Ruta "$BaseUrl/api/dibujo.php?tramite=pasaporte-ordinario"
Test-Ruta "$BaseUrl/api/dibujo.php?folio=PRE-MWZS82XU"
Test-Ruta "$BaseUrl/api/eventos.php" @(405)
Test-Ruta "$BaseUrl/api/interop.php?doc_id=V-12345678"
Test-Ruta "$BaseUrl/public/assets/app.js"
Test-Ruta "$BaseUrl/public/assets/styles.css"
Test-Ruta "$BaseUrl/public/assets/admin.js" $esperadoAdminJs
Test-Ruta "$BaseUrl/public/assets/verificar.js"
Test-Ruta "$BaseUrl/public/assets/mi-cuenta.js"
Test-Ruta "$BaseUrl/public/assets/vendor/qrcode.min.js"
Test-Ruta "$BaseUrl/public/assets/vendor/jspdf.umd.min.js"
Test-Ruta "$BaseUrl/public/verificar.php?folio=PRE-PRUEBA"
Test-Ruta "$ipBase/public/verificar.php?folio=PRE-PRUEBA"

# Sin sesión de administrador estas rutas deben negarse.
Test-Ruta "$BaseUrl/api/auditoria.php" @(401)
Test-Ruta "$BaseUrl/api/simulacion.php" @(401)
Test-Ruta "$BaseUrl/api/solicitudes.php" @(401)
Test-Ruta "$BaseUrl/api/reportes.php" @(401)
Test-Ruta "$BaseUrl/api/mis-tramites.php" @(401)
Test-Ruta "$BaseUrl/docs/simulacion.md" @(403)
Test-Ruta "$BaseUrl/data/store.json" @(403)
Test-Ruta "$BaseUrl/data/simulacion.json" @(403)
Test-Ruta "$BaseUrl/data/solicitudes.json" @(403)
Test-Ruta "$BaseUrl/data/reportes.json" @(403)
Test-Ruta "$BaseUrl/data/usuarios.json" @(403)
Test-Ruta "$BaseUrl/config/auth.php" @(403)
Test-Ruta "$BaseUrl/scripts/iniciar.ps1" @(403)

if ($script:errores -gt 0) {
  "ERROR: $($script:errores) ruta(s) no respondieron como se esperaba."
  exit 1
}
'OK: todas las rutas responden como se esperaba.'
