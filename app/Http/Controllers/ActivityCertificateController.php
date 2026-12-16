<?php

namespace App\Http\Controllers;

use App\Models\ActivityCertificate;
use App\Models\ActivityCertificateCorrectionRequest;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\ActivityCertificateStatusChanged;
use App\Services\ActivityCertificateService;
use App\Services\DocumentPreviewService;
use App\Support\CertificateUploadLimits;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityCertificateController extends Controller
{
    public function __construct(
        private readonly ActivityCertificateService $certificates,
        private readonly DocumentPreviewService $documents,
    ) {}

    public function initiator(Request $request, Announcement $announcement)
    {
        $this->authorizeInitiator($request, $announcement);
        $announcement->load('creator', 'project');
        $eligible = $this->certificates->eligibleParticipants($announcement);
        $issued = ActivityCertificate::query()
            ->where('announcement_id', $announcement->id)
            ->with(['currentVersion', 'pendingCorrection'])
            ->get()
            ->keyBy('participant_id');

        return view('STUDENT_ORGANIZATION_PRESIDENT.certificates.index', compact('announcement', 'eligible', 'issued'));
    }

    public function issue(Request $request, Announcement $announcement)
    {
        $this->authorizeInitiator($request, $announcement);
        $request->merge(['delivery_mode' => $request->input('delivery_mode', 'individual')]);
        $validated = $request->validate([
            'delivery_mode' => ['required', Rule::in(['individual', 'shared'])],
            'certificates' => ['required_if:delivery_mode,individual', 'array', 'min:1', 'max:'.CertificateUploadLimits::MAX_FILES],
            'certificates.*' => ['file', 'mimes:'.CertificateUploadLimits::EXTENSIONS, 'max:'.CertificateUploadLimits::MAX_FILE_KIB],
            'shared_certificate' => ['required_if:delivery_mode,shared', 'file', 'mimes:'.CertificateUploadLimits::EXTENSIONS, 'max:'.CertificateUploadLimits::MAX_FILE_KIB],
            'send_to_all' => ['nullable', 'boolean'],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['integer', 'distinct'],
        ]);
        if ($validated['delivery_mode'] === 'shared'
            && ! $request->boolean('send_to_all')
            && empty($validated['participant_ids'] ?? [])) {
            throw ValidationException::withMessages([
                'participant_ids' => 'Choose at least one recipient or select all eligible participants.',
            ]);
        }

        if ($validated['delivery_mode'] === 'individual') {
            /** @var array<int|string, UploadedFile> $certificateFiles */
            $certificateFiles = $request->file('certificates', []);
            $issuedParticipantIds = $this->certificates->issueSelected($announcement, $certificateFiles, $request->user());
        } else {
            $issuedParticipantIds = $this->certificates->issueShared(
                $announcement,
                $request->boolean('send_to_all') ? null : ($validated['participant_ids'] ?? []),
                $request->file('shared_certificate'),
                $request->user()
            );
        }
        abort_if($issuedParticipantIds === [], 422, 'No new certificates were issued. Confirm that each selected participant is eligible and does not already have a certificate.');
        $this->notifyParticipants($announcement, $issuedParticipantIds);
        $count = count($issuedParticipantIds);

        return back()->with('status', $count.' certificate'.($count === 1 ? '' : 's').' issued.');
    }

    public function replace(Request $request, Announcement $announcement)
    {
        $this->authorizeInitiator($request, $announcement);
        $validated = $request->validate([
            'replacement_mode' => ['required', Rule::in(['individual', 'shared'])],
            'replacement_certificates' => ['required_if:replacement_mode,individual', 'array', 'min:1', 'max:'.CertificateUploadLimits::MAX_FILES],
            'replacement_certificates.*' => ['file', 'mimes:'.CertificateUploadLimits::EXTENSIONS, 'max:'.CertificateUploadLimits::MAX_FILE_KIB],
            'replacement_certificate' => ['required_if:replacement_mode,shared', 'file', 'mimes:'.CertificateUploadLimits::EXTENSIONS, 'max:'.CertificateUploadLimits::MAX_FILE_KIB],
            'replace_all' => ['nullable', 'boolean'],
            'certificate_ids' => ['nullable', 'array'],
            'certificate_ids.*' => ['integer', 'distinct'],
        ]);
        if ($validated['replacement_mode'] === 'shared'
            && ! $request->boolean('replace_all')
            && empty($validated['certificate_ids'] ?? [])) {
            throw ValidationException::withMessages([
                'certificate_ids' => 'Choose at least one issued certificate or select all issued participants.',
            ]);
        }

        if ($validated['replacement_mode'] === 'individual') {
            /** @var array<int|string, UploadedFile> $replacementFiles */
            $replacementFiles = $request->file('replacement_certificates', []);
            $replacedParticipantIds = $this->certificates->replaceSelected($announcement, $replacementFiles, $request->user());
        } else {
            $replacedParticipantIds = $this->certificates->replaceShared(
                $announcement,
                $request->boolean('replace_all') ? null : ($validated['certificate_ids'] ?? []),
                $request->file('replacement_certificate'),
                $request->user()
            );
        }
        abort_if($replacedParticipantIds === [], 422,
            'No certificates were replaced. Resolve any pending participant correction requests and select issued certificates.');

        $this->notifyReplacementParticipants($announcement, $replacedParticipantIds);
        $count = count($replacedParticipantIds);

        return back()->with('status', $count.' certificate'.($count === 1 ? '' : 's').' replaced and resent.');
    }

    public function participantIndex(Request $request)
    {
        abort_unless($request->user()->role === 'participant', 403);
        $certificates = ActivityCertificate::query()
            ->where('participant_id', $request->user()->id)
            ->with(['announcement.creator', 'currentVersion', 'pendingCorrection'])
            ->latest('issued_at')
            ->get();

        return view('PARTICIPANT.certificates.index', compact('certificates'));
    }

    public function preview(Request $request, ActivityCertificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        return $this->documents->response($certificate->currentVersion()->firstOrFail(), false);
    }

    public function download(Request $request, ActivityCertificate $certificate)
    {
        $this->authorizeCertificate($request, $certificate);

        return $this->documents->response($certificate->currentVersion()->firstOrFail(), true);
    }

    public function requestCorrection(Request $request, ActivityCertificate $certificate)
    {
        abort_unless($request->user()->role === 'participant' && $certificate->participant_id === $request->user()->id, 403);
        abort_unless($certificate->status !== 'revoked', 409, 'This certificate is no longer available.');
        abort_if($certificate->correctionRequests()->where('status', 'pending')->exists(), 409, 'A correction request is already pending.');

        $validated = $request->validate([
            'requested_name' => ['required', 'string', 'max:255'],
            'reason' => ['required', Rule::in(['name_spelling', 'other'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $correction = $certificate->correctionRequests()->create([
            'participant_id' => $request->user()->id,
            'requested_name' => trim($validated['requested_name']),
            'reason' => $validated['reason'],
            'note' => trim((string) ($validated['note'] ?? '')) ?: null,
            'status' => 'pending',
        ]);
        $certificate->update(['status' => 'correction_pending']);
        $announcement = $certificate->announcement()->with('creator')->firstOrFail();
        if ($announcement->creator) {
            Notification::sendNow($announcement->creator, new ActivityCertificateStatusChanged(
                'Certificate correction requested',
                $request->user()->name.' requested a correction to certificate '.$certificate->certificate_number.'.',
                route('student_org.certificates.correction', $correction)
            ));
        }

        return back()->with('status', 'Correction request submitted to the project initiator.');
    }

    public function reviewCorrection(Request $request, ActivityCertificateCorrectionRequest $correction)
    {
        $correction->load(['certificate.announcement.creator', 'certificate.participant', 'certificate.currentVersion']);
        $this->authorizeInitiator($request, $correction->certificate->announcement);

        return view('STUDENT_ORGANIZATION_PRESIDENT.certificates.correction', compact('correction'));
    }

    public function approveCorrection(Request $request, ActivityCertificateCorrectionRequest $correction)
    {
        $correction->load('certificate.announcement');
        $this->authorizeInitiator($request, $correction->certificate->announcement);
        $request->validate([
            'certificate' => ['required', 'file', 'mimes:'.CertificateUploadLimits::EXTENSIONS, 'max:'.CertificateUploadLimits::MAX_FILE_KIB],
        ]);
        $certificate = $this->certificates->approveCorrection($correction, $request->file('certificate'), $request->user());
        $certificate->load('participant');
        Notification::sendNow($certificate->participant, new ActivityCertificateStatusChanged(
            'Certificate reissued',
            'Your certificate correction was approved and a new version is ready.',
            route('participant.certificates')
        ));

        return redirect()->route('student_org.certificates.correction', $correction)
            ->with('status', 'Correction approved and certificate reissued.');
    }

    public function rejectCorrection(Request $request, ActivityCertificateCorrectionRequest $correction)
    {
        $correction->load(['certificate.announcement', 'certificate.participant']);
        $this->authorizeInitiator($request, $correction->certificate->announcement);
        $validated = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);
        $this->certificates->rejectCorrection($correction, $request->user(), trim($validated['review_note']));
        Notification::sendNow($correction->participant, new ActivityCertificateStatusChanged(
            'Certificate correction update',
            'Your certificate correction request was reviewed. Check the certificate page for the reviewer note.',
            route('participant.certificates')
        ));

        return redirect()->route('student_org.certificates.correction', $correction)
            ->with('status', 'Correction request rejected.');
    }

    private function authorizeInitiator(Request $request, Announcement $announcement): void
    {
        abort_unless(
            in_array($request->user()->role, ['student_org', 'college_department'], true)
            && (int) $announcement->created_by === (int) $request->user()->id,
            403
        );
        abort_unless($announcement->category === 'Volunteer recruitment' && $announcement->isCompleted(), 409,
            'Certificates are available after the activity is completed.');
    }

    private function authorizeCertificate(Request $request, ActivityCertificate $certificate): void
    {
        $certificate->loadMissing('announcement');
        $user = $request->user();
        $allowed = ($user->role === 'participant' && (int) $certificate->participant_id === (int) $user->id)
            || (in_array($user->role, ['student_org', 'college_department'], true) && (int) $certificate->announcement->created_by === (int) $user->id);
        abort_unless($allowed, 403, 'You are not allowed to view this certificate.');
    }

    private function notifyParticipants(Announcement $announcement, array $ids): void
    {
        $participants = User::query()->whereIn('id', $ids)->get();
        foreach ($participants as $participant) {
            Notification::sendNow($participant, new ActivityCertificateStatusChanged(
                'Certificate issued',
                'Your certificate for "'.$announcement->title.'" is ready to view and download.',
                route('participant.certificates')
            ));
        }
    }

    private function notifyReplacementParticipants(Announcement $announcement, array $ids): void
    {
        $participants = User::query()->whereIn('id', $ids)->get();
        foreach ($participants as $participant) {
            Notification::sendNow($participant, new ActivityCertificateStatusChanged(
                'Certificate replaced and resent',
                'An updated certificate for "'.$announcement->title.'" is ready to view and download.',
                route('participant.certificates')
            ));
        }
    }
}
