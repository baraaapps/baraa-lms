@extends('layouts.app')

@section('title', 'نتائج البحث — منصة براعة للتعلم')

@section('content')
<div class="container">
    <h1 class="page-title">نتائج البحث</h1>
    @if($q !== '')
        <p class="page-sub">نتائج البحث عن: «{{ $q }}»</p>
    @endif

    <form method="GET" action="{{ route('courses.search') }}" class="form-card mb-4" style="display:flex;gap:.75rem">
        <input type="search" name="q" class="form-control" value="{{ $q }}" placeholder="ابحث عن دورة…" style="flex:1">
        <button type="submit" class="btn btn-primary">بحث</button>
    </form>

    @if($q === '')
        <div class="empty-state">اكتب كلمة للبحث عن دورة.</div>
    @elseif($courses->count())
        <div class="courses-grid">
            @foreach($courses as $course)
                @include('courses.partials.course-card', ['course' => $course])
            @endforeach
        </div>
        <div class="mt-4">{{ $courses->links() }}</div>
    @else
        <div class="empty-state">لا توجد نتائج مطابقة لـ «{{ $q }}». جرّب كلمة أخرى.</div>
    @endif
</div>
@endsection
