<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'منصة براعة للتعلم')</title>
    <link rel="stylesheet" href="{{ asset('css/lms.css') }}">
    @stack('styles')
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <a href="{{ route('lms.home') }}" class="logo">
            <span class="logo-mark">ب</span>
            <span>براعة<small>منصة براعة للتعلم</small></span>
        </a>
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @yield('content')
    </div>
</div>
@stack('scripts')
</body>
</html>
