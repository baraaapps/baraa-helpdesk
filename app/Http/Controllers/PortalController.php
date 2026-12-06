<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Services\KbService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalController extends Controller
{
    public function __construct(protected KbService $kb) {}

    public static array $statusLabels = Ticket::STATUS_LABELS;

    public static array $priorityLabels = Ticket::PRIORITY_LABELS;

    /** تذاكري: العميل يرى تذاكره، الوكيل يرى المُسندة إليه، المدير يرى الكل. */
    public function index()
    {
        $user = Auth::user();
        $tickets = collect();

        if (class_exists(Ticket::class)) {
            $query = Ticket::with(['category', 'department'])->latest();
            if ($user->isCustomer()) {
                $query->where('customer_id', $user->id);
            } elseif ($user->isAgent()) {
                $query->where('agent_id', $user->id);
            }
            $tickets = $query->paginate(15);
        }

        return view('portal.index', [
            'tickets' => $tickets,
            'statusLabels' => self::$statusLabels,
            'priorityLabels' => self::$priorityLabels,
        ]);
    }

    public function create(Request $request)
    {
        $categories = TicketCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $suggestions = collect();
        $subject = trim((string) $request->query('subject', ''));
        if ($subject !== '') {
            $suggestions = $this->kb->suggestForTicket($subject, '');
        }

        return view('portal.tickets.create', compact('categories', 'suggestions', 'subject'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:ticket_categories,id'],
            'subject' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'body' => ['required', 'string', 'min:10'],
        ]);

        $user = Auth::user();
        $data = [
            'category_id' => $validated['category_id'],
            'subject' => $validated['subject'],
            'priority' => $validated['priority'],
            'body' => $validated['body'],
            'source' => 'portal',
        ];

        if (class_exists(TicketService::class)) {
            $ticket = app(TicketService::class)->createTicket($data, $user);

            // إن لم يحفظ TicketService نص الرسالة الأولى كردّ، أضِفه هنا.
            $this->ensureFirstReply($ticket, $validated['body'], $user->id);
        } elseif (class_exists(Ticket::class)) {
            $ticket = $this->createTicketDirectly($validated, $user);
        } else {
            // نموذج التذكرة من Worker 2 لم يصل بعد — لا يمكن إنشاء التذكرة.
            abort(503, 'خدمة التذاكر غير متاحة بعد، جرّب لاحقاً.');
        }

        return redirect()
            ->route('portal.tickets.show', $ticket)
            ->with('success', 'تم إنشاء تذكرتك بنجاح ('.$ticket->number.')، وسيتواصل معك فريق الدعم قريباً.');
    }

    public function show(Ticket $ticket)
    {
        $this->authorizePortalTicket($ticket);

        $replies = $ticket->publicReplies()->with('user')->get();

        return view('portal.tickets.show', [
            'ticket' => $ticket,
            'replies' => $replies,
            'statusLabels' => self::$statusLabels,
            'priorityLabels' => self::$priorityLabels,
        ]);
    }

    /** رد العميل على تذكرته: waiting ← open. */
    public function reply(Request $request, Ticket $ticket)
    {
        $this->authorizePortalTicket($ticket);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2'],
        ]);

        if (in_array($ticket->status, ['closed'], true)) {
            return redirect()->route('portal.tickets.show', $ticket)->with('error', 'هذه التذكرة مغلقة ولا يمكن الرد عليها.');
        }

        $addedViaService = false;
        if (class_exists(TicketService::class) && method_exists(TicketService::class, 'addReply')) {
            app(TicketService::class)->addReply($ticket, Auth::user(), $validated['body'], false);
            $addedViaService = true;
        }

        if (! $addedViaService && class_exists(TicketReply::class)) {
            TicketReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'body' => $validated['body'],
                'is_internal' => false,
            ]);
            if ($ticket->status === 'waiting') {
                $ticket->update(['status' => 'open']);
            }
        }

        return redirect()
            ->route('portal.tickets.show', $ticket)
            ->with('success', 'تم إرسال ردّك بنجاح.');
    }

    /** تقييم رضا العميل (CSAT): فقط عند resolved/closed ولم يقيّم من قبل. */
    public function rate(Request $request, Ticket $ticket)
    {
        $this->authorizePortalTicket($ticket);

        if (Setting::get('csat_enabled', '1') !== '1') {
            return redirect()->route('portal.tickets.show', $ticket)->with('error', 'تقييم الرضا غير مفعّل حالياً.');
        }

        if (! in_array($ticket->status, ['resolved', 'closed'], true)) {
            return redirect()->route('portal.tickets.show', $ticket)->with('error', 'يمكنك تقييم التذكرة بعد حلّها فقط.');
        }

        if ($ticket->csat_rating !== null) {
            return redirect()->route('portal.tickets.show', $ticket)->with('error', 'لقد قيّمت هذه التذكرة من قبل.');
        }

        $validated = $request->validate([
            'csat_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'csat_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticket->update([
            'csat_rating' => $validated['csat_rating'],
            'csat_comment' => $validated['csat_comment'] ?? null,
        ]);

        return redirect()
            ->route('portal.tickets.show', $ticket)
            ->with('success', 'شكراً لك! تم تسجيل تقييمك.');
    }

    /** العميل يرى تذاكره فقط؛ المدير والوكيل يرون أي تذكرة. */
    protected function authorizePortalTicket(Ticket $ticket): void
    {
        $user = Auth::user();
        if ($user->isCustomer() && (int) $ticket->customer_id !== (int) $user->id) {
            abort(403, 'هذه التذكرة ليست لك.');
        }
    }

    /**
     * إنشاء مباشر احتياطياً إذا لم يتوفر TicketService بعد
     * (حسب عقد الـ spec: رقم TKT-{Y}-{seq 4 أرقام}، القسم من التصنيف).
     */
    protected function createTicketDirectly(array $validated, $user): Ticket
    {
        $category = TicketCategory::findOrFail($validated['category_id']);

        $year = now()->format('Y');
        $seq = Ticket::where('number', 'like', 'TKT-'.$year.'-%')->count() + 1;
        do {
            $number = sprintf('TKT-%s-%04d', $year, $seq);
            $seq++;
        } while (Ticket::where('number', $number)->exists());

        $ticket = Ticket::create([
            'number' => $number,
            'customer_id' => $user->id,
            'agent_id' => null,
            'department_id' => $category->department_id,
            'category_id' => $category->id,
            'subject' => $validated['subject'],
            'priority' => $validated['priority'],
            'status' => 'open',
            'source' => 'portal',
        ]);

        if (class_exists(TicketReply::class)) {
            TicketReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'body' => $validated['body'],
                'is_internal' => false,
            ]);
        }

        return $ticket;
    }

    protected function ensureFirstReply(Ticket $ticket, string $body, int $userId): void
    {
        if (! class_exists(TicketReply::class)) {
            return;
        }

        try {
            if ($ticket->replies()->count() === 0) {
                TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $userId,
                    'body' => $body,
                    'is_internal' => false,
                ]);
            }
        } catch (\Throwable) {
            // علاقة replies غير موجودة بعد عند Worker 2 — يتولى المنسّق الدمج.
        }
    }
}
