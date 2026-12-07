param(
    [Parameter(Mandatory = $true)]
    [string]$EnvPath
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $EnvPath -PathType Leaf)) {
    throw "No existe el archivo .env indicado: $EnvPath"
}

$contents = [System.IO.File]::ReadAllText($EnvPath)
$keys = @('APP_NAME', 'MAIL_FROM_NAME', 'VITE_APP_NAME')

foreach ($key in $keys) {
    $line = $key + '="Learn Kumon"'
    $pattern = '(?m)^' + [System.Text.RegularExpressions.Regex]::Escape($key) + '=.*$'

    if ([System.Text.RegularExpressions.Regex]::IsMatch($contents, $pattern)) {
        $contents = [System.Text.RegularExpressions.Regex]::Replace(
            $contents,
            $pattern,
            [System.Text.RegularExpressions.MatchEvaluator]{ param($match) $line },
            1
        )
    } else {
        if (-not $contents.EndsWith("`n")) {
            $contents += "`r`n"
        }

        $contents += $line + "`r`n"
    }
}

$encoding = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($EnvPath, $contents, $encoding)

Write-Host 'APP_NAME, MAIL_FROM_NAME y VITE_APP_NAME configurados como Learn Kumon.'
