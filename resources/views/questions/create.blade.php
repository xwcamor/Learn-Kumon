@extends('layouts.app')
@section('title', 'Agregar pregunta | Learn Kumon')
@section('content')
<div class="workspace-page">
    <nav class="workspace-breadcrumb" aria-label="Ruta de navegación">
        <a href="{{ route('dashboard') }}">Panel</a><span>/</span>
        <a href="{{ route('quizzes.index') }}">Cuestionarios</a><span>/</span>
        <a href="{{ route('quizzes.edit', $quiz) }}">{{ $quiz->title }}</a><span>/</span><strong>Nueva pregunta</strong>
    </nav>
    <header class="workspace-heading">
        <div class="workspace-heading-copy">
            <span class="eyebrow">CONTENIDO DEL CUESTIONARIO</span>
            <h1>Nueva pregunta</h1>
            <p>Completa el enunciado, configura las alternativas y marca la respuesta correcta.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('quizzes.edit', $quiz) }}">Volver al cuestionario</a>
    </header>
    <form enctype="multipart/form-data" class="form-card form-wide workspace-question-form" method="POST" action="{{ route('questions.store', $quiz) }}">
        @csrf
        @include('questions._form')
    </form>
</div>
@endsection