# Instala/verifica PHP 8.4 + Node LTS, habilita mbstring y agrega PHP al PATH.
winget install --id PHP.PHP.8.4 --accept-package-agreements --accept-source-agreements
winget install --id OpenJS.NodeJS.LTS --accept-package-agreements --accept-source-agreements

$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) {
  $php = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Filter php.exe -Recurse -ErrorAction SilentlyContinue |
         Select-Object -First 1 -ExpandProperty FullName
}
if (-not $php) { throw 'No se encontró PHP. Instálalo manualmente desde php.net.' }

$dir = Split-Path -Parent $php
$ini = Join-Path $dir 'php.ini'
if (-not (Test-Path $ini)) { Copy-Item (Join-Path $dir 'php.ini-production') $ini -Force }

$contenido = Get-Content $ini -Raw
$contenido = $contenido -replace '^;extension_dir = "ext"', 'extension_dir = "ext"'
$contenido = $contenido -replace '^;extension=mbstring', 'extension=mbstring'
Set-Content -Path $ini -Value $contenido -Encoding UTF8

$userPath = [Environment]::GetEnvironmentVariable('Path', 'User')
$machinePath = [Environment]::GetEnvironmentVariable('Path', 'Machine')
if (($userPath -notlike "*$dir*") -and ($machinePath -notlike "*$dir*")) {
  [Environment]::SetEnvironmentVariable('Path', "$userPath;$dir", 'User')
}

"PHP: $php"
& $php -m | Select-String -Pattern 'mbstring|json|session'
'IMPORTANTE: abre una terminal nueva para usar php y node.'
