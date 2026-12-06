<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Macro;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MacroController extends Controller
{
    public function index(): View
    {
        return view('agent.macros.index', [
            'macros' => Macro::with(['category', 'creator'])->latest()->paginate(15),
            'categories' => TicketCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
        ]);

        Macro::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category_id' => $validated['category_id'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'تمت إضافة الرد الجاهز.');
    }

    public function update(Request $request, Macro $macro): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
        ]);

        $macro->update([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category_id' => $validated['category_id'] ?? null,
        ]);

        return back()->with('success', 'تم تحديث الرد الجاهز.');
    }

    public function destroy(Macro $macro): RedirectResponse
    {
        $macro->delete();

        return back()->with('success', 'تم حذف الرد الجاهز.');
    }
}
