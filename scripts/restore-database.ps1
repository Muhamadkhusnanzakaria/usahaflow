# ---------------------------------------------------------------------------
# UsahaFlow — restore database MySQL dari hasil backup-database.ps1
# ---------------------------------------------------------------------------
# Contoh:
#   powershell -ExecutionPolicy Bypass -File scripts\restore-database.ps1 `
#       -BackupFile storage\backups\usahaflow-20261121-030000.sql.zip
#
# PERINGATAN: restore menimpa data pada database tujuan. Jalankan hanya pada
# server yang benar dan pastikan sudah ada backup terbaru sebelum restore.
# ---------------------------------------------------------------------------

[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$EnvFile = (Join-Path $PSScriptRoot '..\.env'),
    [string]$MysqlClient = 'D:\tools\mysql84\bin\mysql.exe',
    [switch]$Force
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $BackupFile)) {
    throw "File backup tidak ditemukan: $BackupFile"
}

if (-not (Test-Path -LiteralPath $MysqlClient)) {
    throw "mysql client tidak ditemukan: $MysqlClient. Sesuaikan parameter -MysqlClient."
}

function Read-DotEnv {
    param([string]$Path)

    $values = @{}

    if (-not (Test-Path -LiteralPath $Path)) {
        throw "File .env tidak ditemukan: $Path"
    }

    foreach ($line in Get-Content -LiteralPath $Path) {
        $trimmed = $line.Trim()

        if ($trimmed -eq '' -or $trimmed.StartsWith('#')) {
            continue
        }

        $separator = $trimmed.IndexOf('=')

        if ($separator -lt 1) {
            continue
        }

        $key = $trimmed.Substring(0, $separator).Trim()
        $value = $trimmed.Substring($separator + 1).Trim()

        if ($value.Length -ge 2 -and (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'")))) {
            $value = $value.Substring(1, $value.Length - 2)
        }

        $values[$key] = $value
    }

    return $values
}

$env = Read-DotEnv -Path (Resolve-Path -LiteralPath $EnvFile)

$hostName = if ($env.ContainsKey('DB_HOST') -and $env['DB_HOST']) { $env['DB_HOST'] } else { '127.0.0.1' }
$port = if ($env.ContainsKey('DB_PORT') -and $env['DB_PORT']) { $env['DB_PORT'] } else { '3306' }
$database = $env['DB_DATABASE']
$username = $env['DB_USERNAME']
$password = if ($env.ContainsKey('DB_PASSWORD')) { $env['DB_PASSWORD'] } else { '' }

if (-not $Force -and -not $env['APP_ENV'].Equals('local')) {
    $answer = Read-Host "Restore akan menimpa database '$database' di $hostName. Ketik RESTORE untuk melanjutkan"

    if ($answer -ne 'RESTORE') {
        Write-Output 'Restore dibatalkan.'
        return
    }
}

$workDirectory = Join-Path ([System.IO.Path]::GetTempPath()) ('usahaflow-restore-' + [Guid]::NewGuid().ToString('N'))
$optionsPath = Join-Path ([System.IO.Path]::GetTempPath()) ('usahaflow-mysql-' + [Guid]::NewGuid().ToString('N') + '.cnf')

$optionsContent = @(
    '[client]',
    "host=$hostName",
    "port=$port",
    "user=$username",
    "password=$password"
) -join "`n"

try {
    New-Item -ItemType Directory -Path $workDirectory -Force | Out-Null

    Expand-Archive -LiteralPath $BackupFile -DestinationPath $workDirectory -Force

    $sqlFile = Get-ChildItem -LiteralPath $workDirectory -Filter '*.sql' | Select-Object -First 1

    if ($null -eq $sqlFile) {
        throw 'Arsip backup tidak berisi file .sql'
    }

    Set-Content -LiteralPath $optionsPath -Value $optionsContent -Encoding ASCII

    Get-Content -LiteralPath $sqlFile.FullName -Raw | & $MysqlClient "--defaults-extra-file=$optionsPath" $database

    if ($LASTEXITCODE -ne 0) {
        throw "Restore gagal dengan kode keluar $LASTEXITCODE"
    }

    Write-Output "Restore selesai dari: $BackupFile"
} finally {
    if (Test-Path -LiteralPath $optionsPath) {
        Remove-Item -LiteralPath $optionsPath -Force
    }

    if (Test-Path -LiteralPath $workDirectory) {
        Remove-Item -LiteralPath $workDirectory -Recurse -Force
    }
}
