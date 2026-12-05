{{-- Course card: gradient placeholder + initial (no external images) --}}
<article class="course-card">
    <a href="{{ route('courses.show', $course->slug) }}" class="course-thumb">
        {{ mb_substr($course->title, 0, 1) }}
    </a>
    <div class="course-body">
        <span class="level-badge">{{ $course->levelLabel() }}</span>
        <h3><a href="{{ route('courses.show', $course->slug) }}">{{ $course->title }}</a></h3>
        <p class="text-muted">{{ $course->category?->name }} • {{ $course->instructor?->name }}</p>
        <p>{{ \Illuminate\Support\Str::limit($course->description, 110) }}</p>
        <div class="course-meta">
            <span class="stars">{{ str_repeat('★', (int) round($course->averageRating())) }}{{ str_repeat('☆', 5 - (int) round($course->averageRating())) }} {{ number_format($course->averageRating(), 1) }}</span>
            <span>{{ $course->studentsCount() }} طالب</span>
            <span>{{ $course->lessonsCount() }} درساً</span>
        </div>
        <div class="course-foot">
            @if($course->isFree())
                <span class="price price-free">مجاني</span>
            @else
                <span class="price">{{ number_format($course->grossPrice(), 2) }} ر.س <small class="text-muted">شامل الضريبة</small></span>
            @endif
            <a href="{{ route('courses.show', $course->slug) }}" class="btn btn-primary btn-sm">عرض الدورة</a>
        </div>
    </div>
</article>
