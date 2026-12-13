# Build rilis Go + React siap deploy ke Debian VHD (tanpa source code Go)
$ErrorActionPreference = "Stop"

$Root = Resolve-Path "$PSScriptRoot\..\.."
$ReleaseDir = Join-Path $Root "dist-go-vhd"

if (Test-Path $ReleaseDir) { Remove-Item $ReleaseDir -Recurse -Force }
New-Item -ItemType Directory -Path "$ReleaseDir\frontend" | Out-Null
New-Item -ItemType Directory -Path "$ReleaseDir\migrations" | Out-Null

Write-Host "==> [1/3] Build Frontend React (Zero CDN)..."
Push-Location "$Root\frontend"
npm.cmd run build
Pop-Location
Copy-Item "$Root\frontend\dist" "$ReleaseDir\frontend\dist" -Recurse

Write-Host "==> [2/3] Cross-compile Binary Go Linux amd64 (tanpa source code)..."
Push-Location "$Root\backend"
$env:GOOS = "linux"
$env:GOARCH = "amd64"
$env:CGO_ENABLED = "0"
go build -ldflags="-s -w" -o "$ReleaseDir\cbt-server" ./cmd/server
Remove-Item Env:\GOOS -ErrorAction SilentlyContinue
Remove-Item Env:\GOARCH -ErrorAction SilentlyContinue
Remove-Item Env:\CGO_ENABLED -ErrorAction SilentlyContinue
Pop-Location

Write-Host "==> [3/3] Menyalin migrasi, template .env, & installer Debian VHD..."
Copy-Item "$Root\backend\migrations\*.sql" "$ReleaseDir\migrations\"
Copy-Item "$Root\backend\.env.example" "$ReleaseDir\.env.example"
Copy-Item "$PSScriptRoot\install.sh" "$ReleaseDir\install.sh"

Write-Host ""
Write-Host "Selesai! Salin folder '$ReleaseDir' ke /opt/cbt di dalam Debian VHD, lalu jalankan:"
Write-Host "  sudo bash /opt/cbt/install.sh"
