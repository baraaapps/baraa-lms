@extends('layouts.auth')

@section('title', 'تسجيل الدخول — منصة براعة للتعلم')

@section('content')
<h1>تسجيل الدخول</h1>
<p class="subtitle">أهلاً بعودتك إلى منصة براعة للتعلم</p>

<form action="{{ route('login.attempt') }}" method="POST">
    @csrf

    <div class="form-group">
        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
        @error('email')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" class="form-control" required>
        @error('password')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label style="font-weight:400">
            <input type="checkbox" name="remember" value="1"> تذكرني
        </label>
    </div>

    <button type="submit" class="btn btn-primary btn-block">دخول</button>
</form>

<div class="auth-links">
    ليس لديك حساب؟ <a href="{{ route('register') }}">إنشاء حساب جديد</a>
</div>
@endsection
