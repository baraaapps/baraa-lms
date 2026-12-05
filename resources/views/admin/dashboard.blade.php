@extends('layouts.admin')

@section('title', 'لوحة التحكم')

@section('content')
<h1 class="page-title">لوحة التحكم</h1>
<p class="page-sub">نظرة عامة على منصة براعة للتعلم — {{ now()->format('Y-m-d') }}</p>

<div class="kpi-grid">
    <div class="kpi-card">
        <b>{{ number_format($revenue, 2) }} ر.س</b>
        <span>إجمالي الإيرادات (شامل الضريبة)</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($enrollmentsCount) }}</b>
        <span>التسجيلات في الدورات</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($studentsCount) }}</b>
        <span>الطلاب المسجلون</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($coursesCount) }}</b>
        <span>الدورات</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($instructorsCount) }}</b>
        <span>المدربون</span>
    </div>
</div>

<h2 class="mb-3">أكثر الدورات تسجيلاً</h2>
@if($topCourses->isEmpty())
    <div class="empty-state"><b>لا توجد تسجيلات بعد</b>ستظهر أكثر الدورات تسجيلاً هنا.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدورة</th>
                    <th>السعر (غير شامل الضريبة)</th>
                    <th>عدد المسجلين</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topCourses as $course)
                    <tr>
                        <td>
                            @if(Route::has('courses.show'))
                                <a href="{{ route('courses.show', $course->slug) }}">{{ $course->title }}</a>
                            @else
                                {{ $course->title }}
                            @endif
                        </td>
                        <td>{{ number_format($course->price, 2) }} ر.س</td>
                        <td>{{ $course->enrollments_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
