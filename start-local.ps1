$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$php = (Get-Command php -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Source)
if (-not $php) {
    $php = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
}
$maria = 'C:\Program Files\MariaDB 13.1\bin\mariadbd.exe'
$ini = Join-Path $root 'database-data\my.ini'
if (-not (Test-Path -LiteralPath $php)) { throw 'PHP was not found. Install PHP 8.4 with winget first.' }
if (-not (Test-Path -LiteralPath $maria) -or -not (Test-Path -LiteralPath $ini)) { throw 'The local MariaDB runtime/data directory is missing.' }

function Test-LocalPort([int]$Port) {
    $client = [Net.Sockets.TcpClient]::new()
    try { $task = $client.ConnectAsync('127.0.0.1', $Port); return $task.Wait(400) -and $client.Connected }
    catch { return $false }
    finally { $client.Dispose() }
}

if (-not (Test-LocalPort 3307)) {
    Start-Process -FilePath $maria -ArgumentList @("--defaults-file=$ini", '--bind-address=127.0.0.1') -WindowStyle Hidden | Out-Null
    $ready = $false
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 500
        if (Test-LocalPort 3307) { $ready = $true; break }
    }
    if (-not $ready) { throw 'MariaDB did not start on 127.0.0.1:3307.' }
}

$env:LMS_DB_HOST = '127.0.0.1'
$env:LMS_DB_PORT = '3307'
$env:LMS_DB_NAME = 'library_management_system'
$env:LMS_DB_USER = 'root'
$env:LMS_DB_PASS = ''
if (Test-LocalPort 8000) { throw 'Port 8000 is already in use. Close the existing server first.' }
$server = Start-Process -FilePath $php -ArgumentList @('-c', 'php.ini', '-S', '127.0.0.1:8000', '-t', '.') -WorkingDirectory $root -WindowStyle Hidden -PassThru
Set-Content -LiteralPath (Join-Path $root 'php-server.pid') -Value $server.Id -NoNewline
Write-Output 'Library server started at http://127.0.0.1:8000/'
Write-Output "PHP process ID: $($server.Id)"
