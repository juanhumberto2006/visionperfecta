@echo off
setlocal
cd /d "%~dp0"
echo === Vision Perfecta: instalacion ===

for %%P in (php composer node npm) do (
  where %%P >nul 2>nul || (
    echo.
    echo FALTA: %%P no esta instalado o no esta en el PATH.
    goto error
  )
)
php -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" || (echo Se necesita PHP 8.2 o superior.& goto error)

if not exist .env (
  copy .env.example .env >nul
  echo Se creo el archivo .env
)

call composer install --no-interaction || goto error
findstr /b "APP_KEY=base64:" .env >nul || php artisan key:generate --force || goto error

echo.
echo Creando tablas. MySQL debe estar encendido (por ejemplo, en XAMPP).
php artisan migrate --force || goto error
php artisan db:seed --force || goto error
if not exist public\storage php artisan storage:link

call npm ci || goto error
call npm run build || goto error

echo.
echo LISTO. Guarda la contrasena del administrador que aparece arriba.
echo Para abrir la tienda ejecuta iniciar.bat
pause
exit /b 0

:error
echo.
echo La instalacion se detuvo. Copia el mensaje de arriba para revisarlo.
pause
exit /b 1
