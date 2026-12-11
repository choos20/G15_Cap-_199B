<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementDirectoryController extends Controller
{
    private function visibleGeneralAnnouncements()
    {
        return Announcement::query()
            ->whereNull('archived_at')
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('category')
                    ->orWhere('category', '<>', 'Volunteer recruitment');
            })
            ->where(function ($query) {
                $query->whereNull('project_id')
                    ->orWhereHas('project', fn ($project) => $project->whereIn('status', ['approved', 'csa_cleared']));
            });
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:80'],
        ]);
        $search = trim($filters['q'] ?? '');
        $category = trim($filters['category'] ?? '');

        $categoryOptions = (clone $this->visibleGeneralAnnouncements())
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $announcements = $this->visibleGeneralAnnouncements()
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(COALESCE(title, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(category, \'\')) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator
                            ->whereRaw('LOWER(COALESCE(organization_name, \'\')) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(name, \'\')) LIKE ?', [$needle]));
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->with(['creator', 'project', 'attachments' => fn ($query) => $query->visible()])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'categoryOptions' => $categoryOptions,
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function show(Request $request, Announcement $announcement): View
    {
        abort_unless(
            $this->visibleGeneralAnnouncements()->whereKey($announcement->getKey())->exists(),
            404
        );

        $announcement->load(['creator', 'project', 'attachments' => fn ($query) => $query->visible()]);

        return view('announcements.show', [
            'announcement' => $announcement,
        ]);
    }
}
