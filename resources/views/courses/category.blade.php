@extends('layouts.app')

@section('title', $category->name.' — منصة براعة للتعلم')

@section('content')
<div class="container">
    <h1 class="page-title">{{ $category->name }}</h1>
    @if($category->description)
        <p class="page-sub">{{ $category->description }}</p>
    @endif

    <div class="cats-grid mb-4">
        @foreach($categories as $cat)
            <a href="{{ route('courses.category', $cat->slug) }}" class="cat-card {{ $cat->id === $category->id ? 'active' : '' }}">
                <strong>{{ $cat->name }}</strong>
                <span class="text-muted">{{ $cat->publishedCourses()->count() }} دورة</span>
            </a>
        @endforeach
    </div>

    @if($courses->count())
        <div class="courses-grid">
            @foreach($courses as $course)
                @include('courses.partials.course-card', ['course' => $course])
            @endforeach
        </div>
        <div class="mt-4">{{ $courses->links() }}</div>
    @else
        <div class="empty-state">لا توجد دورات منشورة في هذه الفئة بعد.</div>
    @endif
</div>
@endsection
