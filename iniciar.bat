@echo off
cd /d "%~dp0"
if not exist vendor (
  echo Primero ejecuta instalar.bat
  pause
  exit /b 1
)
echo Tienda: http://localhost:8000    Panel: http://localhost:8000/admin
echo Para apagarla, cierra esta ventana o presiona Ctrl+C.
start "" http://localhost:8000
php artisan serve
