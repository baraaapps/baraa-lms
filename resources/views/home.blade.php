@extends('layouts.app')

@section('title', 'منصة براعة للتعلم — تعلّم بالعربية')

@section('content')
<section class="hero">
    <div class="container">
        <h1>تعلّم بالعربية، وابنِ مهارتك خطوة بخطوة</h1>
        <p>دورات عربية في البرمجة والتصميم والأعمال والتسويق، مع اختبارات وشهادات معتمدة من المنصة.</p>
        <div class="hero-actions">
            @if(Route::has('courses.index'))
                <a href="{{ route('courses.index') }}" class="btn btn-primary">تصفح الدورات</a>
            @endif
            @guest
                <a href="{{ route('register') }}" class="btn btn-white">إنشاء حساب مجاني</a>
            @endguest
        </div>
        <div class="hero-stats">
            <div><b>+{{ $featuredCourses->count() }}</b><span>دورات مميزة</span></div>
            <div><b>{{ $categories->count() }}</b><span>فئات تعليمية</span></div>
            <div><b>شهادات</b><span>معتمدة من المنصة</span></div>
        </div>
    </div>
</section>

@if($categories->isNotEmpty())
<section class="section" id="categories">
    <div class="container">
        <div class="section-head">
            <h2>الفئات</h2>
        </div>
        <div class="cats-grid">
            @foreach($categories as $category)
                @if(Route::has('courses.category'))
                    <a href="{{ route('courses.category', $category->slug) }}" class="cat-card">
                @else
                    <div class="cat-card">
                @endif
                    {{ $category->name }}
                    <span>{{ $category->description ?? 'دورات في ' . $category->name }}</span>
                @if(Route::has('courses.category'))
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>دورات مميزة</h2>
            @if(Route::has('courses.index'))
                <a href="{{ route('courses.index') }}">عرض كل الدورات ←</a>
            @endif
        </div>

        @if($featuredCourses->isEmpty())
            <div class="empty-state">
                <b>لا توجد دورات مميزة بعد</b>
                ستظهر الدورات هنا فور إضافتها من لوحة التحكم.
            </div>
        @else
            <div class="courses-grid">
                @foreach($featuredCourses as $course)
                    @php
                        $gross = method_exists($course, 'grossPrice') ? $course->grossPrice() : round((float) $course->price * 1.15, 2);
                        $rating = method_exists($course, 'averageRating') ? $course->averageRating() : 0;
                        $students = method_exists($course, 'studentsCount') ? $course->studentsCount() : 0;
                        $levelLabels = ['beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدم'];
                        $url = Route::has('courses.show') ? route('courses.show', $course->slug) : '#';
                    @endphp
                    <article class="course-card">
                        <a href="{{ $url }}" class="course-thumb">
                            {{ mb_substr($course->title, 0, 1) }}
                            <span class="level-badge">{{ $levelLabels[$course->level] ?? $course->level }}</span>
                        </a>
                        <div class="course-body">
                            <h3><a href="{{ $url }}">{{ $course->title }}</a></h3>
                            <div class="course-meta">
                                <span>{{ $course->instructor->name ?? '—' }}</span>
                                <span>{{ $course->category->name ?? '—' }}</span>
                                <span>{{ $students }} طالب</span>
                            </div>
                            <div class="course-meta">
                                @if($rating > 0)
                                    <span class="stars">{{ str_repeat('★', (int) round($rating)) }}</span>
                                    <span>{{ number_format($rating, 1) }}</span>
                                @else
                                    <span class="text-muted">لا تقييمات بعد</span>
                                @endif
                            </div>
                            <div class="course-foot">
                                @if((float) $course->price === 0.0)
                                    <span class="price price-free">مجاني</span>
                                @else
                                    <span class="price">{{ number_format($gross, 2) }} ر.س<small>شامل الضريبة</small></span>
                                @endif
                                <a href="{{ $url }}" class="btn btn-primary btn-sm">التفاصيل</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
