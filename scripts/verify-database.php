<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$envPath = $projectRoot . DIRECTORY_SEPARATOR . '.env';
$accountsPath = $projectRoot . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'cuentas_demo.json';

function envValue(string $contents, string $key, string $default = ''): string
{
    if (! preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $contents, $matches)) {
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
    fwrite(STDERR, 'ERROR: ' . $message . PHP_EOL);
    exit(1);
}

if (! is_file($envPath)) {
    fail('No existe .env en la raiz del proyecto.');
}

$contents = file_get_contents($envPath);
if ($contents === false) {
    fail('No se pudo leer .env.');
}

if (! is_file($accountsPath)) {
    fail('Falta database/seeders/data/cuentas_demo.json. No se pueden verificar las cuentas solicitadas.');
}

$accounts = json_decode((string) file_get_contents($accountsPath), true, 512, JSON_THROW_ON_ERROR);
$adminData = $accounts['admin'] ?? [];
$teacherData = $accounts['teacher'] ?? [];
$students = $accounts['students'] ?? [];
$defaultPassword = (string) ($accounts['default_password'] ?? '');

if (
    ! is_array($students) || count($students) !== 20 ||
    ! filter_var($adminData['email'] ?? null, FILTER_VALIDATE_EMAIL) ||
    ! filter_var($teacherData['email'] ?? null, FILTER_VALIDATE_EMAIL) ||
    $defaultPassword === ''
) {
    fail('El catálogo integrado debe incluir administrador, docente, contraseña inicial y exactamente 20 estudiantes.');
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

if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    fail('DB_DATABASE contiene caracteres no permitidos.');
}
if (! extension_loaded('pdo_mysql')) {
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
    'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
    'jobs', 'job_batches', 'failed_jobs', 'migrations', 'quizzes',
    'questions', 'question_options', 'game_rooms', 'game_participants', 'game_answers', 'exam_invitations', 'audit_logs',
];

$existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$existingLookup = array_fill_keys($existingTables, true);
$missingTables = array_values(array_filter(
    $requiredTables,
    static fn (string $table): bool => ! isset($existingLookup[$table])
));

if ($missingTables !== []) {
    fail('Faltan tablas: ' . implode(', ', $missingTables) . '. Revisa las migraciones.');
}

echo 'Tablas principales: ' . count($requiredTables) . '/' . count($requiredTables) . ' encontradas.' . PHP_EOL;

$requiredColumns = [
    'users' => ['role', 'student_id', 'timezone'],
    'quizzes' => ['background_path', 'purpose', 'is_shared', 'archived_at'],
    'questions' => ['image_path', 'audio_path', 'youtube_video_id', 'youtube_start_seconds', 'youtube_end_seconds'],
    'game_rooms' => ['lock_keyboard', 'require_fullscreen', 'fullscreen_exit_limit', 'mode', 'grade_max', 'exam_opens_at', 'exam_closes_at', 'exam_attempt_limit', 'archived_at'],
    'game_participants' => ['fullscreen_exit_count', 'is_disqualified', 'disqualified_at', 'exam_started_at', 'exam_current_index', 'exam_submitted_at', 'attempt_number'],
    'game_answers' => ['selected_option_ids'],
    'exam_invitations' => ['game_room_id', 'invited_by', 'email'],
    'audit_logs' => ['actor_user_id', 'action', 'subject_type', 'subject_id', 'subject_name', 'reason', 'created_at'],
];

$columnCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);

foreach ($requiredColumns as $table => $columns) {
    foreach ($columns as $column) {
        $columnCheck->execute([$table, $column]);
        if ((int) $columnCheck->fetchColumn() !== 1) {
            fail("Falta la columna {$table}.{$column}; hay una migracion pendiente.");
        }
    }
}

echo 'Columnas de funcionalidades actuales: OK.' . PHP_EOL;

$adminEmail = strtolower(trim((string) ($adminData['email'] ?? '')));
$teacherEmail = strtolower(trim((string) ($teacherData['email'] ?? '')));
$accountQuery = $pdo->prepare('SELECT id, role, password FROM users WHERE email = ? LIMIT 1');

$accountQuery->execute([$adminEmail]);
$administrator = $accountQuery->fetch();
if (! $administrator || $administrator['role'] !== 'admin' || ! password_verify($defaultPassword, $administrator['password'])) {
    fail('No se encontro admin@test.com con rol admin y la contraseña inicial configurada.');
}

$accountQuery->execute([$teacherEmail]);
$teacher = $accountQuery->fetch();
if (! $teacher || $teacher['role'] !== 'teacher' || ! password_verify($defaultPassword, $teacher['password'])) {
    fail('No se encontro la cuenta docente demo con rol teacher y la contraseña inicial configurada.');
}

$studentQuery = $pdo->prepare('SELECT student_id, password FROM users WHERE email = ? LIMIT 1');
foreach ($students as $index => $student) {
    $email = strtolower(trim((string) ($student['email'] ?? '')));
    $studentId = (string) ($student['student_id'] ?? '');
    $studentQuery->execute([$email]);
    $storedStudent = $studentQuery->fetch();

    if (
        ! $storedStudent ||
        (string) $storedStudent['student_id'] !== $studentId ||
        ! password_verify($defaultPassword, $storedStudent['password'])
    ) {
        fail('No se encontro la cuenta ' . ($index + 1) . ', su ID no coincide o su contraseña inicial no es correcta.');
    }
}

