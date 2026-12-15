param(
    [string]$Destination = (Join-Path $env:USERPROFILE '.codex/skills')
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$sources = Get-ChildItem -LiteralPath (Join-Path $projectRoot 'skills') -Filter SKILL.md -File -Recurse
$installed = @{}
foreach ($source in $sources) {
    $metadata = Get-Content -LiteralPath $source.FullName -Raw
    if ($metadata -notmatch '(?m)^name:\s*([^\r\n]+)') {
        throw "Missing skill name: $($source.FullName)"
    }
    $name = $Matches[1].Trim()
    if ($name -notmatch '^[a-zA-Z0-9][a-zA-Z0-9_-]*$') {
        throw "Invalid skill name: $name"
    }
    if ($installed.ContainsKey($name)) { continue }
    $target = Join-Path $Destination $name
    if (Test-Path -LiteralPath $target) {
        if ((Get-FileHash -LiteralPath (Join-Path $target 'SKILL.md')).Hash -ne (Get-FileHash -LiteralPath $source.FullName).Hash) {
            throw "A different version of $name is already installed at $target"
        }
        Write-Output "Already installed: $name"
    } else {
        New-Item -ItemType Directory -Path $Destination -Force | Out-Null
        Copy-Item -LiteralPath $source.DirectoryName -Destination $target -Recurse
        Write-Output "Installed: $name"
    }
    $installed[$name] = $true
}
