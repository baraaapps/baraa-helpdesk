<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\TicketCategory;
use Illuminate\Http\Request;

class TicketCategoryController extends Controller
{
    public function index()
    {
        $categories = TicketCategory::with('department')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('admin.categories.index', compact('categories', 'departments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
        ], [
            'name.required' => 'اسم التصنيف مطلوب.',
            'department_id.required' => 'القسم مطلوب.',
            'department_id.exists' => 'القسم المحدد غير موجود.',
        ]);

        TicketCategory::create($data);

        return back()->with('success', 'تم إنشاء التصنيف بنجاح.');
    }

    public function update(Request $request, TicketCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $data['name'],
            'department_id' => $data['department_id'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'تم تحديث التصنيف بنجاح.');
    }
}
