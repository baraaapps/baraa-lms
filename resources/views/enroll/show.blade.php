@extends('layouts.app')

@section('content')
<div class="card">
    <h1>التسجيل في دورة: {{ $course->title }}</h1>
    <p>{{ $course->description }}</p>
    <p>المدرب: {{ $course->instructor->name ?? '—' }}</p>
    <p>المستوى: {{ $course->level }}</p>
</div>

@if ((float) $course->price > 0)
<div class="card">
    <h2>ملخص الدفع</h2>
    <table>
        <tr><th>سعر الدورة (بدون ضريبة)</th><td>{{ number_format($price, 2) }} ر.س</td></tr>
        @if ($discount > 0)
        <tr><th>الخصم ({{ $coupon->code }})</th><td>− {{ number_format($discount, 2) }} ر.س</td></tr>
        @endif
        <tr><th>صافي المبلغ</th><td>{{ number_format($net, 2) }} ر.س</td></tr>
        <tr><th>ضريبة القيمة المضافة (15%)</th><td>{{ number_format($vat, 2) }} ر.س</td></tr>
        <tr><th>الإجمالي شامل الضريبة</th><td><strong>{{ number_format($gross, 2) }} ر.س</strong></td></tr>
    </table>

    <h3>كوبون خصم</h3>
    @if ($coupon)
        <p>الكوبون المطبق: <strong>{{ $coupon->code }}</strong> — خصم {{ number_format($discount, 2) }} ر.س</p>
        <form method="POST" action="{{ route('enroll.coupon.remove', $course) }}">
            @csrf
            <button type="submit" class="btn">إزالة الكوبون</button>
        </form>
    @else
        <form method="POST" action="{{ route('enroll.coupon.apply', $course) }}">
            @csrf
            <input type="text" name="coupon_code" placeholder="أدخل كود الكوبون" value="{{ old('coupon_code') }}" required>
            <button type="submit" class="btn">تطبيق الكوبون</button>
        </form>
    @endif

    <h3>طريقة الدفع</h3>
    <form method="POST" action="{{ route('enroll.store', $course) }}">
        @csrf
        <label><input type="radio" name="payment_method" value="mada" checked> مدى</label><br>
        <label><input type="radio" name="payment_method" value="apple_pay"> Apple Pay</label><br>
        <label><input type="radio" name="payment_method" value="cash"> الدفع نقداً</label><br><br>
        <button type="submit" class="btn">تأكيد التسجيل والدفع ({{ number_format($gross, 2) }} ر.س)</button>
    </form>
</div>
@else
<div class="card">
    <h2>هذه الدورة مجانية</h2>
    <p>سجّل الآن وابدأ التعلم فوراً — بدون أي دفع.</p>
    <form method="POST" action="{{ route('enroll.store', $course) }}">
        @csrf
        <button type="submit" class="btn">سجّل مجاناً الآن</button>
    </form>
</div>
@endif
@endsection
