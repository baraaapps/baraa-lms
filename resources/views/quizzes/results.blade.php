@extends('layouts.app')

@section('content')
<div class="quiz-results">
    <h1>نتيجة اختبار: {{ $quiz->title }}</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="result-summary {{ $attempt->passed ? 'passed' : 'failed' }}">
        <p class="result-score">درجتك: {{ $attempt->score }}%</p>
        <p class="result-verdict">
            {{ $attempt->passed ? 'مبروك! اجتزت الاختبار.' : 'لم تجتز الاختبار هذه المرة — درجة النجاح ' . $quiz->pass_mark . '%. يمكنك إعادة المحاولة.' }}
        </p>
        <p class="result-date">تاريخ المحاولة: {{ $attempt->created_at->format('Y-m-d H:i') }}</p>
    </div>

    <h2>مراجعة الأسئلة</h2>
    @foreach ($questions as $index => $question)
        <div class="result-question {{ $question->is_correct ? 'correct' : 'wrong' }}">
            <p><strong>سؤال {{ $index + 1 }}:</strong> {{ $question->question }}</p>
            <p>إجابتك: {{ $question->given_answer ?? 'لم تجب' }}</p>
            <p>الإجابة الصحيحة: {{ $question->correct_answer }}</p>
            <p>{{ $question->is_correct ? '✓ إجابة صحيحة' : '✗ إجابة خاطئة' }}</p>
        </div>
    @endforeach

    <div class="result-actions">
        <a href="{{ route('quizzes.show', $quiz->id) }}" class="btn btn-primary">إعادة الاختبار</a>
        <a href="{{ route('learn.show', ['course' => $quiz->course_id]) }}" class="btn btn-outline">العودة إلى الدورة</a>
    </div>
</div>
@endsection
