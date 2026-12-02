# Instalación de PlayLab en game_questions

El código actual está en la carpeta principal del repositorio. No existe una subcarpeta `playlab-laravel13`.

## Si ya clonaste el proyecto

Desde Laragon, en `C:\laragon\www\game_questions`:

1. Actualiza primero el repositorio:

```bat
git pull origin main
```

2. Descarga el archivo privado `cuentas_senati.local.json` que se entrega por separado y cópialo en `database/seeders/data/`.
3. Ejecuta:

```bat
INSTALAR.bat
```

El instalador está corregido para Windows: utiliza `CALL` al ejecutar Composer y npm, reutiliza una descarga temporal de Laravel que haya quedado de un intento anterior y copia los archivos del framework que faltan a la raíz. Los archivos propios del proyecto, `.git` y `old/` se conservan. El instalador agrega el archivo privado de cuentas a `.git/info/exclude` para que no pueda subirse por accidente.

## Después de instalar

El instalador configura MySQL, crea `playlab` si no existe, ejecuta migraciones, importa SQLite si existe, crea la cuenta docente y las 20 cuentas de estudiantes, y carga seis cuestionarios de 20 preguntas. Cada estudiante inicia sesión con su correo; su clave inicial es el ID tal como fue proporcionado, incluidos los ceros iniciales. El archivo SQLite original se conserva. En Laragon utiliza por defecto `root` sin contraseña. Si tu MySQL usa otra contraseña, ajusta `DB_PASSWORD` en `.env` y vuelve a ejecutar `INSTALAR.bat`.

Los seis cuestionarios son cuatro bancos de curso (Oracle Database, Algoritmos, Sistemas Operativos y Frontend Developer Web), una evaluación final mixta y un examen integral. La evaluación final y el examen reutilizan las mismas 20 preguntas (cinco por curso); el examen se fuerza a modalidad Examen con nota máxima 20. Los bancos anteriores sin salas se eliminan; los que tengan salas se archivan para conservar los intentos históricos.

Al finalizar, solo ejecuta:

```bat
php artisan serve
```

Para actualizar un proyecto que ya está instalado, ejecuta:

```bat
git pull origin main
php artisan migrate --force
npm run build
php artisan optimize:clear
```

Para compartir por LAN, abre PlayLab en el PC anfitrión mediante su IP local (no `localhost`) y copia el enlace desde la sala.

Consulta `README.md` para la estructura de bancos y la configuración completa. El archivo privado de cuentas no se publica en el repositorio.