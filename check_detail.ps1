Set-Location "d:\Codes\KUET PROJECTS\ParkEasy\ParkEasy"
$env:NO_COLOR='1'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$out = & php check_detail.php 2>&1 | Out-String
$out | Out-File -FilePath "d:\Codes\KUET PROJECTS\ParkEasy\ParkEasy\detail_check.txt" -Encoding utf8
"--- END $(Get-Date -Format 'HH:mm:ss') ---" | Out-File -FilePath "d:\Codes\KUET PROJECTS\ParkEasy\ParkEasy\detail_check.txt" -Append -Encoding utf8
Write-Output "DONE"
