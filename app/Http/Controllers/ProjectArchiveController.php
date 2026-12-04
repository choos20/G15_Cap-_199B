<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectArchiveController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeOwner($request, $project);

        return DB::transaction(function () use ($request, $project): RedirectResponse {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->authorizeOwner($request, $project);
            abort_unless($project->status === 'submitted' || str_starts_with($project->status, 'returned_by_'),
                403, 'Only submitted or returned proposals can be archived.');

            if (Announcement::where('project_id', $project->id)->exists() || $project->attendanceSessions()->exists()) {
                return redirect()->route('student_org.proposals')->withErrors([
                    'proposal' => 'This proposal has linked activity or attendance records and cannot be archived.',
                ]);
            }

            $project->delete();
            $this->record($request, $project, 'project.archived', 'Archived');

            return redirect()->route('student_org.proposals')->with('status', 'Proposal archived. You can restore it from Archived.');
        });
    }

    public function restore(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeOwner($request, $project);

        return DB::transaction(function () use ($request, $project): RedirectResponse {
            $project = Project::withTrashed()->lockForUpdate()->findOrFail($project->id);
            $this->authorizeOwner($request, $project);
            abort_unless($project->trashed(), 409, 'This proposal is already active.');

            $project->restore();
            $this->record($request, $project, 'project.restored', 'Restored');

            return redirect()->route('student_org.proposals')->with('status', 'Proposal restored to your active proposals.');
        });
    }

    private function authorizeOwner(Request $request, Project $project): void
    {
        abort_unless(in_array($request->user()->role, ['student_org', 'college_department'], true)
            && (int) $project->created_by === (int) $request->user()->id, 403, 'You may only manage your own proposals.');
    }

    private function record(Request $request, Project $project, string $action, string $verb): void
    {
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'actor_name' => $request->user()->name,
            'actor_role' => $request->user()->role,
            'action' => $action,
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'subject_label' => $project->title,
            'summary' => $verb.' the proposal "'.$project->title.'".',
            'context' => ['status' => $project->status, 'reference' => $project->reference()],
        ]);
    }
}
