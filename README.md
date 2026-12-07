# Learn Kumon — Kahoot multijugador

**Este repositorio contiene el código fuente de Learn Kumon directamente en la carpeta principal.** Los archivos antiguos de evaluaciones se conservan en `old/`.

Learn Kumon permite crear cuestionarios, diseñar preguntas, abrir salas públicas o privadas con código de acceso, recibir participantes y competir con cronómetro, puntuación y ranking.

## Vencimiento automático de salas

Las partidas normales se marcan como `expired` cuando una sala de espera supera 2 horas sin actividad del anfitrión ni participantes activos, o cuando una partida en curso acumula 30 minutos sin actividad (con un límite máximo de 12 horas desde el inicio). La actividad del anfitrión y de los participantes mantiene viva la sala. Los exámenes no usan esos límites: se cierran con su fecha y hora `exam_closes_at`. Una sala expirada conserva participantes, respuestas, puntajes y auditoría; nunca se elimina automáticamente.

La tarea `rooms:expire-abandoned` se ejecuta cada 5 minutos. En producción configura una tarea cron de Laravel:

```cron
* * * * * cd /ruta/a/game_questions && php artisan schedule:run >> /dev/null 2>&1
```

En cPanel, configura el mismo comando desde **Cron Jobs**, reemplazando la ruta por la carpeta real de la aplicación. Abrir la lista de salas o una sala antigua también comprueba su vencimiento como respaldo.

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
- Tres perfiles: **Administrador**, **Docente** y **Estudiante**. Durante el registro público, la persona elige directamente entre Docente o Estudiante; la cuenta queda habilitada sin solicitud ni aprobación. El administrador es interno y nunca aparece como opción pública. El estudiante puede crear y editar cuestionarios, practicar, participar en salas y rendir exámenes asignados; no puede crear salas ni programar exámenes.
- Dos plantillas base reales y vacías: **QUIZ** (turquesa) y **EXAMEN** (violeta). Los bancos de `docente@test.com` se muestran aparte como **recursos compartidos de demostración**, no como plantillas.
- Los profesores crean salas y programan exámenes con bancos propios o copias de bancos compartidos de demostración. La plantilla original compartida no se modifica.
- Salas públicas y privadas con interfaz de invitación y enlace directo para compartir.
- Modo examen programable con fecha y hora de apertura y cierre (zona horaria Lima), ingreso con cuenta y avance independiente por estudiante; cada respuesta registrada abre automáticamente su siguiente pregunta. Laravel y MySQL almacenan los instantes en UTC y la interfaz captura/muestra la hora de Lima.
- En el modo examen no hay temporizador ni revelación de respuestas al estilo Kahoot. El profesor permite de 1 a 5 intentos por alumno; cada intento queda separado y el acta, la exportación y el correo conservan automáticamente la **nota más alta**. Al llegar la hora de cierre se bloquean nuevas respuestas; las preguntas sin responder cuentan como pendientes.
- Panel **Exámenes y calificaciones** para monitorear avances, notas provisionales, entregas y resultados finales; exportación CSV y envío de calificaciones por correo al cerrar el examen.
- Modo evaluación configurable por sala: bloqueo de teclado dentro de la página, pantalla completa obligatoria y límite de salidas por participante (1, 2, 3 o 5).
- Registro de salidas y anulación del intento al alcanzar el límite configurado.

## Estructura principal

