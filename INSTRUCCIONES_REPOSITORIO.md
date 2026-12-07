# Instalación de Learn Kumon en game_questions

El código fuente de Learn Kumon está en la carpeta principal del repositorio y se mantiene directamente en la rama `main`.

## Instalar o actualizar en Laragon

Desde la terminal de Laragon:

```bat
cd C:\laragon\www\game_questions
git pull origin main
INSTALAR.bat
```

El instalador prepara Laravel 13, instala dependencias PHP, genera o conserva la clave de aplicación, configura MySQL, ejecuta las migraciones y carga los datos iniciales. También instala y compila los recursos web con npm.

El catálogo `database/seeders/data/cuentas_demo.json` viene incluido en Git. No necesitas descargar ni copiar archivos de cuentas.

## Cuentas iniciales de demostración

La instalación crea 22 cuentas ficticias: un administrador, un docente y 20 estudiantes. Todos los correos terminan en `@test.com` y comparten temporalmente la contraseña `123456789`.

- Administrador: `admin@test.com`
- Docente: `docente@test.com`
- Estudiantes: `estudiante01@test.com` a `estudiante20@test.com`

Estas credenciales son públicas y solo sirven para pruebas locales. Cámbialas antes de exponer la aplicación en Internet o utilizar datos reales.

## Base de datos

La configuración predeterminada es MySQL de Laragon: host `127.0.0.1`, puerto `3306`, base `playlab`, usuario `root` y contraseña vacía. Ajusta `DB_PASSWORD` en `.env` si tu instalación usa otra contraseña.

`INSTALAR.bat` invoca `REPARAR_BD.bat`. Este proceso solicita confirmación antes de ejecutar `migrate:fresh --seed`, que elimina y reconstruye todas las tablas y los datos de la base configurada. No lo ejecutes en una base que contenga información que quieras conservar. Los archivos SQLite antiguos no se importan automáticamente; consérvalos como respaldo antes de reinstalar.

## Iniciar

Cuando termine la instalación:

```bat
php artisan serve
```

Abre `http://127.0.0.1:8000`.

Para compartir una sala por la red local, inicia el servidor con `php artisan serve --host=0.0.0.0 --port=8000`, consulta la IPv4 del equipo y comparte esa dirección, no `localhost`.

## Actualizar sin borrar datos

En una instalación existente, ejecuta:

```bat
git pull origin main
ACTUALIZAR.bat
```

El actualizador sincroniza la marca, instala dependencias, limpia cachés y compila Vite. No ejecuta `migrate:fresh`, no carga seeders y no modifica las tablas ni los registros.

Usa `INSTALAR.bat` solo para una instalación nueva o para reconstruir voluntariamente el demo; este último proceso elimina y recrea la base de datos después de pedir confirmación.

## Flujo Git

Este proyecto trabaja directamente sobre `main`. Publica los cambios en `main`; no crees ramas de trabajo para este repositorio.

Consulta `README.md` para las funcionalidades, bancos de preguntas, modo examen y configuración detallada.
