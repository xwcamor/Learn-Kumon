@echo off
rem Enforce Windows CMD-compatible line endings via .gitattributes.
setlocal EnableExtensions
title Learn Kumon - Reconstruir base de datos demo

set "ROOT=%~dp0"
set "DB_NAME="
cd /d "%ROOT%"

echo.
echo  ============================================
echo       LEARN KUMON - RECONSTRUIR DEMO
echo  ============================================
echo.
echo ATENCION: ESTE PROCESO ELIMINA TODAS LAS TABLAS
echo Y TODOS LOS DATOS DE LA BASE MYSQL CONFIGURADA.
echo.
echo Se perderan usuarios registrados, cuestionarios,
echo preguntas creadas, examenes, salas, intentos,
echo calificaciones, papelera y registros de auditoria.
echo Luego se crearan las tablas y se cargaran los datos
echo iniciales del demo.
echo.

if not exist "%ROOT%artisan" (
  echo ERROR: No se encuentra artisan. Ejecuta primero INSTALAR.bat.
  goto error
)
if not exist "%ROOT%.env" (
  echo ERROR: No existe .env. Ejecuta primero INSTALAR.bat.
  goto error
)

echo.
echo Sincronizando el nombre de Learn Kumon en la configuracion...
where powershell >nul 2>nul
if errorlevel 1 (
  echo ERROR: PowerShell no esta disponible para actualizar el nombre de la aplicacion.
  goto error
)
powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT%scripts\set-app-brand.ps1" -EnvPath "%ROOT%.env"
if errorlevel 1 goto error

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
echo [1/4] Creando o verificando la base MySQL...
if not exist "%ROOT%scripts\setup-database.php" (
  echo ERROR: Falta scripts\setup-database.php.
  goto error
)
php "%ROOT%scripts\setup-database.php"
if errorlevel 1 goto error

echo.
echo [2/4] Limpiando configuracion y comprobando entorno...
php artisan config:clear
if errorlevel 1 goto error

findstr /I /R /C:"^APP_ENV=production$" /C:"^APP_ENV=prod$" "%ROOT%.env" >nul
if not errorlevel 1 (
  echo ERROR: El reinicio destructivo esta bloqueado cuando APP_ENV es production.
  echo Cambia a un entorno local de demo solo si realmente deseas borrar esa base.
  goto error
)

for /f "tokens=1,* delims==" %%A in ('findstr /B /I "DB_DATABASE=" "%ROOT%.env"') do set "DB_NAME=%%B"
if not defined DB_NAME set "DB_NAME=(no identificado)"

echo.
echo Base MySQL que se reconstruira: %DB_NAME%
echo Entorno: local/demo
echo.
choice /C SN /N /M "Presiona S para eliminar y recrear todas las tablas, o N para cancelar: "
if errorlevel 2 goto cancelled

echo.
echo [3/4] Eliminando las tablas y ejecutando todas las migraciones...
php artisan migrate:fresh --database=mysql --seed --force
if errorlevel 1 goto error

echo.
echo [4/4] Verificando estructura, cuentas, bancos, plantillas y examenes...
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
echo       DEMO RECONSTRUIDO CORRECTAMENTE
echo  ============================================
echo.
echo Se eliminaron los datos anteriores y se recrearon todas las tablas.
echo Las 22 cuentas iniciales y los seis bancos compartidos fueron verificados.
echo Las plantillas QUIZ y EXAMEN estan disponibles.
echo La tabla audit_logs esta creada y lista para registrar nuevas acciones.
echo Puedes iniciar con: php artisan serve
echo.
if /i not "%~1"=="/nopause" pause
exit /b 0

:cancelled
echo.
echo Reinicio cancelado. No se eliminaron ni modificaron las tablas existentes.
if /i not "%~1"=="/nopause" pause
exit /b 2

:error
echo.
echo  ============================================
echo       NO SE PUDO RECONSTRUIR EL DEMO
echo  ============================================
echo.
echo Revisa el primer error mostrado arriba.
echo No ejecutes el proceso contra una base con datos que necesites conservar.
echo.
if /i not "%~1"=="/nopause" pause
exit /b 1
