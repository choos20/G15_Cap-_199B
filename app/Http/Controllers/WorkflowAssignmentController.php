<?php

namespace App\Http\Controllers;

use App\Services\WorkflowAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkflowAssignmentController extends Controller
{
    public function __construct(private readonly WorkflowAssignmentService $assignments) {}

    public function index(Request $request)
    {
        abort_unless(in_array($request->user()->role, array_keys(WorkflowAssignmentService::STAGES), true), 403);

        return view('workflow_assignments.index', [
            'assignments' => $this->assignments->rows(),
            'canReassign' => $request->user()->role === 'celp_head',
        ]);
    }

    public function update(Request $request, string $stage)
    {
        abort_unless($request->user()->role === 'celp_head', 403);
        abort_unless(isset(WorkflowAssignmentService::STAGES[$stage]), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ]);
        $changed = $this->assignments->assign($stage, (int) $validated['user_id'], $request->user());

        return redirect()->route('workflow-assignments.index')->with('status', $changed
            ? 'Workflow assignment updated. Only proposals awaiting this stage now go to the selected reviewer.'
            : 'This person is already assigned to this workflow stage.');
    }
}
