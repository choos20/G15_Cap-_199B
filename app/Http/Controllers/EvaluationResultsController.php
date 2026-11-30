<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Services\EvaluationResultsExportService;
use App\Services\EvaluationResultsService;
use Illuminate\Http\Request;

class EvaluationResultsController extends Controller
{
    private const EXPORT_FORMATS = ['csv', 'docx', 'pdf', 'xlsx', 'print'];

    public function __construct(
        private readonly EvaluationResultsService $results,
        private readonly EvaluationResultsExportService $exports,
    ) {}

    public function index(Request $request)
    {
        $this->results->authorize($request->user());
        $filters = $this->results->filters($request);

        return view('evaluation_results.index', [
            'filters' => $filters,
            'options' => $this->results->filterOptions($filters),
            'dashboard' => $this->results->dashboard($filters),
            'activities' => $this->results->paginate($filters),
            'comparisonCandidates' => $this->results->comparisonCandidates($filters),
        ]);
    }

    public function show(Request $request, Announcement $announcement)
    {
        $this->results->authorize($request->user());

        return view('evaluation_results.show', $this->results->detail($announcement));
    }

    public function export(Request $request, string $format)
    {
        return $this->exportResponse($request, $format);
    }

    public function activityExport(Request $request, Announcement $announcement, string $format)
    {
        return $this->exportResponse($request, $format, $announcement);
    }

    public function compare(Request $request)
    {
        $this->results->authorize($request->user());
        $filters = $this->results->filters($request);
        $validated = $request->validate([
            'activities' => ['required', 'array', 'min:2', 'max:4'],
            'activities.*' => ['required', 'integer', 'distinct'],
        ]);

        return view('evaluation_results.compare', [
            'comparison' => $this->results->compare($filters, $validated['activities']),
            'backQuery' => $request->except('activities'),
        ]);
    }

    private function exportResponse(Request $request, string $format, ?Announcement $announcement = null)
    {
        $this->results->authorize($request->user());
        abort_unless(in_array($format, self::EXPORT_FORMATS, true), 404);

        $filters = $this->results->filters($request);
        $response = $this->exports->download($format, $filters, $announcement);

        AuditLog::record(
            'evaluation_results.exported',
            ($format === 'print' ? 'Printed' : 'Exported').' activity evaluation results'.($announcement ? ' for "'.$announcement->title.'".' : '.'),
            $announcement,
            [
                'format' => $format,
                'scope' => $announcement ? 'activity' : 'filtered_results',
                'filters' => collect($filters)->only([
                    'ay', 'term', 'from', 'to', 'college', 'initiator', 'category',
                    'status', 'respondent_type', 'average_rating_min', 'average_rating_max',
                    'response_rate_min', 'response_rate_max', 'sort', 'direction',
                ])->all(),
            ]
        );

        return $response;
    }
}
