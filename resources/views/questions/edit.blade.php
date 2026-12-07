@extends('layouts.app')
@section('title', 'Editar pregunta | Learn Kumon')
@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span>
        <a href="{{ route('quizzes.index') }}">Cuestionarios</a><span>/</span>
        <a href="{{ route('quizzes.edit', $question->quiz) }}">{{ $question->quiz->title }}</a><span>/</span><strong>Editar pregunta</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">CONTENIDO DEL CUESTIONARIO</span>
            <h1>Editar pregunta</h1>
            <p>Actualiza el enunciado, las alternativas y la respuesta correcta.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('quizzes.edit', $question->quiz) }}">Volver al cuestionario</a>
    </header>
    <form enctype="multipart/form-data" class="form-card form-wide workspace-question-form" method="POST" action="{{ route('questions.update', $question) }}">
        @csrf
        @method('PUT')
        @include('questions._form', ['quiz' => $question->quiz])
    </form>
</div>
@endsection