<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamResultController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn()=>view('home'))->name('home');
Route::view('/ayuda', 'help.index')->name('help');
Route::get('/salas-publicas',[RoomController::class,'index'])->name('rooms.index');
Route::get('/salas', function (Request $request) {
    $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
    return redirect()->route('rooms.show', strtoupper($data['code']));
})->name('rooms.lookup');
Route::post('/salas/unirse',[RoomController::class,'join'])->middleware('throttle:1200,1')->name('rooms.join');
Route::get('/salas/{code}',[RoomController::class,'show'])->where('code','[A-Za-z0-9]{6}')->name('rooms.show');
Route::get('/salas/{code}/estado',[RoomController::class,'state'])->middleware('throttle:12000,1')->name('rooms.state');
Route::post('/salas/{code}/responder',[RoomController::class,'answer'])->middleware('throttle:1500,1')->name('rooms.answer');
Route::post('/salas/{code}/salida-pantalla',[RoomController::class,'recordFullscreenExit'])->middleware('throttle:600,1')->name('rooms.fullscreen-exit');

Route::middleware('guest')->group(function(){
    Route::get('/ingresar',[AuthController::class,'loginForm'])->name('login');
    Route::post('/ingresar',[AuthController::class,'login'])->middleware('throttle:8,1');
    Route::get('/registro',[AuthController::class,'registerForm'])->name('register');
    Route::post('/registro',[AuthController::class,'register'])->middleware('throttle:5,1');
    Route::get('/recuperar-contrasena',[AuthController::class,'forgotForm'])->name('password.request');
    Route::post('/recuperar-contrasena',[AuthController::class,'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}',[AuthController::class,'resetForm'])->name('password.reset');
    Route::post('/restablecer-contrasena',[AuthController::class,'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function(){
    Route::get('/perfil',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/perfil',[ProfileController::class,'update'])->name('profile.update');
    Route::get('/auditoria',[AuditController::class,'index'])->name('audit.index');
    Route::get('/papelera',[ArchiveController::class,'index'])->name('archive.index');
    Route::post('/cuestionarios/{quiz}/archivar',[ArchiveController::class,'archiveQuiz'])->name('archive.quiz');
    Route::post('/cuestionarios/{quiz}/restaurar',[ArchiveController::class,'restoreQuiz'])->name('archive.quiz.restore');
    Route::post('/salas/{code}/archivar',[ArchiveController::class,'archiveRoom'])->name('archive.room');
    Route::post('/salas/{code}/restaurar',[ArchiveController::class,'restoreRoom'])->name('archive.room.restore');
    Route::post('/salir',[AuthController::class,'logout'])->name('logout');
    Route::get('/panel',DashboardController::class)->name('dashboard');
    Route::get('/usuarios',[UserManagementController::class,'index'])->name('users.index');
    Route::patch('/usuarios/{user}/perfil',[UserManagementController::class,'updateRole'])->name('users.role');
    Route::get('/examenes',[ExamResultController::class,'index'])->name('exams.index');
    Route::get('/examenes/{code}/resultados',[ExamResultController::class,'results'])->name('exams.results');
    Route::post('/examenes/{code}/programacion',[ExamResultController::class,'updateSchedule'])->name('exams.schedule');
    Route::get('/examenes/{code}/exportar',[ExamResultController::class,'export'])->name('exams.export');
    Route::post('/examenes/{code}/enviar-notas',[ExamResultController::class,'emailGrades'])->name('exams.email-grades');
    Route::get('/cuestionarios',[QuizController::class,'index'])->name('quizzes.index');
    Route::get('/cuestionarios/crear',[QuizController::class,'create'])->name('quizzes.create');
    Route::post('/cuestionarios',[QuizController::class,'store'])->name('quizzes.store');
    Route::post('/cuestionarios/{quiz}/duplicar',[QuizController::class,'duplicate'])->name('quizzes.duplicate');
    Route::get('/cuestionarios/{quiz}/editar',[QuizController::class,'edit'])->name('quizzes.edit');
    Route::put('/cuestionarios/{quiz}',[QuizController::class,'update'])->name('quizzes.update');
    Route::delete('/cuestionarios/{quiz}',[QuizController::class,'destroy'])->name('quizzes.destroy');
    Route::get('/cuestionarios/{quiz}/preguntas/crear',[QuestionController::class,'create'])->name('questions.create');
    Route::post('/cuestionarios/{quiz}/preguntas',[QuestionController::class,'store'])->name('questions.store');
    Route::post('/cuestionarios/{quiz}/preguntas/importar-ia',[QuestionController::class,'importAi'])->middleware('throttle:10,1')->name('questions.import-ai');
    Route::delete('/cuestionarios/{quiz}/preguntas',[QuestionController::class,'bulkDestroy'])->name('questions.bulk-destroy');
    Route::get('/preguntas/{question}/editar',[QuestionController::class,'edit'])->name('questions.edit');
    Route::put('/preguntas/{question}',[QuestionController::class,'update'])->name('questions.update');
    Route::delete('/preguntas/{question}',[QuestionController::class,'destroy'])->name('questions.destroy');
    Route::get('/mis-salas',[RoomController::class,'manage'])->name('rooms.manage');
    Route::get('/salas/crear',[RoomController::class,'create'])->name('rooms.create');
    Route::post('/salas',[RoomController::class,'store'])->name('rooms.store');
    Route::post('/salas/{code}/iniciar',[RoomController::class,'start'])->name('rooms.start');
    Route::post('/salas/{code}/revelar',[RoomController::class,'reveal'])->name('rooms.reveal');
    Route::post('/salas/{code}/siguiente',[RoomController::class,'next'])->name('rooms.next');
    Route::post('/salas/{code}/finalizar',[RoomController::class,'finish'])->name('rooms.finish');
});
