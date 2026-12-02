@echo off
setlocal EnableExtensions
title Learn Fun - Reparar base de datos

set "ROOT=%~dp0"
cd /d "%ROOT%"
set "ACCOUNT_FILE=%ROOT%database\seeders\data\cuentas_senati.local.json"
set "ACCOUNT_ROOT_FILE=%ROOT%cuentas_senati.local.json"

REM Aceptar el JSON descargado junto a los BAT y moverlo a su ubicacion privada.
if not exist "%ACCOUNT_FILE%" if exist "%ACCOUNT_ROOT_FILE%" (
  if not exist "%ROOT%database\seeders\data" mkdir "%ROOT%database\seeders\data"
  move /Y "%ACCOUNT_ROOT_FILE%" "%ACCOUNT_FILE%" >nul
  if errorlevel 1 (
    echo ERROR: No se pudo colocar el archivo privado de cuentas.
    pause
    exit /b 1
  )
)

REM Excluir el archivo local de cuentas del repositorio sin tocar el .gitignore de Laravel.
if exist "%ROOT%.git\info\exclude" (
  findstr /x /c:"/database/seeders/data/cuentas_senati.local.json" "%ROOT%.git\info\exclude" >nul
  if errorlevel 1 echo /database/seeders/data/cuentas_senati.local.json>>"%ROOT%.git\info\exclude"
)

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
echo   5. Deja seis cuestionarios activos, cada uno con 20 preguntas.
echo   6. Verifica las 21 cuentas y las preguntas compartidas del examen.
echo.
echo No utiliza migrate:fresh ni elimina tablas.
echo Los cuestionarios antiguos con salas se archivan para conservar sus intentos.
echo.

if not exist "%ROOT%artisan" (
  echo ERROR: No se encuentra artisan. Ejecuta primero INSTALAR.bat.
  goto error
)
if not exist "%ROOT%.env" (
  echo ERROR: No existe .env. Ejecuta primero INSTALAR.bat.
  goto error
)

if not exist "%ROOT%database\seeders\data\cuentas_senati.local.json" (
  echo ERROR: Falta database\seeders\data\cuentas_senati.local.json.
  echo Descarga el archivo privado de cuentas y colocalo en esa ruta.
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
echo [5/5] Verificando estructura, 21 cuentas y los seis cuestionarios...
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
echo Las 21 cuentas y los seis cuestionarios estan listos.
echo Los bancos de curso tienen 20 preguntas cada uno.
echo La evaluacion final y el examen reutilizan las mismas 20 preguntas.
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
echo No se ejecuto migrate:fresh ni se eliminaron tablas.
echo Las salas historicas se conservan al archivar sus cuestionarios.
echo Revisa el primer error mostrado arriba.
echo Comprueba MySQL, las credenciales de .env y las extensiones PDO de PHP.
echo.
if /i not "%~1"=="/nopause" pause
exit /b 1
