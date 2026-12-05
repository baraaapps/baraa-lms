@extends('layouts.admin')

@section('title', 'تعديل الدورة: '.$course->title)

@section('content')
<h1 class="page-title">تعديل الدورة: {{ $course->title }}</h1>

<form method="POST" action="{{ route('instructor.courses.update', $course) }}" class="form-card">
    @csrf
    @method('PUT')
    @include('instructor.courses.partials.form', ['course' => $course])
    <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
    <a href="{{ route('instructor.courses') }}" class="btn btn-outline">إلغاء</a>
</form>
@endsection
