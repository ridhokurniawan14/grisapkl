$php = "C:\Users\Grisa app\.config\herd\bin\php84\php.exe"
$app = "C:\Project\grisapkl"
$log = "$app\storage\logs\queue_worker.log"

Set-Location $app

& $php artisan grisa:watchdog
$code = $LASTEXITCODE

$workers = Get-CimInstance Win32_Process -Filter "Name='php.exe'" |
    Where-Object { $_.CommandLine -like '*artisan queue:work*' }

# Worker hang -> matikan, bat otomatis menyalakan yang baru
if ($code -eq 2) {
    $workers | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }
    Add-Content $log "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] WATCHDOG: worker hang dimatikan, bat akan restart"
    exit
}

# Jendela bat tidak ada sama sekali -> jalankan lagi
$bat = Get-CimInstance Win32_Process -Filter "Name='cmd.exe'" |
    Where-Object { $_.CommandLine -like '*start_queue.bat*' }

if (-not $workers -and -not $bat) {
    Start-Process "$app\start_queue.bat"
    Add-Content $log "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] WATCHDOG: start_queue.bat tidak berjalan, dijalankan ulang"
}