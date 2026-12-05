@extends('layouts.app')

@section('content')
<div class="card">
    <h1>شهاداتي</h1>

    @forelse ($certificates as $certificate)
        <div class="card">
            <h2>{{ $certificate->course->title ?? 'دورة' }}</h2>
            <p>كود الشهادة: <strong>{{ $certificate->code }}</strong></p>
            <p>تاريخ الإصدار: {{ $certificate->issued_at?->format('Y-m-d') }}</p>
            <p><a href="{{ route('certificates.verify', $certificate->code) }}">تحقق من الشهادة</a></p>
        </div>
    @empty
        <p>لا توجد شهادات بعد. أكمل دورة واجتز اختبارها النهائي للحصول على شهادتك.</p>
    @endforelse
</div>
@endsection
