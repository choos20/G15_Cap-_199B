<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectTrackingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectTrackingController extends Controller
{
    public function __construct(private readonly ProjectTrackingService $tracking) {}

    public function index(Request $request)
    {
        abort_unless($this->tracking->supports($request->user()), 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(Project::STATUS_LABELS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $query = $this->tracking->visibleTo($request->user());
        $counts = (clone $query)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $referenceId = preg_match('/^(?:PRP-)?0*([1-9][0-9]*)$/i', $search, $matches) ? $matches[1] : null;
            $query->where(function (Builder $query) use ($search, $referenceId): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhereHas('creator', fn (Builder $creator) => $creator
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('organization_name', 'like', '%'.$search.'%'));
                if ($referenceId !== null) {
                    $query->orWhere('projects.id', $referenceId);
                }
            });
        }
        $query->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, $to) => $query->whereDate('created_at', '<=', $to));

        return view('projects.tracking.index', [
            'projects' => $query->with('creator')->orderByDesc('updated_at')->orderByDesc('id')->paginate(10)->withQueryString(),
            'filters' => $filters,
            'counts' => $counts,
            'queueRoute' => ProjectTrackingService::QUEUE_ROUTES[$request->user()->role] ?? null,
        ]);
    }

    public function show(Request $request, Project $project)
    {
        abort_unless($this->tracking->canTrack($request->user(), $project), 403);
        $project->load('creator', 'attachments');

        return view('projects.tracking.show', [
            'project' => $project,
            'history' => $project->workflowHistory()->orderBy('created_at')->orderBy('id')->get(),
            'tracking' => $this->tracking,
            'canAct' => $this->tracking->canAct($request->user(), $project),
            'canResubmit' => ! $project->trashed()
                && in_array($request->user()->role, ['student_org', 'college_department'], true)
                && (int) $request->user()->id === (int) $project->created_by
                && str_starts_with($project->status, 'returned_by_'),
        ]);
    }
}
