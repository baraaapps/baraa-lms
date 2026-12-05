@extends('layouts.admin')

@section('title', 'لوحة تحكم المدرب')

@section('content')
<h1 class="page-title">لوحة تحكم المدرب</h1>
<p class="page-sub">أهلاً {{ auth()->user()->name }} — {{ now()->format('Y-m-d') }}</p>

<div class="kpi-grid">
    <div class="kpi-card">
        <b>{{ number_format($myCourses->count()) }}</b>
        <span>دوراتي</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($studentsCount) }}</b>
        <span>عدد الطلاب في دوراتي</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($earnings, 2) }} ر.س</b>
        <span>إجمالي الأرباح (شامل الضريبة)</span>
    </div>
</div>

<div class="flex-between mb-3">
    <h2>دوراتي</h2>
    @if(Route::has('instructor.courses.create'))
        <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary btn-sm">+ إنشاء دورة جديدة</a>
    @endif
</div>

@if($myCourses->isEmpty())
    <div class="empty-state">
        <b>لا توجد دورات بعد</b>
        أنشئ دورتك الأولى وابدأ التدريس.
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدورة</th>
                    <th>السعر (غير شامل الضريبة)</th>
                    <th>الحالة</th>
                    <th>تاريخ الإنشاء</th>
                </tr>
            </thead>
            <tbody>
                @foreach($myCourses as $course)
                    <tr>
                        <td>
                            @if(Route::has('instructor.courses.edit'))
                                <a href="{{ route('instructor.courses.edit', ['course' => $course->id]) }}">{{ $course->title }}</a>
                            @elseif(Route::has('courses.show'))
                                <a href="{{ route('courses.show', $course->slug) }}">{{ $course->title }}</a>
                            @else
                                {{ $course->title }}
                            @endif
                        </td>
                        <td>{{ number_format($course->price, 2) }} ر.س</td>
                        <td>
                            @if($course->is_published)
                                <span class="badge badge-green">منشورة</span>
                            @else
                                <span class="badge badge-amber">مسودة</span>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($course->created_at)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
