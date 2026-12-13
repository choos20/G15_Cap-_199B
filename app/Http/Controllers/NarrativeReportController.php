<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\NarrativeReport;
use App\Models\NarrativeReportAttachment;
use App\Models\NarrativeCertificate;
use App\Services\DocumentPreviewService;
use App\Services\WorkflowAssignmentService;
use App\Support\ReportBranding;
use App\Notifications\NarrativeReportStatusChanged;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Support\AcademicPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NarrativeReportController extends Controller
{
    private const INITIATOR_ROLES = ['student_org', 'college_department'];
    private const STAFF_ROLES = ['celp_secretary', 'coordinator', 'celp_head'];

    public function __construct(
        private readonly DocumentPreviewService $documents,
        private readonly WorkflowAssignmentService $assignments,
    ) {}

    public function index(Request $request): View
    {
        $this->guardInitiator($request);

        $validated = $request->validate([
            'ay' => ['nullable', 'regex:/^\d{4}-\d{4}$/'],
        ]);
        $academicYear = $validated['ay'] ?? AcademicPeriod::current();
        $range = AcademicPeriod::range($academicYear);
        abort_unless($range && preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $parts)
            && (int) $parts[2] === (int) $parts[1] + 1, 422, 'The selected academic year is invalid.');

        [$from, $to] = $range;
        $activities = Announcement::query()
            ->with(['project', 'narrativeReport'])
            ->where('created_by', $request->user()->id)
            ->where('status', 'published')
            ->whereNull('archived_at')
            ->whereNotNull('completed_at')
            ->whereBetween('event_date', [$from, $to])
            ->whereHas('project', fn ($query) => $query->where('status', 'csa_cleared'))
            ->orderByDesc('event_date')
            ->get();

        $completedCount = $activities->count();
        $submittedCount = $activities->filter(fn (Announcement $activity) => $activity->narrativeReport?->isSubmitted())->count();
        $certificate = NarrativeCertificate::query()
            ->where('initiator_id', $request->user()->id)
            ->where('academic_year', $academicYear)
            ->with(['activities', 'issuer'])
            ->first();

        return view('narrative_reports.index', [
            'activities' => $activities,
            'academicYear' => $academicYear,
            'academicYears' => AcademicPeriod::labelsFrom(
                Announcement::query()->where('created_by', $request->user()->id)->pluck('event_date')
            ),
            'completedCount' => $completedCount,
            'submittedCount' => $submittedCount,
            'certificate' => $certificate,
        ]);
    }

    public function create(Request $request, Announcement $announcement): View
    {
        $this->authorizeActivity($request, $announcement);
        $report = $announcement->narrativeReport()->with('attachments')->first();
        abort_unless($report === null || $report->canEdit(), 409, 'This narrative report is already in the CELP review workflow.');

        return view('narrative_reports.form', [
            'announcement' => $announcement->load('project'),
            'report' => $report,
            'academicYear' => AcademicPeriod::labelFor($announcement->event_date),
            'term' => AcademicPeriod::termFor($announcement->event_date),
        ]);
    }

    public function store(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorizeActivity($request, $announcement);
        $existing = $announcement->narrativeReport()->with('attachments')->first();
        abort_unless($existing === null || $existing->canEdit(), 409, 'This narrative report is already in the CELP review workflow.');

        $validated = $request->validate([
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'narrative' => ['required_if:action,submit', 'nullable', 'string', 'max:20000'],
            'outcomes' => ['required_if:action,submit', 'nullable', 'string', 'max:12000'],
            'beneficiaries_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'challenges' => ['nullable', 'string', 'max:12000'],
            'recommendations' => ['nullable', 'string', 'max:12000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,zip', 'max:10240'],
            'remove_attachments' => ['nullable', 'array', 'max:5'],
            'remove_attachments.*' => ['integer', 'distinct'],
        ]);

        $requestedRemoveIds = collect($validated['remove_attachments'] ?? [])->map(fn ($id) => (int) $id)->all();
        $attachmentsToRemove = $existing?->attachments()->whereIn('id', $requestedRemoveIds)->get() ?? collect();
        $remainingAttachments = ($existing?->attachments()->whereNotIn('id', $attachmentsToRemove->pluck('id'))->count() ?? 0);
        $newFiles = count($request->file('attachments', []));
        abort_if($remainingAttachments + $newFiles > 5, 422, 'You may attach no more than 5 supporting documents.');

        $report = DB::transaction(function () use ($request, $announcement, $validated, $existing): NarrativeReport {
            $report = $existing ?? new NarrativeReport;
            $isSubmission = $validated['action'] === 'submit';
            $academicYear = AcademicPeriod::labelFor($announcement->event_date);

            $report->fill([
                'announcement_id' => $announcement->id,
                'initiator_id' => $request->user()->id,
                'academic_year' => $academicYear,
                'term' => AcademicPeriod::termFor($announcement->event_date),
                'status' => $isSubmission ? NarrativeReport::STATUS_SUBMITTED : NarrativeReport::STATUS_DRAFT,
                'narrative' => $validated['narrative'] ?? null,
                'outcomes' => $validated['outcomes'] ?? null,
                'beneficiaries_count' => $validated['beneficiaries_count'] ?? null,
                'challenges' => $validated['challenges'] ?? null,
                'recommendations' => $validated['recommendations'] ?? null,
            ]);
            if ($isSubmission) {
                $report->submitted_at = now();
                $report->submitted_by = $request->user()->id;
            }
            $report->save();

            foreach ($attachmentsToRemove as $attachment) {
                $this->documents->deleteStoredFile($attachment);
                $attachment->delete();
            }
            foreach ($request->file('attachments', []) as $file) {
                $attachment = new NarrativeReportAttachment([
                    'narrative_report_id' => $report->id,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
                $this->documents->storeUpload($file, $attachment, 'narrative_reports');
            }

            AuditLog::record(
                $isSubmission ? 'narrative_report.submitted' : 'narrative_report.draft_saved',
                ($isSubmission ? 'Submitted' : 'Saved a draft of').' the narrative report for "'.$announcement->title.'".',
                $report,
                [
                    'announcement_id' => $announcement->id,
                    'academic_year' => $report->academic_year,
                    'term' => $report->term,
                    'status' => $report->status,
                    'attachment_count' => $report->attachments()->count(),
                ]
            );

            return $report;
        });

        return redirect()->route('narrative_reports.index', ['ay' => $report->academic_year])
            ->with('status', $report->isSubmitted()
                ? 'Narrative report submitted to the CELP Secretary.'
                : 'Narrative report draft saved.');
    }

    public function secretaryIndex(Request $request): View
    {
        $this->guardStaff($request, 'celp_secretary');
        $showAll = $request->boolean('all');

        $reports = NarrativeReport::query()
            ->with(['announcement.creator', 'announcement.project'])
            ->when($showAll, fn ($query) => $query->where('status', '<>', NarrativeReport::STATUS_DRAFT))
            ->when(! $showAll, fn ($query) => $query->where('status', NarrativeReport::STATUS_SUBMITTED))
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        return view('narrative_reports.secretary.index', [
            'reports' => $reports,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'celp_secretary'),
            'showAll' => $showAll,
            'queueTitle' => $showAll ? 'All tracked narrative reports' : 'Submitted reports',
            'queueDescription' => $showAll
                ? 'Follow reports that have moved beyond the Secretary stage.'
                : 'Reports waiting for completeness review.',
            'reviewRoleLabel' => 'CELP Secretary review',
            'showRoute' => 'narrative_reports.secretary.show',
            'queueRoute' => 'narrative_reports.secretary',
        ]);
    }

    public function secretaryShow(Request $request, NarrativeReport $report): View
    {
        $this->guardStaff($request, 'celp_secretary');
        $report->load(['announcement.creator', 'announcement.project', 'attachments']);

        return view('narrative_reports.secretary.show', [
            'report' => $report,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'celp_secretary'),
            'reviewRole' => 'celp_secretary',
            'backRoute' => 'narrative_reports.secretary',
            'reviewRoute' => 'narrative_reports.secretary.review',
            'reviewStatus' => NarrativeReport::STATUS_SUBMITTED,
            'forwardLabel' => 'Endorse to Coordinator',
        ]);
    }

    public function secretaryReview(Request $request, NarrativeReport $report): RedirectResponse
    {
        $this->guardStaff($request, 'celp_secretary');
        $validated = $request->validate([
            'action' => ['required', Rule::in(['endorse', 'return'])],
            'comments' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $request->input('action') === 'return')],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $report = NarrativeReport::query()->lockForUpdate()->findOrFail($report->id);
            $this->assignments->assertAssigned($request->user(), 'celp_secretary', lock: true);
            abort_unless($report->status === NarrativeReport::STATUS_SUBMITTED, 409,
                'This report has already moved from the Secretary review queue. Refresh the queue before reviewing it.');

            $isEndorsement = $validated['action'] === 'endorse';
            $report->forceFill([
                'status' => $isEndorsement ? NarrativeReport::STATUS_ENDORSED : NarrativeReport::STATUS_RETURNED,
                'review_comments' => $isEndorsement ? null : trim((string) ($validated['comments'] ?? '')),
            ])->save();

            AuditLog::record(
                $isEndorsement ? 'narrative_report.secretary_endorsed' : 'narrative_report.secretary_returned',
                ($isEndorsement ? 'Endorsed' : 'Returned').' the narrative report for correction.',
                $report,
                [
                    'announcement_id' => $report->announcement_id,
                    'comments' => $report->review_comments,
                    'to_status' => $report->status,
                ]
            );
        });

        $updatedReport = NarrativeReport::with('initiator', 'announcement')->findOrFail($report->id);
        $this->notifyReportStatus($updatedReport, $validated['action'] === 'endorse'
            ? [$this->assignments->assignmentForRole('coordinator')?->assignee]
            : [$updatedReport->initiator],
            $validated['action'] === 'endorse' ? 'Narrative report ready for Coordinator review' : 'Narrative report returned for correction',
            $validated['action'] === 'endorse'
                ? 'A narrative report has been endorsed by the CELP Secretary and is ready for your review.'
                : 'Your narrative report was returned by the CELP Secretary. Review the comments and resubmit it.',
            $validated['action'] === 'endorse' ? route('narrative_reports.coordinator') : route('narrative_reports.index', ['ay' => $updatedReport->academic_year]),
            $request->user());

        return redirect()->route('narrative_reports.secretary')
            ->with('status', $validated['action'] === 'endorse'
                ? 'Narrative report endorsed to the CELP Coordinator.'
                : 'Narrative report returned to the initiator for correction.');
    }

    public function coordinatorIndex(Request $request): View
    {
        $this->guardStaff($request, 'coordinator');
        $showAll = $request->boolean('all');
        $visibleStatuses = [
            NarrativeReport::STATUS_ENDORSED,
            NarrativeReport::STATUS_RETURNED_BY_COORDINATOR,
            NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR,
            'approved_by_celp_head',
            'certificate_eligible',
            'certificate_issued',
        ];

        $reports = NarrativeReport::query()
            ->with(['announcement.creator', 'announcement.project'])
            ->when($showAll, fn ($query) => $query->whereIn('status', $visibleStatuses))
            ->when(! $showAll, fn ($query) => $query->where('status', NarrativeReport::STATUS_ENDORSED))
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        return view('narrative_reports.secretary.index', [
            'reports' => $reports,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'coordinator'),
            'showAll' => $showAll,
            'queueTitle' => $showAll ? 'All tracked narrative reports' : 'Endorsed reports',
            'queueDescription' => $showAll
                ? 'Follow reports that have moved through Coordinator review.'
                : 'Reports endorsed by the CELP Secretary and awaiting your review.',
            'reviewRoleLabel' => 'CELP Coordinator review',
            'showRoute' => 'narrative_reports.coordinator.show',
            'queueRoute' => 'narrative_reports.coordinator',
        ]);
    }

    public function coordinatorShow(Request $request, NarrativeReport $report): View
    {
        $this->guardStaff($request, 'coordinator');
        $report->load(['announcement.creator', 'announcement.project', 'attachments']);

        return view('narrative_reports.secretary.show', [
            'report' => $report,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'coordinator'),
            'reviewRole' => 'coordinator',
            'backRoute' => 'narrative_reports.coordinator',
            'reviewRoute' => 'narrative_reports.coordinator.review',
            'reviewStatus' => NarrativeReport::STATUS_ENDORSED,
            'forwardLabel' => 'Endorse to CELP Head',
        ]);
    }

    public function coordinatorReview(Request $request, NarrativeReport $report): RedirectResponse
    {
        $this->guardStaff($request, 'coordinator');
        $validated = $request->validate([
            'action' => ['required', Rule::in(['endorse', 'return'])],
            'comments' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $request->input('action') === 'return')],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $report = NarrativeReport::query()->lockForUpdate()->findOrFail($report->id);
            $this->assignments->assertAssigned($request->user(), 'coordinator', lock: true);
            abort_unless($report->status === NarrativeReport::STATUS_ENDORSED, 409,
                'This report has already moved from the Coordinator queue. Refresh before reviewing it.');

            $isEndorsement = $validated['action'] === 'endorse';
            $report->forceFill([
                'status' => $isEndorsement ? NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR : NarrativeReport::STATUS_RETURNED_BY_COORDINATOR,
                'review_comments' => $isEndorsement ? null : trim((string) ($validated['comments'] ?? '')),
            ])->save();

            AuditLog::record(
                $isEndorsement ? 'narrative_report.coordinator_endorsed' : 'narrative_report.coordinator_returned',
                ($isEndorsement ? 'Endorsed' : 'Returned').' the narrative report during Coordinator review.',
                $report,
                [
                    'announcement_id' => $report->announcement_id,
                    'comments' => $report->review_comments,
                    'to_status' => $report->status,
                ]
            );
        });

        $updatedReport = NarrativeReport::with('initiator', 'announcement')->findOrFail($report->id);
        $this->notifyReportStatus($updatedReport, $validated['action'] === 'endorse'
            ? [$this->assignments->assignmentForRole('celp_head')?->assignee]
            : [$updatedReport->initiator],
            $validated['action'] === 'endorse' ? 'Narrative report ready for CELP Head review' : 'Narrative report returned for correction',
            $validated['action'] === 'endorse'
                ? 'A narrative report has been endorsed by the CELP Coordinator and is ready for final CELP Head review.'
                : 'Your narrative report was returned by the CELP Coordinator. Review the comments and resubmit it.',
            $validated['action'] === 'endorse' ? route('narrative_reports.head') : route('narrative_reports.index', ['ay' => $updatedReport->academic_year]),
            $request->user());

        return redirect()->route('narrative_reports.coordinator')
            ->with('status', $validated['action'] === 'endorse'
                ? 'Narrative report endorsed to the CELP Head.'
                : 'Narrative report returned to the initiator for correction.');
    }

    public function headIndex(Request $request): View
    {
        $this->guardStaff($request, 'celp_head');
        $showAll = $request->boolean('all');
        $visibleStatuses = [
            NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR,
            'returned_by_celp_head',
            'approved_by_celp_head',
            'certificate_eligible',
            'certificate_issued',
        ];

        $reports = NarrativeReport::query()
            ->with(['announcement.creator', 'announcement.project'])
            ->when($showAll, fn ($query) => $query->whereIn('status', $visibleStatuses))
            ->when(! $showAll, fn ($query) => $query->where('status', NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR))
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        return view('narrative_reports.secretary.index', [
            'reports' => $reports,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'celp_head'),
            'showAll' => $showAll,
            'queueTitle' => $showAll ? 'All tracked narrative reports' : 'Coordinator-endorsed reports',
            'queueDescription' => $showAll
                ? 'Follow reports that have reached the CELP Head stage and certificate issuance.'
                : 'Reports endorsed by the CELP Coordinator and awaiting final CELP approval.',
            'reviewRoleLabel' => 'CELP Head review',
            'showRoute' => 'narrative_reports.head.show',
            'queueRoute' => 'narrative_reports.head',
        ]);
    }

    public function headShow(Request $request, NarrativeReport $report): View
    {
        $this->guardStaff($request, 'celp_head');
        $report->load(['announcement.creator', 'announcement.project', 'attachments']);
        $eligibleReports = $this->eligibleReports($report);
        $certificate = NarrativeCertificate::query()
            ->where('initiator_id', $report->initiator_id)
            ->where('academic_year', $report->academic_year)
            ->with(['activities', 'issuer'])
            ->first();

        return view('narrative_reports.secretary.show', [
            'report' => $report,
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user(), 'celp_head'),
            'reviewRole' => 'celp_head',
            'backRoute' => 'narrative_reports.head',
            'reviewRoute' => 'narrative_reports.head.review',
            'reviewStatus' => NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR,
            'forwardLabel' => 'Approve report',
            'eligibleReports' => $eligibleReports,
            'certificate' => $certificate,
        ]);
    }

    public function headReview(Request $request, NarrativeReport $report): RedirectResponse
    {
        $this->guardStaff($request, 'celp_head');
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'return'])],
            'comments' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $request->input('action') === 'return')],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $report = NarrativeReport::query()->lockForUpdate()->firstOrFail($report->id);
            $this->assignments->assertAssigned($request->user(), 'celp_head', lock: true);
            abort_unless($report->status === NarrativeReport::STATUS_ENDORSED_BY_COORDINATOR, 409,
                'This report has already moved from the CELP Head queue. Refresh before reviewing it.');

            $isApproval = $validated['action'] === 'approve';
            $report->forceFill([
                'status' => $isApproval ? 'approved_by_celp_head' : 'returned_by_celp_head',
                'review_comments' => $isApproval ? null : trim((string) ($validated['comments'] ?? '')),
            ])->save();

            if ($isApproval && $this->eligibleReports($report)->count() >= 2) {
                $this->eligibleReports($report)->each(function (NarrativeReport $eligible): void {
                    if ($eligible->status === 'approved_by_celp_head') {
                        $eligible->forceFill(['status' => 'certificate_eligible'])->save();
                    }
                });
            }

            AuditLog::record(
                $isApproval ? 'narrative_report.head_approved' : 'narrative_report.head_returned',
                ($isApproval ? 'Approved' : 'Returned').' the narrative report during CELP Head review.',
                $report,
                [
                    'announcement_id' => $report->announcement_id,
                    'comments' => $report->review_comments,
                    'to_status' => $report->status,
                ]
            );
        });

        $updatedReport = NarrativeReport::with('initiator', 'announcement')->findOrFail($report->id);
        $this->notifyReportStatus($updatedReport, [$updatedReport->initiator],
            $validated['action'] === 'approve' ? 'Narrative report approved by CELP Head' : 'Narrative report returned for correction',
            $validated['action'] === 'approve'
                ? 'Your narrative report was approved by the CELP Head.'
                : 'Your narrative report was returned by the CELP Head. Review the comments and resubmit it.',
            route('narrative_reports.index', ['ay' => $updatedReport->academic_year]),
            $request->user());

        return redirect()->route('narrative_reports.head')
            ->with('status', $validated['action'] === 'approve'
                ? 'Narrative report approved by the CELP Head.'
                : 'Narrative report returned to the initiator for correction.');
    }

    public function issueCertificate(Request $request, NarrativeReport $report): RedirectResponse
    {
        $this->guardStaff($request, 'celp_head');
        $this->assignments->assertAssigned($request->user(), 'celp_head');

        $eligibleReports = $this->eligibleReports($report)->take(2)->values();
        abort_unless($eligibleReports->count() >= 2, 409,
            'The organization must have two CELP Head-approved narrative reports before a certificate can be issued.');

        $existing = NarrativeCertificate::query()
            ->where('initiator_id', $report->initiator_id)
            ->where('academic_year', $report->academic_year)
            ->first();
        if ($existing) {
            return redirect()->route('narrative_reports.head.show', $report)->with('status', 'The certificate has already been issued.');
        }

        $certificate = DB::transaction(function () use ($request, $report, $eligibleReports): NarrativeCertificate {
            $certificate = NarrativeCertificate::create([
                'initiator_id' => $report->initiator_id,
                'academic_year' => $report->academic_year,
                'certificate_number' => 'PENDING-'.str()->upper(str()->random(12)),
                'status' => 'issued',
                'issued_by' => $request->user()->id,
                'issued_at' => now(),
                'original_name' => 'narrative-certificate-'.$report->academic_year.'.pdf',
                'file_mime' => 'application/pdf',
            ]);
            $certificate->certificate_number = 'CELP-'.$report->academic_year.'-'.str_pad((string) $certificate->id, 5, '0', STR_PAD_LEFT);
            $certificate->save();

            $certificate->activities()->sync($eligibleReports->pluck('announcement_id')->all());
            $eligibleReports->each(fn (NarrativeReport $eligible) => $eligible->forceFill(['status' => 'certificate_issued'])->save());

            $certificate->load(['initiator', 'activities']);
            $bytes = $this->renderCertificate($certificate);
            $certificate->forceFill([
                'file_data' => $bytes,
                'file_size' => strlen($bytes),
                'file_sha256' => hash('sha256', $bytes),
            ])->save();

            AuditLog::record(
                'narrative_certificate.issued',
                'Issued certificate '.$certificate->certificate_number.' to the project initiator.',
                $certificate,
                [
                    'academic_year' => $certificate->academic_year,
                    'activity_ids' => $eligibleReports->pluck('announcement_id')->values()->all(),
                ]
            );

            return $certificate;
        });

        $updatedReport = NarrativeReport::with('initiator', 'announcement')->findOrFail($report->id);
        $this->notifyReportStatus($updatedReport, [$updatedReport->initiator],
            'Narrative certificate issued',
            'The CELP Head issued your '.$updatedReport->academic_year.' narrative-report certificate.',
            route('narrative_reports.index', ['ay' => $updatedReport->academic_year]),
            $request->user());

        return redirect()->route('narrative_reports.head.show', $report)
            ->with('status', 'Certificate '.$certificate->certificate_number.' issued successfully.');
    }

    public function previewCertificate(Request $request, NarrativeCertificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        return $this->documents->response($certificate, false);
    }

    public function downloadCertificate(Request $request, NarrativeCertificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        return $this->documents->response($certificate, true);
    }

    public function previewAttachment(Request $request, NarrativeReportAttachment $attachment)
    {
        return $this->attachmentResponse($request, $attachment, false);
    }

    public function downloadAttachment(Request $request, NarrativeReportAttachment $attachment)
    {
        return $this->attachmentResponse($request, $attachment, true);
    }

    private function attachmentResponse(Request $request, NarrativeReportAttachment $attachment, bool $download)
    {
        $report = $attachment->report()->with('announcement')->firstOrFail();
        $canRead = in_array($request->user()->role, self::STAFF_ROLES, true)
            || (int) $report->initiator_id === (int) $request->user()->id;
        abort_unless($canRead, 403);

        return $this->documents->response($attachment, $download);
    }

    private function eligibleReports(NarrativeReport $report)
    {
        return NarrativeReport::query()
            ->with('announcement')
            ->where('initiator_id', $report->initiator_id)
            ->where('academic_year', $report->academic_year)
            ->whereIn('status', ['approved_by_celp_head', 'certificate_eligible', 'certificate_issued'])
            ->orderBy('created_at')
            ->get();
    }

    private function renderCertificate(NarrativeCertificate $certificate): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('narrative_reports.certificates.document', [
            'certificate' => $certificate,
            'initiator' => $certificate->initiator,
            'activities' => $certificate->activities,
            'hnuLogo' => ReportBranding::logoDataUri('hnu'),
            'secondaryLogo' => ReportBranding::secondaryLogoDataUri($certificate->initiator),
        ])->render());
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function authorizeCertificate(Request $request, NarrativeCertificate $certificate): void
    {
        $isStaff = in_array($request->user()->role, self::STAFF_ROLES, true);
        $isOwner = (int) $certificate->initiator_id === (int) $request->user()->id;
        abort_unless($isStaff || $isOwner, 403, 'You are not allowed to view this certificate.');
    }

    private function notifyReportStatus(NarrativeReport $report, array $recipients, string $title, string $body, string $url, \App\Models\User $actor): void
    {
        $recipients = collect($recipients)->filter()->unique('id')->reject(fn ($user) => (int) $user->id === (int) $actor->id);
        if ($recipients->isEmpty()) {
            return;
        }

        $notification = new NarrativeReportStatusChanged($report, $title, $body, $url, $actor);
        foreach ($recipients as $recipient) {
            foreach (['database', 'mail'] as $channel) {
                try {
                    Notification::sendNow($recipient, $notification, [$channel]);
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        }
    }

    private function guardInitiator(Request $request): void
    {
        abort_unless(in_array($request->user()->role, self::INITIATOR_ROLES, true), 403, 'Only project initiators may submit narrative reports.');
    }

    private function guardStaff(Request $request, string $role): void
    {
        abort_unless($request->user()->role === $role, 403, 'This narrative-report queue is restricted to its assigned CELP review role.');
    }

    private function authorizeActivity(Request $request, Announcement $announcement): void
    {
        $this->guardInitiator($request);
        abort_unless((int) $announcement->created_by === (int) $request->user()->id, 403);
        abort_unless($announcement->status === 'published' && $announcement->archived_at === null, 409,
            'Only an active published activity can receive a narrative report.');
        abort_unless($announcement->isCompleted(), 409,
            'Mark the activity completed before starting its narrative report.');
        abort_unless($announcement->project()->where('status', 'csa_cleared')->exists(), 409,
            'The linked project must be CSA-cleared.');
    }
}
