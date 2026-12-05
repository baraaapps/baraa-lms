@extends('layouts.app')

@section('title', 'الدورات — منصة براعة للتعلم')

@section('content')
<div class="container">
    <h1 class="page-title">الدورات</h1>
    <p class="page-sub">تصفّح دوراتنا في البرمجة والتصميم والأعمال والتسويق — الأسعار المعروضة شاملة ضريبة القيمة المضافة 15%.</p>

    <form method="GET" action="{{ route('courses.index') }}" class="form-card mb-4" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
        <div class="form-group" style="flex:1;min-width:180px">
            <label for="category">الفئة</label>
            <select name="category" id="category" class="form-control">
                <option value="">كل الفئات</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="flex:1;min-width:140px">
            <label for="level">المستوى</label>
            <select name="level" id="level" class="form-control">
                <option value="">كل المستويات</option>
                <option value="beginner" @selected(request('level') === 'beginner')>مبتدئ</option>
                <option value="intermediate" @selected(request('level') === 'intermediate')>متوسط</option>
                <option value="advanced" @selected(request('level') === 'advanced')>متقدم</option>
            </select>
        </div>
        <div class="form-group" style="flex:2;min-width:180px">
            <label for="q">بحث</label>
            <input type="search" name="q" id="q" class="form-control" value="{{ request('q') }}" placeholder="ابحث عن دورة…">
        </div>
        <button type="submit" class="btn btn-primary">تصفية</button>
    </form>

    <div id="categories" class="cats-grid mb-4">
        @foreach($categories as $category)
            <a href="{{ route('courses.category', $category->slug) }}" class="cat-card">
                <strong>{{ $category->name }}</strong>
                <span class="text-muted">{{ $category->publishedCourses()->count() }} دورة</span>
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
        <div class="empty-state">لا توجد دورات مطابقة لبحثك حالياً.</div>
    @endif
</div>
@endsection
