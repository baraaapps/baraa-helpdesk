@extends('layouts.admin')

@section('title', 'إنشاء تذكرة جديدة')

@section('content')
    <div class="page-head">
        <div>
            <h1>إنشاء تذكرة جديدة</h1>
            <p>أنشئ تذكرة نيابة عن عميل (مكالمة هاتفية أو بريد إلكتروني).</p>
        </div>
        <a href="{{ route('agent.tickets.index') }}" class="btn btn-outline">← كل التذاكر</a>
    </div>

    <div class="card">
        <form action="{{ route('agent.tickets.store') }}" method="POST">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="customer_id">العميل</label>
                    <select id="customer_id" name="customer_id" class="form-control" required>
                        <option value="">— اختر العميل —</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }} ({{ $customer->email }})</option>
                        @endforeach
                    </select>
                    @error('customer_id') <div class="form-error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="category_id">التصنيف</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <option value="">— اختر التصنيف —</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }} ({{ $category->department->name }})</option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="priority">الأولوية</label>
                    <select id="priority" name="priority" class="form-control" required>
                        @foreach(\App\Models\Ticket::PRIORITY_LABELS as $value => $label)
                            <option value="{{ $value }}" {{ old('priority', 'normal') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority') <div class="form-error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="subject">الموضوع</label>
                    <input type="text" id="subject" name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="255">
                    @error('subject') <div class="form-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="body">وصف المشكلة (رسالة العميل الأولى)</label>
                <textarea id="body" name="body" rows="5" class="form-control">{{ old('body') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">إنشاء التذكرة</button>
        </form>
    </div>
@endsection
