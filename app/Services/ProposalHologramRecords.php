<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Collection;

class ProposalHologramRecords
{
    /**
     * Return the real proposals represented by a holographic stage.
     * The stage map is owned by the caller so each office can preserve its
     * existing workflow labels and counts.
     */
    public function for(array $stageMap): Collection
    {
        $statusToStage = collect($stageMap)
            ->flatMap(fn (array $statuses, string $stage) => collect($statuses)->mapWithKeys(fn (string $status) => [$status => $stage]))
            ->all();

        $projects = Project::query()
            ->whereIn('status', array_keys($statusToStage))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'title', 'status', 'created_at', 'updated_at']);

        return $projects->each(function (Project $project) use ($statusToStage): void {
            $project->setAttribute('holo_stage_key', $statusToStage[$project->status] ?? 'returned');
        });
    }
}
