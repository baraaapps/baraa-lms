@extends('layouts.admin')

@section('title', 'دوراتي')

@section('content')
<div class="flex-between mb-3">
    <h1 class="page-title">دوراتي</h1>
    <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary">إنشاء دورة جديدة</a>
</div>

@if($courses->count())
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدورة</th>
                    <th>الفئة</th>
                    <th>السعر (شامل الضريبة)</th>
                    <th>المستوى</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($courses as $course)
                    <tr>
                        <td><strong>{{ $course->title }}</strong><br><span class="text-muted">{{ $course->slug }}</span></td>
                        <td>{{ $course->category?->name }}</td>
                        <td>
                            @if($course->isFree())
                                مجاني
                            @else
                                {{ number_format($course->grossPrice(), 2) }} ر.س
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
                        <td>
                            <a href="{{ route('instructor.courses.edit', $course) }}" class="btn btn-sm btn-outline">تعديل</a>
                            <a href="{{ route('instructor.sections', $course) }}" class="btn btn-sm btn-primary">الأقسام والدروس</a>
                            @if($course->is_published)
                                <a href="{{ route('courses.show', $course->slug) }}" class="btn btn-sm btn-outline">عرض</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $courses->links() }}</div>
@else
    <div class="empty-state">لم تنشئ أي دورة بعد. <a href="{{ route('instructor.courses.create') }}">أنشئ دورتك الأولى</a>.</div>
@endif
@endsection
