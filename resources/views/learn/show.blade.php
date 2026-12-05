@extends('layouts.app')

@section('content')
<div class="learn-page">
    <div class="learn-header">
        <a href="{{ route('learn.show', ['course' => $course->id]) }}">{{ $course->title }}</a>
        <h1>{{ $lesson->title }}</h1>
        <div class="learn-progress">
            <span>تقدمك في الدورة: {{ $progressPercent }}%</span>
            <div class="progress-bar" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-fill" style="width: {{ $progressPercent }}%"></div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="learn-layout">
        <main class="learn-main">
            <div class="lesson-content">
                @if ($lesson->type === 'video')
                    <video controls preload="metadata" src="{{ $lesson->content }}" class="lesson-video">
                        متصفحك لا يدعم تشغيل الفيديو.
                    </video>
                @elseif ($lesson->type === 'attachment')
                    <div class="lesson-attachment">
                        <p>هذا الدرس ملف مرفق للتحميل:</p>
                        <a href="{{ $lesson->content }}" download class="btn btn-primary">تحميل المرفق</a>
                    </div>
                @else
                    <div class="lesson-text">{!! nl2br(e($lesson->content ?? '')) !!}</div>
                @endif
            </div>

            <div class="lesson-actions">
                @if (! $isComplete)
                    <form method="POST" action="{{ route('learn.complete', $lesson->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">إكمال الدرس والمتابعة</button>
                    </form>
                @else
                    <span class="lesson-done">✓ أكملت هذا الدرس</span>
                @endif

                @if ($lesson->quiz)
                    <a href="{{ route('quizzes.show', $lesson->quiz->id) }}" class="btn btn-secondary">
                        اختبار: {{ $lesson->quiz->title }}
                    </a>
                @endif
            </div>

            <div class="lesson-nav">
                @if ($previousLesson)
                    <a href="{{ route('learn.show', ['course' => $course->id, 'lesson' => $previousLesson->id]) }}" class="btn btn-outline">→ الدرس السابق: {{ $previousLesson->title }}</a>
                @endif
                @if ($nextLesson)
                    <a href="{{ route('learn.show', ['course' => $course->id, 'lesson' => $nextLesson->id]) }}" class="btn btn-outline">الدرس التالي: {{ $nextLesson->title }} ←</a>
                @endif
            </div>

            <section class="lesson-qa">
                @includeIf('learn.qa')
            </section>
        </main>

        <aside class="learn-sidebar">
            <h2>محتوى الدورة</h2>
            @foreach ($course->sections as $section)
                <div class="learn-section">
                    <h3>{{ $section->title }}</h3>
                    <ul class="learn-lessons">
                        @foreach ($section->lessons as $item)
                            <li class="{{ $item->id === $lesson->id ? 'active' : '' }} {{ in_array($item->id, $completedIds, true) ? 'completed' : '' }}">
                                <a href="{{ route('learn.show', ['course' => $course->id, 'lesson' => $item->id]) }}">
                                    @if (in_array($item->id, $completedIds, true))
                                        <span class="checkmark">✓</span>
                                    @endif
                                    {{ $item->title }}
                                    @if ($item->duration_minutes)
                                        <small>({{ $item->duration_minutes }} دقيقة)</small>
                                    @endif
                                </a>
                                @if ($item->quiz)
                                    <a href="{{ route('quizzes.show', $item->quiz->id) }}" class="lesson-quiz-link">اختبار</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            @if ($finalQuiz ?? null)
                <div class="learn-final-quiz">
                    <a href="{{ route('quizzes.show', $finalQuiz->id) }}" class="btn btn-primary">الاختبار النهائي: {{ $finalQuiz->title }}</a>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
