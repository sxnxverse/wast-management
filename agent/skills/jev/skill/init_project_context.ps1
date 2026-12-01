<#
.SYNOPSIS
    JEV Deep Inquiry - Context Initializer (PowerShell v1.1.0)
    สร้างโฟลเดอร์ .project-context/ พร้อมเทมเพลต Official Docs, MCP, และ State
.EXAMPLE
    .\init_project_context.ps1 -TargetDir "C:\path\to\project"
#>
param (
    [string]$TargetDir = "."
)

$targetPath = (Resolve-Path $TargetDir).Path
$contextDir = Join-Path $targetPath ".project-context"

if (-not (Test-Path $contextDir)) {
    New-Item -ItemType Directory -Path $contextDir -Force | Out-Null
}

$scriptDir = $PSScriptRoot
$templatesDir = Join-Path $scriptDir "templates"
$projectName = Split-Path $targetPath -Leaf
if (-not $projectName) { $projectName = "MyProject" }
$timestamp = (Get-Date).ToString("o")
$dateStr = (Get-Date).ToString("yyyy-MM-dd")

$files = @{
    "SPECIFICATION.md"      = "SPECIFICATION.template.md"
    "DECISION_LOG.md"       = "DECISION_LOG.template.md"
    "READINESS_CHECKLIST.md" = "READINESS_CHECKLIST.template.md"
    "mcp_servers.json"      = "mcp_servers.template.json"
    "state.json"            = "state.template.json"
}

foreach ($entry in $files.GetEnumerator()) {
    $destFile = Join-Path $contextDir $entry.Key
    if (Test-Path $destFile) {
        Write-Host "[SKIP] $($entry.Key) exists already." -ForegroundColor Yellow
        continue
    }

    $templatePath = Join-Path $templatesDir $entry.Value
    if (Test-Path $templatePath) {
        $content = Get-Content -Path $templatePath -Raw -Encoding UTF8
    } else {
        $content = "# $($entry.Key)`nCreated for $projectName"
    }

    $content = $content -replace "\{\{PROJECT_NAME\}\}", $projectName
    $content = $content -replace "\{\{TIMESTAMP\}\}", $timestamp
    $content = $content -replace "\{\{DATE\}\}", $dateStr
    $content = $content -replace "\{\{READINESS_SCORE\}\}", "0"
    $content = $content -replace "\{\{CURRENT_PERCENTAGE\}\}", "0"

    [System.IO.File]::WriteAllText($destFile, $content, [System.Text.Encoding]::UTF8)
    Write-Host "[CREATED] $destFile" -ForegroundColor Green
}

Write-Host "`n[OK] .project-context (v1.1.0 with MCP & Live Docs) initialized successfully for '$projectName' at:`n$contextDir" -ForegroundColor Cyan
