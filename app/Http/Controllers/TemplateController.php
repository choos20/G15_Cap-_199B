<?php

namespace App\Http\Controllers;

use App\Exceptions\DocumentPreviewException;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Services\DocumentPreviewService;
use App\Services\TemplateLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Proposal templates — the blank forms initiators download, fill in and submit.
 *
 * Upload access is enforced by the `can.manage.templates` middleware.
 * CELP staff share CELP templates; archived files and history require management access.
 */
class TemplateController extends Controller
{
    public function __construct(
        private readonly DocumentPreviewService $documents,
        private readonly TemplateLifecycleService $lifecycle,
    ) {}

    /**
     * Upload rules, shared by store() and replace().
     *
     * Check both the filename extension and the detected content type.
     * Office packages are also checked by validateTemplateUpload().
     */
    private const UPLOAD_RULES = [
        'required', 'file', 'max:10240',
        'extensions:pdf,doc,docx,xls,xlsx',
        'mimes:pdf,doc,docx,xls,xlsx',
        'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private const UPLOAD_MESSAGES = [
        'template.extensions' => 'Templates must be a PDF, DOC, DOCX, XLS or XLSX file.',
        'template.mimes' => 'Templates must be a PDF, DOC, DOCX, XLS or XLSX file.',
        'template.mimetypes' => 'The file contents must be a PDF, Word document or Excel spreadsheet.',
        'template.max' => 'Templates must be 10MB or smaller.',
        'template.required' => 'Please choose a file to upload.',
    ];

    private function templateFilters(Request $request): array
    {
        return $request->validate([
            'source' => ['nullable', 'in:all,celp,csa,unknown'],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:newest,oldest,name_asc,name_desc'],
        ]);
    }

