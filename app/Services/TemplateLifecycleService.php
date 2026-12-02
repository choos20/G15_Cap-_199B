<?php

namespace App\Services;

use App\Exceptions\DocumentPreviewException;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TemplateLifecycleService
{
    public function __construct(private readonly DocumentPreviewService $documents) {}

    public function replace(Template $template, User $actor, UploadedFile $file, ?int $expectedVersion): void
    {
        $previous = $version = $replacement = null;
        $readable = false;
        try {
            DB::transaction(function () use ($template, $actor, $file, $expectedVersion, &$previous, &$version, &$replacement, &$readable): void {
                $locked = $this->lock($template, $actor);
                abort_if($locked->trashed(), 409, 'Restore this template before replacing it.');
                if ($expectedVersion !== null && $expectedVersion !== $locked->current_version) {
                    throw ValidationException::withMessages(['template' => 'Someone updated this template. Refresh the page before replacing it.']);
                }
                try {
                    $bytes = $this->documents->contents($locked);
                    $readable = true;
                } catch (DocumentPreviewException $error) {
                    if ($error->getStatusCode() >= 500) {
                        throw $error;
                    }
                    // Retain the original metadata and any surviving bytes even when repairing a broken file.
                    $bytes = $locked->file_data;
                }
                if ($readable && hash_equals(hash('sha256', $bytes), hash('sha256', $file->get()))) {
                    throw ValidationException::withMessages(['template' => 'This is already the current file. Please choose a different file to replace it.']);
                }
                $previous = clone $locked;
                $version = new TemplateVersion([
                    'template_id' => $locked->id, 'version_number' => $locked->current_version,
                    'original_name' => $locked->original_name, 'file_path' => $locked->file_path,
                    'file_data' => $bytes, 'file_mime' => $locked->file_mime,
                    'file_size' => $locked->file_size, 'file_sha256' => $locked->file_sha256,
                    'file_disk' => $locked->file_disk,
                    'uploaded_by' => $locked->last_replaced_by ?? $locked->uploaded_by,
                    'uploader_name' => $locked->last_replaced_by_name ?? $locked->uploader?->name ?? 'Previous uploader',
                    'uploaded_at' => $locked->last_replaced_at ?? $locked->created_at,
                ]);
                $this->preserveVersion($version, $bytes);
                $replacement = $locked;
                $this->documents->storeUpload($file, $locked, 'templates');
                $locked->forceFill([
                    'current_version' => $previous->current_version + 1,
                    'last_replaced_by' => $actor->id, 'last_replaced_by_name' => $actor->name,
                    'last_replaced_at' => now(),
                ])->save();
                $this->record($locked, $actor, 'replaced');
            });
        } catch (\Throwable $error) {
            // Rollbacks must remove only newly created copies, never the previous document.
            foreach ([$version, $replacement] as $created) {
                if ($created && $previous && $created->file_path !== $previous->file_path) {
                    $this->documents->deleteStoredFile($created);
                }
            }
            throw $error;
        }
        if ($readable) {
            // The previous version now has its own verified private and database copies.
            $this->documents->deleteStoredFile($previous);
        }
    }

    public function archive(Template $template, User $actor, string $reason): void
    {
        DB::transaction(function () use ($template, $actor, $reason): void {
            $locked = $this->lock($template, $actor);
            if ($locked->trashed()) {
                return;
            }
            // Secure legacy public uploads before hiding the template from ordinary users.
            if (Storage::disk('public')->exists($locked->file_path)) {
                $this->documents->repair($locked);
            }
            $locked->forceFill([
                'archived_by' => $actor->id, 'archived_by_name' => $actor->name, 'archive_reason' => $reason,
            ])->save();
            $locked->delete();
            $this->record($locked, $actor, 'archived', $reason);
        });
    }

    public function restore(Template $template, User $actor): void
    {
        DB::transaction(function () use ($template, $actor): void {
            $locked = $this->lock($template, $actor);
            if (! $locked->trashed()) {
                return;
            }
            $locked->forceFill(['archived_by' => null, 'archived_by_name' => null, 'archive_reason' => null]);
            $locked->restore();
            $this->record($locked, $actor, 'restored');
        });
    }

    private function lock(Template $template, User $actor): Template
    {
        $locked = Template::withTrashed()->lockForUpdate()->findOrFail($template->id);
        abort_unless($locked->canBeManagedBy($actor), 403, 'You may only manage templates assigned to your office or uploaded by you.');

        return $locked;
    }

    private function preserveVersion(TemplateVersion $version, ?string $bytes): void
    {
        if ($bytes !== null && $bytes !== '') {
            $extension = pathinfo($version->original_name, PATHINFO_EXTENSION);
            $version->file_path = 'templates/history/'.Str::uuid().($extension ? '.'.$extension : '');
            $version->file_disk = 'local';
            $version->file_size ??= strlen($bytes);
            $version->file_sha256 ??= hash('sha256', $bytes);
            if (! Storage::disk('local')->put($version->file_path, $bytes)
                || ! hash_equals(hash('sha256', $bytes), hash('sha256', Storage::disk('local')->get($version->file_path)))) {
                throw new DocumentPreviewException('storage_failed', 'The previous version could not be preserved. The template was not replaced.', 503);
            }
        }
        try {
            $version->save();
            $version->refresh();
        } catch (QueryException) {
            // Do not expose a query exception containing bound document bytes.
            throw new DocumentPreviewException('storage_failed', 'The previous version could not be saved. The template was not replaced.', 503);
        }
        if ($bytes !== null && ! hash_equals(hash('sha256', $bytes), hash('sha256', $version->file_data ?? ''))) {
            throw new DocumentPreviewException('storage_failed', 'The previous version failed verification. The template was not replaced.', 503);
        }
    }

    private function record(Template $template, User $actor, string $action, ?string $reason = null): void
    {
        $template->events()->create([
            'actor_id' => $actor->id, 'actor_name' => $actor->name, 'actor_role' => $actor->role,
            'action' => $action, 'version_number' => $template->current_version, 'reason' => $reason,
        ]);
    }
}