```text
game_questions/
├── app/                  # Controladores y modelos de Learn Kumon
├── database/
│   ├── migrations/       # Usuarios, preguntas, salas y respuestas
│   └── seeders/          # Catálogo público de cuentas y bancos de seis cuestionarios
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

Las 22 cuentas iniciales están incluidas en `database/seeders/data/cuentas_demo.json`, dentro del propio repositorio. No necesitas descargar ni copiar un archivo adicional.

Abre la terminal de Laragon **como administrador solo si tu instalación lo requiere** y ejecuta:

```bat
INSTALAR.bat
```

El instalador crea una base limpia de Laravel 13 en una carpeta temporal y combina sus archivos de framework con este código, sin sobrescribir las vistas, rutas, estilos, seeders ni controladores de Learn Kumon. El resultado queda en **esta misma carpeta principal**.

Si prefieres hacerlo manualmente, crea una instalación limpia de Laravel 13 en una carpeta temporal y combina sus archivos de framework con este repositorio. No reemplaces los archivos personalizados indicados arriba.

## Base de datos MySQL automática

Learn Kumon utiliza **MySQL como base principal**. El archivo `.env.example` ya contiene la configuración de MySQL para Laragon:

- Host: `127.0.0.1`
- Puerto: `3306`
- Base de datos: `playlab`
- Usuario predeterminado: `root`
- Contraseña predeterminada: vacía (configuración habitual de Laragon)

No tienes que crear la base manualmente. `INSTALAR.bat` llama a `REPARAR_BD.bat`, que crea o verifica la base configurada en `.env` y, tras tu confirmación, ejecuta `php artisan migrate:fresh --database=mysql --seed --force`. Esto elimina todas las tablas y registros anteriores, reconstruye el esquema completo y carga las cuentas, bancos y plantillas iniciales. Las bases SQLite antiguas no se importan; sus archivos se conservan como respaldo.

Si tu instalación de MySQL tiene una contraseña distinta, coloca ese valor en `DB_PASSWORD` dentro de `.env` y ejecuta `REPARAR_BD.bat`. También puedes volver a ejecutar `INSTALAR.bat`; el instalador conserva una `APP_KEY` ya existente. No publiques el archivo `.env`.

El instalador también reconoce un `.env` antiguo configurado con SQLite y lo convierte al perfil MySQL predeterminado de Laragon. Si encuentra `database/database.sqlite`, conserva ese archivo como respaldo, pero no importa sus datos porque el demo siempre se inicializa desde cero.

Abre `http://127.0.0.1:8000`.

## Cuentas iniciales

El catálogo público `database/seeders/data/cuentas_demo.json` crea 22 cuentas iniciales: un administrador, un docente y 20 estudiantes.

| Perfil | Usuario | Clave inicial |
|---|---|---|
| Administrador | `admin@test.com` | `123456789` |
| Docente | `docente@test.com` | `123456789` |
| Estudiantes | `estudiante01@test.com` a `estudiante20@test.com` | `123456789` |

**La cuenta docente de demostración no es administradora.** Los seis bancos compartidos y las dos plantillas base pertenecen a `docente@test.com`; la cuenta administradora es independiente.

Los IDs de estudiante son valores numéricos ficticios de demostración, almacenados como texto en `users.student_id`. Las 20 cuentas ficticias de demostración comienzan como **Estudiante**. Las cuentas creadas mediante el formulario público seleccionan **Docente** o **Estudiante** y reciben ese perfil inmediatamente. El administrador puede corregir perfiles desde **Panel → Usuarios**.

**Advertencia de seguridad:** el repositorio es público y contiene la contraseña inicial común para estas cuentas de demostración. Cualquier persona que conozca los correos del catálogo podrá intentar iniciar sesión. No uses estas credenciales en una instalación pública o con información privada; cambia las contraseñas antes de producción. Al ejecutar `db:seed` o `REPARAR_BD.bat`, el seeder vuelve a establecer la contraseña inicial de las 22 cuentas integradas.

## Reparar o actualizar la base de datos

Cuando falten tablas, columnas o cuestionarios, ejecuta desde Windows/Laragon:

```bat
REPARAR_BD.bat
```

**Este proceso es destructivo:** solicita confirmación y luego ejecuta `php artisan migrate:fresh --database=mysql --seed --force`. Elimina todas las tablas y los datos anteriores de la base configurada, las crea nuevamente y carga los registros iniciales del demo. Cada vez que confirmes, se perderán los usuarios añadidos, cuestionarios, exámenes, salas, intentos, notas y auditoría acumulados desde la última instalación. No importa datos SQLite antiguos.

Para mantener el demo consistente, utiliza `INSTALAR.bat` o `REPARAR_BD.bat`; ambos ejecutan la reconstrucción completa después de pedir confirmación. No ejecutes `migrate:fresh` manualmente contra una base que contenga información que quieras conservar.

