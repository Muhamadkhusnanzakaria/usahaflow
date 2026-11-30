# ---------------------------------------------------------------------------
# UsahaFlow — backup database MySQL
# ---------------------------------------------------------------------------
# Contoh:
#   powershell -ExecutionPolicy Bypass -File scripts\backup-database.ps1
#   powershell ... -File scripts\backup-database.ps1 -RetentionDays 30
#
# Kredensial dibaca dari .env (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME,
# DB_PASSWORD) agar kata sandi tidak muncul di riwayat perintah. File opsi
# sementara dihapus otomatis setelah dump selesai.
# ---------------------------------------------------------------------------

[CmdletBinding()]
param(
    [string]$EnvFile = (Join-Path $PSScriptRoot '..\.env'),
    [string]$MysqlDump = 'D:\tools\mysql84\bin\mysqldump.exe',
    [string]$OutputDirectory = (Join-Path $PSScriptRoot '..\storage\backups'),
    [int]$RetentionDays = 14
)

$ErrorActionPreference = 'Stop'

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

foreach ($required in @('DB_DATABASE', 'DB_USERNAME')) {
    if (-not $env.ContainsKey($required) -or [string]::IsNullOrWhiteSpace($env[$required])) {
        throw "Variabel $required wajib diisi di .env"
    }
}

if (-not (Test-Path -LiteralPath $MysqlDump)) {
    throw "mysqldump tidak ditemukan: $MysqlDump. Sesuaikan parameter -MysqlDump."
}

if (-not (Test-Path -LiteralPath $OutputDirectory)) {
    New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null
}

$hostName = if ($env.ContainsKey('DB_HOST') -and $env['DB_HOST']) { $env['DB_HOST'] } else { '127.0.0.1' }
$port = if ($env.ContainsKey('DB_PORT') -and $env['DB_PORT']) { $env['DB_PORT'] } else { '3306' }
$database = $env['DB_DATABASE']
$username = $env['DB_USERNAME']
$password = if ($env.ContainsKey('DB_PASSWORD')) { $env['DB_PASSWORD'] } else { '' }

$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$baseName = '{0}-{1}' -f $database, $timestamp
$sqlPath = Join-Path $OutputDirectory ($baseName + '.sql')
$zipPath = Join-Path $OutputDirectory ($baseName + '.sql.zip')
$optionsPath = Join-Path ([System.IO.Path]::GetTempPath()) ('usahaflow-mysql-' + [Guid]::NewGuid().ToString('N') + '.cnf')

# File opsi sementara agar kata sandi tidak tercatat di process list/riwayat.
$optionsContent = @(
    '[client]',
    "host=$hostName",
    "port=$port",
    "user=$username",
    "password=$password"
) -join "`n"

try {
    Set-Content -LiteralPath $optionsPath -Value $optionsContent -Encoding ASCII

    & $MysqlDump `
        "--defaults-extra-file=$optionsPath" `
        '--single-transaction' `
        '--quick' `
        '--routines' `
        '--triggers' `
        '--no-tablespaces' `
        '--set-gtid-purged=OFF' `
        "--result-file=$sqlPath" `
        $database

    if ($LASTEXITCODE -ne 0) {
        throw "mysqldump gagal dengan kode keluar $LASTEXITCODE"
    }

    Compress-Archive -LiteralPath $sqlPath -DestinationPath $zipPath -CompressionLevel Optimal
    Remove-Item -LiteralPath $sqlPath -Force

    $sizeMb = [math]::Round((Get-Item -LiteralPath $zipPath).Length / 1MB, 2)
    Write-Output "Backup dibuat: $zipPath ($sizeMb MB)"
} finally {
    if (Test-Path -LiteralPath $optionsPath) {
        Remove-Item -LiteralPath $optionsPath -Force
    }

    if (Test-Path -LiteralPath $sqlPath) {
        Remove-Item -LiteralPath $sqlPath -Force
    }
}

# Hapus backup lama melewati masa retensi.
$cutoff = (Get-Date).AddDays(-$RetentionDays)

Get-ChildItem -LiteralPath $OutputDirectory -Filter '*.sql.zip' |
    Where-Object { $_.LastWriteTime -lt $cutoff } |
    ForEach-Object {
        Remove-Item -LiteralPath $_.FullName -Force
        Write-Output "Backup lama dihapus: $($_.Name)"
    }
