@extends('layouts.app')

@section('content')
<div class="card">
    <h1>دوراتي</h1>

    @forelse ($enrollments as $enrollment)
        <div class="card">
            <h2>{{ $enrollment->course->title ?? 'دورة محذوفة' }}</h2>
            <p>الحالة: {{ $enrollment->status }}</p>
            <p>تاريخ التسجيل: {{ $enrollment->enrolled_at?->format('Y-m-d') }}</p>
            <p>المبلغ: {{ number_format($enrollment->total_amount, 2) }} ر.س</p>
            @if ($enrollment->course)
                <a href="{{ route('enroll.success', $enrollment) }}" class="btn">تفاصيل التسجيل</a>
            @endif
        </div>
    @empty
        <p>لم تسجّل في أي دورة بعد. تصفح الدورات وابدأ التعلم.</p>
    @endforelse
</div>
@endsection