Quedan publicados seis **bancos de demostración compartidos**: cuatro bancos de 20 preguntas por curso, una evaluación final mixta y un examen formal. No son plantillas: pertenecen a `docente@test.com`, cuyo perfil es Docente. Además, existen dos plantillas base vacías, una **QUIZ** y otra **EXAMEN**. La evaluación final y el examen integral contienen las mismas 20 preguntas (cinco por curso), con seis alternativas por pregunta. El profesor crea una copia propia del banco compartido antes de programar el examen, establece la nota máxima en **20**, configura la disponibilidad y el número de intentos. Los alumnos ingresan con su cuenta y cada uno avanza de forma independiente al registrar sus respuestas. El modo **Partida** conserva el flujo Kahoot.

## Actualizar una instalación existente sin perder datos

Para recibir cambios de código sin borrar las cuentas, cuestionarios, exámenes, salas, intentos ni calificaciones:

```bat
git pull origin main
ACTUALIZAR.bat
php artisan serve
```

`ACTUALIZAR.bat` sincroniza el nombre Learn Kumon en el archivo `.env`, actualiza dependencias, limpia cachés y compila los recursos web. **No ejecuta migraciones, seeders ni operaciones de borrado de base de datos.** Si una versión futura incorpora migraciones nuevas, ejecútalas de forma no destructiva con `php artisan migrate --force` después de revisar el respaldo.

`INSTALAR.bat` queda reservado para instalaciones nuevas o para reconstruir voluntariamente el demo. Solicita confirmación y ejecuta `migrate:fresh --seed`, por lo que elimina los datos anteriores.

Para compartir una sala en la LAN, abre Learn Kumon en el equipo anfitrión usando su dirección de red (por ejemplo, `http://172.16.20.5:8000`) y pulsa **Copiar enlace** dentro de la sala. El enlace copiado utiliza el origen con el que abriste Learn Kumon; no compartas una dirección `localhost` con otros equipos.

## Crear preguntas con ayuda de IA

Desde el editor de un cuestionario abre **Crear preguntas con IA**. El asistente prepara un prompt según el tema, los subtemas, la cantidad, la dificultad y el tipo de pregunta. Copia ese prompt en ChatGPT, Gemini, Claude u otra IA; luego pega la respuesta JSON en Learn Kumon y pulsa **Importar preguntas**.

No requiere una API key ni llamadas externas desde Learn Kumon. El servidor valida el JSON, el número de alternativas y las respuestas correctas antes de guardar el lote. Acepta entre 1 y 50 preguntas por importación; si la IA devuelve el JSON dentro de un bloque Markdown ```json, también puede reconocerlo. Las preguntas quedan en el banco para que puedas revisarlas y editarlas antes de publicar o iniciar una partida.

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

### Exámenes programados y calificaciones

 Al crear un examen también puedes registrar hasta 200 **correos autorizados** (uno por línea o separados por coma o punto y coma). La persona debe iniciar sesión con exactamente ese correo para abrir el enlace; si la lista se deja vacía, cualquier usuario autenticado que tenga el enlace podrá ingresar. Los correos autorizados se muestran al profesor en el panel de supervisión. Esta lista controla el acceso, pero no envía invitaciones por correo automáticamente: el profesor sigue compartiendo el enlace, y el envío requiere una configuración SMTP y una función de notificación aparte. Al crear una sala en modo **Examen**, configura **Disponible desde**, **Disponible hasta** y **Cantidad de intentos permitidos** (1 a 5). Los campos se capturan y muestran en `America/Lima`; se convierten a UTC y se guardan como `DATETIME` UTC para que el resultado no dependa de la zona horaria configurada en MySQL. Laravel mantiene sus fechas internas en UTC; no se necesita una zona horaria por usuario. Al crear desde una plantilla, la aplicación genera una copia publicada, propiedad de la cuenta que programa el examen y marcada como no plantilla; la plantilla original no se modifica. El acceso rápido **Programar examen integral** preselecciona el banco integral de 20 preguntas y propone abrirlo de inmediato y cerrarlo hoy a las 17:00 (hora de Lima). Antes de la apertura, el alumno no puede iniciar; dentro del intervalo puede ingresar con su cuenta y comenzar su intento individual. No tiene que esperar a otros participantes ni al docente. Si una sala antigua creada hoy por la cuenta docente aún tiene ambas fechas vacías, el instalador le asigna el horario desde el momento de la reparación hasta las 17:00; otros horarios se pueden corregir desde el **Panel de supervisión**, en **Guardar horario**. Desde ese panel también se abre el cuestionario asociado para editar sus preguntas. El banco se bloquea después de la primera respuesta registrada para proteger los intentos; antes de eso, los cambios actualizan el orden de preguntas y alternativas de la sala. Si el horario antiguo quedó mal convertido, el instalador repara automáticamente los exámenes de hoy afectados por el cierre de las 17:00 interpretado como UTC; el docente también puede corregir el horario y reabrir la misma sala desde el panel.

Cada respuesta se guarda en el servidor y el siguiente enunciado aparece automáticamente. No se muestran claves correctas durante el intento y no se aplica bonificación por rapidez. Si el alumno completa todas las preguntas, su intento se entrega; si llega la hora de cierre, el examen deja de aceptar respuestas y las no contestadas se consideran pendientes.

El docente encuentra las evaluaciones en **Panel → Exámenes y calificaciones** o en `/examenes`. Desde allí puede abrir el seguimiento de una evaluación, consultar el avance y las notas provisionales, y abrir el acta de resultados. El acta permite exportar CSV durante o después del examen; el envío de calificaciones por correo se habilita cuando el examen está cerrado. Para enviar correos es necesario configurar SMTP en `.env`.

## Modo evaluación y pantalla completa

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
- Al crear una sala se puede elegir **Partida** (puntos por rapidez) o **Examen** (requiere cuenta de alumno, horario de disponibilidad y calificación sin bonificación por velocidad).
- El examen calcula porcentaje y nota sobre la escala configurada (por ejemplo, 20 o 100). El docente consulta el avance y las notas desde **Exámenes y calificaciones**, descarga CSV y, al cerrar el examen, puede enviar las notas al correo de cada cuenta.
- El envío de correos requiere configurar SMTP en `.env` (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`).

