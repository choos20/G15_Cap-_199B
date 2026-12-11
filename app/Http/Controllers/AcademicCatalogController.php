<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\AcademicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AcademicCatalogController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless(AcademicCatalog::canManage($request->user()), 403);
    }

    private function guardLogoEditor(Request $request): void
    {
        abort_unless($request->user()?->role === 'celp_head', 403);
    }

    public function index(Request $request, AcademicCatalog $catalog)
    {
        return $this->directory($request, $catalog, 'active');
    }

    public function archived(Request $request, AcademicCatalog $catalog)
    {
        return $this->directory($request, $catalog, 'archived');
    }

    private function directory(Request $request, AcademicCatalog $catalog, string $view)
    {
        $this->guard($request);
        $programs = $catalog->programs();
        if ($request->user()->role === 'celp_head') {
            $profiles = DB::table('users')->where('role', 'participant')->get(['id', 'program', 'affiliation']);
            foreach ($programs as $program) {
                $program->affected_participants = $this->matchingProfiles($program, (object) ['code' => $program->department, 'name' => $program->department_name], $profiles)->count();
            }
        }

        return view('users.academic_catalog', [
            'departments' => $catalog->departments(),
            'programs' => $programs,
            'catalogView' => $view,
        ]);
    }

    public function showLogo(Request $request, int $id)
    {
        $this->guard($request);
        $department = DB::table('academic_departments')->select(['logo_data', 'logo_mime'])->find($id);
        abort_unless($department && filled($department->logo_data), 404);

        $mime = in_array($department->logo_mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $department->logo_mime
            : 'image/png';
        $bytes = base64_decode($department->logo_data, true);
        abort_unless(is_string($bytes) && $bytes !== '', 404);

        return response($bytes)->header('Content-Type', $mime)
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, no-store');
    }

    public function updateLogo(Request $request, int $id)
    {
        $this->guardLogoEditor($request);
        $department = DB::table('academic_departments')->find($id);
        abort_unless($department, 404);

        $validated = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=256,min_height=256', 'max:2048'],
        ], [], ['logo' => 'college logo']);

        DB::table('academic_departments')->where('id', $id)->update([
            'logo_data' => base64_encode($validated['logo']->get()),
            'logo_mime' => $validated['logo']->getMimeType(),
            'logo_removed' => false,
            'updated_at' => now(),
        ]);
        AuditLog::record('academic_catalog.logo_updated', 'Updated the logo for '.$department->code.'.', null, [
            'kind' => 'departments', 'id' => $id, 'code' => $department->code,
        ]);

        return redirect()->route('academic-catalog.index', ['tab' => 'departments'])
            ->with('status', 'Logo for '.$department->code.' updated successfully.');
    }

    public function destroyLogo(Request $request, int $id)
    {
        $this->guardLogoEditor($request);
        $department = DB::table('academic_departments')->find($id);
        abort_unless($department, 404);

        DB::table('academic_departments')->where('id', $id)->update([
            'logo_data' => null,
            'logo_mime' => null,
            'logo_removed' => true,
            'updated_at' => now(),
        ]);
        AuditLog::record('academic_catalog.logo_removed', 'Removed the logo for '.$department->code.'.', null, [
            'kind' => 'departments', 'id' => $id, 'code' => $department->code,
        ]);

        return redirect()->route('academic-catalog.index', ['tab' => 'departments'])
            ->with('status', 'Logo for '.$department->code.' removed.');
    }

    public function store(Request $request, string $kind)
    {
        $this->guard($request);
        abort_unless(in_array($kind, ['departments', 'programs'], true), 404);
        $table = 'academic_'.$kind;
        $request->merge([
            'code' => is_string($request->input('code')) ? mb_strtoupper(trim($request->input('code'))) : $request->input('code'),
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
        ]);
        $rules = [
            'code' => ['bail', 'required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9_&.\/ -]*$/', function ($attribute, $value, $fail) use ($table, $kind) {
                if ($existing = DB::table($table)->whereRaw('LOWER(code) = ? OR LOWER(name) = ?', [mb_strtolower($value), mb_strtolower($value)])->first()) {
                    $fail($this->duplicateMessage($existing, $kind));
                }
            }],
            'name' => ['bail', 'required', 'string', 'max:255', function ($attribute, $value, $fail) use ($table, $kind) {
                if ($existing = DB::table($table)->whereRaw('LOWER(name) = ? OR LOWER(code) = ?', [mb_strtolower($value), mb_strtolower($value)])->first()) {
                    $fail($this->duplicateMessage($existing, $kind));
                }
            }],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
        if ($kind === 'programs') {
            $rules['department_id'] = ['required', 'integer', Rule::exists('academic_departments', 'id')->where('is_active', true)];
        }
        $data = $request->validate($rules, [], [
            'code' => $kind === 'programs' ? 'program code' : 'college code',
            'name' => $kind === 'programs' ? 'program name' : 'college name',
            'department_id' => 'college / department', 'is_active' => 'availability',
        ]);
        $id = DB::table($table)->insertGetId($data + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        AuditLog::record('academic_catalog.created', 'Added '.$data['code'].' to the academic '.$kind.' list.', null, ['kind' => $kind, 'id' => $id]);

        return redirect()->route('academic-catalog.index', ['tab' => $kind])
            ->with('status', ($kind === 'programs' ? 'Program ' : 'College / department ').$data['code'].' added successfully.');
    }

    public function update(Request $request, string $kind, int $id)
    {
        $this->guard($request);
        abort_unless(in_array($kind, ['departments', 'programs'], true), 404);
        $table = 'academic_'.$kind;
        $entry = DB::table($table)->find($id);
        abort_unless($entry, 404);
        $request->merge(['name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name')]);
        if ($kind === 'programs' && $request->has('department_id') && (string) $request->input('department_id') !== (string) $entry->department_id) {
            abort_unless($request->user()->role === 'celp_head', 403, 'Only CELP Head can change a program college assignment.');
        }
        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:255', function ($attribute, $value, $fail) use ($table, $id) {
                if (DB::table($table)->where('id', '!=', $id)->where(function ($query) use ($value) {
                    $query->whereRaw('LOWER(name) = ? OR LOWER(code) = ?', [mb_strtolower($value), mb_strtolower($value)]);
                })->exists()) {
                    $fail('That name is already in the list.');
                }
            }],
            'is_active' => ['required', 'boolean'],
            'department_id' => $kind === 'programs' ? ['sometimes', 'required', 'integer', Rule::exists('academic_departments', 'id')] : ['prohibited'],
            'confirm_reassignment' => ['sometimes', 'boolean'],
            'original_department_id' => ['sometimes', 'nullable', 'integer'],
            'affected_participants' => ['sometimes', 'integer', 'min:0'],
        ], [], ['name' => $kind === 'programs' ? 'program name' : 'college name', 'is_active' => 'availability']);
        DB::transaction(function () use ($request, $table, $kind, $id, $data): void {
            $current = DB::table($table)->where('id', $id)->lockForUpdate()->first();
            $changes = ['name' => $data['name'], 'is_active' => $data['is_active'], 'updated_at' => now()];
            if ($kind === 'programs' && isset($data['department_id']) && (int) $data['department_id'] !== (int) $current->department_id) {
                abort_unless($request->user()->role === 'celp_head', 403);
                $old = DB::table('academic_departments')->where('id', $current->department_id)->lockForUpdate()->first();
                $destination = DB::table('academic_departments')->where('id', $data['department_id'])->lockForUpdate()->first();
                if (! $destination || ! $destination->is_active) {
                    throw ValidationException::withMessages(['department_id' => 'Choose an active destination college / department.']);
                }
                $profiles = DB::table('users')->where('role', 'participant')->lockForUpdate()->get(['id', 'program', 'affiliation']);
                $ids = $this->matchingProfiles($current, $old, $profiles);
                if (! $request->boolean('confirm_reassignment') || (int) ($data['original_department_id'] ?? 0) !== (int) $current->department_id || ! isset($data['affected_participants']) || (int) $data['affected_participants'] !== $ids->count()) {
                    throw ValidationException::withMessages(['department_id' => 'Review and confirm this reassignment. '.$ids->count().' matching participant record(s) will move from '.$old->code.' to '.$destination->code.'. Reload the catalog if the count has changed.']);
                }
                DB::table('users')->whereIn('id', $ids)->update(['affiliation' => $destination->code, 'program' => $current->code, 'updated_at' => now()]);
                $changes['department_id'] = $destination->id;
                AuditLog::record('academic_catalog.program_reassigned', 'Moved '.$current->code.' from '.$old->code.' to '.$destination->code.'.', null, [
                    'kind' => 'programs', 'id' => $id, 'code' => $current->code, 'from_college' => $old->code, 'to_college' => $destination->code,
                    'affected_participants' => $ids->count(), 'participant_ids' => $ids->all(),
                ]);
            }
            DB::table($table)->where('id', $id)->update($changes);
            AuditLog::record('academic_catalog.updated', 'Updated '.$current->code.' in the academic '.$kind.' list.', null, ['kind' => $kind, 'id' => $id]);
        });

        return redirect()->route('academic-catalog.index', ['tab' => $kind])
            ->with('status', ($kind === 'programs' ? 'Program ' : 'College / department ').$entry->code.' updated successfully.');
    }

    public function destroy(Request $request, string $kind, int $id)
    {
        $this->guard($request);
        abort_unless(in_array($kind, ['departments', 'programs'], true), 404);

        $table = 'academic_'.$kind;
        $entry = DB::table($table)->find($id);
        abort_unless($entry, 404);

        if (! $entry->is_active) {
            return redirect()->route('academic-catalog.index', ['tab' => $kind])
                ->with('status', ($kind === 'programs' ? 'Program ' : 'College / department ').$entry->code.' is already inactive.');
        }

        if ($kind === 'departments') {
            $activePrograms = DB::table('academic_programs')
                ->where('department_id', $id)
                ->where('is_active', true)
                ->count();

            if ($activePrograms > 0) {
                return redirect()->route('academic-catalog.index', ['tab' => $kind])
                    ->withErrors([
                        'catalog' => 'Archive the '.$activePrograms.' active program'.($activePrograms === 1 ? '' : 's').' under '.$entry->code.' before archiving this college / department.',
                    ]);
            }
        }

        DB::table($table)->where('id', $id)->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);
        AuditLog::record('academic_catalog.archived', 'Archived '.$entry->code.' from the academic '.$kind.' list.', null, ['kind' => $kind, 'id' => $id]);

        return redirect()->route('academic-catalog.index', ['tab' => $kind])
            ->with('status', ($kind === 'programs' ? 'Program ' : 'College / department ').$entry->code.' archived. Existing participant records were preserved.');
    }

    private function matchingProfiles(object $program, object $department, Collection $profiles): Collection
    {
        $programKeys = [AcademicCatalog::key($program->code), AcademicCatalog::key($program->name)];
        $collegeKeys = [AcademicCatalog::key($department->code), AcademicCatalog::key($department->name)];
        return $profiles->filter(fn ($profile) => in_array(AcademicCatalog::key($profile->program), $programKeys, true)
            && in_array(AcademicCatalog::key($profile->affiliation), $collegeKeys, true))->pluck('id')->values();
    }

    private function duplicateMessage(object $entry, string $kind): string
    {
        $location = $entry->is_active ? 'the current list' : ($kind === 'programs' ? 'Archived Programs' : 'Archived Colleges / Departments');
        return $entry->code.' already exists in '.$location.'. Edit or reactivate the existing entry instead of adding a duplicate.';
    }
}
