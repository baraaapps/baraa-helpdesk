@extends('layouts.admin')

@section('title', 'الردود الجاهزة')

@section('content')
    <div class="page-head">
        <div>
            <h1>الردود الجاهزة (ماكرو)</h1>
            <p>قوالب ردود جاهزة يستخدمها الوكلاء داخل التذاكر.</p>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">إضافة رد جاهز جديد</h2>
        <form action="{{ route('agent.macros.store') }}" method="POST">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="title">العنوان</label>
                    <input type="text" id="title" name="title" class="form-control" value="{{ old('title') }}" required maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label" for="category_id">التصنيف (اختياري)</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">— بدون تصنيف —</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="body">نص الرد</label>
                <textarea id="body" name="body" rows="4" class="form-control" required>{{ old('body') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">إضافة الرد الجاهز</button>
        </form>
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>العنوان</th>
                        <th>النص</th>
                        <th>التصنيف</th>
                        <th>عدد الاستخدامات</th>
                        <th>أضافه</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($macros as $macro)
                        <tr>
                            <td><strong>{{ $macro->title }}</strong></td>
                            <td>{{ \Illuminate\Support\Str::limit($macro->body, 120) }}</td>
                            <td>{{ $macro->category?->name ?? '—' }}</td>
                            <td>{{ $macro->usage_count }}</td>
                            <td>{{ $macro->creator?->name ?? '—' }}</td>
                            <td>
                                <form action="{{ route('agent.macros.destroy', $macro) }}" method="POST" style="display:inline;" onsubmit="return confirm('حذف هذا الرد الجاهز؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                                </form>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" style="background: var(--bg);">
                                <form action="{{ route('agent.macros.update', $macro) }}" method="POST" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="title" value="{{ $macro->title }}" class="form-control" style="flex:1; min-width:160px;" required>
                                    <select name="category_id" class="form-control" style="width:auto;">
                                        <option value="">— بدون تصنيف —</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ $macro->category_id === $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="body" value="{{ $macro->body }}" class="form-control" style="flex:2; min-width:220px;" required>
                                    <button type="submit" class="btn btn-outline btn-sm">تحديث</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state">لا توجد ردود جاهزة بعد.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:16px;">
            {{ $macros->links() }}
        </div>
    </div>
@endsection