echo 'Cuentas iniciales verificadas: 1 administrador, 1 docente y 20 estudiantes con la contraseña común.' . PHP_EOL;

$quizTitles = [
    'ORACLE DATABASE — 20 PREGUNTAS',
    'ALGORITMOS — 20 PREGUNTAS',
    'SISTEMAS OPERATIVOS — 20 PREGUNTAS',
    'FRONTEND DEVELOPER WEB — 20 PREGUNTAS',
    'EVALUACIÓN FINAL INTEGRAL — 4 CURSOS (20 PREGUNTAS)',
    'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)',
];

$quizLookup = $pdo->prepare('SELECT id FROM quizzes WHERE user_id = ? AND title = ? LIMIT 1');
$quizMetaLookup = $pdo->prepare('SELECT is_published, is_template, is_shared, purpose FROM quizzes WHERE id = ? LIMIT 1');
$questionCountQuery = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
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

$quizIds = [];
foreach ($quizTitles as $title) {
    $quizLookup->execute([(int) $teacher['id'], $title]);
    $quizId = $quizLookup->fetchColumn();

    if (! $quizId) {
        fail('No se encontro el cuestionario: ' . $title);
    }

    $questionCountQuery->execute([(int) $quizId]);
    $count = (int) $questionCountQuery->fetchColumn();
    if ($count !== 20) {
        fail($title . ' tiene ' . $count . ' preguntas; se esperaban 20.');
    }

    $invalidQuery->execute([(int) $quizId]);
    $invalidQuestions = (int) $invalidQuery->fetchColumn();
    if ($invalidQuestions > 0) {
        fail($title . ' contiene preguntas sin seis alternativas o sin una unica respuesta correcta.');
    }

    $quizMetaLookup->execute([(int) $quizId]);
    $quizMeta = $quizMetaLookup->fetch();
    $expectedPurpose = $title === $quizTitles[5] ? 'exam' : 'quiz';

    if (
        ! $quizMeta
        || (int) $quizMeta['is_published'] !== 1
        || (int) $quizMeta['is_template'] !== 0
        || (int) $quizMeta['is_shared'] !== 1
        || $quizMeta['purpose'] !== $expectedPurpose
    ) {
        fail($title . ' debe estar publicado como banco compartido de demostración (' . $expectedPurpose . ').');
    }

    $quizIds[$title] = (int) $quizId;
    echo $title . ': 20 preguntas, seis alternativas y banco compartido ' . strtoupper($expectedPurpose) . '.' . PHP_EOL;
}

$categoryCounts = $pdo->prepare(
    'SELECT q.category, COUNT(*) AS total
     FROM questions q
     WHERE q.quiz_id = ?
     GROUP BY q.category'
);
$categoryCounts->execute([$quizIds[$quizTitles[4]]]);
$categories = [];
foreach ($categoryCounts->fetchAll() as $row) {
    $categories[$row['category']] = (int) $row['total'];
}

$expectedCategories = [
    'Oracle Database' => 5,
    'Algoritmos' => 5,
    'Sistemas Operativos' => 5,
    'Frontend Developer Web' => 5,
];

foreach ($expectedCategories as $category => $expected) {
    if (($categories[$category] ?? 0) !== $expected) {
        fail('La evaluación final debe contener cinco preguntas de ' . $category . '.');
    }
}

$questionsByPosition = static function (PDO $pdo, int $quizId): array {
    $statement = $pdo->prepare('SELECT question_text FROM questions WHERE quiz_id = ? ORDER BY position ASC');
    $statement->execute([$quizId]);
    return $statement->fetchAll(PDO::FETCH_COLUMN);
};

$finalQuestions = $questionsByPosition($pdo, $quizIds[$quizTitles[4]]);
$examQuestions = $questionsByPosition($pdo, $quizIds[$quizTitles[5]]);

if ($finalQuestions !== $examQuestions) {
    fail('El cuestionario final y el examen deben contener exactamente las mismas 20 preguntas y en el mismo orden.');
}

$templateRows = $pdo->query(
    "SELECT purpose, COUNT(*) AS total FROM quizzes WHERE is_template = 1 AND is_shared = 0 GROUP BY purpose"
)->fetchAll();
$templateCounts = [];
foreach ($templateRows as $row) {
    $templateCounts[$row['purpose']] = (int) $row['total'];
}
if (($templateCounts['quiz'] ?? 0) < 1 || ($templateCounts['exam'] ?? 0) < 1) {
    fail('Deben existir dos plantillas base: una QUIZ y una EXAMEN.');
}
echo 'Plantillas base: QUIZ y EXAMEN verificadas.' . PHP_EOL;

$quizCount = (int) $pdo->query('SELECT COUNT(*) FROM quizzes WHERE is_published = 1')->fetchColumn();
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$allQuestions = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();

echo 'Evaluación final y examen: las mismas 20 preguntas (cinco por curso).' . PHP_EOL;
echo "Datos actuales: {$userCount} usuario(s), {$quizCount} cuestionario(s) publicados, {$allQuestions} pregunta(s)." . PHP_EOL;
echo 'VERIFICACION FINAL: CORRECTA.' . PHP_EOL;
