# Rewrite HEAD to drop "Co-authored-by: Cursor <cursoragent@cursor.com>" trailers.
# Usage: powershell -File storage/framework/strip-cursor-coauthor.ps1

$ErrorActionPreference = 'Stop'

# git may return String[] for multi-line %B — force a single string.
$raw = @(git log -1 --format='%B') -join "`n"
$text = ($raw -replace "`r`n", "`n" -replace "`r", "`n")
# Match Cursor / Grok Build agent trailers (same cursoragent email).
$agentPattern = '(?im)^(?:\s*)Co-authored-by:\s*.*<cursoragent@cursor\.com>\s*$'
$hasAgent = [regex]::IsMatch($text, $agentPattern) -or
    ($text.IndexOf('cursoragent@cursor.com', [StringComparison]::OrdinalIgnoreCase) -ge 0)

if (-not $hasAgent) {
    Write-Output 'No Cursor/agent Co-authored-by trailer on HEAD; nothing to do.'
    exit 0
}

$cleanLines = foreach ($line in ($text -split "`n")) {
    if ($line -match '(?i)cursoragent@cursor\.com') {
        continue
    }
    if ($line.Trim() -match '(?i)^Co-authored-by:\s*(Cursor|Grok Build)\b') {
        continue
    }
    $line
}

$clean = ($cleanLines -join "`n").TrimEnd() + "`n"

$msgFile = Join-Path $env:TEMP ('tv-rakyat-commit-msg-{0}.txt' -f [guid]::NewGuid().ToString('N'))
[System.IO.File]::WriteAllText($msgFile, $clean)

$tree = (git rev-parse 'HEAD^{tree}').Trim()
$parent = (git rev-parse 'HEAD^').Trim()
$env:GIT_AUTHOR_NAME = (git log -1 --format='%an').Trim()
$env:GIT_AUTHOR_EMAIL = (git log -1 --format='%ae').Trim()
$env:GIT_AUTHOR_DATE = (git log -1 --format='%aI').Trim()
$env:GIT_COMMITTER_NAME = (git log -1 --format='%cn').Trim()
$env:GIT_COMMITTER_EMAIL = (git log -1 --format='%ce').Trim()

$new = (git -c alias.commit-tree= commit-tree $tree -p $parent -F $msgFile).Trim()
if ($new -notmatch '^[0-9a-f]{40}$') {
    Write-Error "commit-tree failed: $new"
    exit 1
}

git reset --soft $new
Remove-Item -Force $msgFile -ErrorAction SilentlyContinue

Write-Output "Rewrote HEAD to $new (Cursor Co-authored-by removed)."
git cat-file -p HEAD
