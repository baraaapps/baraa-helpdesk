@extends('layouts.admin')

@section('title', 'تصنيفات التذاكر')

@section('content')
    <div class="page-head">
        <div>
            <h1>تصنيفات التذاكر</h1>
            <p>تصنيفات التذاكر المرتبطة بأقسام الدعم.</p>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">إضافة تصنيف جديد</h2>
        <form action="{{ route('admin.categories.store') }}" method="POST" style="margin-top:14px;">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="name">اسم التصنيف</label>
                    <input type="text" name="name" id="name" class="form-control" required placeholder="مثال: مشكلة تقنية">
                </div>
                <div class="form-group">
                    <label class="form-label" for="department_id">القسم</label>
                    <select name="department_id" id="department_id" class="form-select" required>
                        <option value="">— اختر القسم —</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">إضافة التصنيف</button>
        </form>
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>التصنيف</th>
                        <th>القسم</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td><strong>{{ $category->name }}</strong></td>
                            <td>{{ $category->department?->name ?? '—' }}</td>
                            <td>
                                @if($category->is_active) <span class="badge badge-success">نشط</span>
                                @else <span class="badge badge-closed">معطّل</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty-state">لا توجد تصنيفات بعد.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
