@extends('layouts.app')

@section('content')
<div class="card">
    <h1>تم تسجيلك بنجاح 🎉</h1>
    <p>أهلاً بك في دورة: <strong>{{ $enrollment->course->title }}</strong></p>

    <table>
        <tr><th>تاريخ التسجيل</th><td>{{ $enrollment->enrolled_at?->format('Y-m-d') }}</td></tr>
        <tr><th>الحالة</th><td>{{ $enrollment->status }}</td></tr>
        @if ($enrollment->coupon_code)
        <tr><th>الكوبون</th><td>{{ $enrollment->coupon_code }}</td></tr>
        @endif
        <tr><th>صافي المبلغ</th><td>{{ number_format($enrollment->net_amount, 2) }} ر.س</td></tr>
        <tr><th>الخصم</th><td>{{ number_format($enrollment->discount, 2) }} ر.س</td></tr>
        <tr><th>ضريبة القيمة المضافة (15%)</th><td>{{ number_format($enrollment->vat_amount, 2) }} ر.س</td></tr>
        <tr><th>الإجمالي المدفوع</th><td><strong>{{ number_format($enrollment->total_amount, 2) }} ر.س</strong></td></tr>
        @foreach ($enrollment->payments as $payment)
        <tr><th>الدفع ({{ $payment->method }})</th><td>{{ $payment->reference }} — {{ $payment->status === 'pending' ? 'بانتظار التأكيد' : 'تم الدفع' }}</td></tr>
        @endforeach
    </table>

    <p>
        <a href="{{ route('student.courses') }}" class="btn">دوراتي</a>
    </p>
</div>
@endsection
