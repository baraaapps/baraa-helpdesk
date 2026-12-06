<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Macro;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        protected TicketService $tickets,
        protected AssignmentService $assignment,
    ) {}

    /** لوحة تحكم الوكيل: مؤشرات + أحدث التذاكر. */
    public function dashboard(): View
    {
        $user = auth()->user();

        return view('agent.dashboard', [
            'openCount' => Ticket::open()->count(),
            'unassignedCount' => Ticket::open()->whereNull('agent_id')->count(),
            'overdueCount' => Ticket::overdue()->count(),
            'myCount' => Ticket::open()->where('agent_id', $user->id)->count(),
            'myTickets' => Ticket::where('agent_id', $user->id)->open()
                ->with(['customer', 'category'])->latest()->limit(5)->get(),
            'recentTickets' => Ticket::with(['customer', 'agent', 'category'])
                ->latest()->limit(10)->get(),
        ]);
    }

    /** قائمة التذاكر مع فلاتر: حالة، أولوية، تصنيف، وكيل، بحث. */
    public function index(Request $request): View
    {
        $query = Ticket::with(['customer', 'agent', 'category', 'department'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('agent_id')) {
            if ($request->input('agent_id') === 'unassigned') {
                $query->whereNull('agent_id');
            } else {
                $query->where('agent_id', $request->integer('agent_id'));
            }
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', $search)
                    ->orWhere('number', 'like', $search);
            });
        }

        return view('agent.tickets.index', [
            'tickets' => $query->paginate(15)->withQueryString(),
            'categories' => TicketCategory::orderBy('name')->get(),
            'agents' => User::whereIn('role', ['agent', 'admin'])->orderBy('name')->get(),
            'filters' => $request->only(['status', 'priority', 'category_id', 'agent_id', 'search']),
        ]);
    }

    /** عرض تذكرة مع سلسلة الردود. */
    public function show(Ticket $ticket): View
    {
        $ticket->load(['customer', 'agent', 'department', 'category', 'replies.user', 'attachments.user']);

        return view('agent.tickets.show', [
            'ticket' => $ticket,
            'macros' => Macro::orderBy('title')->get(),
            'agents' => User::where('role', 'agent')
                ->where('department_id', $ticket->department_id)
                ->orderBy('name')->get(),
            'allowedStatuses' => Ticket::TRANSITIONS[$ticket->status] ?? [],
        ]);
    }

    /** نموذج إنشاء تذكرة نيابة عن عميل. */
    public function create(): View
    {
        return view('agent.tickets.create', [
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'categories' => TicketCategory::with('department')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:users,id'],
            'category_id' => ['required', 'exists:ticket_categories,id'],
            'subject' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'body' => ['nullable', 'string'],
        ]);

        $customer = User::findOrFail($validated['customer_id']);

        $ticket = $this->tickets->createTicket([
            'category_id' => $validated['category_id'],
            'subject' => $validated['subject'],
            'priority' => $validated['priority'],
            'source' => 'agent',
        ], $customer);

        if (! empty($validated['body'])) {
            $this->tickets->addReply($ticket, $customer, $validated['body']);
        }

        return redirect()->route('agent.tickets.show', $ticket)
            ->with('success', 'تم إنشاء التذكرة '.$ticket->number.' بنجاح.');
    }

    /** رد عام على التذكرة + مرفق اختياري + إدراج ماكرو. */
    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['nullable', 'string'],
            'macro_id' => ['nullable', 'exists:macros,id'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,txt,zip'],
        ]);

        $body = $validated['body'] ?? '';
        $macro = null;

        if (! empty($validated['macro_id'])) {
            $macro = Macro::findOrFail($validated['macro_id']);
            $body = $body !== '' ? $body : $macro->body;
            $macro->incrementUsage();
        }

        if (trim($body) === '') {
            return back()->with('error', 'اكتب نص الرد أو اختر رداً جاهزاً.');
        }

        $reply = $this->tickets->addReply($ticket, auth()->user(), $body);

        // Worker 5 fix: notify the customer that an agent replied (in-app only).
        if ((int) $ticket->customer_id !== (int) auth()->id()) {
            Notification::notify(
                (int) $ticket->customer_id,
                'agent_reply',
                'رد جديد على تذكرتك '.$ticket->number,
                'أضاف فريق الدعم رداً على تذكرتك: '.$ticket->subject,
                '/portal/tickets/'.$ticket->id
            );
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('attachments', 'public');

            TicketAttachment::create([
                'ticket_id' => $ticket->id,
                'reply_id' => $reply->id,
                'user_id' => auth()->id(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        return back()->with('success', 'تم إرسال الرد.');
    }

    /** تغيير حالة التذكرة. */
    public function changeStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', Ticket::STATUSES)],
        ]);

        try {
            $this->tickets->changeStatus($ticket, $validated['status'], auth()->user());
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تحديث حالة التذكرة.');
    }

    /** إسناد التذكرة إلى وكيل. */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'agent_id' => ['required', 'exists:users,id'],
        ]);

        try {
            $this->assignment->assign($ticket, User::findOrFail($validated['agent_id']));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Worker 5 fix: notify the assigned agent (in-app only).
        if ((int) $validated['agent_id'] !== (int) auth()->id()) {
            Notification::notify(
                (int) $validated['agent_id'],
                'ticket_assigned',
                'تم إسناد تذكرة إليك: '.$ticket->number,
                'تم إسناد التذكرة «'.$ticket->subject.'» إليك.',
                '/agent/tickets/'.$ticket->id
            );
        }

        return back()->with('success', 'تم إسناد التذكرة.');
    }

    /** ملاحظة داخلية (لا تظهر للعميل). */
    public function note(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string'],
        ]);

        $this->tickets->addReply($ticket, auth()->user(), $validated['body'], true);

        return back()->with('success', 'تم حفظ الملاحظة الداخلية.');
    }
}
