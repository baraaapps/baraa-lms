@extends('layouts.admin')

@section('title', 'الدورات')

@section('content')
<div class="flex-between mb-3">
    <h1 class="page-title">الدورات</h1>
</div>

@if($courses->count())
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدورة</th>
                    <th>الفئة</th>
                    <th>المدرب</th>
                    <th>السعر (قبل الضريبة)</th>
                    <th>المستوى</th>
                    <th>الحالة</th>
                    <th>مميزة</th>
                    <th>إجراء</th>
                </tr>
            </thead>
            <tbody>
                @foreach($courses as $course)
                    <tr>
                        <td>
                            <strong>{{ $course->title }}</strong><br>
                            <span class="text-muted">{{ $course->slug }}</span>
                        </td>
                        <td>{{ $course->category?->name }}</td>
                        <td>{{ $course->instructor?->name }}</td>
                        <td>
                            @if($course->isFree())
                                مجاني
                            @else
                                {{ number_format((float) $course->price, 2) }} ر.س
                            @endif
                        </td>
                        <td>{{ $course->levelLabel() }}</td>
                        <td>
                            @if($course->is_published)
                                <span class="badge badge-green">منشورة</span>
                            @else
                                <span class="badge badge-gray">مسودة</span>
                            @endif
                        </td>
                        <td>{{ $course->is_featured ? 'نعم' : '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.courses.toggle-publish', $course) }}" style="display:inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $course->is_published ? 'btn-outline' : 'btn-primary' }}">
                                    {{ $course->is_published ? 'إلغاء النشر' : 'نشر' }}
                                </button>
                            </form>
                            <a href="{{ route('courses.show', $course->slug) }}" class="btn btn-sm btn-outline">عرض</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $courses->links() }}</div>
@else
    <div class="empty-state">لا توجد دورات بعد.</div>
@endif
@endsection
