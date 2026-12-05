@extends('layouts.admin')

@section('title', 'الأرباح')

@section('content')
<h1 class="page-title">الأرباح</h1>
<p class="page-sub">أرباحك من دوراتك — بلا رسوم منصة في الإصدار الحالي (رسوم المنصة: {{ $platformFee }}%)</p>

<div class="kpi-grid">
    <div class="kpi-card">
        <b>{{ number_format($totalEarnings, 2) }} ر.س</b>
        <span>إجمالي الأرباح (شامل الضريبة)</span>
    </div>
    <div class="kpi-card">
        <b>{{ number_format($totalEnrollments) }}</b>
        <span>إجمالي التسجيلات المدفوعة</span>
    </div>
</div>

<h2 class="mb-3">الأرباح حسب الدورة</h2>
@if($perCourse->isEmpty())
    <div class="empty-state"><b>لا توجد دورات بعد</b>ستظهر أرباح كل دورة هنا.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدورة</th>
                    <th>السعر (غير شامل الضريبة)</th>
                    <th>عدد المسجلين</th>
                    <th>الأرباح (شامل الضريبة)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($perCourse as $course)
                    <tr>
                        <td>{{ $course->title }}</td>
                        <td>{{ number_format($course->price, 2) }} ر.س</td>
                        <td>{{ $course->enrollments_count }}</td>
                        <td><strong>{{ number_format($course->earnings, 2) }} ر.س</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
