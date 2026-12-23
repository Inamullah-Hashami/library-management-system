$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$pidFile = Join-Path $root 'php-server.pid'
if (Test-Path -LiteralPath $pidFile) {
    $serverId = [int](Get-Content -LiteralPath $pidFile -Raw)
    Stop-Process -Id $serverId -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $pidFile -Force
}
$admin = 'C:\Program Files\MariaDB 13.1\bin\mariadb-admin.exe'
if (Test-Path -LiteralPath $admin) {
    # MariaDB may emit a TLS capability warning on stderr even when shutdown succeeds.
    $previousPreference = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    & $admin --protocol=tcp --host=127.0.0.1 --port=3307 --user=root shutdown 2>$null
    $ErrorActionPreference = $previousPreference
}
Write-Output 'Library PHP and MariaDB processes stopped.'
