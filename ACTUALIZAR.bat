@echo off
rem Safe update helper: never drops, recreates, or seeds the database.
setlocal EnableExtensions
title Learn Kumon - Actualizar sin borrar datos

set "ROOT=%~dp0"
cd /d "%ROOT%"

echo.
echo  ============================================
echo       LEARN KUMON - ACTUALIZAR APLICACION
echo  ============================================
echo.
echo Este proceso actualiza dependencias, nombre y recursos web.
echo No ejecuta migraciones destructivas, migrate:fresh ni seeders.
echo No elimina usuarios, cuestionarios, examenes, salas ni notas.
echo.

if not exist "%ROOT%artisan" (
  echo ERROR: No se encuentra artisan. Ejecuta primero INSTALAR.bat.
  goto error
)
if not exist "%ROOT%.env" (
  echo ERROR: No existe .env. Ejecuta primero INSTALAR.bat.
  goto error
)
if not exist "%ROOT%scripts\set-app-brand.ps1" (
  echo ERROR: Falta scripts\set-app-brand.ps1.
  goto error
)

where powershell >nul 2>nul
if errorlevel 1 (
  echo ERROR: PowerShell no aparece en PATH.
  goto error
)
where php >nul 2>nul
if errorlevel 1 (
  echo ERROR: PHP no aparece en PATH. Abre la terminal de Laragon.
  goto error
)
where composer >nul 2>nul
if errorlevel 1 (
  echo ERROR: Composer no aparece en PATH.
  goto error
)
where npm >nul 2>nul
if errorlevel 1 (
  echo ERROR: npm no aparece en PATH. Instala Node.js LTS.
  goto error
)

echo [1/5] Actualizando la marca Learn Kumon en .env...
powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT%scripts\set-app-brand.ps1" -EnvPath "%ROOT%.env"
if errorlevel 1 goto error

echo.
echo [2/5] Actualizando dependencias PHP...
call composer install --no-interaction --prefer-dist
if errorlevel 1 goto error

echo.
echo [3/5] Limpiando caches de Laravel...
php artisan optimize:clear
if errorlevel 1 goto error

echo.
echo [4/5] Actualizando dependencias web...
call npm install
if errorlevel 1 goto error

echo.
echo [5/5] Compilando recursos web...
call npm run build
if errorlevel 1 goto error

echo.
echo  ============================================
echo       ACTUALIZACION COMPLETADA
echo  ============================================
echo.
echo La base de datos y sus registros no fueron modificados.
echo Inicia o reinicia Laravel con: php artisan serve
echo.
pause
exit /b 0

:error
echo.
echo  ============================================
echo       NO SE COMPLETO LA ACTUALIZACION
echo  ============================================
echo.
echo Revisa el primer error mostrado arriba.
echo Este proceso no ejecuta borrado ni reconstruccion de la base.
pause
exit /b 1
