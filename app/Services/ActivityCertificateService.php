<?php

namespace App\Services;

use App\Models\ActivityCertificate;
use App\Models\ActivityCertificateCorrectionRequest;
use App\Models\ActivityCertificateVersion;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\ReportBranding;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ActivityCertificateService
{
    /** @return Collection<int, User> */
    public function eligibleParticipants(Announcement $announcement): Collection
    {
        $applications = $announcement->applications()
            ->where('status', 'approved')
            ->with('applicant')
            ->get();

        if (! $announcement->project_id || $applications->isEmpty()) {
            return new Collection;
        }

        $participantIds = $applications->pluck('user_id')->filter()->unique()->values();
        $attendedIds = AttendanceRecord::query()
            ->whereIn('user_id', $participantIds)
            ->where(function ($query): void {
                $query->whereNotNull('check_in_at')
                    ->orWhere(function ($query): void {
                        $query->where('attendance_source', 'qr')
                            ->whereIn('status', ['valid', 'completed'])
                            ->whereNotNull('scanned_at');
                    })
                    ->orWhere(function ($query): void {
                        $query->whereIn('attendance_source', AttendanceRecord::CSV_SOURCES)
                            ->where(function ($query): void {
                                $query->where('check_in_status', 'Present')
                                    ->orWhere('check_out_status', 'Present');
                            });
                    });
            })
            ->whereHas('session', fn ($query) => $query->where('project_id', $announcement->project_id))
            ->pluck('user_id')
            ->unique();

        return $applications
            ->filter(fn ($application) => $application->applicant && $attendedIds->contains($application->user_id))
            ->map(fn ($application) => $application->applicant)
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /** @param array<int, int|string> $participantIds */
    /** @return array<int, int> Newly issued participant IDs. */
    public function issueSelected(Announcement $announcement, array $participantIds, User $issuer): array
    {
        $eligible = $this->eligibleParticipants($announcement)->keyBy('id');
        $issued = [];

        foreach (collect($participantIds)->map(fn ($id) => (int) $id)->unique() as $participantId) {
            $participant = $eligible->get($participantId);
            if (! $participant || ActivityCertificate::query()
                ->where('announcement_id', $announcement->id)
                ->where('participant_id', $participant->id)
                ->exists()) {
                continue;
            }

            $this->issue($announcement, $participant, $issuer);
            $issued[] = $participant->id;
        }

        return $issued;
    }

    public function issue(Announcement $announcement, User $participant, User $issuer): ActivityCertificate
    {
        $announcement->loadMissing('creator');

        return DB::transaction(function () use ($announcement, $participant, $issuer): ActivityCertificate {
            $certificate = ActivityCertificate::create([
                'announcement_id' => $announcement->id,
                'participant_id' => $participant->id,
                'issued_by' => $issuer->id,
                'certificate_number' => 'PENDING-'.str()->upper(str()->random(12)),
                'status' => 'issued',
                'current_version' => 1,
                'participant_name' => $participant->name,
                'activity_title' => $announcement->title,
                'organizer_name' => $announcement->creator?->organization_name
                    ?: ($announcement->creator?->name ?: 'ProjectLink organization'),
                'event_date' => $announcement->event_date?->toDateString(),
                'issued_at' => now(),
            ]);

            $certificate->certificate_number = 'PL-'.now('Asia/Manila')->format('Y').'-'.str_pad((string) $certificate->id, 6, '0', STR_PAD_LEFT);
            $certificate->save();
            $certificate->setRelation('announcement', $announcement);
            $certificate->setRelation('issuer', $issuer);

            $this->createVersion($certificate, $participant->name, $issuer, 1, 'Initial issue');

            \App\Models\AuditLog::record(
                'activity_certificate.issued',
                "Issued certificate {$certificate->certificate_number} to {$participant->name}.",
                $certificate,
                ['announcement_id' => $announcement->id, 'participant_id' => $participant->id, 'version' => 1]
            );

            return $certificate;
        });
    }

    public function approveCorrection(ActivityCertificateCorrectionRequest $correction, User $reviewer): ActivityCertificate
    {
        return DB::transaction(function () use ($correction, $reviewer): ActivityCertificate {
            $correction = ActivityCertificateCorrectionRequest::query()
                ->with(['certificate.announcement.creator', 'certificate.participant'])
                ->lockForUpdate()
                ->findOrFail($correction->id);
            abort_unless($correction->status === 'pending', 409, 'This correction request has already been reviewed.');

            $certificate = ActivityCertificate::query()->lockForUpdate()->findOrFail($correction->certificate_id);
            $version = (int) $certificate->current_version + 1;
            $certificate->forceFill([
                'participant_name' => $correction->requested_name,
                'current_version' => $version,
                'status' => 'reissued',
                'issued_by' => $reviewer->id,
                'issued_at' => now(),
            ])->save();
            $certificate->load(['announcement.creator', 'issuer']);

            $this->createVersion($certificate, $correction->requested_name, $reviewer, $version, 'Approved certificate correction');

            $correction->forceFill([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            \App\Models\AuditLog::record(
                'activity_certificate.reissued',
                "Reissued certificate {$certificate->certificate_number} after a participant correction request.",
                $certificate,
                ['correction_request_id' => $correction->id, 'version' => $version]
            );

            return $certificate;
        });
    }

    public function rejectCorrection(ActivityCertificateCorrectionRequest $correction, User $reviewer, string $note): void
    {
        $correction->forceFill([
            'status' => 'rejected',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ])->save();
        $correction->certificate()->update(['status' => 'issued']);

        \App\Models\AuditLog::record(
            'activity_certificate.correction_rejected',
            "Rejected a correction request for certificate {$correction->certificate->certificate_number}.",
            $correction->certificate,
            ['correction_request_id' => $correction->id]
        );
    }

    public function render(ActivityCertificate $certificate, string $participantName, User $issuer): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('certificates.activity', [
            'certificate' => $certificate,
            'participantName' => $participantName,
            'issuer' => $issuer,
            'hnuLogo' => ReportBranding::logoDataUri('hnu'),
            'secondaryLogo' => ReportBranding::secondaryLogoDataUri($certificate->announcement?->creator),
        ])->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    private function createVersion(ActivityCertificate $certificate, string $participantName, User $issuer, int $version, string $reason): ActivityCertificateVersion
    {
        $certificate->loadMissing(['announcement.creator']);
        $bytes = $this->render($certificate, $participantName, $issuer);
        $versionRecord = new ActivityCertificateVersion([
            'certificate_id' => $certificate->id,
            'issued_by' => $issuer->id,
            'version' => $version,
            'participant_name' => $participantName,
            'original_name' => strtolower($certificate->certificate_number).'-v'.$version.'.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => strlen($bytes),
            'file_sha256' => hash('sha256', $bytes),
            'change_reason' => $reason,
            'issued_at' => now(),
        ]);
        $versionRecord->file_data = $bytes;
        $versionRecord->save();

        return $versionRecord;
    }
}
