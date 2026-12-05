@extends('layouts.app')

@section('content')
<div class="quiz-page">
    <h1>{{ $quiz->title }}</h1>

    @if ($quiz->description)
        <p class="quiz-description">{{ $quiz->description }}</p>
    @endif

    <div class="quiz-meta">
        <span>عدد الأسئلة: {{ $questions->count() }}</span>
        <span>درجة النجاح: {{ $quiz->pass_mark }}%</span>
        @if ($quiz->time_limit_minutes)
            <span>المدة: {{ $quiz->time_limit_minutes }} دقيقة</span>
        @endif
        @if ($hasPassed)
            <span class="quiz-passed-badge">✓ اجتزت هذا الاختبار سابقاً</span>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if ($attempts->isNotEmpty())
        <div class="quiz-attempts">
            <h2>محاولاتك السابقة ({{ $attempts->count() }})</h2>
            <ul>
                @foreach ($attempts as $attempt)
                    <li>
                        <a href="{{ route('quizzes.results', ['quiz' => $quiz->id, 'attempt' => $attempt->id]) }}">
                            {{ $attempt->created_at->format('Y-m-d H:i') }} — {{ $attempt->score }}%
                            {{ $attempt->passed ? 'ناجح' : 'راسب' }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('quizzes.submit', $quiz->id) }}">
        @csrf

        @foreach ($questions as $index => $question)
            <fieldset class="quiz-question">
                <legend>سؤال {{ $index + 1 }}: {{ $question->question }}</legend>

                @if ($question->type === 'true_false')
                    <label>
                        <input type="radio" name="answers[{{ $question->id }}]" value="صح" required>
                        صح
                    </label>
                    <label>
                        <input type="radio" name="answers[{{ $question->id }}]" value="خطأ" required>
                        خطأ
                    </label>
                @else
                    @foreach (($question->options ?? []) as $option)
                        <label>
                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option }}" required>
                            {{ $option }}
                        </label>
                    @endforeach
                @endif
            </fieldset>
        @endforeach

        <button type="submit" class="btn btn-primary">تسليم الاختبار</button>
    </form>
</div>
@endsection
