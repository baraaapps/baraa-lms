@extends('layouts.admin')

@section('title', 'الطلاب')

@section('content')
<h1 class="page-title">الطلاب</h1>
<p class="page-sub">جميع الطلاب المسجلين في المنصة ({{ $students->total() }})</p>

@if($students->isEmpty())
    <div class="empty-state"><b>لا يوجد طلاب بعد</b>سيظهر الطلاب هنا بعد تسجيلهم.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم</th>
                    <th>البريد الإلكتروني</th>
                    <th>تاريخ التسجيل</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                    <tr>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->email }}</td>
                        <td>{{ $student->created_at->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $students->links() }}</div>
@endif
@endsection
