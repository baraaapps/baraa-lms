@extends('layouts.admin')

@section('title', 'المدفوعات')

@section('content')
<h1 class="page-title">المدفوعات</h1>
<p class="page-sub">سجل مدفوعات التسجيل في الدورات</p>

@if($payments->isEmpty())
    <div class="empty-state"><b>لا توجد مدفوعات بعد</b>ستظهر المدفوعات هنا بعد أول تسجيل مدفوع.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>المرجع</th>
                    <th>الطالب</th>
                    <th>الدورة</th>
                    <th>طريقة الدفع</th>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $payment)
                    @php
                        $methodLabels = ['mada' => 'مدى', 'apple_pay' => 'Apple Pay', 'cash' => 'نقداً'];
                        $statusClass = $payment->status === 'success' ? 'badge-green' : ($payment->status === 'pending' ? 'badge-amber' : 'badge-red');
                        $statusLabels = ['success' => 'ناجحة', 'pending' => 'بانتظار التأكيد', 'failed' => 'فاشلة'];
                    @endphp
                    <tr>
                        <td><code>{{ $payment->reference }}</code></td>
                        <td>{{ $payment->student_name }}</td>
                        <td>{{ $payment->course_title }}</td>
                        <td>{{ $methodLabels[$payment->method] ?? $payment->method }}</td>
                        <td>{{ number_format($payment->amount, 2) }} ر.س</td>
                        <td><span class="badge {{ $statusClass }}">{{ $statusLabels[$payment->status] ?? $payment->status }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($payment->created_at)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $payments->links() }}</div>
@endif
@endsection