Después de actualizar el repositorio en Laragon, ejecuta `INSTALAR.bat`; confirmando la reconstrucción, se recrean las tablas y se cargan las cuentas integradas y los seis bancos del demo.

La exportación actual es CSV con BOM UTF-8 y separador punto y coma para abrirse directamente en Excel; no requiere instalar un paquete adicional de hojas de cálculo.

## Archivos anteriores

Los archivos `index.html`, `index_v2.html` y `aula_quiz_live_profesional_participantes (1).zip` se movieron a `old/` para conservarlos sin mezclar versiones antiguas con el proyecto actual.

## Importante

El repositorio contiene el código de Learn Kumon, el catálogo público de cuentas iniciales y un instalador que prepara Laravel en esta carpeta. No se suben `vendor/` ni el archivo `.env`. La primera ejecución requiere Composer, MySQL y Node.js.

## Perfil, papelera y auditoría

- Cada cuenta tiene una preferencia de zona horaria para mostrar fechas generales y registros de actividad. La zona horaria oficial de todos los exámenes sigue siendo **America/Lima (UTC−05:00)**; cambiar la preferencia del perfil no modifica la hora de apertura ni de cierre de una evaluación.
- El menú superior agrupa las herramientas en **Gestión** para reducir la cantidad de enlaces visibles. El menú de cuenta contiene el perfil, la actividad personal y el cierre de sesión.
- **Mis salas** permite revisar las partidas y evaluaciones creadas por el profesor. Los administradores pueden consultar las de todos los profesores.
- Los cuestionarios, exámenes y salas se **archivan**, no se eliminan físicamente desde la interfaz. Archivar un examen/sala activa la cierra y la retira de las listas de trabajo; sus participantes, intentos y respuestas permanecen en MySQL. La Papelera permite restaurarla para consultar el historial.
- Para archivar un cuestionario, examen o sala se exige un motivo. Un cuestionario no se puede archivar mientras tenga salas activas. Los bancos compartidos de demostración y las dos plantillas base están protegidos.
- La tabla `audit_logs` conserva actor, acción, elemento, fecha UTC, dirección IP, agente de usuario y motivo. El administrador consulta toda la bitácora; profesores y estudiantes consultan las acciones propias. La interfaz no ofrece edición ni borrado de entradas de auditoría.
- Las acciones auditadas incluyen creación/edición de cuestionarios y preguntas, eliminación de preguntas con motivo, creación y programación de exámenes, exportación y envío de calificaciones, cambios de perfil, archivo y restauración.
- Si una pregunta ya tiene respuestas registradas en una sala, el banco queda protegido para evitar que los resultados históricos cambien.
