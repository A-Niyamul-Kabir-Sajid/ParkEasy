function Audit-File($path) {
    $bytes = [System.IO.File]::ReadAllBytes($path)
    $correct = 0
    $double = 0
    $k = 0
    while ($k -le $bytes.Length - 6) {
        if ($bytes[$k] -eq 0xC3 -and $bytes[$k+1] -eq 0xA0 -and $bytes[$k+2] -eq 0xC2 -and $bytes[$k+3] -eq 0xA7 -and $bytes[$k+4] -eq 0xC2 -and $bytes[$k+5] -eq 0xB3) {
            $double++
            $k += 6
            continue
        }
        $k++
    }
    $k = 0
    while ($k -le $bytes.Length - 3) {
        if ($bytes[$k] -eq 0xE0 -and $bytes[$k+1] -eq 0xA7 -and $bytes[$k+2] -eq 0xB3) {
            $correct++
            $k += 3
            continue
        }
        $k++
    }
    [pscustomobject]@{
        File = $path
        CorrectTaka = $correct
        DoubleEncoded = $double
    }
}

Audit-File 'resources\views\driver\bookings\show.blade.php'
Audit-File 'resources\views\driver\bookings\index.blade.php'
Audit-File 'resources\views\owner\parking-lots\bookings.blade.php'
