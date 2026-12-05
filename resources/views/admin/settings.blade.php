@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('content')
<h1 class="page-title">إعدادات المنصة</h1>
<p class="page-sub">البيانات العامة لمنصة براعة للتعلم</p>

<div class="form-card" style="margin:0; max-width:720px">
    <form action="{{ route('admin.settings.save') }}" method="POST">
        @csrf

        <div class="form-group">
            <label for="site_name">اسم المنصة</label>
            <input type="text" id="site_name" name="site_name" class="form-control" value="{{ old('site_name', $settings['site.name']) }}" required>
            @error('site_name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="site_description">وصف المنصة</label>
            <textarea id="site_description" name="site_description" class="form-control" rows="3">{{ old('site_description', $settings['site.description']) }}</textarea>
            @error('site_description')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="site_vat_number">الرقم الضريبي</label>
            <input type="text" id="site_vat_number" name="site_vat_number" class="form-control" value="{{ old('site_vat_number', $settings['site.vat_number']) }}" required dir="ltr" style="text-align:right">
            @error('site_vat_number')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="site_currency">العملة</label>
            <input type="text" id="site_currency" name="site_currency" class="form-control" value="{{ old('site_currency', $settings['site.currency']) }}" required>
            @error('site_currency')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="site_platform_fee">رسوم المنصة (نسبة مئوية — 0 تعني بلا رسوم)</label>
            <input type="number" step="0.01" min="0" id="site_platform_fee" name="site_platform_fee" class="form-control" value="{{ old('site_platform_fee', $settings['site.platform_fee']) }}" required>
            @error('site_platform_fee')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
    </form>
</div>

<div class="mt-4 text-muted">
    <p>معدل ضريبة القيمة المضافة: 15% — ثابت في إعدادات النظام (config/lms.php).</p>
    <p>المدينة: الرياض، المملكة العربية السعودية.</p>
</div>
@endsection
