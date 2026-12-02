<?php

namespace App\Services;

use App\Models\User;
use App\Support\AcademicCatalog;
use App\Support\AcademicPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRecordsService
{
    public const ROLES = ['celp_head', 'coordinator', 'celp_secretary'];

    public const STATUSES = [
        'attended' => 'Attended', 'completed' => 'Completed', 'partial' => 'Partial',
        'absent' => 'Absent', 'out_of_range' => 'Outside geofence', 'expired' => 'Expired',
        'not_enrolled' => 'Not enrolled', 'duplicate' => 'Duplicate scan', 'unconfirmed' => 'Unconfirmed',
    ];

    public const SOURCES = ['qr' => 'QR scan', 'csv' => 'Organizer CSV', 'unspecified' => 'Not recorded'];

    private array $catalogValues = [];

    public function __construct(private readonly AcademicCatalog $catalog) {}

    public function supports(?User $user): bool
    {
        return in_array($user?->role, self::ROLES, true);
    }

    /** A common, read-only projection of account attendance and accountless roster attendance. */
    public function entries(array $filters = []): Builder
    {
        $registered = DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.session_id')
            ->join('projects', 'projects.id', '=', 'sessions.project_id')
            ->leftJoin('users as initiators', 'initiators.id', '=', 'projects.created_by')
            ->join('users as participants', 'participants.id', '=', 'records.user_id')
            // Keep the latest attendance decision per session. A rejected scan cannot replace a saved decision.
            ->whereNotExists(function (Builder $newer): void {
                $newer->selectRaw('1')->from('attendance_records as newer')
                    ->whereColumn('newer.session_id', 'records.session_id')
                    ->whereColumn('newer.user_id', 'records.user_id')
                    ->where(function (Builder $query): void {
                        $newPriority = $this->decisionPrioritySql('newer.status');
                        $oldPriority = $this->decisionPrioritySql('records.status');
                        $query->whereRaw($newPriority.' > '.$oldPriority)
                            ->orWhere(function (Builder $query): void {
                                $query->whereRaw($this->decisionPrioritySql('newer.status').' = '.$this->decisionPrioritySql('records.status'))
                                    ->where(function (Builder $query): void {
                                        $query->whereRaw("COALESCE(newer.updated_at, newer.created_at, '1970-01-01 00:00:00') > COALESCE(records.updated_at, records.created_at, '1970-01-01 00:00:00')")
                                            ->orWhere(function (Builder $query): void {
                                                $query->whereRaw("COALESCE(newer.updated_at, newer.created_at, '1970-01-01 00:00:00') = COALESCE(records.updated_at, records.created_at, '1970-01-01 00:00:00')")
                                                    ->whereColumn('newer.id', '>', 'records.id');
                                            });
                                    });
                            });
                    });
            })
            ->select([
                'projects.id as project_id', 'projects.title as activity', 'projects.created_by as initiator_id',
                'sessions.id as session_id', 'sessions.opens_at as session_date', 'sessions.closes_at as session_end',
                'records.id as record_id', 'participants.id as participant_id', 'participants.name', 'participants.id_number',
                'records.check_in_at', 'records.check_out_at', 'records.check_in_status', 'records.check_out_status',
            ])
            ->selectRaw("COALESCE(NULLIF(initiators.organization_name, ''), initiators.name, 'Unknown initiator') as initiator")
            ->selectRaw("'account' as participant_kind")
            ->selectRaw("CASE WHEN participants.role = 'external_participant' THEN 'external_participant' WHEN participants.participant_type IN ('student', 'employee', 'alumni') THEN participants.participant_type ELSE '_unspecified' END as participant_type")
            ->selectRaw($this->statusSql('records.status').' as status')
            ->selectRaw("CASE WHEN records.attendance_source IN ('manual_csv', 'offline_csv') THEN 'csv' WHEN records.attendance_source = 'qr' THEN 'qr' ELSE 'unspecified' END as source")
            ->selectRaw('COALESCE(records.check_out_at, records.check_in_at, records.scanned_at, records.updated_at) as recorded_at')
            ->selectRaw("CASE WHEN records.status IN ('valid', 'present', 'attended', 'completed') OR (records.status = 'partial' AND (records.check_in_at IS NOT NULL OR records.check_out_at IS NOT NULL OR records.check_in_status = 'Present' OR records.check_out_status = 'Present')) THEN 1 ELSE 0 END as has_attended");
        $this->selectAcademic($registered, 'participants.program', 'program');
        $this->selectAcademic($registered, 'participants.affiliation', 'department');

        $external = DB::table('project_participant_enrollments as participants')
            ->join('projects', 'projects.id', '=', 'participants.project_id')
            ->leftJoin('attendance_sessions as sessions', function ($join): void {
                $join->on('sessions.id', '=', 'participants.attendance_session_id')->on('sessions.project_id', '=', 'participants.project_id');
            })
            ->leftJoin('users as initiators', 'initiators.id', '=', 'projects.created_by')
            ->whereNull('participants.user_id')
            ->whereNotNull('participants.attendance_recorded_at')
            ->select([
                'projects.id as project_id', 'projects.title as activity', 'projects.created_by as initiator_id',
                'sessions.id as session_id',
            ])
            ->selectRaw('COALESCE(sessions.opens_at, participants.attendance_recorded_at) as session_date')
            ->addSelect(['sessions.closes_at as session_end', 'participants.id as record_id', 'participants.id as participant_id', 'participants.participant_name as name'])
            ->selectRaw("COALESCE(NULLIF(participants.participant_id_number, ''), participants.roster_code) as id_number")
            // A paper mark is not a timestamp. Never turn the CSV import time into check-in/out times.
            ->selectRaw('NULL as check_in_at, NULL as check_out_at')
            ->addSelect(['participants.attendance_check_in as check_in_status', 'participants.attendance_check_out as check_out_status'])
            ->selectRaw("COALESCE(NULLIF(initiators.organization_name, ''), initiators.name, 'Unknown initiator') as initiator")
            ->selectRaw("'external' as participant_kind, 'external_participant' as participant_type")
            ->selectRaw($this->statusSql('participants.attendance_status').' as status')
            ->selectRaw("'csv' as source, participants.attendance_recorded_at as recorded_at")
            ->selectRaw("CASE WHEN participants.attendance_status IN ('valid', 'present', 'attended', 'completed') OR (participants.attendance_status = 'partial' AND (participants.attendance_check_in = 'Present' OR participants.attendance_check_out = 'Present')) THEN 1 ELSE 0 END as has_attended")
            ->selectRaw("'' as program, '' as department");

        $query = DB::query()->fromSub($registered->unionAll($external), 'entries');
        $this->period($query, 'session_date', $filters);
        foreach (['project' => 'project_id', 'initiator' => 'initiator_id', 'status' => 'status', 'source' => 'source', 'participant_type' => 'participant_type'] as $filter => $column) {
            $query->when($filters[$filter] ?? null, fn (Builder $query, $value) => $query->where($column, $value));
        }
        foreach (['program', 'department'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $value = $filters[$field] === '_unspecified' ? '' : $this->canonical($filters[$field], $field);
                $query->whereRaw('LOWER(TRIM('.$field.')) = ?', [mb_strtolower($value)]);
            }
        }
        if (isset($filters['participant_kind'], $filters['participant_id'])) {
            $query->where('participant_kind', $filters['participant_kind'])->where('participant_id', $filters['participant_id']);
        }
        if (filled($filters['q'] ?? null)) {
            $query->where(function (Builder $query) use ($filters): void {
                foreach (['name', 'id_number', 'activity', 'initiator'] as $field) {
                    $query->orWhereRaw('LOWER('.$field.') LIKE ?', ['%'.mb_strtolower(trim($filters['q'])).'%']);
                }
            });
        }

        return $query;
    }

    public function activities(array $filters): Builder
    {
        $totals = $this->entries($filters)->select('project_id')
            ->selectRaw('COUNT(*) as entry_count, SUM(has_attended) as attended_entries, MAX(session_date) as last_attendance')
            ->groupBy('project_id');
        $people = DB::query()->fromSub($this->entries($filters)->select('project_id', 'participant_kind', 'participant_id')->where('has_attended', 1)->distinct(), 'people')
            ->select('project_id')->selectRaw('COUNT(*) as attendee_count')->groupBy('project_id');
        $sessions = DB::table('attendance_sessions')->select('project_id')->selectRaw('COUNT(*) as session_count, MAX(opens_at) as last_session');
        $this->period($sessions, 'opens_at', $filters);
        $sessions->groupBy('project_id');

        $query = DB::table('projects')
            ->leftJoin('users as initiators', 'initiators.id', '=', 'projects.created_by')
            ->leftJoinSub($totals, 'totals', 'totals.project_id', '=', 'projects.id')
            ->leftJoinSub($people, 'people', 'people.project_id', '=', 'projects.id')
            ->leftJoinSub($sessions, 'sessions', 'sessions.project_id', '=', 'projects.id')
            ->select(['projects.id', 'projects.title', 'projects.created_by as initiator_id'])
            ->selectRaw("COALESCE(NULLIF(initiators.organization_name, ''), initiators.name, 'Unknown initiator') as initiator")
            ->selectRaw('COALESCE(totals.entry_count, 0) as entry_count, COALESCE(people.attendee_count, 0) as attendee_count, COALESCE(sessions.session_count, 0) as session_count')
            ->selectRaw('CASE WHEN totals.last_attendance IS NULL THEN sessions.last_session WHEN sessions.last_session IS NULL THEN totals.last_attendance WHEN sessions.last_session > totals.last_attendance THEN sessions.last_session ELSE totals.last_attendance END as last_session')
            ->where(fn (Builder $query) => $query->whereNotNull('sessions.project_id')->orWhereNotNull('totals.project_id'));
        foreach (['project' => 'projects.id', 'initiator' => 'projects.created_by'] as $field => $column) {
            $query->when($filters[$field] ?? null, fn (Builder $query, $value) => $query->where($column, $value));
        }
        if (collect($filters)->only(['program', 'department', 'participant_type', 'status', 'source', 'participant_id'])->filter(fn ($value) => filled($value))->isNotEmpty()) {
            $query->whereNotNull('totals.project_id');
        }
        if (filled($filters['q'] ?? null)) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->whereNotNull('totals.project_id')
                    ->orWhereRaw('LOWER(projects.title) LIKE ?', ['%'.mb_strtolower(trim($filters['q'])).'%'])
                    ->orWhereRaw("LOWER(COALESCE(NULLIF(initiators.organization_name, ''), initiators.name, '')) LIKE ?", ['%'.mb_strtolower(trim($filters['q'])).'%']);
            });
        }

        return $query;
    }

    public function participants(array $filters): Builder
    {
        return $this->entries($filters)->select(['participant_kind', 'participant_id', 'name', 'id_number', 'participant_type', 'program', 'department'])
            ->selectRaw('COUNT(*) as entry_count, COUNT(DISTINCT project_id) as activity_count, SUM(has_attended) as attended_entries, MAX(session_date) as last_session')
            ->groupBy('participant_kind', 'participant_id', 'name', 'id_number', 'participant_type', 'program', 'department');
    }

    public function summary(array $filters): array
    {
        $entries = $this->entries($filters);
        $totals = (clone $entries)->selectRaw("COUNT(*) as entries, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed, SUM(CASE WHEN status = 'partial' THEN 1 ELSE 0 END) as partial")->first();
        $attendees = (clone $entries)->where('has_attended', 1)->select('participant_kind', 'participant_id')->distinct();

        return [
            'activities' => DB::query()->fromSub($this->activities($filters), 'activities')->count(),
            'attendees' => DB::query()->fromSub($attendees, 'attendees')->count(),
            'entries' => (int) $totals->entries, 'completed' => (int) $totals->completed, 'partial' => (int) $totals->partial,
        ];
    }

    public function breakdown(array $filters, string $field): Collection
    {
        $people = $this->entries($filters)->where('has_attended', 1)->select($field, 'participant_kind', 'participant_id')->distinct();

        return DB::query()->fromSub($people, 'people')->select($field)->selectRaw('COUNT(*) as total')
            ->groupBy($field)->orderByDesc('total')->orderBy($field)->limit(6)->get();
    }

    public function options(): array
    {
        $entries = $this->entries();
        $period = DB::table('attendance_sessions')->selectRaw('MIN(opens_at) as first_date, MAX(opens_at) as last_date')->first();
        $externalPeriod = DB::table('project_participant_enrollments')->whereNull('attendance_session_id')->whereNull('user_id')
            ->selectRaw('MIN(attendance_recorded_at) as first_date, MAX(attendance_recorded_at) as last_date')->first();
        $labels = AcademicPeriod::labelsFrom([$period->first_date, $period->last_date, $externalPeriod->first_date, $externalPeriod->last_date]);
        $years = [];
        for ($year = (int) substr(end($labels), 0, 4); $year <= (int) substr($labels[0], 0, 4); $year++) {
            $years[] = $year.'-'.($year + 1);
        }

        return [
            'years' => array_reverse($years),
            'projects' => DB::table('projects')->where(function (Builder $query): void {
                $query->whereExists(fn (Builder $sessions) => $sessions->selectRaw('1')->from('attendance_sessions')->whereColumn('attendance_sessions.project_id', 'projects.id'))
                    ->orWhereExists(fn (Builder $external) => $external->selectRaw('1')->from('project_participant_enrollments')->whereColumn('project_participant_enrollments.project_id', 'projects.id')->whereNull('user_id')->whereNotNull('attendance_recorded_at'));
            })->orderBy('title')->get(['id', 'title']),
            'initiators' => DB::table('users')->whereIn('role', ['student_org', 'college_department'])->orderBy('name')->get(['id', 'name', 'organization_name']),
            'departments' => (clone $entries)->where('department', '<>', '')->select('department')->distinct()->orderBy('department')->pluck('department'),
            'programs' => (clone $entries)->where('program', '<>', '')->select('program')->distinct()->orderBy('program')->pluck('program'),
        ];
    }

    public function present(object $entry): object
    {
        $entry->participant_key = $entry->participant_kind.'-'.$entry->participant_id;
        $entry->type_label = $entry->participant_type === 'external_participant' ? 'External participant' : (User::PARTICIPANT_TYPES[$entry->participant_type] ?? 'Not specified');
        $entry->program_label = $entry->program ?: 'Not specified';
        $entry->department_label = $entry->department ?: 'Not specified';
        $entry->date_label = $this->date($entry->session_date ?? $entry->last_session ?? null);
        if (isset($entry->status)) {
            $entry->status_label = self::STATUSES[$entry->status] ?? 'Unconfirmed';
            $entry->source_label = self::SOURCES[$entry->source] ?? 'Not recorded';
            $entry->check_in_label = $entry->check_in_at ? $this->date($entry->check_in_at) : ($entry->check_in_status ?: 'Not recorded');
            $entry->check_out_label = $entry->check_out_at ? $this->date($entry->check_out_at) : ($entry->check_out_status ?: 'Not recorded');
            $entry->recorded_label = $this->date($entry->recorded_at);
        }

        return $entry;
    }

    public function normalizeFilters(array $filters): array
    {
        foreach (['program', 'department'] as $field) {
            if (filled($filters[$field] ?? null) && $filters[$field] !== '_unspecified') {
                $filters[$field] = $this->canonical($filters[$field], $field);
            }
        }

        return $filters;
    }

    private function date(?string $value): string
    {
        return $value ? Carbon::parse($value)->format('M j, Y · g:i A') : 'Not recorded';
    }

    private function period(Builder $query, string $column, array $filters): void
    {
        if (filled($filters['ay'] ?? null) && ($range = AcademicPeriod::range($filters['ay'], $filters['term'] ?? null))) {
            $query->whereBetween($column, $range);
        }
        $query->when($filters['from'] ?? null, fn (Builder $query, $date) => $query->whereDate($column, '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, $date) => $query->whereDate($column, '<=', $date));
    }

    private function statusSql(string $column): string
    {
        return "CASE WHEN $column IN ('valid', 'present', 'attended') THEN 'attended' WHEN $column IN ('completed', 'partial', 'absent', 'out_of_range', 'expired', 'not_enrolled', 'duplicate') THEN $column ELSE 'unconfirmed' END";
    }

    private function decisionPrioritySql(string $column): string
    {
        return "CASE WHEN $column IN ('valid', 'present', 'attended', 'completed', 'partial', 'absent') THEN 1 ELSE 0 END";
    }

    private function academicValues(string $field): Collection
    {
        return $this->catalogValues[$field] ??= $field === 'program' ? $this->catalog->programs() : $this->catalog->departments();
    }

    private function canonical(string $value, string $field): string
    {
        return AcademicCatalog::canonical($value, $this->academicValues($field));
    }

    private function selectAcademic(Builder $query, string $column, string $alias): void
    {
        $sql = 'CASE LOWER(TRIM(COALESCE('.$column.", '')))";
        $bindings = [];
        foreach ($this->academicValues($alias) as $option) {
            foreach (array_unique([$option->code, $option->name]) as $value) {
                $sql .= ' WHEN ? THEN ?';
                array_push($bindings, mb_strtolower(trim($value)), $option->code);
            }
        }
        // CASE requires a WHEN branch even on installations without an academic catalog.
        $sql .= " WHEN '' THEN '' ELSE TRIM(COALESCE($column, '')) END as $alias";
        $query->selectRaw($sql, $bindings);
    }
}
