# Heladeria - Acceso desde movil
Write-Host "=== Heladeria & Crackies - Acceso Movil ===" -ForegroundColor Cyan
Write-Host ""

# Verificar Apache
$apache = Get-Process -Name httpd -ErrorAction SilentlyContinue
if (-not $apache) {
    Write-Host "Iniciando XAMPP Apache..." -ForegroundColor Yellow
    Start-Process "C:\xampp\apache_start.bat" -WindowStyle Hidden
    Start-Sleep 3
}

# IP local
$ip = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notlike "*Loopback*" -and $_.PrefixOrigin -ne "WellKnown" }).IPAddress | Select-Object -First 1
Write-Host "IP local: http://$ip/sistema-heladeria/" -ForegroundColor Green

Write-Host ""
Write-Host "Elige una opcion:" -ForegroundColor Yellow
Write-Host "  1) localhost.run - Tunel publico HTTPS (recomendado)"
Write-Host "  2) serveo.net    - Alternativa si el primero falla"
Write-Host "  3) IP local SSL  - Usar XAMPP con HTTPS en tu red"
$opcion = Read-Host "Opcion [1-3]"

switch ($opcion) {
    "1" {
        Write-Host ""
        Write-Host "Conectando a localhost.run..." -ForegroundColor Yellow
        Write-Host "Busca la linea: 'your url is: https://....localhost.run'" -ForegroundColor Cyan
        Write-Host "Abre esa URL en Chrome en tu movil y pulsa 'Instalar'" -ForegroundColor Cyan
        Write-Host ""
        ssh -o StrictHostKeyChecking=no -o ServerAliveInterval=30 -R 80:localhost:80 localhost.run
    }
    "2" {
        Write-Host ""
        Write-Host "Conectando a serveo.net..." -ForegroundColor Yellow
        Write-Host "Te aparecera: 'Forwarding HTTP traffic from https://...serveo.net'" -ForegroundColor Cyan
        Write-Host ""
        ssh -o StrictHostKeyChecking=no -o ServerAliveInterval=30 -R 80:localhost:80 serveo.net
    }
    "3" {
        Write-Host ""
        Write-Host "Alternativa SSL local:" -ForegroundColor Yellow
        Write-Host "En tu movil, abre Chrome y ve a:" -ForegroundColor Cyan
        Write-Host "  https://$ip/sistema-heladeria/" -ForegroundColor Green
        Write-Host "Acepta la advertencia de seguridad (certificado auto-firmado)" -ForegroundColor Yellow
        Write-Host "Chrome te permitira instalar la app" -ForegroundColor Yellow
        Write-Host ""
        Write-Host "Asegurate que el firewall permita puerto 443:" -ForegroundColor Yellow
        Write-Host "  netsh advfirewall firewall add rule name='HTTPS' dir=in action=allow protocol=TCP localport=443" -ForegroundColor Gray
        Write-Host ""
        pause
    }
}

pause
