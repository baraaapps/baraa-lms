@extends('layouts.app')

@section('title', 'التحقق من شهادة')

@section('content')
<div class="container">
    <h1 class="page-title mt-4">التحقق من شهادة</h1>
    <p class="page-sub">رمز الشهادة: <code>{{ $code }}</code></p>

    @if($certificate)
        <div class="alert alert-success">
            <b>الشهادة صحيحة ومعتمدة.</b>
        </div>

        <div class="certificate">
            <h1>شهادة إتمام دورة</h1>
            <p class="subtitle">منصة براعة للتعلم</p>
            <p class="mt-4">حصل عليها</p>
            <p class="cert-name">{{ $certificate->user->name }}</p>
            <p>عن إتمام دورة</p>
            <p class="cert-course">{{ $certificate->course->title }}</p>
            <p class="mt-3">تاريخ الإصدار: {{ $certificate->issued_at->format('Y-m-d') }}</p>
            <p class="cert-code">رمز التحقق: {{ $certificate->code }}</p>
        </div>
    @else
        <div class="alert alert-danger">
            <b>لم يتم العثور على شهادة بهذا الرمز.</b>
            تأكد من كتابة الرمز كما هو مدوّن على الشهادة (مثال: BARAA-CERT-XXXX-XXXX).
        </div>

        <div class="form-card">
            <form action="{{ url('/certificates/verify') }}" method="GET" onsubmit="event.preventDefault(); window.location.href = '{{ url('/certificates/verify') }}/' + encodeURIComponent(this.code.value.trim().toUpperCase());">
                <div class="form-group">
                    <label for="code">رمز الشهادة</label>
                    <input type="text" id="code" name="code" class="form-control" placeholder="BARAA-CERT-XXXX-XXXX" value="{{ $code }}" dir="ltr">
                </div>
                <button type="submit" class="btn btn-primary">تحقق</button>
            </form>
        </div>
    @endif
</div>
@endsection
