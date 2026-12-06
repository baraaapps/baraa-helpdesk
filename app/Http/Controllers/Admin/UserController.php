<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('department')->orderBy('role')->orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'in:admin,agent,customer'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        // لا يسمح للمدير بتغيير دوره بنفسه
        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', 'لا يمكنك تغيير دور حسابك بنفسك.');
        }

        $user->update([
            'role' => $data['role'],
            'department_id' => $data['role'] === 'agent' ? ($data['department_id'] ?? null) : null,
        ]);

        return back()->with('success', 'تم تحديث دور المستخدم بنجاح.');
    }
}
