<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityCompletionController extends Controller
{
    public function store(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeOwner($request, $announcement);

        return DB::transaction(function () use ($request, $announcement): RedirectResponse {
            $announcement = Announcement::query()
                ->with('project')
                ->lockForUpdate()
                ->findOrFail($announcement->id);

            $this->authorizeOwner($request, $announcement);

            if ($announcement->status !== 'published' || $announcement->archived_at !== null) {
                return back()->withErrors(['completion' => 'Publish the activity before marking it completed.']);
            }
            if ($announcement->project?->status !== 'csa_cleared') {
                return back()->withErrors(['completion' => 'The linked project must be CSA-cleared before the activity can be completed.']);
            }
            if (! $announcement->eventHasPassed()) {
                return back()->withErrors(['completion' => 'The activity can be marked completed after its scheduled date.']);
            }
            if ($announcement->isCompleted()) {
                return back()->withErrors(['completion' => 'This activity is already marked completed.']);
            }

            $announcement->forceFill([
                'completed_at' => now(),
                'completed_by' => $request->user()->id,
            ])->save();

            AuditLog::record(
                'activity.completed',
                'Marked the activity "'.$announcement->title.'" as completed.',
                $announcement,
                [
                    'activity_id' => $announcement->id,
                    'project_id' => $announcement->project_id,
                    'completed_at' => $announcement->completed_at?->toIso8601String(),
                ]
            );

            return back()->with('status', 'Activity marked completed. It is ready for a narrative report.');
        });
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeOwner($request, $announcement);

        return DB::transaction(function () use ($request, $announcement): RedirectResponse {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            $this->authorizeOwner($request, $announcement);
            abort_unless($announcement->status === 'published' && $announcement->archived_at === null, 409,
                'Restore the activity before undoing its completion.');
            abort_unless($announcement->isCompleted(), 409, 'This activity is not marked completed.');

            if (Schema::hasTable('narrative_reports')
                && DB::table('narrative_reports')->where('announcement_id', $announcement->id)->exists()) {
                abort(409, 'Completion cannot be undone after a narrative report has been started.');
            }

            $announcement->forceFill([
                'completed_at' => null,
                'completed_by' => null,
            ])->save();

            AuditLog::record(
                'activity.completion_undone',
                'Undid completion for the activity "'.$announcement->title.'".',
                $announcement,
                ['activity_id' => $announcement->id, 'project_id' => $announcement->project_id]
            );

            return back()->with('status', 'Activity completion was undone.');
        });
    }

    private function authorizeOwner(Request $request, Announcement $announcement): void
    {
        abort_unless(
            in_array($request->user()->role, ['student_org', 'college_department'], true)
                && (int) $announcement->created_by === (int) $request->user()->id,
            403,
            'Only the project initiator may manage activity completion.'
        );
    }
}
