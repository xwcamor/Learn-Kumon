<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$envPath = $projectRoot . DIRECTORY_SEPARATOR . '.env';

function envValue(string $contents, string $key, string $default = ''): string
{
    if (!preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $contents, $matches)) {
        return $default;
    }

    $value = trim($matches[1]);
    if (strlen($value) >= 2) {
        $first = $value[0];
        $last = $value[strlen($value) - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            $value = substr($value, 1, -1);
        }
    }

    return $value;
}

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: {$message}" . PHP_EOL);
    exit(1);
}

if (!is_file($envPath)) {
    fail('No existe .env en la raiz del proyecto.');
}

$contents = file_get_contents($envPath);
if ($contents === false) {
    fail('No se pudo leer .env.');
}

$connection = strtolower(envValue($contents, 'DB_CONNECTION', 'mysql'));
if ($connection !== 'mysql') {
    fail("DB_CONNECTION debe ser mysql; se encontro '{$connection}'.");
}

$host = envValue($contents, 'DB_HOST', '127.0.0.1');
$port = envValue($contents, 'DB_PORT', '3306');
$database = envValue($contents, 'DB_DATABASE', 'playlab');
$username = envValue($contents, 'DB_USERNAME', 'root');
$password = envValue($contents, 'DB_PASSWORD', '');

if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    fail('DB_DATABASE contiene caracteres no permitidos.');
}
if (!extension_loaded('pdo_mysql')) {
    fail('La extension pdo_mysql no esta habilitada en PHP.');
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database),
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 8,
        ]
    );
} catch (PDOException $exception) {
    fail('No se pudo conectar con la base MySQL configurada. Detalle: ' . $exception->getMessage());
}

echo "Conexion MySQL: OK ({$database})" . PHP_EOL;

$requiredTables = [
    'users',
    'password_reset_tokens',
    'sessions',
    'cache',
    'cache_locks',
    'jobs',
    'job_batches',
    'failed_jobs',
    'migrations',
    'quizzes',
    'questions',
    'question_options',
    'game_rooms',
    'game_participants',
    'game_answers',
];

$existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$existingLookup = array_fill_keys($existingTables, true);
$missingTables = array_values(array_filter(
    $requiredTables,
    static fn (string $table): bool => !isset($existingLookup[$table])
));

if ($missingTables !== []) {
    fail('Faltan tablas: ' . implode(', ', $missingTables) . '. Revisa si las migraciones base de Laravel estan presentes.');
}

echo 'Tablas principales: ' . count($requiredTables) . '/' . count($requiredTables) . ' encontradas.' . PHP_EOL;

$requiredColumns = [
    'users' => ['role'],
    'quizzes' => ['background_path'],
    'questions' => ['image_path', 'audio_path', 'youtube_video_id', 'youtube_start_seconds', 'youtube_end_seconds'],
    'game_rooms' => ['lock_keyboard', 'require_fullscreen', 'fullscreen_exit_limit', 'mode', 'grade_max'],
    'game_participants' => ['fullscreen_exit_count', 'is_disqualified', 'disqualified_at'],
    'game_answers' => ['selected_option_ids'],
];

$columnCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);

foreach ($requiredColumns as $table => $columns) {
    foreach ($columns as $column) {
        $columnCheck->execute([$table, $column]);
        if ((int) $columnCheck->fetchColumn() !== 1) {
            fail("Falta la columna {$table}.{$column}; hay una migracion pendiente o incompleta.");
        }
    }
}

echo 'Columnas de funcionalidades actuales: OK.' . PHP_EOL;

$quizTitle = 'Evaluación integral de TI: Oracle Database, Algoritmos, Sistemas Operativos y Frontend';
$quizQuery = $pdo->prepare('SELECT id FROM quizzes WHERE title = ? LIMIT 1');
$quizQuery->execute([$quizTitle]);
$quizId = $quizQuery->fetchColumn();

if (!$quizId) {
    fail('No se encontro el cuestionario inicial de los cuatro cursos. Comprueba que DatabaseSeeder ejecute KahootDemoSeeder.');
}

$questionQuery = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
$questionQuery->execute([(int) $quizId]);
$questionCount = (int) $questionQuery->fetchColumn();

if ($questionCount !== 20) {
    fail("El cuestionario integral tiene {$questionCount} preguntas; se esperaban 20.");
}

$invalidQuery = $pdo->prepare(
    'SELECT COUNT(*)
     FROM questions q
     WHERE q.quiz_id = ?
       AND (
           (SELECT COUNT(*) FROM question_options o WHERE o.question_id = q.id) <> 6
           OR
           (SELECT COUNT(*) FROM question_options o WHERE o.question_id = q.id AND o.is_correct = 1) <> 1
       )'
);
$invalidQuery->execute([(int) $quizId]);
$invalidQuestions = (int) $invalidQuery->fetchColumn();

if ($invalidQuestions > 0) {
    fail("Hay {$invalidQuestions} preguntas del cuestionario integral sin seis alternativas o sin una unica respuesta correcta.");
}

$quizCount = (int) $pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn();
$allQuestions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

echo "Cuestionario integral: {$questionCount}/20 preguntas, seis alternativas y una respuesta correcta por pregunta." . PHP_EOL;
echo "Datos actuales: {$userCount} usuario(s), {$quizCount} cuestionario(s), {$allQuestions} pregunta(s)." . PHP_EOL;
echo 'VERIFICACION FINAL: CORRECTA.' . PHP_EOL;
