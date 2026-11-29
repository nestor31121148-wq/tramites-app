# Arranca el servidor embebido de PHP desde la raíz de tramites-app.
# El router bloquea el acceso directo a data/, docs/, config/ y scripts/.
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root
$router = Join-Path $root 'router.php'
# 0.0.0.0 permite abrir el portal desde el celular con la IP de esta PC.
$base = (& php -r '$_SERVER[''HTTP_HOST''] = ''localhost:8000''; require ''config/public_url.php''; echo url_qr_base();').Trim()
if (-not $base) { $base = 'http://localhost:8000/public/' }
"Portal:     http://localhost:8000/public/index.php"
"Backoffice: http://localhost:8000/public/admin.php  (admin / Admin1234!)"
"QR base:    $base"
"Si el celular no conecta, revisa el firewall o usa TRAMITES_QR_HOST=IP:8000"
php -S 0.0.0.0:8000 -t $root $router
