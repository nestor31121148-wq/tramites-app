#!/usr/bin/env bash
# Comprueba que las rutas públicas respondan y que las internas estén bloqueadas.
# Uso: bash scripts/verificar.sh [base] [modo]
#   base: http://localhost:8000          (servidor embebido)
#         http://localhost/tramites-app  (XAMPP)
#   modo: embebido | apache  (en Apache, assets/admin.js da 200; en embebido da 403)
set -uo pipefail

BASE="${1:-http://localhost:8000}"
BASE="${BASE%/}"
MODO="${2:-embebido}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

fallos=0
test_ruta() {
  local url="$1"
  shift
  local codigo esperados estado
  codigo="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$url" || true)"
  esperados=" $* "
  if [[ "$esperados" == *" $codigo "* ]]; then
    estado='OK'
  else
    estado='ERROR'
    fallos=$((fallos + 1))
  fi
  printf '%s  %s  %s  (esperado: %s)\n' "$estado" "$codigo" "$url" "$*"
}

admin_js=(403)
[[ "$MODO" == 'apache' ]] && admin_js=(200)

# La misma prueba por IP de LAN, tal como la llevará el QR.
IP_BASE="$(TRAMITES_BASE="$BASE" php -r '
require "config/public_url.php";
$u = parse_url(getenv("TRAMITES_BASE"));
$ip = ip_lan_local();
if ($ip === "") { $ip = "localhost"; }
$puerto = (isset($u["port"]) && (int)$u["port"] !== 80 && (int)$u["port"] !== 443) ? ":" . $u["port"] : "";
$ruta = rtrim((string)($u["path"] ?? ""), "/");
echo ($u["scheme"] ?? "http") . "://" . $ip . $puerto . $ruta;
')"

echo "Base local: $BASE"
echo "Base IP:    $IP_BASE"
echo "Modo:       $MODO"

test_ruta "$BASE/public/index.php" 200
test_ruta "$BASE/public/admin.php" 200
test_ruta "$BASE/public/mi-cuenta.php" 200
test_ruta "$BASE/api/tramites.php" 200
test_ruta "$BASE/api/usuarios.php" 200
test_ruta "$BASE/api/dibujo.php?tramite=pasaporte-ordinario" 200
test_ruta "$BASE/api/dibujo.php?folio=PRE-MWZS82XU" 200
test_ruta "$BASE/api/eventos.php" 405
test_ruta "$BASE/api/interop.php?doc_id=V-12345678" 200
test_ruta "$BASE/public/assets/app.js" 200
test_ruta "$BASE/public/assets/styles.css" 200
test_ruta "$BASE/public/assets/admin.js" "${admin_js[@]}"
test_ruta "$BASE/public/assets/verificar.js" 200
test_ruta "$BASE/public/assets/mi-cuenta.js" 200
test_ruta "$BASE/public/assets/vendor/qrcode.min.js" 200
test_ruta "$BASE/public/assets/vendor/jspdf.umd.min.js" 200
test_ruta "$BASE/public/verificar.php?folio=PRE-PRUEBA" 200
test_ruta "$IP_BASE/public/verificar.php?folio=PRE-PRUEBA" 200

# Sin sesión de administrador estas rutas deben negarse.
test_ruta "$BASE/api/auditoria.php" 401
test_ruta "$BASE/api/simulacion.php" 401
test_ruta "$BASE/api/solicitudes.php" 401
test_ruta "$BASE/api/reportes.php" 401
test_ruta "$BASE/api/mis-tramites.php" 401
test_ruta "$BASE/docs/simulacion.md" 403
test_ruta "$BASE/data/store.json" 403
test_ruta "$BASE/data/simulacion.json" 403
test_ruta "$BASE/data/solicitudes.json" 403
test_ruta "$BASE/data/reportes.json" 403
test_ruta "$BASE/data/usuarios.json" 403
test_ruta "$BASE/config/auth.php" 403
test_ruta "$BASE/scripts/iniciar.ps1" 403

if [[ $fallos -gt 0 ]]; then
  echo "ERROR: $fallos ruta(s) no respondieron como se esperaba."
  exit 1
fi
echo "OK: todas las rutas responden como se esperaba."
