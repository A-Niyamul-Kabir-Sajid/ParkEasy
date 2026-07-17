$paths = @(
    'resources\views\driver\bookings\show.blade.php',
    'resources\views\driver\bookings\index.blade.php',
    'resources\views\owner\parking-lots\bookings.blade.php'
)
$sb = New-Object System.Text.StringBuilder
foreach ($p in $paths) {
    $bytes = [System.IO.File]::ReadAllBytes((Resolve-Path $p).Path)
    [void]$sb.Append("--- $p ---`n")
    [void]$sb.Append("Total: $($bytes.Length) bytes`n")
    $cor = 0; $i = 0
    while ($i -lt $bytes.Length - 2) {
        if ($bytes[$i] -eq 0xE0 -and $bytes[$i+1] -eq 0xA7 -and $bytes[$i+2] -eq 0xB3) { $cor++ }
        $i++
    }
    [void]$sb.Append("Correct taka E0 A7 B3 count: $cor`n")
    $j = 0; $encs = 0
    while ($j -lt $bytes.Length - 5) {
        if ($bytes[$j] -eq 0xC3 -and $bytes[$j+1] -eq 0xA0) {
            $hex = ($bytes[$j..($j+5)] | ForEach-Object { $_.ToString('X2') }) -join ' '
            [void]$sb.Append("DOUBLE-ENCODED at offset $j : $hex`n")
            $encs++
        }
        $j++
    }
    [void]$sb.Append("Double-encoded C3 A0 count: $encs`n`n")
}
[System.IO.File]::WriteAllText("audit.txt", $sb.ToString(), [System.Text.Encoding]::UTF8)
Write-Host "audit.txt written"
