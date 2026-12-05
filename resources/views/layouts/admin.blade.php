<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة التحكم') — منصة براعة للتعلم</title>
    <link rel="stylesheet" href="{{ asset('css/lms.css') }}">
    @stack('styles')
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="{{ route('lms.home') }}" class="logo">
            <span class="logo-mark">ب</span>
            <span>براعة<small>منصة براعة للتعلم</small></span>
        </a>
        <nav>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">لوحة التحكم</a>
                @if(Route::has('admin.courses'))
                    <a href="{{ route('admin.courses') }}" class="{{ request()->routeIs('admin.courses*') ? 'active' : '' }}">الدورات</a>
                @endif
                <a href="{{ route('admin.students') }}" class="{{ request()->routeIs('admin.students') ? 'active' : '' }}">الطلاب</a>
                <a href="{{ route('admin.payments') }}" class="{{ request()->routeIs('admin.payments') ? 'active' : '' }}">المدفوعات</a>
                <a href="{{ route('admin.coupons') }}" class="{{ request()->routeIs('admin.coupons') ? 'active' : '' }}">الكوبونات</a>
                <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}">الإعدادات</a>
            @else
                <a href="{{ route('instructor.dashboard') }}" class="{{ request()->routeIs('instructor.dashboard') ? 'active' : '' }}">لوحة تحكم المدرب</a>
                @if(Route::has('instructor.courses'))
                    <a href="{{ route('instructor.courses') }}" class="{{ request()->routeIs('instructor.courses*') ? 'active' : '' }}">دوراتي</a>
                @endif
                <a href="{{ route('instructor.students') }}" class="{{ request()->routeIs('instructor.students') ? 'active' : '' }}">الطلاب</a>
                <a href="{{ route('instructor.earnings') }}" class="{{ request()->routeIs('instructor.earnings') ? 'active' : '' }}">الأرباح</a>
            @endif
            <a href="{{ route('lms.home') }}">عرض الموقع</a>
            <a href="{{ route('logout') }}"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">تسجيل الخروج</a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none">@csrf</form>
        </nav>
    </aside>
    <div class="admin-main">
        <div class="admin-topbar">
            <strong>منصة براعة للتعلم</strong>
            <span class="date">{{ now()->format('Y-m-d') }} — {{ auth()->user()?->name }}</span>
        </div>
        <div class="admin-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
