[CmdletBinding()]
param(
    [ValidatePattern('^127\.0\.0\.1:\d{1,5}$')]
    [string]$BindAddress = '127.0.0.1:8013',
    [switch]$SaveOnly,
    [string]$StatusPath
)

$ErrorActionPreference = 'Stop'
if (!('System.Security.Cryptography.ProtectedData' -as [type])) {
    Add-Type -AssemblyName System.Security
}
$project = Split-Path -Parent $PSScriptRoot
$nativePhp = (Get-Command php.exe -CommandType Application | Select-Object -First 1).Source
$location = Join-Path ([Environment]::GetFolderPath('LocalApplicationData')) 'AgriGreen'
$credentialPath = Join-Path $location 'mysql-root.dpapi'
$site = "http://$BindAddress/index.php?page=connexion"

function Write-SetupStatus([string]$State, [string]$Detail = '') {
    if ($StatusPath) {
        @{ state=$State; detail=$Detail } | ConvertTo-Json -Compress |
            Set-Content -LiteralPath $StatusPath -Encoding UTF8
    }
}

function Save-LocalPassword([securestring]$Password) {
    $null = [IO.Directory]::CreateDirectory($location)
    $temp = Join-Path $location ([guid]::NewGuid().ToString('N') + '.tmp')
    $plain = [Text.Encoding]::UTF8.GetBytes([Net.NetworkCredential]::new('', $Password).Password)
    try {
        $cipher = [Security.Cryptography.ProtectedData]::Protect(
            $plain, $null, [Security.Cryptography.DataProtectionScope]::CurrentUser
        )
        [IO.File]::WriteAllBytes($temp, $cipher)
        Move-Item -LiteralPath $temp -Destination $credentialPath -Force
    } finally {
        [Array]::Clear($plain, 0, $plain.Length)
        if (Test-Path -LiteralPath $temp -PathType Leaf) {
            Remove-Item -LiteralPath $temp
        }
    }
}

function Read-LocalPassword {
    $cipher = [IO.File]::ReadAllBytes($credentialPath)
    $plain = [Security.Cryptography.ProtectedData]::Unprotect(
        $cipher, $null, [Security.Cryptography.DataProtectionScope]::CurrentUser
    )
    try {
        return [Text.Encoding]::UTF8.GetString($plain)
    } finally {
        [Array]::Clear($plain, 0, $plain.Length)
    }
}

$probe = @'
require 'config/database.php';
try {
    database()->query('SELECT 1 FROM users LIMIT 0');
} catch (PDOException $error) {
    $code = (int) ($error->errorInfo[1] ?? 0);
    fwrite(STDERR, 'MySQL ' . $code . ': ' . $error->getMessage() . PHP_EOL);
    exit($code ?: 1);
}
'@

function Test-LocalDatabase {
    & $nativePhp -r $probe
    return $LASTEXITCODE
}

if (!$SaveOnly) {
    try {
        $running = Invoke-WebRequest -UseBasicParsing -Uri $site -TimeoutSec 2
        if ($running.Content -match 'Connexion.+AgriGreen') {
            Write-Host "AgriGreen is already running at $site"
            Write-SetupStatus 'already_running' $site
            exit 0
        }
    } catch {}
} else {
    try { $Host.UI.RawUI.WindowTitle = 'AgriGreen - Save MySQL connection' } catch {}
}
Push-Location -LiteralPath $project
try {
    $env:AGRIGREEN_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4'
    $env:AGRIGREEN_DB_USER = 'root'
    $code = 1045
    if (Test-Path -LiteralPath $credentialPath -PathType Leaf) {
        try {
            $env:AGRIGREEN_DB_PASSWORD = Read-LocalPassword
            $code = Test-LocalDatabase
        } catch {
            Write-Host 'The saved setting could not be unlocked. Enter your MySQL root password to replace it.'
        }
    }
    while ($code -eq 1045) {
        Write-SetupStatus 'waiting_for_password'
        $secret = Read-Host 'MySQL root password (one-time setup)' -AsSecureString
        try {
            $env:AGRIGREEN_DB_PASSWORD = [Net.NetworkCredential]::new('', $secret).Password
            $code = Test-LocalDatabase
            if ($code -eq 0) { Save-LocalPassword $secret }
        } finally { $secret.Dispose() }
    }
    if ($code -ne 0) {
        Write-SetupStatus 'database_error' "MySQL exit code $code"
        exit 1
    }
    if ($SaveOnly) {
        Write-SetupStatus 'saved'
        Write-Host 'Connection saved for this Windows account. You can close this window.'
        exit 0
    }

    $server = Start-Process -FilePath $nativePhp -WorkingDirectory $project -ArgumentList @(
        '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=16M', '-S', $BindAddress, 'router.php'
    ) -NoNewWindow -PassThru
    Remove-Item Env:AGRIGREEN_DB_PASSWORD -ErrorAction SilentlyContinue
    Write-Host "Open $site"
    $server.WaitForExit()
    exit $server.ExitCode
} catch {
    Write-SetupStatus 'error' $_.Exception.Message
    throw
} finally {
    Remove-Item Env:AGRIGREEN_DB_PASSWORD,Env:AGRIGREEN_DSN,Env:AGRIGREEN_DB_USER -ErrorAction SilentlyContinue
    Pop-Location
}
