@extends('layouts.admin')

@section('title', 'الأقسام')

@section('content')
    <div class="page-head">
        <div>
            <h1>الأقسام</h1>
            <p>أقسام الدعم التي تُسند إليها التذاكر والوكلاء.</p>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">إضافة قسم جديد</h2>
        <form action="{{ route('admin.departments.store') }}" method="POST" style="margin-top:14px;">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="name">اسم القسم</label>
                    <input type="text" name="name" id="name" class="form-control" required placeholder="مثال: الدعم الفني">
                </div>
                <div class="form-group">
                    <label class="form-label" for="description">الوصف</label>
                    <input type="text" name="description" id="description" class="form-control" placeholder="وصف مختصر للقسم">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">إضافة القسم</button>
        </form>
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>القسم</th>
                        <th>الوصف</th>
                        <th>الوكلاء</th>
                        <th>التصنيفات</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $department)
                        <tr>
                            <td><strong>{{ $department->name }}</strong></td>
                            <td>{{ $department->description ?? '—' }}</td>
                            <td>{{ $department->agents_count }}</td>
                            <td>{{ $department->categories_count }}</td>
                            <td>
                                @if($department->is_active) <span class="badge badge-success">نشط</span>
                                @else <span class="badge badge-closed">معطّل</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state">لا توجد أقسام بعد.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
