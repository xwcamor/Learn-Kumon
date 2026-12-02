@echo off
setlocal EnableExtensions
title Learn Fun - Reparar base de datos

set "ROOT=%~dp0"
cd /d "%ROOT%"

echo.
echo  ============================================
echo       LEARN FUN - REPARAR BASE DE DATOS
echo  ============================================
echo.
echo Este proceso:
echo   1. Crea la base MySQL si aun no existe.
echo   2. Ejecuta las migraciones pendientes.
echo   3. Importa SQLite anterior si hay una importacion pendiente.
echo   4. Ejecuta los seeders de forma segura.
echo   5. Comprueba tablas, columnas y el cuestionario inicial.
echo.
echo No elimina tablas ni utiliza migrate:fresh.
echo.

if not exist "%ROOT%artisan" (
  echo ERROR: No se encuentra artisan. Ejecuta primero INSTALAR.bat.
  goto error
)
if not exist "%ROOT%.env" (
  echo ERROR: No existe .env. Ejecuta primero INSTALAR.bat.
  goto error
)
where php >nul 2>nul
if errorlevel 1 (
  echo ERROR: PHP no aparece en PATH. Abre la terminal de Laragon.
  goto error
)

if not exist "%ROOT%vendor\autoload.php" (
  echo No se encontraron las dependencias PHP. Instalando Composer...
  where composer >nul 2>nul
  if errorlevel 1 (
    echo ERROR: Composer no aparece en PATH.
    goto error
  )
  call composer install --no-interaction --prefer-dist
  if errorlevel 1 goto error
)

echo.
echo [1/5] Creando o verificando la base MySQL...
if not exist "%ROOT%scripts\setup-database.php" (
  echo ERROR: Falta scripts\setup-database.php.
  goto error
)
php "%ROOT%scripts\setup-database.php"
if errorlevel 1 goto error

echo.
echo [2/5] Limpiando configuracion Laravel...
php artisan config:clear
if errorlevel 1 goto error

echo.
echo [3/5] Ejecutando todas las migraciones pendientes...
php artisan migrate --force
if errorlevel 1 goto error

echo.
echo [4/5] Importando SQLite anterior si existe...
php "%ROOT%scripts\import-sqlite.php"
if errorlevel 1 goto error

echo.
echo Ejecutando todos los seeders registrados...
php artisan db:seed --force
if errorlevel 1 goto error

echo.
echo [5/5] Verificando estructura y datos esenciales...
if not exist "%ROOT%scripts\verify-database.php" (
  echo ERROR: Falta scripts\verify-database.php.
  goto error
)
php "%ROOT%scripts\verify-database.php"
if errorlevel 1 goto error

echo.
echo Limpiando rutas y vistas compiladas...
php artisan route:clear
if errorlevel 1 goto error
php artisan view:clear
if errorlevel 1 goto error

echo.
echo  ============================================
echo       BASE DE DATOS VERIFICADA CORRECTAMENTE
echo  ============================================
echo.
echo La estructura y los datos iniciales estan listos.
echo Puedes iniciar con: php artisan serve
echo.
if /i not "%~1"=="/nopause" pause
exit /b 0

:error
echo.
echo  ============================================
echo       NO SE PUDO COMPLETAR LA REPARACION
echo  ============================================
echo.
echo No se borraron tablas existentes.
echo Revisa el primer error mostrado arriba.
echo Comprueba MySQL, las credenciales de .env y las extensiones PDO de PHP.
echo.
if /i not "%~1"=="/nopause" pause
exit /b 1
