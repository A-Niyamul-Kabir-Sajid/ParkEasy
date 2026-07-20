$ErrorActionPreference = 'Continue'
Set-Location 'D:\Codes\KUET PROJECTS\ParkEasy\ParkEasy'
$env:NO_COLOR = '1'

'Starting test run at ' + (Get-Date -Format 'HH:mm:ss') | Out-File -Encoding utf8 .\public_browse_test.txt

& php artisan test --compact tests/Feature/PublicParkingLotBrowseTest.php 2>&1 | Out-String | Out-File -Encoding utf8 -Append .\public_browse_test.txt

'--- DONE ' + (Get-Date -Format 'HH:mm:ss') + ' ---' | Out-File -Append -Encoding utf8 .\public_browse_test.txt