@extends('layouts.app')

@section('title', 'شهادة إتمام — ' . $certificate->course->title)

@section('content')
<div class="container">
    <div class="no-print flex-between mt-3">
        <a href="{{ route('lms.home') }}" class="btn btn-outline">&larr; العودة للرئيسية</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">طباعة الشهادة</button>
    </div>

    <div class="certificate">
        <div class="logo-mark" style="display:inline-block; width:64px; height:64px; line-height:64px; font-size:2rem;">ب</div>
        <h1>شهادة إتمام دورة</h1>
        <p class="subtitle">منصة براعة للتعلم — المملكة العربية السعودية</p>

        <p class="mt-4">تشهد منصة براعة للتعلم بأنّ</p>
        <p class="cert-name">{{ $certificate->user->name }}</p>
        <p>قد أتمّ بنجاح دورة</p>
        <p class="cert-course">{{ $certificate->course->title }}</p>
        <p class="mt-3">وذلك بتاريخ {{ $certificate->issued_at->format('Y-m-d') }}</p>

        <p class="cert-code">رمز التحقق: {{ $certificate->code }}</p>
        <p class="text-muted">يمكن التحقق من صحة هذه الشهادة عبر الرابط:</p>
        <p><a href="{{ $certificate->verifyUrl() }}">{{ $certificate->verifyUrl() }}</a></p>
    </div>

    <p class="text-center text-muted no-print mt-3">
        رقم ضريبي: 300000000000003 &middot; منصة براعة للتعلم، الرياض
    </p>
</div>
@endsection
