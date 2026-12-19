# Link demo sementara KIB English lewat Cloudflare Quick Tunnel.
# Jalankan:  powershell -ExecutionPolicy Bypass -File share-demo.ps1
# Link mati saat skrip dihentikan (Ctrl+C), dan berganti setiap kali dijalankan.
param(
    # Email yang boleh membuka link, dipisah koma. "semua" = siapa pun yang punya link.
    [string]$Email
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$port = 8080
$cloudflared = Join-Path $PSScriptRoot '.tools\cloudflared\cloudflared.exe'
$logDir = Join-Path $PSScriptRoot 'storage\logs'
$tunnelLog = Join-Path $logDir 'demo-tunnel.log'

function Test-Port([int]$Number) {
    [bool](Get-NetTCPConnection -State Listen -LocalPort $Number -ErrorAction SilentlyContinue)
}

function Stop-WithMessage([string]$Text) {
    Write-Host $Text -ForegroundColor Red
    exit 1
}

if (-not (Test-Path $cloudflared)) { Stop-WithMessage "cloudflared belum ada di $cloudflared" }
if (Test-Port $port) { Stop-WithMessage "Port $port sedang dipakai. Tutup link demo yang lama dulu." }
if (Test-Port 5173) { Stop-WithMessage 'Hentikan "composer run dev" dulu (Ctrl+C), lalu jalankan skrip ini lagi.' }
if (Test-Path 'bootstrap\cache\config.php') { Stop-WithMessage 'Jalankan "php artisan config:clear" dulu, lalu ulangi.' }

# Sisa Vite yang sudah mati membuat halaman kosong di perangkat lain.
if (Test-Path 'public\hot') { Remove-Item 'public\hot' }

php artisan migrate:status | Out-Null
if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Database tidak bisa dihubungi. Nyalakan MySQL di Laragon dulu.' }

php artisan kib:secure-accounts --check
if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Ganti dulu password-nya dengan: php artisan kib:secure-accounts' }

if (-not $Email) { $Email = Read-Host 'Email yang boleh membuka link (pisahkan dengan koma, atau ketik: semua)' }
$mails = @($Email -split ',' | ForEach-Object { $_.Trim() } | Where-Object { $_ })
if ($mails.Count -eq 0) { Stop-WithMessage 'Isi email, atau ketik: semua' }
$open = $mails.Count -eq 1 -and $mails[0] -eq 'semua'
if (-not $open) {
    foreach ($mail in $mails) {
        if ($mail -notmatch '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$') { Stop-WithMessage "Email tidak valid: $mail" }
    }
}

Write-Host 'Menyiapkan tampilan...'
npm run build | Out-Null
if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Build gagal. Jalankan "npm run build" untuk melihat error-nya.' }

$tunnel = $null
$server = $null
try {
    if (Test-Path $tunnelLog) { Remove-Item $tunnelLog }
    $tunnelArgs = @('tunnel', '--no-autoupdate', '--url', "http://127.0.0.1:$port", '--logfile', "`"$tunnelLog`"")
    if (-not $open) { $tunnelArgs += @('--allowed-mail', ($mails -join ',')) }
    $tunnel = Start-Process $cloudflared -ArgumentList $tunnelArgs -PassThru -WindowStyle Hidden

    $url = $null
    for ($i = 0; $i -lt 60 -and -not $url; $i++) {
        Start-Sleep 1
        if ($tunnel.HasExited) { throw "Tunnel berhenti. Lihat $tunnelLog" }
        if (Test-Path $tunnelLog) {
            $found = Select-String -Path $tunnelLog -Pattern 'https://[a-z0-9]+(-[a-z0-9]+)+\.trycloudflare\.com' | Select-Object -First 1
            if ($found) { $url = $found.Matches[0].Value }
        }
    }
    if (-not $url) { throw "Link tidak didapat dalam 60 detik. Lihat $tunnelLog" }

    # Hanya untuk proses ini; file .env tidak diubah.
    $env:APP_ENV = 'production'
    $env:APP_DEBUG = 'false'
    $env:APP_URL = $url
    $env:SESSION_SECURE_COOKIE = 'true'
    $env:TRUSTED_PROXIES = '127.0.0.1'
    $router = Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    $server = Start-Process php -ArgumentList '-S', "127.0.0.1:$port", "`"$router`"" -WorkingDirectory (Join-Path $PSScriptRoot 'public') `
        -PassThru -WindowStyle Hidden -RedirectStandardError (Join-Path $logDir 'demo-server.log')

    Start-Sleep 2
    if ($server.HasExited) { throw 'Server aplikasi gagal menyala. Lihat storage\logs\demo-server.log' }

    # Alamat baru butuh waktu sampai terdaftar di DNS. Tanya langsung ke server DNS asalnya,
    # supaya jawaban "tidak ada" tidak tersimpan di laptop ini.
    Write-Host 'Menunggu link aktif (bisa beberapa menit)...'
    $hostName = ([Uri]$url).Host
    $live = $false
    for ($i = 0; $i -lt 60 -and -not $live; $i++) {
        try {
            $live = [bool](Resolve-DnsName $hostName -Type A -Server 'kevin.ns.cloudflare.com' -DnsOnly -ErrorAction Stop | Where-Object { $_.IPAddress })
        }
        catch { Start-Sleep 5 }
    }

    Write-Host ''
    Write-Host "LINK DEMO: $url" -ForegroundColor Green
    if ($open) { Write-Host 'Akses: siapa pun yang punya link.' -ForegroundColor Yellow }
    else { Write-Host "Akses: $($mails -join ', ') (kode masuk dikirim ke email itu)" }
    if (-not $live) { Write-Host 'Link belum terdeteksi aktif. Coba buka sendiri dulu sebelum membagikannya.' -ForegroundColor Yellow }
    Write-Host 'Biarkan jendela ini terbuka dan laptop tetap menyala. Ctrl+C untuk mematikan link.'

    while (-not $tunnel.HasExited -and -not $server.HasExited) { Start-Sleep 2 }
    Write-Host 'Link demo berhenti.' -ForegroundColor Red
}
finally {
    foreach ($process in $tunnel, $server) {
        if ($process -and -not $process.HasExited) { Stop-Process -Id $process.Id -Force }
    }
}
