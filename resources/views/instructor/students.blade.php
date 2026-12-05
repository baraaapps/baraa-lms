@extends('layouts.admin')

@section('title', 'طلابي')

@section('content')
<h1 class="page-title">طلابي</h1>
<p class="page-sub">الطلاب المسجلون في دوراتك</p>

@if($students->isEmpty())
    <div class="empty-state"><b>لا يوجد طلاب بعد</b>سيظهر طلاب دوراتك هنا بعد تسجيلهم.</div>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الطالب</th>
                    <th>البريد الإلكتروني</th>
                    <th>الدورة</th>
                    <th>الحالة</th>
                    <th>تاريخ التسجيل</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $row)
                    @php
                        $statusLabels = ['active' => 'نشط', 'completed' => 'مكتمل', 'cancelled' => 'ملغى'];
                        $statusClass = $row->status === 'active' ? 'badge-green' : ($row->status === 'completed' ? 'badge-teal' : 'badge-red');
                    @endphp
                    <tr>
                        <td>{{ $row->student_name }}</td>
                        <td>{{ $row->student_email }}</td>
                        <td>{{ $row->course_title }}</td>
                        <td><span class="badge {{ $statusClass }}">{{ $statusLabels[$row->status] ?? $row->status }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($row->enrolled_at)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $students->links() }}</div>
@endif
@endsection
