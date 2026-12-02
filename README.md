# Learn Fun — Kahoot multijugador

**Este repositorio contiene el código fuente de Learn Fun directamente en la carpeta principal.** Los archivos antiguos de evaluaciones se conservan en `old/`.

Learn Fun permite crear cuestionarios, diseñar preguntas, abrir salas públicas o privadas con código de acceso, recibir participantes y competir con cronómetro, puntuación y ranking.

## Funcionalidades

- Registro, inicio, cierre y recuperación de cuentas.
- Roles de administrador y anfitrión.
- Cuestionarios reutilizables y preguntas con 2 a 6 alternativas.
- Preguntas de selección única, selección múltiple y verdadero/falso.
- Marcado de respuestas correctas y explicación opcional.
- Tiempo global por cuestionario y tiempo individual opcional.
- Salas públicas y privadas con código de seis caracteres, contraseña opcional y límite de participantes.
- Sala de espera, control del anfitrión, revelación de respuestas y podio.
- Una respuesta por participante y pregunta; el servidor calcula tiempo y puntos.
- Mezcla de preguntas y alternativas.
- Sonidos, temporizador, animaciones y confeti con control para silenciar.
- Cuatro bancos por curso: Oracle Database, Algoritmos, Sistemas Operativos y Frontend Developer Web, cada uno con 20 preguntas y seis alternativas.
- Una evaluación final mixta de 20 preguntas, con cinco preguntas tomadas de cada banco de curso.
- Un banco para examen formal de 20 preguntas que reutiliza exactamente las mismas preguntas de la evaluación final; no agrega preguntas nuevas.
- Los cuestionarios propios siguen siendo editables después de publicarse; la plantilla compartida se puede duplicar para personalizarla sin afectar el original.
- Salas públicas y privadas con interfaz de invitación y enlace directo para compartir.
- Modo evaluación configurable por sala: bloqueo de teclado dentro de la página, pantalla completa obligatoria y límite de salidas por participante (1, 2, 3 o 5).
- Registro de salidas y anulación del intento al alcanzar el límite configurado.

## Estructura principal

```text
game_questions/
├── app/                  # Controladores y modelos de Learn Fun
├── database/
│   ├── migrations/       # Usuarios, preguntas, salas y respuestas
│   └── seeders/          # Cuentas locales y bancos de seis cuestionarios
├── resources/
│   ├── css/              # Diseño visual y responsive
│   ├── js/               # Cliente de la partida en vivo
│   └── views/            # Inicio, panel, cuentas, quizzes y salas
├── routes/web.php
├── tests/
├── INSTALAR.bat
├── REPARAR_BD.bat          # Crear BD, migrar, sembrar y verificar
├── scripts/                # Preparacion, importacion y verificacion MySQL
├── README.md
└── old/                  # HTML y ZIP anteriores
```

## Requisitos

- Windows 10/11 y Laragon.
- PHP 8.3 o superior compatible con Laravel 13.
- Composer 2.
- Node.js LTS y npm.
- MySQL 8 o MariaDB compatible.

## Preparar el proyecto en la carpeta principal

Clona el repositorio dentro de Laragon:

```bat
cd C:\laragon\www
git clone https://github.com/xwcamor/game_questions.git
cd game_questions
```

Antes de instalar, descarga el archivo privado de cuentas que se entrega junto con esta versión y cópialo exactamente en `database/seeders/data/cuentas_senati.local.json`. Ese archivo contiene nombres, correos, IDs y claves de acceso; está excluido de Git y no debe publicarse.

Abre la terminal de Laragon **como administrador solo si tu instalación lo requiere** y ejecuta:

```bat
INSTALAR.bat
```

El instalador crea una base limpia de Laravel 13 en una carpeta temporal y combina sus archivos de framework con este código, sin sobrescribir las vistas, rutas, estilos, seeders ni controladores de Learn Fun. El resultado queda en **esta misma carpeta principal**.

Si prefieres hacerlo manualmente, crea una instalación limpia de Laravel 13 en una carpeta temporal y combina sus archivos de framework con este repositorio. No reemplaces los archivos personalizados indicados arriba.

## Base de datos MySQL automática

Learn Fun utiliza **MySQL como base principal**. El archivo `.env.example` ya contiene la configuración de MySQL para Laragon:

- Host: `127.0.0.1`
- Puerto: `3306`
- Base de datos: `playlab`
- Usuario predeterminado: `root`
- Contraseña predeterminada: vacía (configuración habitual de Laragon)

No tienes que crear la base manualmente. `INSTALAR.bat` llama a `REPARAR_BD.bat`, que ejecuta `scripts/setup-database.php`, crea la base configurada en `.env` si falta, ejecuta todas las migraciones pendientes, importa SQLite pendiente, ejecuta `php artisan db:seed --force` y verifica la columna `student_id`, las 21 cuentas, los cuatro bancos por curso, la evaluación final y el examen. El archivo SQLite original se conserva como respaldo.

