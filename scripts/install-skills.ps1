param(
    [string]$Destination = (Join-Path $env:USERPROFILE '.codex/skills')
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$sources = Get-ChildItem -LiteralPath (Join-Path $projectRoot 'skills') -Filter SKILL.md -File -Recurse -Force
$installed = @{}
foreach ($source in $sources) {
    $metadata = Get-Content -LiteralPath $source.FullName -Raw
    $hasMetadata = $metadata -match '(?m)^name:\s*([^\r\n]+)'
    $name = if ($hasMetadata) { $Matches[1].Trim().Trim('"', "'") } else { $source.Directory.Name }
    if ($name -notmatch '^[a-zA-Z0-9][a-zA-Z0-9_-]*$') {
        throw "Invalid skill name: $name"
    }
    if ($installed.ContainsKey($name)) { continue }
    $target = Join-Path $Destination $name
    $installedMetadata = $metadata
    if (!$hasMetadata) {
        $installedMetadata = "---`nname: $name`ndescription: Project-provided $name workflow and instructions.`n---`n`n$metadata"
    }
    if (Test-Path -LiteralPath $target) {
        $existing = Join-Path $target 'SKILL.md'
        if (!(Test-Path -LiteralPath $existing) -or (Get-Content -LiteralPath $existing -Raw) -ne $installedMetadata) {
            $localName = "proma-pay-$name"
            $target = Join-Path $Destination $localName
            $installedMetadata = $installedMetadata -replace '(?m)^name:\s*[^\r\n]+', "name: $localName"
            if (Test-Path -LiteralPath $target) {
                if ((Get-Content -LiteralPath (Join-Path $target 'SKILL.md') -Raw) -ne $installedMetadata) {
                    throw "A different project version already exists at $target"
                }
                Write-Output "Already installed: $localName"
                $installed[$name] = $true
                continue
            }
        } else {
            Write-Output "Already installed: $name"
            $installed[$name] = $true
            continue
        }
    }
    New-Item -ItemType Directory -Path $Destination -Force | Out-Null
    Copy-Item -LiteralPath $source.DirectoryName -Destination $target -Recurse
    [System.IO.File]::WriteAllText((Join-Path $target 'SKILL.md'), $installedMetadata, [System.Text.UTF8Encoding]::new($false))
    Write-Output "Installed: $(Split-Path $target -Leaf)"
    $installed[$name] = $true
}
