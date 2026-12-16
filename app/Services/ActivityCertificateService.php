<?php

namespace App\Services;

use App\Models\ActivityCertificate;
use App\Models\ActivityCertificateCorrectionRequest;
use App\Models\ActivityCertificateVersion;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final class ActivityCertificateService
{
    public function __construct(
        private readonly DocumentPreviewService $documents,
    ) {}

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

    /** @param array<int|string, UploadedFile> $certificateFiles */
    /** @return array<int, int> Newly issued participant IDs. */
    public function issueSelected(Announcement $announcement, array $certificateFiles, User $issuer): array
    {
        $eligible = $this->eligibleParticipants($announcement)->keyBy('id');
        $issued = [];

        foreach ($certificateFiles as $participantId => $file) {
            $participantId = (int) $participantId;
            $participant = $eligible->get($participantId);
            if (! $participant || ActivityCertificate::query()
                ->where('announcement_id', $announcement->id)
                ->where('participant_id', $participant->id)
                ->exists()) {
                continue;
            }

            $this->issue($announcement, $participant, $file, $issuer);
            $issued[] = $participant->id;
        }

        return $issued;
    }

    /** @param array<int, int|string>|null $participantIds Null means every eligible participant. */
    /** @return array<int, int> Newly issued participant IDs. */
    public function issueShared(Announcement $announcement, ?array $participantIds, UploadedFile $file, User $issuer): array
    {
        $targets = $participantIds ?? $this->eligibleParticipants($announcement)->pluck('id')->all();
        $certificateFiles = collect($targets)
            ->mapWithKeys(fn ($participantId): array => [(int) $participantId => $file])
            ->all();

        return $this->issueSelected($announcement, $certificateFiles, $issuer);
    }

    /** @param array<int|string, UploadedFile> $replacementFiles */
    /** @return array<int, int> Participant IDs whose certificates were replaced. */
    public function replaceSelected(Announcement $announcement, array $replacementFiles, User $replacer): array
    {
        $certificateIds = collect(array_keys($replacementFiles))->map(fn ($id) => (int) $id)->unique()->values();
        $certificates = ActivityCertificate::query()
            ->where('announcement_id', $announcement->id)
            ->whereIn('id', $certificateIds)
            ->get()
            ->keyBy('id');
        $replaced = [];

        foreach ($replacementFiles as $certificateId => $file) {
            $certificate = $certificates->get((int) $certificateId);
            if (! $certificate
                || $certificate->status === 'revoked'
                || $certificate->correctionRequests()->where('status', 'pending')->exists()) {
                continue;
            }

            $this->replace($certificate, $file, $replacer);
            $replaced[] = (int) $certificate->participant_id;
        }

        return array_values(array_unique($replaced));
    }

    /** @param array<int, int|string>|null $certificateIds Null means every issued certificate. */
    /** @return array<int, int> Participant IDs whose certificates were replaced. */
    public function replaceShared(Announcement $announcement, ?array $certificateIds, UploadedFile $file, User $replacer): array
    {
        $targets = $certificateIds ?? ActivityCertificate::query()
            ->where('announcement_id', $announcement->id)
            ->where('status', '<>', 'revoked')
            ->pluck('id')
            ->all();
        $replacementFiles = collect($targets)
            ->mapWithKeys(fn ($certificateId): array => [(int) $certificateId => $file])
            ->all();

        return $this->replaceSelected($announcement, $replacementFiles, $replacer);
    }

    public function replace(ActivityCertificate $certificate, UploadedFile $file, User $replacer): ActivityCertificate
    {
        return DB::transaction(function () use ($certificate, $file, $replacer): ActivityCertificate {
            $certificate = ActivityCertificate::query()->lockForUpdate()->findOrFail($certificate->id);
            abort_unless($certificate->status !== 'revoked', 409, 'This certificate is no longer available for replacement.');
            abort_if($certificate->correctionRequests()->where('status', 'pending')->exists(), 409,
                'Resolve the participant correction request before replacing this certificate.');

            $version = (int) $certificate->current_version + 1;
            $certificate->forceFill([
                'current_version' => $version,
                'status' => 'reissued',
                'issued_by' => $replacer->id,
                'issued_at' => now(),
            ])->save();

            $this->createVersion($certificate, $certificate->participant_name, $file, $replacer, $version, 'Replaced and resent by project initiator');

            \App\Models\AuditLog::record(
                'activity_certificate.replaced',
                "Replaced and resent certificate {$certificate->certificate_number}.",
                $certificate,
                ['participant_id' => $certificate->participant_id, 'previous_version' => $version - 1, 'version' => $version]
            );

            return $certificate;
        });
    }

    public function issue(Announcement $announcement, User $participant, UploadedFile $file, User $issuer): ActivityCertificate
    {
        $announcement->loadMissing('creator');

        return DB::transaction(function () use ($announcement, $participant, $file, $issuer): ActivityCertificate {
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

            $this->createVersion($certificate, $participant->name, $file, $issuer, 1, 'Initial uploaded issue');

            \App\Models\AuditLog::record(
                'activity_certificate.issued',
                "Issued certificate {$certificate->certificate_number} to {$participant->name}.",
                $certificate,
                ['announcement_id' => $announcement->id, 'participant_id' => $participant->id, 'version' => 1]
            );

            return $certificate;
        });
    }

    public function approveCorrection(ActivityCertificateCorrectionRequest $correction, UploadedFile $file, User $reviewer): ActivityCertificate
    {
        return DB::transaction(function () use ($correction, $file, $reviewer): ActivityCertificate {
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

            $this->createVersion($certificate, $correction->requested_name, $file, $reviewer, $version, 'Approved uploaded certificate correction');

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

    private function createVersion(ActivityCertificate $certificate, string $participantName, UploadedFile $file, User $issuer, int $version, string $reason): ActivityCertificateVersion
    {
        $versionRecord = new ActivityCertificateVersion([
            'certificate_id' => $certificate->id,
            'issued_by' => $issuer->id,
            'version' => $version,
            'participant_name' => $participantName,
            'change_reason' => $reason,
            'issued_at' => now(),
        ]);
        $this->documents->storeUpload($file, $versionRecord, 'activity_certificates');

        return $versionRecord;
    }
}
