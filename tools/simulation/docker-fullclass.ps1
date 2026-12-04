param(
    [ValidateSet('validate','init','setup','run','results','cleanup','serve')][string]$Action = 'validate',
    [ValidatePattern('^[a-z0-9][a-z0-9-]{2,31}$')][string]$Run = 'docker-fullclass-v1',
    [switch]$DryRun,
    [switch]$Export
)
$ErrorActionPreference='Stop'
$options=@{
    Action=$Action; Run=$Run; DryRun=$DryRun; Export=$Export
    DatabaseName='lmms_ccs_simulation_docker_fullclass_v1.sqlite'
    Port=8878
    Config=(Join-Path $PSScriptRoot '../../docs/simulation/docker-phase3/fullclass.json')
}
& (Join-Path $PSScriptRoot 'docker-phase2.ps1') @options
