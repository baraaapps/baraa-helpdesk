@extends('layouts.admin')

@section('title', 'العملاء والمستخدمون')

@section('content')
    <div class="page-head">
        <div>
            <h1>العملاء والمستخدمون</h1>
            <p>إدارة حسابات المستخدمين وتغيير أدوارهم وأقسامهم.</p>
        </div>
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الدور</th>
                        <th>القسم</th>
                        <th>تاريخ التسجيل</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <span class="avatar" style="background: {{ $user->avatar_color }}; width:28px; height:28px; font-size:13px; vertical-align:middle; margin-inline-end:6px;">{{ mb_substr($user->name, 0, 1) }}</span>
                                {{ $user->name }}
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if($user->role === 'admin') <span class="badge badge-urgent">مدير</span>
                                @elseif($user->role === 'agent') <span class="badge badge-teal">وكيل</span>
                                @else <span class="badge badge-normal">عميل</span>
                                @endif
                            </td>
                            <td>{{ $user->department?->name ?? '—' }}</td>
                            <td>{{ $user->created_at->format('Y-m-d') }}</td>
                            <td>
                                <form action="{{ route('admin.users.role', $user) }}" method="POST" style="display:flex; gap:6px; align-items:center;">
                                    @csrf
                                    <select name="role" class="form-select" style="width:auto; padding:6px 10px; font-size:13px;">
                                        <option value="customer" {{ $user->role === 'customer' ? 'selected' : '' }}>عميل</option>
                                        <option value="agent" {{ $user->role === 'agent' ? 'selected' : '' }}>وكيل</option>
                                        <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>مدير</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">حفظ</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state">لا يوجد مستخدمون بعد.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links() }}
@endsection