Si tu instalación de MySQL tiene una contraseña distinta, coloca ese valor en `DB_PASSWORD` dentro de `.env` y ejecuta `REPARAR_BD.bat`. También puedes volver a ejecutar `INSTALAR.bat`; el instalador conserva una `APP_KEY` ya existente. No publiques el archivo `.env`.

El instalador también reconoce el `.env` antiguo que Laravel creó con SQLite y lo convierte al perfil MySQL predeterminado de Laragon. Si encuentra `database/database.sqlite`, importa sus datos de aplicación a MySQL sin borrar el archivo original.

Abre `http://127.0.0.1:8000`.

## Cuentas iniciales

La instalación carga una cuenta administradora del docente y 20 cuentas de estudiantes desde `database/seeders/data/cuentas_senati.local.json`.

- Docente: utiliza el correo y la clave definidos en el archivo privado.
- Estudiantes: ingresan con su correo SENATI; la clave inicial es su ID de estudiante, conservando los ceros iniciales.
- Los IDs se almacenan como texto en `users.student_id`; no se rellenan ni se fuerzan a diez dígitos.

El archivo de cuentas no forma parte del repositorio público. Para cambiar claves después de la instalación, utiliza el flujo de recuperación o actualiza la cuenta desde un proceso administrativo seguro.

## Reparar o actualizar la base de datos

Cuando falten tablas, columnas o cuestionarios, ejecuta desde Windows/Laragon:

```bat
REPARAR_BD.bat
```

El reparador crea la base MySQL si falta, ejecuta `php artisan migrate --force`, importa SQLite pendiente, ejecuta `php artisan db:seed --force` y verifica el resultado. Es seguro volver a ejecutarlo: no utiliza `migrate:fresh` ni elimina tablas. Deja activos los seis bancos solicitados; los cuestionarios antiguos sin salas se eliminan y los que tienen salas se archivan para preservar sus intentos históricos.

También puedes ejecutar los comandos manualmente desde la raíz del proyecto:

```bat
php scripts\setup-database.php
php artisan config:clear
php artisan migrate --force
php scripts\import-sqlite.php
php artisan db:seed --force
php scripts\verify-database.php
```

Quedan publicadas seis plantillas: cuatro bancos de 20 preguntas por curso, una evaluación final mixta y un examen formal. La evaluación y el examen contienen las mismas 20 preguntas (cinco por curso), con seis alternativas por pregunta. Para rendir el último como examen, crea una sala con el modo **Examen** y deja la nota máxima en **20**.

## Actualizar una instalación existente

Después de descargar cambios nuevos desde GitHub, ejecuta desde la raíz del proyecto:

```bat
git pull origin main
php artisan migrate --force
npm run build
php artisan optimize:clear
```

Para compartir una sala en la LAN, abre Learn Fun en el equipo anfitrión usando su dirección de red (por ejemplo, `http://172.16.20.5:8000`) y pulsa **Copiar enlace** dentro de la sala. El enlace copiado utiliza el origen con el que abriste Learn Fun; no compartas una dirección `localhost` con otros equipos.

## Crear preguntas con ayuda de IA

Desde el editor de un cuestionario abre **Crear preguntas con IA**. El asistente prepara un prompt según el tema, los subtemas, la cantidad, la dificultad y el tipo de pregunta. Copia ese prompt en ChatGPT, Gemini, Claude u otra IA; luego pega la respuesta JSON en Learn Fun y pulsa **Importar preguntas**.

