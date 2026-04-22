# ============================================
# Smart Home IoT — Start All Services (Windows)
# ============================================
# Run: .\start.ps1
# Starts: Laravel API, MQTT Listener, Queue Worker, React Frontend
# Press Ctrl+C in each window to stop
# ============================================

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Starting Smart Home IoT Services" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Start Laravel API server
Write-Host "  [1] Starting Laravel API server (port 8000)..." -ForegroundColor Yellow
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; Write-Host 'Laravel API Server' -ForegroundColor Green; php artisan serve"

Start-Sleep -Seconds 2

# Start MQTT listener
Write-Host "  [2] Starting MQTT listener..." -ForegroundColor Yellow
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; Write-Host 'MQTT Listener' -ForegroundColor Green; php artisan mqtt:listen"

Start-Sleep -Seconds 1

# Start Queue worker
Write-Host "  [3] Starting Queue worker..." -ForegroundColor Yellow
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD'; Write-Host 'Queue Worker' -ForegroundColor Green; php artisan queue:work --queue=detections,notifications,default"

Start-Sleep -Seconds 1

# Start React frontend
Write-Host "  [4] Starting React frontend (port 3000)..." -ForegroundColor Yellow
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$PWD\frontend'; Write-Host 'React Frontend' -ForegroundColor Green; npm run dev"

Write-Host ""
Write-Host "============================================" -ForegroundColor Green
Write-Host "  All services started!" -ForegroundColor Green
Write-Host "============================================" -ForegroundColor Green
Write-Host ""
Write-Host "  Laravel API:  http://localhost:8000" -ForegroundColor Cyan
Write-Host "  React App:    http://localhost:3000" -ForegroundColor Cyan
Write-Host ""
Write-Host "  Close the PowerShell windows to stop services." -ForegroundColor DarkGray
Write-Host ""
