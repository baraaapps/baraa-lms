@extends('layouts.admin')

@section('title', 'إنشاء دورة جديدة')

@section('content')
<h1 class="page-title">إنشاء دورة جديدة</h1>

<form method="POST" action="{{ route('instructor.courses.store') }}" class="form-card">
    @csrf
    @include('instructor.courses.partials.form', ['course' => null])
    <button type="submit" class="btn btn-primary">إنشاء الدورة</button>
    <a href="{{ route('instructor.courses') }}" class="btn btn-outline">إلغاء</a>
</form>
@endsection