    private function filteredTemplates(Request $request, $baseQuery = null)
    {
        $filters = $this->templateFilters($request);
        $query = $baseQuery ?? Template::query();

        return $query->with('uploader')
            ->when(trim($filters['q'] ?? '') !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($query) use ($term) {
                    $query->where('original_name', 'like', '%'.$term.'%')
                        ->orWhereHas('uploader', fn ($query) => $query->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->when(isset($filters['source']) && $filters['source'] !== 'all', function ($query) use ($filters) {
                if ($filters['source'] === 'unknown') {
                    $query->whereNull('source');
                } else {
                    $query->where('source', $filters['source']);
                }
            })
            ->orderBy(match ($filters['sort'] ?? 'newest') {
                'name_asc', 'name_desc' => 'original_name',
                default => 'created_at',
            }, in_array($filters['sort'] ?? 'newest', ['oldest', 'name_asc'], true) ? 'asc' : 'desc')
            ->orderBy('id')
            ->paginate(10)->withQueryString();
    }

    /** Manage active templates and the current manager's accessible archive. */
    public function manage(Request $request)
    {
        $archived = $request->boolean('archived');
        $query = $archived
            ? Template::onlyTrashed()->manageableBy($request->user())
            : Template::query();
        $summaryNames = (clone $query)->pluck('original_name');
        $templates = $this->filteredTemplates($request, $query);

        return view('templates.manage', [
            'templates' => $templates,
            'archived' => $archived,
            'activeCount' => Template::count(),
            'archivedCount' => Template::onlyTrashed()->manageableBy($request->user())->count(),
            'templateCount' => $summaryNames->count(),
            'pdfCount' => $summaryNames->filter(fn (string $name) => strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf')->count(),
            'wordCount' => $summaryNames->filter(fn (string $name) => in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['doc', 'docx'], true))->count(),
            'excelCount' => $summaryNames->filter(fn (string $name) => in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['xls', 'xlsx'], true))->count(),
            'source' => $request->query('source', 'all'),
            'term' => trim($request->query('q', '')),
            'sort' => $request->query('sort', 'newest'),
        ]);
    }

    /**
     * Read-only list for everyone else: initiators, students, employees and
     * alumni all need these forms.
     */
    public function index(Request $request)
    {
        // Managers landing here get the page they can actually act on.
        if ($request->user()->canManageTemplates()) {
            return redirect()->route('templates.manage');
        }

        $templates = $this->filteredTemplates($request);
        $sourceCounts = Template::query()
            ->selectRaw('source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source');

        return view('templates.list', [
            'templates' => $templates,
            'source' => $request->query('source'),
            'term' => trim($request->query('q', '')),
            'sort' => $request->query('sort', 'newest'),
            'sourceCounts' => $sourceCounts,
            'allCount' => Template::count(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['template' => self::UPLOAD_RULES], self::UPLOAD_MESSAGES);
        $file = $request->file('template');
        if (Template::withTrashed()->where('original_name', $file->getClientOriginalName())->exists()) {
            return back()->withErrors(['template' => 'A template with that file name already exists. Use Replace on the existing row, or restore it from Archived.'])->withInput();
        }
        $this->validateTemplateUpload($file);
        DB::transaction(fn () => $this->documents->storeUpload($file, new Template([
            'uploaded_by' => $request->user()->id,
            'source' => Template::sourceForRole($request->user()->role),
        ]), 'templates'));

        return redirect()->route('templates.manage')->with('status', 'Template uploaded.');
    }

    public function replace(Request $request, Template $template)
    {
        abort_unless($template->canBeManagedBy($request->user()), 403);
        $request->validate([
            'template' => self::UPLOAD_RULES,
            'current_version' => ['nullable', 'integer', 'min:1'],
        ], self::UPLOAD_MESSAGES);
        $file = $request->file('template');
        $this->validateTemplateUpload($file);
        $this->lifecycle->replace($template, $request->user(), $file, $request->filled('current_version') ? $request->integer('current_version') : null);

        return redirect()->route('templates.manage')->with('status', 'Template replaced. The previous version is preserved in History.');
    }

    public function archive(Request $request, Template $template)
    {
        abort_unless($template->canBeManagedBy($request->user()), 403);
        $validated = $request->validate(['archive_reason' => ['required', 'string', 'max:500']]);
        $this->lifecycle->archive($template, $request->user(), trim($validated['archive_reason']));

        return redirect()->route('templates.manage')->with('status', 'Template archived. The file and its history have been kept.');
    }

    public function restore(Request $request, Template $template)
    {
        abort_unless($template->canBeManagedBy($request->user()), 403);
        $this->lifecycle->restore($template, $request->user());

        return redirect()->route('templates.manage', ['archived' => 1])->with('status', 'Template restored. It is available in Active templates.');
    }

    public function history(Request $request, Template $template)
    {
        abort_unless($template->canBeManagedBy($request->user()), 403);

        return view('templates.history', ['template' => $template->load([
            'uploader', 'events',
            'versions' => fn ($query) => $query->select(['id', 'template_id', 'version_number', 'original_name', 'uploader_name', 'uploaded_at']),
        ])]);
    }

    public function preview(Request $request, Template $template)
    {
        abort_unless($request->user(), 403);
        abort_if($template->trashed() && ! $template->canBeManagedBy($request->user()), 404);

        return $this->previewView($template);
    }

    public function previewContent(Request $request, Template $template)
    {
        abort_unless($request->user(), 403);
        abort_if($template->trashed() && ! $template->canBeManagedBy($request->user()), 404);

        return $this->documents->response($template);
    }

    public function download(Request $request, Template $template)
    {
        abort_unless($request->user(), 403);
        abort_if($template->trashed() && ! $template->canBeManagedBy($request->user()), 404);

        return $this->documents->response($template, true);
    }

    public function versionPreview(Request $request, Template $template, TemplateVersion $version)
    {
        $this->authorizeVersion($request, $template, $version);

        return $this->previewView($template, $version);
    }

    public function versionContent(Request $request, Template $template, TemplateVersion $version)
    {
        $this->authorizeVersion($request, $template, $version);

        return $this->documents->response($version);
    }

    public function versionDownload(Request $request, Template $template, TemplateVersion $version)
    {
        $this->authorizeVersion($request, $template, $version);

        return $this->documents->response($version, true);
    }

    private function authorizeVersion(Request $request, Template $template, TemplateVersion $version): void
    {
        abort_unless($template->canBeManagedBy($request->user()), 403);
        abort_unless((int) $version->template_id === (int) $template->id, 404);
    }

    private function previewView(Template $template, ?TemplateVersion $version = null)
    {
        $document = $version ?? $template;

        return view('templates.preview', [
            'template' => $template, 'document' => $document,
            'extension' => strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION) ?: 'FILE'),
            'previewKind' => $this->documents->previewKind($document->original_name),
            'contentUrl' => $version ? route('templates.versions.content', [$template, $version]) : route('templates.preview.content', $template),
            'downloadUrl' => $version ? route('templates.versions.download', [$template, $version]) : route('templates.download', $template),
            'backUrl' => $version ? route('templates.history', $template) : (auth()->user()->canManageTemplates() ? route('templates.manage', $template->trashed() ? ['archived' => 1] : []) : route('templates.index')),
            'uploaderName' => $version ? $version->uploader_name : ($template->uploader?->name ?? 'ProjectLink'),
        ]);
    }

    private function validateTemplateUpload(UploadedFile $file): void
    {
        try {
            $this->documents->validateUpload($file);
        } catch (DocumentPreviewException $error) {
            if ($error->getStatusCode() >= 500) {
                throw $error;
            }
            throw ValidationException::withMessages(['template' => $error->getMessage()]);
        }
    }
}
