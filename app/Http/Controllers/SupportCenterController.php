<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SupportRoutingRule;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\User;
use App\Services\SupportTicketService;
use App\Support\SupportHelpCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportCenterController extends Controller
{
    public function __construct(private readonly SupportTicketService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('category', ''));

        $categories = collect(SupportHelpCatalog::categories());
        $faqs = collect(SupportHelpCatalog::faqs());

        if ($selectedCategory !== '') {
            $faqs = $faqs->filter(fn (array $faq) => $faq['category'] === $selectedCategory)->values();
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $faqs = $faqs->filter(function (array $faq) use ($needle): bool {
                return str_contains(mb_strtolower($faq['question']), $needle)
                    || str_contains(mb_strtolower($faq['answer']), $needle);
            })->values();
        }

        $recentMyTickets = SupportTicket::query()
            ->where('requester_id', $user->id)
            ->latest('created_at')
            ->take(3)
            ->get();

        $myTicketCount = SupportTicket::query()
            ->where('requester_id', $user->id)
            ->count();

        $staffOpenCount = Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class)
            ? $this->service->staffQueueQuery($user)
                ->whereNotIn('status', [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED])
                ->count()
            : 0;

        return view('support.index', [
            'categories' => $categories,
            'faqs' => $faqs,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'recentMyTickets' => $recentMyTickets,
            'myTicketCount' => $myTicketCount,
            'canManageQueue' => Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class),
            'canManageRouting' => Gate::forUser($user)->allows('manageRouting', SupportTicket::class),
            'staffOpenCount' => $staffOpenCount,
            'routingRules' => $this->service->activeRoutingRules()->keyBy('category'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $rules = $this->service->activeRoutingRules();
        $preselectedCategory = trim((string) $request->query('category', ''));

        return view('support.create', [
            'user' => $user,
            'rules' => $rules,
            'preselectedCategory' => $preselectedCategory,
            'allowedExtensions' => SupportTicketService::ALLOWED_EXTENSIONS,
            'maxAttachmentMb' => (int) (SupportTicketService::MAX_ATTACHMENT_KB / 1024),
            'canManageQueue' => Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class),
            'canManageRouting' => Gate::forUser($user)->allows('manageRouting', SupportTicket::class),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validCategories = $this->service->activeRoutingRules()->pluck('category')->all();

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in($validCategories)],
            'subject' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                'max:' . SupportTicketService::MAX_ATTACHMENT_KB,
                'mimes:' . implode(',', SupportTicketService::ALLOWED_EXTENSIONS),
            ],
        ]);

        $ticket = $this->service->createTicket(
            $request->user(),
            $validated['category'],
            $validated['subject'],
            $validated['description'],
            $request->file('attachment')
        );

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Support ticket ' . $ticket->ticket_number . ' submitted and routed to ' . $ticket->assigned_office . '.');
    }

    public function myTickets(Request $request): View
    {
        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $query = SupportTicket::query()
            ->where('requester_id', $user->id)
            ->with('assignee:id,name,role');

        if ($statusFilter !== '' && array_key_exists($statusFilter, SupportTicket::STATUSES)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $needle = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(ticket_number) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(subject) LIKE ?', [$needle]);
            });
        }

        $tickets = $query->orderByDesc('created_at')->paginate(12)->withQueryString();
        $rulesByCategory = $this->service->allRoutingRules()->keyBy('category');

        return view('support.my_tickets', [
            'tickets' => $tickets,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => SupportTicket::STATUSES,
            'rulesByCategory' => $rulesByCategory,
            'canManageQueue' => Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class),
            'canManageRouting' => Gate::forUser($user)->allows('manageRouting', SupportTicket::class),
        ]);
    }

    public function manage(Request $request): View
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class), 403);

        $scope = $user->role === 'celp_head' && $request->query('scope') === 'all' ? 'all' : 'assigned';
        $statusFilter = trim((string) $request->query('status', ''));
        $categoryFilter = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $baseQuery = $this->service->staffQueueQuery($user, $scope === 'all');

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_ASSIGNED])->count(),
            'in_progress' => (clone $baseQuery)->where('status', SupportTicket::STATUS_IN_PROGRESS)->count(),
            'waiting_for_user' => (clone $baseQuery)->where('status', SupportTicket::STATUS_WAITING_FOR_USER)->count(),
            'escalated' => (clone $baseQuery)->where('status', SupportTicket::STATUS_ESCALATED)->count(),
            'resolved' => (clone $baseQuery)->where('status', SupportTicket::STATUS_RESOLVED)->count(),
        ];

        $listQuery = clone $baseQuery;

        if ($statusFilter !== '' && array_key_exists($statusFilter, SupportTicket::STATUSES)) {
            $listQuery->where('status', $statusFilter);
        }

        if ($categoryFilter !== '') {
            $listQuery->where('category', $categoryFilter);
        }

        if ($search !== '') {
            $needle = '%' . mb_strtolower($search) . '%';
            $listQuery->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(ticket_number) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(subject) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(requester_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(requester_email) LIKE ?', [$needle]);
            });
        }

        $tickets = $listQuery->orderByDesc('updated_at')->paginate(15)->withQueryString();
        $rulesByCategory = $this->service->allRoutingRules()->keyBy('category');

        return view('support.manage', [
            'tickets' => $tickets,
            'counts' => $counts,
            'scope' => $scope,
            'statusFilter' => $statusFilter,
            'categoryFilter' => $categoryFilter,
            'search' => $search,
            'statuses' => SupportTicket::STATUSES,
            'rulesByCategory' => $rulesByCategory,
            'isCelpHead' => $user->role === 'celp_head',
            'canManageQueue' => true,
            'canManageRouting' => Gate::forUser($user)->allows('manageRouting', SupportTicket::class),
        ]);
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('view', $ticket), 403);

        $ticket->load([
            'requester:id,name,email,role,organization_name',
            'assignee:id,name,email,role',
            'messages.author:id,name,role',
            'messages.attachments',
            'attachments',
            'statusHistories.actor:id,name,role',
            'assignmentHistories.actor:id,name,role',
            'assignmentHistories.fromUser:id,name,role',
            'assignmentHistories.toUser:id,name,role',
        ]);

        $canManage = Gate::forUser($user)->allows('manage', $ticket);
        $canReply = Gate::forUser($user)->allows('reply', $ticket);
        $isRequester = (int) $ticket->requester_id === (int) $user->id;
        $canReopen = $isRequester && $this->service->canReopen($ticket);

        $staffUsers = $canManage
            ? User::query()
                ->whereIn('role', SupportTicket::SUPPORT_ROLES)
                ->where('is_active', true)
                ->orderBy('role')
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
            : collect();

        return view('support.show', [
            'ticket' => $ticket,
            'categoryLabel' => $this->service->categoryLabel($ticket->category),
            'initialAttachments' => $ticket->attachments->whereNull('message_id'),
            'canManage' => $canManage,
            'canReply' => $canReply,
            'isRequester' => $isRequester,
            'canReopen' => $canReopen,
            'reopenWindowDays' => $this->service->reopenWindowDays($ticket),
            'statuses' => SupportTicket::STATUSES,
            'supportRoles' => [
                'celp_secretary' => 'CELP Secretary',
                'coordinator' => 'CELP Coordinator',
                'csa_director' => 'CSA Director',
                'celp_head' => 'CELP Head / System Admin',
            ],
            'staffUsers' => $staffUsers,
            'allowedExtensions' => SupportTicketService::ALLOWED_EXTENSIONS,
            'maxAttachmentMb' => (int) (SupportTicketService::MAX_ATTACHMENT_KB / 1024),
            'canManageQueue' => Gate::forUser($user)->allows('accessStaffQueue', SupportTicket::class),
            'canManageRouting' => Gate::forUser($user)->allows('manageRouting', SupportTicket::class),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('reply', $ticket), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'attachment' => [
                'nullable',
                'file',
                'max:' . SupportTicketService::MAX_ATTACHMENT_KB,
                'mimes:' . implode(',', SupportTicketService::ALLOWED_EXTENSIONS),
            ],
            'request_more_info' => ['nullable', 'boolean'],
        ]);

        $requestMoreInfo = Gate::forUser($user)->allows('manage', $ticket)
            && (bool) ($validated['request_more_info'] ?? false);

        $this->service->addReply(
            $ticket,
            $user,
            $validated['body'],
            $request->file('attachment'),
            $requestMoreInfo
        );

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Reply posted on ' . $ticket->ticket_number . '.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('manage', $ticket), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(SupportTicket::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->updateStatus($ticket, $user, $validated['status'], $validated['note'] ?? null);

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Ticket status updated to ' . SupportTicket::STATUSES[$validated['status']] . '.');
    }

    public function reassign(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('manage', $ticket), 403);

        $validated = $request->validate([
            'assigned_role' => ['required', 'string', Rule::in(SupportTicket::SUPPORT_ROLES)],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->reassign(
            $ticket,
            $user,
            $validated['assigned_role'],
            isset($validated['assigned_to_user_id']) ? (int) $validated['assigned_to_user_id'] : null,
            $validated['note'] ?? null
        );

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Ticket reassigned successfully.');
    }

    public function escalate(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('manage', $ticket), 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->escalate($ticket, $user, $validated['note'] ?? null);

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Ticket escalated to ' . $ticket->fresh()->assigned_office . '.');
    }

    public function confirmResolution(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('confirmOrReopen', $ticket), 403);

        $this->service->updateStatus(
            $ticket,
            $user,
            SupportTicket::STATUS_CLOSED,
            'Requester confirmed resolution and closed the ticket.'
        );

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Thank you! Ticket ' . $ticket->ticket_number . ' is now closed.');
    }

    public function reopen(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('confirmOrReopen', $ticket), 403);

        if (! $this->service->canReopen($ticket)) {
            return redirect()
                ->route('support.tickets.show', $ticket)
                ->withErrors(['reopen' => 'The reopen window for this resolved ticket has expired. Please submit a new support request.']);
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->updateStatus(
            $ticket,
            $user,
            SupportTicket::STATUS_IN_PROGRESS,
            $validated['note'] ?? 'Requester reopened the resolved ticket.'
        );

        return redirect()
            ->route('support.tickets.show', $ticket)
            ->with('status', 'Ticket ' . $ticket->ticket_number . ' has been reopened.');
    }

    public function downloadAttachment(Request $request, SupportTicketAttachment $attachment): StreamedResponse
    {
        $ticket = $attachment->ticket;
        abort_unless($ticket && Gate::forUser($request->user())->allows('view', $ticket), 403);

        $disk = Storage::disk(SupportTicketService::ATTACHMENT_DISK);
        abort_unless($disk->exists($attachment->stored_path), 404);

        return $disk->download($attachment->stored_path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function routing(Request $request): View
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('manageRouting', SupportTicket::class), 403);

        $rules = $this->service->allRoutingRules();
        $staffUsers = User::query()
            ->whereIn('role', SupportTicket::SUPPORT_ROLES)
            ->where('is_active', true)
            ->orderBy('role')
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('support.routing', [
            'rules' => $rules,
            'staffUsers' => $staffUsers,
            'supportRoles' => [
                'celp_secretary' => 'CELP Secretary',
                'coordinator' => 'CELP Coordinator',
                'csa_director' => 'CSA Director',
                'celp_head' => 'CELP Head / System Admin',
            ],
            'canManageQueue' => true,
            'canManageRouting' => true,
        ]);
    }

    public function updateRouting(Request $request, SupportRoutingRule $rule): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('manageRouting', SupportTicket::class), 403);

        $validated = $request->validate([
            'office_label' => ['required', 'string', 'max:120'],
            'primary_role' => ['required', 'string', Rule::in(SupportTicket::SUPPORT_ROLES)],
            'primary_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'escalation_role' => ['nullable', 'string', Rule::in(SupportTicket::SUPPORT_ROLES)],
            'escalation_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reopen_window_days' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $rule->update([
            'office_label' => trim($validated['office_label']),
            'primary_role' => $validated['primary_role'],
            'primary_user_id' => $validated['primary_user_id'] ?? null,
            'escalation_role' => $validated['escalation_role'] ?? null,
            'escalation_user_id' => $validated['escalation_user_id'] ?? null,
            'reopen_window_days' => (int) $validated['reopen_window_days'],
        ]);

        AuditLog::record(
            'support.routing.updated',
            'Updated support routing rule for ' . $rule->label . ' (' . $rule->office_label . ').',
            $rule,
            ['category' => $rule->category, 'primary_role' => $rule->primary_role, 'escalation_role' => $rule->escalation_role]
        );

        return redirect()
            ->route('support.routing')
            ->with('status', 'Routing rule updated for ' . $rule->label . '.');
    }
}