No requiere una API key ni llamadas externas desde Learn Fun. El servidor valida el JSON, el número de alternativas y las respuestas correctas antes de guardar el lote. Acepta entre 1 y 50 preguntas por importación; si la IA devuelve el JSON dentro de un bloque Markdown ```json, también puede reconocerlo. Las preguntas quedan en el banco para que puedas revisarlas y editarlas antes de publicar o iniciar una partida.

Estructura de salida solicitada:

```json
{
  "questions": [
    {
      "category": "Redes",
      "question": "¿Qué función cumple DNS?",
      "type": "single_choice",
      "explanation": "DNS traduce nombres de dominio a direcciones IP.",
      "options": [
        {"text": "Traduce nombres de dominio a IP", "correct": true},
        {"text": "Asigna direcciones IP automáticamente", "correct": false},
        {"text": "Cifra los archivos", "correct": false},
        {"text": "Mide la velocidad de red", "correct": false}
      ]
    }
  ]
}
```

## Manual de usuario integrado

El centro de ayuda está disponible desde el icono **? Ayuda** del encabezado y desde la ruta pública `/ayuda`. Incluye diseño adaptable a móviles, índice por temas, búsqueda instantánea (Ctrl+K), guía paso a paso para cuestionarios y salas, recursos multimedia, importación con IA, modo examen, calificaciones, exportación CSV y solución de problemas.

## Flujo de trabajo Git

Este proyecto trabaja directamente sobre la rama `main`. Para actualizar una instalación usa `git pull origin main`. Evita crear ramas de trabajo para este repositorio; publica los cambios directamente en `main` y elimina las ramas auxiliares cuando ya no sean necesarias.

## Editar cuestionarios publicados

Publicar un cuestionario no bloquea su edición: su propietario puede seguir modificando los datos generales y las preguntas desde la biblioteca. La plantilla de demostración compartida está protegida; los anfitriones pueden usar **Crear copia para editar** para obtener una versión propia, inicialmente como borrador. El original permanece intacto.

## Probar los seis cuestionarios

1. Ingresa con la cuenta del docente o con una cuenta de estudiante.
2. Abre **Cuestionarios** y elige uno de los cuatro bancos por curso, la evaluación final o el examen integral.
3. Crea una sala pública o privada y comparte su código de seis caracteres.
4. Abre otro navegador o dispositivo, ingresa a la sala con un nombre y avatar.
5. Desde el anfitrión inicia la partida y responde desde el segundo dispositivo.

La respuesta correcta no se envía al cliente mientras la pregunta está activa. La puntuación se calcula en el servidor: una respuesta correcta puede valer hasta 1,000 puntos según el tiempo restante; una incorrecta o no respondida vale cero.

Si dos participantes terminan con el mismo puntaje, el ranking desempata primero por mayor cantidad de respuestas correctas y luego por menor tiempo acumulado en respuestas correctas.

### Modo evaluación y pantalla completa

Al crear una sala puedes activar el bloqueo de teclado dentro de la página y exigir pantalla completa. El navegador registra salidas de pantalla completa y el servidor guarda el contador por participante. Al alcanzar el límite elegido, el intento se anula y se excluye del ranking.

Estas medidas son controles de supervisión, no un bloqueo absoluto del dispositivo: los navegadores y sistemas operativos reservan atajos como Alt+Tab y Escape. El control de pantalla completa requiere que el participante pulse el botón para activarla y que el navegador permita la solicitud.

## Sincronización de salas

Esta versión utiliza consultas HTTP periódicas con un intervalo variable aproximado de 1,5 a 2,2 segundos para actualizar las salas y distribuir la carga entre los participantes. No es una conexión WebSocket. Para concurrencia alta se recomienda una siguiente etapa con Laravel Reverb y Redis.

## Probar desde celulares en la misma red

En la computadora con Laragon ejecuta:

```bat
php artisan serve --host=0.0.0.0 --port=8000
```

Consulta la IPv4 con `ipconfig` y abre en el celular conectado al mismo Wi-Fi `http://IP-DE-TU-PC:8000`. En producción se necesita HTTPS y un servidor de aplicaciones configurado.

## Multimedia y modalidad de examen

- Cada pregunta admite una imagen JPG/PNG/WebP, un audio MP3/WAV/OGG/M4A/AAC y un video de YouTube con segundo inicial y final opcional.
- Cada cuestionario puede tener una imagen de fondo.
- Los archivos multimedia se guardan en `public/media/questions` y `public/media/backgrounds`; el servidor debe permitir escritura en esas carpetas.
- Al duplicar un cuestionario también se conservan las referencias a sus archivos multimedia.
- Al crear una sala se puede elegir **Partida** (puntos por rapidez) o **Examen** (requiere cuenta de alumno y calificación sin bonificación por velocidad).
- El examen calcula porcentaje y nota sobre la escala configurada (por ejemplo, 20 o 100). Al finalizar, el docente puede consultar el acta, descargar CSV compatible con Excel y enviar las notas al correo de cada cuenta.
- El envío de correos requiere configurar SMTP en `.env` (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`).

Después de actualizar el repositorio en Laragon, conserva el archivo privado `cuentas_senati.local.json` en `database/seeders/data/` y ejecuta `REPARAR_BD.bat` para aplicar migraciones, cargar las cuentas y seis bancos, y comprobar la estructura MySQL.

La exportación actual es CSV con BOM UTF-8 y separador punto y coma para abrirse directamente en Excel; no requiere instalar un paquete adicional de hojas de cálculo.

## Archivos anteriores

Los archivos `index.html`, `index_v2.html` y `aula_quiz_live_profesional_participantes (1).zip` se movieron a `old/` para conservarlos sin mezclar versiones antiguas con el proyecto actual.

## Importante

El repositorio contiene el código de Learn Fun y un instalador que prepara Laravel en esta carpeta. No se suben `vendor/`, credenciales locales, `cuentas_senati.local.json` ni el archivo `.env`. La primera ejecución requiere Composer, MySQL, Node.js y el archivo privado de cuentas.
