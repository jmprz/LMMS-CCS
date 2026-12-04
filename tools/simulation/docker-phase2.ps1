param(
    [ValidateSet('validate','init','upgrade','setup','run','results','cleanup','serve')][string]$Action = 'validate',
    [ValidatePattern('^[a-z0-9][a-z0-9-]{2,31}$')][string]$Run = 'docker-phase2-20261119',
    [string]$Config = '',
    [ValidatePattern('^lmms_ccs_simulation_[a-z0-9_-]+[.]sqlite$')][string]$DatabaseName = 'lmms_ccs_simulation_docker_phase2_20261119.sqlite',
    [ValidateRange(1024,65535)][int]$Port = 8877,
    [switch]$DryRun,
    [switch]$Export
)
$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../..'))
Set-Location -LiteralPath $projectRoot
$simulationFolder = Join-Path $projectRoot 'storage/app/simulation'
[IO.Directory]::CreateDirectory($simulationFolder) | Out-Null
$credentialPath = Join-Path $simulationFolder 'phase2-browser-credentials.json'
if (!(Test-Path -LiteralPath $credentialPath)) {
    $randomBytes = New-Object byte[] 24
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($randomBytes)
    $rng.Dispose()
    @{ password = [Convert]::ToBase64String($randomBytes) } | ConvertTo-Json | Set-Content -LiteralPath $credentialPath -Encoding UTF8
}
$credential = Get-Content -LiteralPath $credentialPath -Raw | ConvertFrom-Json
$env:APP_ENV = 'local'
$env:APP_CONFIG_CACHE = Join-Path $simulationFolder 'no-config-cache.php'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = (Join-Path $simulationFolder $DatabaseName).Replace('\','/')
$env:DB_URL = ''
$env:LMMS_SIMULATION_ENABLED = 'true'
$env:LMMS_SIMULATION_PASSWORD = $credential.password
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'lmms_sim_' + [IO.Path]::GetFileNameWithoutExtension($DatabaseName)
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'array'
$env:APP_URL = "http://127.0.0.1:$Port"
$env:SESSION_DOMAIN = ''
$env:SESSION_SECURE_COOKIE = 'false'
$xamppRoot = Split-Path (Split-Path $projectRoot -Parent) -Parent
$php = Join-Path $xamppRoot 'php/php.exe'
if (!(Test-Path -LiteralPath $php)) { $php = (Get-Command php -ErrorAction Stop).Source }
if ($Action -eq 'serve') {
    # Guard and marker verification happen before starting a loopback-only HTTP server.
    & $php artisan research:docker-simulation results "--run=$Run"
    if ($LASTEXITCODE -ne 0) { throw 'Simulation environment/run verification failed.' }
    Write-Host "Inspection-only simulation: http://127.0.0.1:$Port/login"
    Write-Host "Dedicated account password is in $credentialPath (do not publish it)."
    & $php artisan serve --host=127.0.0.1 "--port=$Port" --no-reload
} else {
    $commandArgs = @('artisan','research:docker-simulation',$Action,"--run=$Run")
    if ($Action -eq 'setup') {
        if (!$Config) { $Config = Join-Path $projectRoot 'docs/simulation/docker-phase2/example.json' }
        $commandArgs += "--config=$Config"
    }
    if ($DryRun) { $commandArgs += '--dry-run' }
    if ($Export) { $commandArgs += '--export' }
    & $php @commandArgs
}
if ($LASTEXITCODE -ne 0) { throw "Simulation command failed (exit $LASTEXITCODE); no genuine database was selected." }
