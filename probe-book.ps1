$bytes = [System.IO.File]::ReadAllBytes('resources\views\owner\parking-lots\bookings.blade.php')
Write-Host "Total bytes: $($bytes.Length)"

# Find ALL taka-sign patterns
$patterns = @(
    @{Name='correct_e0a7b3'; Bytes=@(0xE0,0xA7,0xB3)},
    @{Name='mojibake_c3a0_c2a7_c2b3'; Bytes=@(0xC3,0xA0,0xC2,0xA7,0xC2,0xB3)},
    @{Name='mojibake_a7b3'; Bytes=@(0xA7,0xB3)},
    @{Name='latin_a7b3_only'; Bytes=@(0xA7)}  # latin-1 would just be single byte 0xA7
)

foreach ($p in $patterns) {
    $name = $p.Name
    $needle = $p.Bytes
    $found = @()
    $k = 0
    while ($k -le $bytes.Length - $needle.Length) {
        $match = $true
        for ($m = 0; $m -lt $needle.Length; $m++) {
            if ($bytes[$k+$m] -ne $needle[$m]) { $match = $false; break }
        }
        if ($match) { $found += $k }
        $k++
    }
    Write-Host "$name : found $($found.Count) at $($found -join ',')"
}

# Show 80 bytes around each correct taka or mojibake
$mojibakeBytes = @(0xC3,0xA0,0xC2,0xA7,0xC2,0xB3)
$k = 0
while ($k -le $bytes.Length - $mojibakeBytes.Length) {
    $match = $true
    for ($m = 0; $m -lt $mojibakeBytes.Length; $m++) {
        if ($bytes[$k+$m] -ne $mojibakeBytes[$m]) { $match = $false; break }
    }
    if ($match) {
        $start = [Math]::Max(0, $k - 40)
        $end = [Math]::Min($bytes.Length - 1, $k + $mojibakeBytes.Length + 10)
        $slice = $bytes[$start..$end]
        $text = [System.Text.Encoding]::UTF8.GetString($slice)
        Write-Host "`n--- mojibake at $k ---"
        Write-Host $text
    }
    $k++
}
