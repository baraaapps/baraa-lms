@extends('layouts.admin')

@section('title', 'الكوبونات')

@section('content')
<h1 class="page-title">الكوبونات</h1>
<p class="page-sub">كوبونات الخصم المتاحة في المنصة</p>

@if($coupons->isEmpty())
    <div class="empty-state"><b>لا توجد كوبونات بعد</b>ستظهر الكوبونات هنا بعد إضافتها.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الكود</th>
                    <th>النوع</th>
                    <th>القيمة</th>
                    <th>الحد الأدنى</th>
                    <th>الاستخدام</th>
                    <th>الحالة</th>
                    <th>ينتهي في</th>
                </tr>
            </thead>
            <tbody>
                @foreach($coupons as $coupon)
                    @php
                        $typeLabel = $coupon->type === 'percent' ? 'نسبة %' : 'مبلغ ثابت';
                        $value = $coupon->type === 'percent' ? $coupon->value . '%' : number_format($coupon->value, 2) . ' ر.س';
                        $usage = $coupon->usage_limit ? $coupon->used_count . ' / ' . $coupon->usage_limit : $coupon->used_count . ' / ∞';
                    @endphp
                    <tr>
                        <td><code>{{ $coupon->code }}</code></td>
                        <td>{{ $typeLabel }}</td>
                        <td>{{ $value }}</td>
                        <td>{{ number_format($coupon->min_price, 2) }} ر.س</td>
                        <td>{{ $usage }}</td>
                        <td>
                            @if($coupon->is_active)
                                <span class="badge badge-green">مفعّل</span>
                            @else
                                <span class="badge badge-gray">معطّل</span>
                            @endif
                        </td>
                        <td>{{ $coupon->expires_at ? \Carbon\Carbon::parse($coupon->expires_at)->format('Y-m-d') : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $coupons->links() }}</div>
@endif
@endsection
