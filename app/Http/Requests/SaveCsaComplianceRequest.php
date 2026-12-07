<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Services\CsaComplianceService;
use App\Support\CsaUploadLimits;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SaveCsaComplianceRequest extends FormRequest
{
    private ?Collection $checklist = null;

    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && $this->user()
            && in_array($this->user()->role, ['student_org', 'college_department'], true)
            && (int) $project->created_by === (int) $this->user()->id;
    }

    private function requirements(): Collection
    {
        return $this->checklist ??= app(CsaComplianceService::class)->requirements($this->route('project'))->keyBy('id');
    }

    public function rules(): array
    {
        return [
            'edit_token' => ['required', 'uuid'], 'action' => ['required', 'in:save,submit'],
            'documents' => ['nullable', 'array', 'max:'.CsaUploadLimits::MAX_FILES],
            'documents.*' => ['file', 'mimes:'.CsaUploadLimits::EXTENSIONS, 'max:'.CsaUploadLimits::MAX_FILE_KIB],
            'selected_documents' => ['nullable', 'array', 'max:'.CsaUploadLimits::MAX_FILES],
            'selected_documents.*' => ['string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return $this->requirements()->mapWithKeys(fn ($item) => ['documents.'.$item->id => $item->title])->all();
    }

    public function messages(): array
    {
        $messages = [
            'documents.*.file' => ':attribute — Select a valid document file.',
            'documents.*.max' => ':attribute — The selected file exceeds the 5 MB application limit.',
            'documents.*.mimes' => ':attribute — Use PDF, DOC, DOCX, XLS, XLSX, PNG, JPG, JPEG, WebP, or ZIP.',
        ];
        foreach ($this->documentFiles() as $id => $file) {
            if ($file && ! $file->isValid()) {
                $messages['documents.'.$id.'.uploaded'] = ':attribute — '.app(CsaUploadLimits::class)->failure($file);
            }
        }

        return $messages;
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $manifest = $this->input('selected_documents', []);
            if (! is_array($manifest)) {
                return;
            }
            $files = $this->documentFiles();
            $requirements = $this->requirements();
            if (count($manifest) > app(CsaUploadLimits::class)->current()['files']) {
                $validator->errors()->add('compliance', 'The server accepts only '.app(CsaUploadLimits::class)->current()['files'].' files in one request. No changes were saved. Upload fewer files per draft or ask an administrator to raise max_file_uploads.');
            }
            foreach (array_unique([...array_keys($files), ...array_keys($manifest)]) as $id) {
                if (! $requirements->has($id)) {
                    $validator->errors()->add('documents', 'A selected document does not belong to this activity checklist.');
                } elseif (isset($manifest[$id]) && ! isset($files[$id])) {
                    $validator->errors()->add('documents.'.$id, $requirements[$id]->title.' — The selected file did not reach the server. Select it again; no changes were saved.');
                }
            }
        });
    }

    public function selectedUploads(): array
    {
        $manifest = $this->input('selected_documents', []);
        $manifest = is_array($manifest) ? array_slice($manifest, 0, CsaUploadLimits::MAX_FILES, true) : [];
        foreach ($this->documentFiles() as $id => $file) {
            if ($file) {
                $manifest[$id] = $file->getClientOriginalName();
            }
        }

        return collect($manifest)->map(fn ($name, $id) => [
            'requirement_id' => $id, 'title' => $this->requirements()->get($id)?->title ?? 'Selected document',
            'file_name' => is_string($name) ? basename(str_replace('\\', '/', $name)) : 'Selected file',
        ])->values()->all();
    }

    public function rememberFailedUploads(): void
    {
        if (! $this->expectsJson() && $this->hasSession()) {
            $this->session()->flash('csa_uploads_to_reselect', $this->selectedUploads());
        }
    }

    private function documentFiles(): array
    {
        $files = $this->file('documents', []);

        return is_array($files) ? array_filter($files, fn ($file) => $file instanceof UploadedFile) : [];
    }

    protected function failedValidation(Validator $validator)
    {
        foreach ($validator->errors()->messages() as $key => $messages) {
            if (! preg_match('/^documents\.(\d+)$/', $key, $match)) {
                continue;
            }
            $file = $this->file($key);
            if (! $file instanceof UploadedFile) {
                $file = null;
            }
            Log::warning('csa.upload_rejected', [
                'project_id' => $this->route('project')->id, 'action' => $this->input('action'),
                'requirement_id' => (int) $match[1], 'document_title' => $this->requirements()->get($match[1])?->title,
                'file_name' => $file?->getClientOriginalName(), 'php_upload_error' => $file?->getError(),
                'errors' => $messages, 'content_length' => $this->server('CONTENT_LENGTH'),
                'runtime' => app(CsaUploadLimits::class)->diagnostics(),
            ]);
        }
        $this->rememberFailedUploads();
        parent::failedValidation($validator);
    }
}
