<?php

namespace Database\Seeders;

use App\Models\GameRoom;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class KahootDemoSeeder extends Seeder
{
    private const QUIZ_TITLES = [
        'ORACLE DATABASE — 20 PREGUNTAS',
        'ALGORITMOS — 20 PREGUNTAS',
        'SISTEMAS OPERATIVOS — 20 PREGUNTAS',
        'FRONTEND DEVELOPER WEB — 20 PREGUNTAS',
        'EVALUACIÓN FINAL INTEGRAL — 4 CURSOS (20 PREGUNTAS)',
        'EXAMEN INTEGRAL — 4 CURSOS (20 PREGUNTAS, NOTA 0 A 20)',
    ];

    public function run(): void
    {
        // created_at is a legacy TIMESTAMP column; query its local-day window consistently.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("SET time_zone = '+00:00'");
        }

        $accountsPath = __DIR__ . '/data/cuentas_demo.json';

        if (! is_file($accountsPath)) {
            throw new RuntimeException(
                'No se encontró database/seeders/data/cuentas_demo.json. ' .
                'El archivo de cuentas integrado en el repositorio no está disponible.'
            );
        }

        $accounts = json_decode(
            (string) file_get_contents($accountsPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $adminData = $accounts['admin'] ?? null;
        $teacherData = $accounts['teacher'] ?? null;
        $studentData = $accounts['students'] ?? null;
        $defaultPassword = (string) ($accounts['default_password'] ?? '');

        if (
            ! is_array($adminData) ||
            ! filter_var($adminData['email'] ?? null, FILTER_VALIDATE_EMAIL) ||
            ! filled($adminData['name'] ?? null) ||
            ! is_array($teacherData) ||
            ! filter_var($teacherData['email'] ?? null, FILTER_VALIDATE_EMAIL) ||
            ! filled($teacherData['name'] ?? null) ||
            strtolower(trim($adminData['email'])) === strtolower(trim($teacherData['email'])) ||
            $defaultPassword === ''
        ) {
            throw new RuntimeException('Las cuentas de administrador, docente o la contraseña inicial del catálogo están incompletas.');
        }

        if (! is_array($studentData) || count($studentData) !== 20) {
            throw new RuntimeException('El catálogo integrado debe contener exactamente 20 cuentas de estudiantes.');
        }

        $courseDefinitions = [
            [
                'key' => 'Oracle Database',
                'title' => self::QUIZ_TITLES[0],
                'description' => 'Banco del curso Oracle Database: 20 preguntas, seis alternativas por pregunta.',
                'file' => 'oracle_database.json',
            ],
            [
                'key' => 'Algoritmos',
                'title' => self::QUIZ_TITLES[1],
                'description' => 'Banco del curso Algoritmos: 20 preguntas, seis alternativas por pregunta.',
                'file' => 'algoritmos.json',
            ],
            [
                'key' => 'Sistemas Operativos',
                'title' => self::QUIZ_TITLES[2],
                'description' => 'Banco del curso Sistemas Operativos: 20 preguntas, seis alternativas por pregunta.',
                'file' => 'sistemas_operativos.json',
            ],
            [
                'key' => 'Frontend Developer Web',
                'title' => self::QUIZ_TITLES[3],
                'description' => 'Banco del curso Frontend Developer Web: 20 preguntas, seis alternativas por pregunta.',
                'file' => 'frontend_developer_web.json',
            ],
        ];

        $courseQuestions = [];
        foreach ($courseDefinitions as $definition) {
            $courseQuestions[$definition['key']] = $this->loadQuestionBank($definition['file'], 20);
        }

        // La evaluación final reutiliza cinco preguntas de cada banco de curso.
        // El examen utiliza exactamente la misma selección: no se crean preguntas nuevas.
        $mixedQuestions = [];
        foreach ($courseDefinitions as $definition) {
            $mixedQuestions = array_merge(
                $mixedQuestions,
                array_slice($courseQuestions[$definition['key']], 0, 5)
            );
        }

        if (count($mixedQuestions) !== 20) {
            throw new RuntimeException('La evaluación integral debe reunir exactamente cinco preguntas de cada curso.');
        }

        $quizDefinitions = [];
        foreach ($courseDefinitions as $definition) {
            $quizDefinitions[] = [
                'title' => $definition['title'],
                'description' => $definition['description'],
                'questions' => $courseQuestions[$definition['key']],
            ];
        }

        $quizDefinitions[] = [
            'title' => self::QUIZ_TITLES[4],
            'description' => 'Evaluación final de 20 preguntas: cinco de Oracle Database, cinco de Algoritmos, cinco de Sistemas Operativos y cinco de Frontend Developer Web. Reutiliza preguntas de los cuatro bancos de curso.',
            'questions' => $mixedQuestions,
        ];

        $quizDefinitions[] = [
            'title' => self::QUIZ_TITLES[5],
            'description' => 'Banco para examen formal de 20 preguntas. Contiene exactamente las mismas preguntas de la Evaluación final integral, sin preguntas adicionales. Al crear la sala, selecciona la modalidad Examen y establece la nota máxima en 20.',
            'questions' => $mixedQuestions,
        ];

        DB::transaction(function () use ($adminData, $teacherData, $studentData, $defaultPassword, $quizDefinitions): void {
            $administrator = User::firstOrCreate(
                ['email' => strtolower(trim($adminData['email']))],
                [
                    'name' => trim($adminData['name']),
                    'password' => Hash::make($defaultPassword),
                ]
            );

            // La cuenta administrativa es independiente del profesor que administra los bancos.
            $administrator->forceFill([
                'name' => trim($adminData['name']),
                'role' => 'admin',
                'student_id' => null,
                'password' => Hash::make($defaultPassword),
            ])->save();

            $teacher = User::firstOrCreate(
                ['email' => strtolower(trim($teacherData['email']))],
                [
                    'name' => trim($teacherData['name']),
                    'password' => Hash::make($defaultPassword),
                ]
            );

            $teacher->forceFill([
                'name' => trim($teacherData['name']),
                'role' => 'teacher',
                'student_id' => null,
                'password' => Hash::make($defaultPassword),
            ])->save();

            // Reservar las cuentas principales para evitar duplicados en el catálogo.
            $seenEmails = [
                strtolower(trim($adminData['email'])) => true,
                strtolower(trim($teacherData['email'])) => true,
            ];
            $seenStudentIds = [];

            foreach ($studentData as $index => $student) {
                $email = strtolower(trim((string) ($student['email'] ?? '')));
                $studentId = trim((string) ($student['student_id'] ?? ''));
                $surnames = trim((string) ($student['surnames'] ?? ''));
                $givenNames = trim((string) ($student['given_names'] ?? ''));

                if (
                    ! filter_var($email, FILTER_VALIDATE_EMAIL) ||
                    $studentId === '' ||
                    ! ctype_digit($studentId) ||
                    $surnames === '' ||
                    $givenNames === ''
                ) {
                    throw new RuntimeException('La cuenta de estudiante ' . ($index + 1) . ' tiene datos incompletos o inválidos.');
                }

                if (isset($seenEmails[$email]) || isset($seenStudentIds[$studentId])) {
                    throw new RuntimeException('El catálogo integrado contiene un correo o ID de estudiante duplicado.');
                }

                $seenEmails[$email] = true;
                $seenStudentIds[$studentId] = true;
                $fullName = $givenNames . ' ' . $surnames;

                // El ID se conserva como texto: no se eliminan ceros iniciales ni se fuerza una longitud de 10 dígitos.
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $fullName,
                        'password' => Hash::make($defaultPassword),
                    ]
                );

                $user->forceFill([
                    'name' => $fullName,
                    // Preserve a teacher promotion made by the administrator.
                    'role' => in_array($user->role, ['admin', 'teacher'], true) ? $user->role : 'student',
                    'student_id' => $studentId,
                    'password' => Hash::make($defaultPassword),
                ])->save();
            }

            // Desactivar la cuenta de demostración antigua, cuyas credenciales eran públicas.
            $legacyAdmin = User::where('email', 'admin@kahoot.local')->first();
            if ($legacyAdmin && $legacyAdmin->id !== $administrator->id && $legacyAdmin->id !== $teacher->id) {
                $legacyAdmin->forceFill([
                    'email' => 'admin-legacy-' . $legacyAdmin->id . '@test.com',
                    'name' => 'CUENTA DE DEMOSTRACIÓN ANTIGUA',
                    'role' => 'student',
                    'student_id' => null,
                    'password' => Hash::make(bin2hex(random_bytes(32))),
                ])->save();
            }

            // Dejar activos solo los seis bancos solicitados. Los cuestionarios antiguos
            // sin salas se eliminan; los que tienen intentos se archivan para conservar resultados.
            $obsoleteQuizzes = Quiz::query()
                ->whereIn('title', self::QUIZ_TITLES)
                ->where('user_id', '!=', $teacher->id)
                ->where('is_shared', false)
                ->get();

            foreach ($obsoleteQuizzes as $obsoleteQuiz) {
                if ($obsoleteQuiz->rooms()->exists()) {
                    $archivedTitle = str_starts_with($obsoleteQuiz->title, '[ARCHIVADO] ')
                        ? $obsoleteQuiz->title
                        : '[ARCHIVADO] ' . $obsoleteQuiz->title;

                    $obsoleteQuiz->update([
                        'title' => mb_substr($archivedTitle, 0, 160),
                        'description' => 'Cuestionario archivado durante la reorganización de bancos. Se conservan sus salas e intentos históricos.',
                        'is_published' => false,
                        'is_template' => false,
                    ]);
                } else {
                    $obsoleteQuiz->delete();
                }
            }

            foreach ($quizDefinitions as $definition) {
                $this->seedQuiz($teacher, $definition);
            }

            $this->seedBaseTemplate($teacher, 'PLANTILLA BASE · QUIZ', 'quiz');
            $this->seedBaseTemplate($teacher, 'PLANTILLA BASE · EXAMEN', 'exam');

            // Recuperar exámenes antiguos creados hoy antes de que existieran los campos de horario.
            // Solo se asigna el intervalo solicitado (desde ahora hasta las 17:00 de Lima)
            // cuando ambas fechas están vacías; los horarios ya configurados nunca se sobrescriben.
            $localNow = now('America/Lima');
            $todayClose = $localNow->copy()->setTime(17, 0);

            if ($localNow->lessThan($todayClose)) {
                $localDayStartUtc = $localNow->copy()->startOfDay()->utc();
                $localDayEndUtc = $localNow->copy()->endOfDay()->utc();

                // Backfill new schedule columns for today's rooms that still have no dates.
                GameRoom::query()
                    ->where('host_id', $teacher->id)
                    ->where('mode', 'exam')
                    ->where('status', '!=', 'finished')
                    ->whereNull('exam_opens_at')
                    ->whereNull('exam_closes_at')
                    ->whereBetween('created_at', [$localDayStartUtc, $localDayEndUtc])
                    ->update([
                        'exam_opens_at' => $localNow->copy()->utc(),
                        'exam_closes_at' => $todayClose->copy()->utc(),
                    ]);

                // DATE_ADD is MySQL-specific; leave this historical repair out of SQLite test databases.
                if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    // Repair the legacy bug: Lima wall-clock values were written as if they were UTC.
                    // A stored 17:00 UTC close actually meant 17:00 in Lima (22:00 UTC).
                    // Move both boundaries five hours forward and reopen only today's affected exam.
                    $legacyLocalClose = $todayClose->format('Y-m-d H:i:s');
    
                    GameRoom::query()
                        ->where('host_id', $teacher->id)
                        ->where('mode', 'exam')
                        ->whereBetween('created_at', [$localDayStartUtc, $localDayEndUtc])
                        ->whereNotNull('exam_opens_at')
                        ->whereNotNull('exam_closes_at')
                        ->where('exam_closes_at', $legacyLocalClose)
                        // Never reopen or shift an exam after any student answer exists.
                        ->whereDoesntHave('answers')
                        ->update([
                            'exam_opens_at' => DB::raw('DATE_ADD(exam_opens_at, INTERVAL 5 HOUR)'),
                            'exam_closes_at' => DB::raw('DATE_ADD(exam_closes_at, INTERVAL 5 HOUR)'),
                            'status' => 'running',
                            'question_phase' => 'question',
                            'question_closed_at' => null,
                        ]);
    
    
                }

                // If the old UTC/Lima mismatch already closed today's room,
                // recover it only when closure was automatic and no answer exists.
                GameRoom::query()
                    ->where('host_id', $teacher->id)
                    ->where('mode', 'exam')
                    ->whereBetween('created_at', [$localDayStartUtc, $localDayEndUtc])
                    ->where('status', 'finished')
                    ->whereNotNull('exam_closes_at')
                    ->whereNotNull('question_closed_at')
                    ->whereColumn('question_closed_at', '>=', 'exam_closes_at')
                    ->whereDoesntHave('answers')
                    ->update([
                        'exam_opens_at' => $localNow->copy()->utc(),
                        'exam_closes_at' => $todayClose->copy()->utc(),
                        'status' => 'running',
                        'question_phase' => 'question',
                        'question_closed_at' => null,
                    ]);
            }
        });
    }


    private function seedBaseTemplate(User $owner, string $title, string $purpose): void
    {
        $template = Quiz::firstOrCreate(
            ['user_id' => $owner->id, 'title' => $title],
            [
                'description' => $purpose === 'exam'
                    ? 'Base editable para preparar una evaluación formal. Agrega tus preguntas, publica el cuestionario y programa el examen con intentos y horario.'
                    : 'Base editable para crear un cuestionario o una partida. Agrega tus preguntas y publica el contenido cuando esté listo.',
                'time_limit_seconds' => 20,
                'randomize_questions' => true,
                'randomize_answers' => true,
                'is_published' => false,
                'is_template' => true,
                'purpose' => $purpose,
                'is_shared' => false,
            ]
        );

        $template->forceFill([
            'description' => $purpose === 'exam'
                ? 'Base editable para preparar una evaluación formal. Agrega preguntas, publica el banco y programa el examen con horario e intentos permitidos.'
                : 'Base editable para crear un cuestionario o una partida. Agrega preguntas y publica el contenido cuando esté listo.',
            'is_published' => false,
            'is_template' => true,
            'purpose' => $purpose,
            'is_shared' => false,
        ])->save();
    }

    private function loadQuestionBank(string $filename, int $expectedCount): array
    {
        $path = __DIR__ . '/data/' . $filename;

        if (! is_file($path)) {
            throw new RuntimeException('No se encontró el banco de preguntas: ' . $path);
        }

        $items = json_decode(
            (string) file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (! is_array($items) || count($items) !== $expectedCount) {
            throw new RuntimeException($filename . ' debe contener exactamente ' . $expectedCount . ' preguntas.');
        }

        foreach ($items as $index => $item) {
            if (
                ! is_array($item) ||
                ! isset($item['c'], $item['q'], $item['a'], $item['k']) ||
                ! is_array($item['a']) ||
                count($item['a']) !== 6 ||
                ! is_int($item['k']) ||
                $item['k'] < 0 ||
                $item['k'] > 5 ||
                count(array_filter($item['a'], static fn ($option): bool => is_string($option) && trim($option) !== '')) !== 6
            ) {
                throw new RuntimeException(
                    'La pregunta ' . ($index + 1) . ' de ' . $filename . ' debe tener seis alternativas válidas y una respuesta correcta.'
                );
            }
        }

        return $items;
    }

    private function seedQuiz(User $owner, array $definition): void
    {
        $quiz = Quiz::firstOrCreate(
            [
                'user_id' => $owner->id,
                'title' => $definition['title'],
            ],
            [
                'description' => $definition['description'],
                'time_limit_seconds' => 20,
                'randomize_questions' => true,
                'randomize_answers' => true,
                'is_published' => true,
                'is_template' => false,
                'purpose' => $definition['title'] === self::QUIZ_TITLES[5] ? 'exam' : 'quiz',
                'is_shared' => true,
            ]
        );

        $quiz->forceFill([
            'description' => $definition['description'],
            'time_limit_seconds' => 20,
            'randomize_questions' => true,
            'randomize_answers' => true,
            'is_published' => true,
            'is_template' => false,
            'purpose' => $definition['title'] === self::QUIZ_TITLES[5] ? 'exam' : 'quiz',
            'is_shared' => true,
        ])->save();

        $existingCount = $quiz->questions()->count();
        if ($existingCount === count($definition['questions'])) {
            // No sobrescribir preguntas editadas ni bancos ya utilizados en salas.
            return;
        }

        if ($quiz->rooms()->exists()) {
            throw new RuntimeException(
                'El cuestionario "' . $quiz->title . '" tiene salas registradas y no contiene 20 preguntas. No se modificó para proteger los intentos.'
            );
        }

        // Si una instalación anterior quedó a medias y no existen salas, se reconstruye solo este banco.
        $quiz->questions()->delete();

        foreach ($definition['questions'] as $index => $item) {
            $question = $quiz->questions()->create([
                'category' => $item['c'],
                'question_text' => $item['q'],
                'question_type' => 'single_choice',
                'explanation' => null,
                'time_limit_seconds' => null,
                'points' => 1000,
                'position' => $index + 1,
            ]);

            foreach ($item['a'] as $optionIndex => $optionText) {
                $question->options()->create([
                    'option_text' => $optionText,
                    'is_correct' => $optionIndex === $item['k'],
                    'position' => $optionIndex + 1,
                ]);
            }
        }
    }
}
