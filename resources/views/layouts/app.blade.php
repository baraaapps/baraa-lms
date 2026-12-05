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
<header class="site-header">
    <div class="container">
        <a href="{{ route('lms.home') }}" class="logo">
            <span class="logo-mark">ب</span>
            <span>براعة<small>منصة براعة للتعلم</small></span>
        </a>
        <nav class="main-nav">
            <a href="{{ route('lms.home') }}" class="{{ request()->routeIs('lms.home') ? 'active' : '' }}">الرئيسية</a>
            @if(Route::has('courses.index'))
                <a href="{{ route('courses.index') }}" class="{{ request()->routeIs('courses.*') ? 'active' : '' }}">الدورات</a>
                <a href="{{ route('courses.index') }}#categories">الفئات</a>
            @endif
            @if(Route::has('student.courses'))
                <a href="{{ route('student.courses') }}" class="{{ request()->routeIs('student.courses') ? 'active' : '' }}">دوراتي</a>
            @endif
        </nav>
        <div class="header-search">
            @if(Route::has('courses.search'))
            <form action="{{ route('courses.search') }}" method="GET">
            @else
            <form action="{{ route('courses.index') }}" method="GET">
            @endif
                <input type="search" name="q" value="{{ request('q') }}" placeholder="ابحث عن دورة…">
                <button type="submit">بحث</button>
            </form>
        </div>
        <div class="header-auth">
            @auth
                <span class="user-name">أهلاً، {{ auth()->user()->name }}</span>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-white btn-sm">لوحة التحكم</a>
                @elseif(auth()->user()->isInstructor())
                    <a href="{{ route('instructor.dashboard') }}" class="btn btn-white btn-sm">لوحة المدرب</a>
                @endif
                <form action="{{ route('logout') }}" method="POST" style="display:inline">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" style="color:#fff;border-color:#fff">تسجيل الخروج</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-white btn-sm">تسجيل الدخول</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">إنشاء حساب</a>
            @endauth
        </div>
    </div>
</header>

<main>
    @if(session('success'))
        <div class="container mt-3"><div class="alert alert-success">{{ session('success') }}</div></div>
    @endif
    @if(session('error'))
        <div class="container mt-3"><div class="alert alert-error">{{ session('error') }}</div></div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div>
            <h4>منصة براعة للتعلم</h4>
            <p>منصة عربية للتعلم الإلكتروني — دورات في البرمجة والتصميم والأعمال والتسويق.</p>
            <p>الرياض، المملكة العربية السعودية</p>
        </div>
        <div>
            <h4>روابط سريعة</h4>
            <p><a href="{{ route('lms.home') }}" style="color:#C7D8E6">الرئيسية</a></p>
            @if(Route::has('courses.index'))
                <p><a href="{{ route('courses.index') }}" style="color:#C7D8E6">الدورات</a></p>
            @endif
            @if(Route::has('student.certificates'))
                <p><a href="{{ route('student.certificates') }}" style="color:#C7D8E6">شهاداتي</a></p>
            @endif
        </div>
        <div>
            <h4>معلومات</h4>
            <p>الرقم الضريبي: 300000000000003</p>
            <p>العملة: ريال سعودي (ر.س)</p>
            <p>الأسعار المعروضة شاملة ضريبة القيمة المضافة 15%</p>
        </div>
    </div>
    <p class="copy">© {{ date('Y') }} منصة براعة للتعلم — جميع الحقوق محفوظة.</p>
</footer>

@stack('scripts')
</body>
</html>
