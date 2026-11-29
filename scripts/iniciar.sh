#!/usr/bin/env bash
# Arranca el servidor embebido de PHP desde la raíz de tramites-app (Linux/macOS).
# Uso: bash scripts/iniciar.sh [puerto] [host]
#   bash scripts/iniciar.sh            -> 0.0.0.0:8000
#   bash scripts/iniciar.sh 8080       -> 0.0.0.0:8080
#   bash scripts/iniciar.sh 8000 127.0.0.1
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PUERTO="${1:-8000}"
HOST="${2:-0.0.0.0}"
cd "$ROOT"

BASE="$(TRAMITES_PUERTO="$PUERTO" php -r '
$_SERVER["HTTP_HOST"] = "localhost:" . getenv("TRAMITES_PUERTO");
require "config/public_url.php";
echo url_qr_base();
')"

echo "Portal:     http://localhost:$PUERTO/public/index.php"
echo "Backoffice: http://localhost:$PUERTO/public/admin.php  (admin / Admin1234!)"
echo "QR base:    $BASE"
echo "Si el celular no conecta, revisa el firewall o fuerza el host con TRAMITES_QR_HOST=IP:$PUERTO"
php -S "$HOST:$PUERTO" -t "$ROOT" router.php
