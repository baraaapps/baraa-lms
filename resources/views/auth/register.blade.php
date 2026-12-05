@extends('layouts.auth')

@section('title', 'إنشاء حساب — منصة براعة للتعلم')

@section('content')
<h1>إنشاء حساب جديد</h1>
<p class="subtitle">انضم إلى منصة براعة للتعلم وابدأ رحلتك</p>

<form action="{{ route('register.store') }}" method="POST">
    @csrf

    <div class="form-group">
        <label for="name">الاسم الكامل</label>
        <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required autofocus>
        @error('name')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
        @error('email')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" class="form-control" required>
        @error('password')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label for="password_confirmation">تأكيد كلمة المرور</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">إنشاء الحساب</button>
</form>

<div class="auth-links">
    لديك حساب بالفعل؟ <a href="{{ route('login') }}">تسجيل الدخول</a>
</div>
@endsection
