@extends('layouts.admin')

@section('title', 'أقسام ودروس: '.$course->title)

@section('content')
<div class="flex-between mb-3">
    <h1 class="page-title">أقسام ودروس: {{ $course->title }}</h1>
    <a href="{{ route('instructor.courses.edit', $course) }}" class="btn btn-outline">تعديل بيانات الدورة</a>
</div>

<form method="POST" action="{{ route('instructor.sections.store', $course) }}" class="form-card mb-4">
    @csrf
    <h2 class="section-head">إضافة قسم جديد</h2>
    <div class="form-group">
        <label for="section-title">عنوان القسم *</label>
        <input type="text" name="title" id="section-title" class="form-control" required>
        @error('title')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
        <label for="section-description">وصف القسم</label>
        <textarea name="description" id="section-description" class="form-control" rows="2"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">إضافة القسم</button>
</form>

@forelse($course->sections as $section)
    <div class="form-card mb-4">
        <h2 class="section-head">{{ $section->title }}</h2>
        @if($section->description)
            <p class="text-muted">{{ $section->description }}</p>
        @endif
        <ul class="mb-3">
            @forelse($section->lessons as $lesson)
                <li>
                    {{ $lesson->title }}
                    <span class="text-muted">({{ $lesson->typeLabel() }} — {{ $lesson->duration_minutes }} دقيقة)</span>
                    @if($lesson->is_free_preview)
                        <span class="badge badge-green">معاينة مجانية</span>
                    @endif
                </li>
            @empty
                <li class="text-muted">لا توجد دروس في هذا القسم بعد.</li>
            @endforelse
        </ul>

        <form method="POST" action="{{ route('instructor.lessons.store', $section) }}">
            @csrf
            <h3>إضافة درس إلى هذا القسم</h3>
            <div class="form-group">
                <label>عنوان الدرس *</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>نوع الدرس *</label>
                <select name="type" class="form-control" required>
                    <option value="text">نص</option>
                    <option value="video">فيديو</option>
                    <option value="attachment">ملف مرفق</option>
                </select>
            </div>
            <div class="form-group">
                <label>المحتوى (نص الدرس أو رابط الفيديو أو مسار الملف)</label>
                <textarea name="content" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>المدة بالدقائق</label>
                <input type="number" name="duration_minutes" class="form-control" min="0" value="0">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_free_preview" value="1">
                    معاينة مجانية (متاح بدون تسجيل)
                </label>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">إضافة الدرس</button>
        </form>
    </div>
@empty
    <div class="empty-state">لا توجد أقسام بعد — أضف أول قسم أعلاه.</div>
@endforelse
@endsection
