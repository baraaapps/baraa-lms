@extends('layouts.app')

@section('title', $course->title.' — منصة براعة للتعلم')

@section('content')
<div class="container">
    <p class="text-muted">
        <a href="{{ route('courses.index') }}">الدورات</a> /
        <a href="{{ route('courses.category', $course->category->slug) }}">{{ $course->category->name }}</a>
    </p>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:2rem;align-items:start">
        <div>
            <h1 class="page-title">{{ $course->title }}</h1>
            <p class="subtitle">{{ $course->description }}</p>
            <div class="course-meta mb-3">
                <span class="level-badge">{{ $course->levelLabel() }}</span>
                <span class="stars">{{ str_repeat('★', (int) round($course->averageRating())) }}{{ str_repeat('☆', 5 - (int) round($course->averageRating())) }} {{ number_format($course->averageRating(), 1) }}</span>
                <span>{{ $course->studentsCount() }} طالب</span>
                <span>{{ $course->lessonsCount() }} درساً</span>
                @if($course->duration_hours)
                    <span>{{ $course->duration_hours }} ساعة</span>
                @endif
                <span>اللغة: {{ $course->language }}</span>
            </div>
            <p>المدرب: <strong>{{ $course->instructor?->name }}</strong></p>

            @if($course->content)
                <div class="section">
                    <h2 class="section-head">عن الدورة</h2>
                    <p style="white-space:pre-line">{{ $course->content }}</p>
                </div>
            @endif

            <div class="section">
                <h2 class="section-head">محتوى الدورة</h2>
                @forelse($course->sections as $section)
                    <div class="mb-3">
                        <h3>{{ $section->title }}</h3>
                        @if($section->description)
                            <p class="text-muted">{{ $section->description }}</p>
                        @endif
                        <ul>
                            @foreach($section->lessons as $lesson)
                                <li>
                                    {{ $lesson->title }}
                                    <span class="text-muted">({{ $lesson->typeLabel() }} — {{ $lesson->duration_minutes }} دقيقة)</span>
                                    @if($lesson->is_free_preview)
                                        <span class="badge badge-green">معاينة مجانية</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-muted">لم تُضف دروس بعد إلى هذه الدورة.</p>
                @endforelse
            </div>

            <div class="section">
                <h2 class="section-head">التقييمات</h2>
                @forelse($reviews as $review)
                    <div class="mb-2">
                        <span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        <strong>{{ $review->user?->name }}</strong>
                        @if($review->body)
                            <p>{{ $review->body }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">لا توجد تقييمات بعد.</p>
                @endforelse

                @if(Route::has('reviews.store'))
                    @auth
                        <form method="POST" action="{{ route('reviews.store', $course) }}" class="form-card mt-3">
                            @csrf
                            <div class="form-group">
                                <label for="rating">قيّم هذه الدورة</label>
                                <select name="rating" id="rating" class="form-control" required>
                                    <option value="5">5 — ممتازة</option>
                                    <option value="4">4 — جيدة جداً</option>
                                    <option value="3">3 — جيدة</option>
                                    <option value="2">2 — مقبولة</option>
                                    <option value="1">1 — ضعيفة</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="body">تعليقك (اختياري)</label>
                                <textarea name="body" id="body" class="form-control" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">إرسال التقييم</button>
                        </form>
                    @endauth
                @endif
            </div>
        </div>

        <aside class="form-card">
            @if($course->image)
                <div class="course-thumb mb-3">{{ mb_substr($course->title, 0, 1) }}</div>
            @endif
            @if($course->isFree())
                <p class="price price-free" style="font-size:1.5rem">مجاني</p>
            @else
                <p class="price" style="font-size:1.5rem">{{ number_format($course->grossPrice(), 2) }} ر.س</p>
                <p class="text-muted">شامل الضريبة (السعر قبل الضريبة {{ number_format((float) $course->price, 2) }} ر.س + ضريبة 15%)</p>
            @endif
            @if(Route::has('enroll.show'))
                <a href="{{ route('enroll.show', $course) }}" class="btn btn-primary btn-block">سجّل في الدورة</a>
            @elseif(Route::has('learn.show'))
                <a href="{{ route('learn.show', $course) }}" class="btn btn-primary btn-block">ابدأ التعلم</a>
            @endif
            <ul class="mt-3">
                <li>{{ $course->sections->count() }} أقسام</li>
                <li>{{ $course->lessonsCount() }} درساً</li>
                <li>شهادة إتمام عند إكمال الدورة</li>
            </ul>
        </aside>
    </div>

    @if($related->count())
        <div class="section">
            <h2 class="section-head">دورات مشابهة</h2>
            <div class="courses-grid">
                @foreach($related as $relatedCourse)
                    @include('courses.partials.course-card', ['course' => $relatedCourse])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
