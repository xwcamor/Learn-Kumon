<?php

namespace Database\Seeders;

use App\Models\GameAnswer;
use App\Models\GameRoom;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class KahootDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@kahoot.local'],
            ['name' => 'Administrador Kahoot', 'password' => Hash::make('DemoAdmin2026!')]
        );
        $admin->forceFill(['role' => 'admin'])->save();

        $catalogues = [
            [
                'title' => 'Evaluación de Sistemas Operativos',
                'description' => 'Banco de demostración: 40 preguntas con seis alternativas y distractores.',
                'file' => 'sample_questions.json',
                'expected_questions' => 40,
            ],
            [
                'title' => 'Hardware e Instalación de Sistemas Operativos',
                'description' => '20 preguntas sobre componentes de computadora, mantenimiento e instalación de sistemas operativos.',
                'file' => 'sample_questions_2.json',
                'expected_questions' => 20,
            ],
            [
                'title' => 'Sistemas Operativos y Terminal',
                'description' => '20 preguntas sobre administración de sistemas operativos, procesos, terminal y comandos de Windows y Linux.',
                'file' => 'sample_questions_3.json',
                'expected_questions' => 20,
            ],
            [
                'title' => 'Redes, Seguridad y Productividad Digital',
                'description' => '20 preguntas sobre conectividad, servicios de red, ciberseguridad y herramientas de productividad.',
                'file' => 'sample_questions_4.json',
                'expected_questions' => 20,
            ],
            [
                'title' => 'Evaluación integral de TI: Oracle Database, Algoritmos, Sistemas Operativos y Frontend',
                'description' => 'Evaluación de 20 preguntas: cinco por cada curso, con seis alternativas por pregunta.',
                'file' => 'sample_questions_5.json',
                'expected_questions' => 20,
            ],
        ];

        foreach ($catalogues as $catalogue) {
            $quiz = Quiz::firstOrCreate(
                ['user_id' => $admin->id, 'title' => $catalogue['title']],
                [
                    'description' => $catalogue['description'],
                    'time_limit_seconds' => 20,
                    'randomize_questions' => true,
                    'randomize_answers' => true,
                    'is_published' => true,
                    'is_template' => true,
                ]
            );

            // El banco original debía tener 40 preguntas. Algunas instalaciones
            // anteriores recibieron una pregunta 41 adicional. Solo se retira
            // esa pregunta exacta si ninguna respuesta ni partida guardada la usa.
            if ($catalogue['title'] === 'Evaluación de Sistemas Operativos') {
                $extraQuestion = $quiz->questions()
                    ->where('position', 41)
                    ->where('question_text', '¿Qué combinación de teclas se utiliza habitualmente para copiar un elemento en Windows?')
                    ->first();

                if ($extraQuestion) {
                    $hasAnswers = GameAnswer::where('question_id', $extraQuestion->id)->exists();
                    $hasRoomReferences = GameRoom::whereJsonContains('question_order', (int) $extraQuestion->id)->exists();

                    if (! $hasAnswers && ! $hasRoomReferences) {
                        $extraQuestion->delete();
                    }
                }
            }

            // No se reemplazan preguntas que un administrador ya haya editado.
            // Este control es por cuestionario, para que un banco existente no
            // impida cargar los demas bancos.
            if ($quiz->questions()->exists()) {
                continue;
            }

            $filePath = __DIR__ . '/data/' . $catalogue['file'];
            if (!is_file($filePath)) {
                throw new RuntimeException("No se encontró el banco de preguntas: {$filePath}");
            }

            $items = json_decode(
                file_get_contents($filePath),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (count($items) !== $catalogue['expected_questions']) {
                throw new RuntimeException(
                    "El banco {$catalogue['file']} debe contener {$catalogue['expected_questions']} preguntas."
                );
            }

            foreach ($items as $index => $item) {
                if (
                    !isset($item['c'], $item['q'], $item['a'], $item['k']) ||
                    count($item['a']) !== 6 ||
                    !is_int($item['k']) ||
                    $item['k'] < 0 ||
                    $item['k'] > 5
                ) {
                    throw new RuntimeException(
                        "La pregunta " . ($index + 1) . " de {$catalogue['file']} no tiene seis alternativas o una respuesta válida."
                    );
                }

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
}
