@props([
    'title',
    'description' => '',
    'items',
    'totalLabel' => 'Proposals',
    'links' => [],
    'records' => [],
    'preferenceKey' => 'default',
    'show2d' => true,
])

@php
    $chartId = 'holocity-'.\Illuminate\Support\Str::uuid();
    $ringItems = collect($items)->values()->map(fn ($item, $index) => array_merge(
        $item,
        [
            'key' => $item['key'] ?? (string) $index,
            'color' => $item['color'] ?? $item['fill'] ?? '#087c5b',
        ]
    ))->all();
    $total = array_sum(array_column($ringItems, 'count'));
    $displayTotal = $total > 0 ? number_format($total) : '×';
    $recordPayload = collect($records)->map(function ($record) {
            $statusKey = $record->holo_stage_key ?? match (true) {
            $record->status === 'submitted' => 'secretary',
            $record->status === 'endorsed_by_secretary' => 'coordinator',
            $record->status === 'endorsed_by_coordinator' => 'celp_head',
            $record->status === 'approved' => 'csa',
            $record->status === 'csa_cleared' => 'approved',
            str_starts_with((string) $record->status, 'returned_by_') => 'returned',
            default => 'returned',
        };

        return [
            'id' => (int) $record->id,
            'reference' => $record->reference(),
            'title' => $record->title ?: 'Untitled proposal',
            'statusKey' => $statusKey,
            'status' => (string) $record->status,
            'statusLabel' => \App\Models\Project::statusLabel((string) $record->status),
            'createdAt' => $record->created_at?->toIso8601String(),
            'updatedAt' => $record->updated_at?->toIso8601String(),
            'url' => route('projects.tracking.show', $record),
        ];
    })->values()->all();
@endphp

@once
    <link rel="stylesheet" href="@versionedAsset('css/proposal-holocity.css')">
    <script src="@versionedAsset('js/proposal-holocity.js')" defer></script>
@endonce
<x-analytics.assets />

<section class="pl-analytics pl-radial-card pl-holocity-card" data-analytics-radial data-proposal-holocity data-holo-modes="{{ $show2d ? '2d,rings,city' : 'rings,city' }}"
    data-preference-key="{{ $preferenceKey }}" data-holo-records-url="{{ Route::has('student_org.dashboard.proposal_records') ? route('student_org.dashboard.proposal_records') : '' }}" aria-labelledby="{{ $chartId }}-title">
    <header class="pl-analytics-header pl-holo-header pl-holo-cardhead">
        <div class="pl-analytics-heading">
            <span class="pl-analytics-icon" aria-hidden="true"><x-ui-icon name="chart" :size="21" /></span>
            <div>
                <h3 id="{{ $chartId }}-title">{{ $title }}</h3>
                <p>Explore the distribution of proposals across each review stage.</p>
            </div>
        </div>
        <div class="pl-holo-head-actions">
            <span class="pl-holo-live-badge"><i aria-hidden="true"></i> Live proposal data</span>
            <div class="pl-holo-modebar" role="tablist" aria-label="Proposal visualization mode">
                @if($show2d)<button type="button" class="pl-holo-mode is-active" data-holo-mode="2d" role="tab" aria-selected="true">2D</button>@endif
                <button type="button" class="pl-holo-mode" data-holo-mode="rings" role="tab" aria-selected="false">3D rings</button>
                <button type="button" class="pl-holo-mode" data-holo-mode="city" role="tab" aria-selected="false">HoloCity</button>
            </div>
            <button type="button" class="pl-holo-expand" data-holo-action="fullscreen" title="Expand chart" aria-label="Expand chart">⛶</button>
        </div>
    </header>

    <div class="pl-holo-chartbody">
        <div class="pl-holo-views">
            @php $maxStatusCount = max(1, (int) collect($ringItems)->max('count')); @endphp
            @if($show2d)<div class="pl-holo-view pl-holo-viewport pl-holo-2d-viewport" data-holo-view="2d" role="tabpanel" aria-label="2D proposal status breakdown">
                <div class="pl-holo-viewtop"><span class="pl-holo-viewtag">▥ <span>Proposal status chart</span></span><span class="pl-holo-angle">2D view</span></div>
                <div class="pl-holo-bar-scene">
                    <div class="pl-holo-readout"><small>Total proposals</small><strong>{{ $displayTotal }}</strong><span>{{ $total > 0 ? '100%' : '0%' }}</span><b>All review stages</b></div>
                    <p class="pl-holo-scroll-hint">Scroll sideways to see all proposal statuses.</p>
                    <div class="pl-holo-bar-scroll" role="region" aria-label="Scrollable proposal status chart" tabindex="0">
                    <div class="pl-holo-bar-grid" role="group" aria-label="{{ $title }}: {{ collect($ringItems)->map(fn ($item) => $item['label'].' '.$item['count'])->implode(', ') }}">
                        @foreach($ringItems as $item)
                            @php $percent = $total > 0 ? $item['count'] / $total * 100 : 0; $height = $item['count'] > 0 ? max(5, $item['count'] / $maxStatusCount * 100) : 0; @endphp
                            <button type="button" class="pl-holo-bar-column" data-holo-status="{{ $item['key'] }}" aria-label="{{ $item['label'] }}: {{ $item['count'] }} proposals, {{ round($percent) }} percent">
                                <strong>{{ $item['count'] > 0 ? $item['count'] : '×' }}</strong>
                                <span class="pl-holo-bar-track"><i data-holo-bar-height="{{ $height }}" style="height:0%;--bar-color:{{ $item['color'] }}"></i></span>
                                <b>{{ $item['label'] }}</b>
                                <small>{{ round($percent) }}%</small>
                            </button>
                        @endforeach
                    </div>
                    </div>
                </div>
            </div>@endif

            @foreach(['rings' => ['3D rings proposal status breakdown', 'Holographic radial chart', 'RADIAL / 02'], 'city' => ['HoloCity proposal status breakdown', 'Holographic proposal city', 'HOLOCITY / 01']] as $visualMode => $visualMeta)
                <div class="pl-holo-view pl-holo-viewport pl-holo-canvas-view" data-holo-view="{{ $visualMode }}" role="tabpanel" aria-label="{{ $visualMeta[0] }}" hidden>
                    <div class="pl-holo-viewtop"><span class="pl-holo-viewtag">◇ <span>{{ $visualMeta[1] }}</span></span><span class="pl-holo-viewmeta"><span class="pl-holo-floor-scale" data-holo-floor-scale>1 proposal/floor</span><span class="pl-holo-angle">45° tilt · 100%</span></span></div>
                    <div class="pl-holo-canvaswrap">
                        <div class="pl-holo-scene-badge"><i></i><span>{{ $visualMeta[2] }}</span></div>
                        <div class="pl-holo-readout"><small>Total proposals</small><strong>{{ $displayTotal }}</strong><span>{{ $total > 0 ? '100%' : '0%' }}</span><b>All review stages</b></div>
                        <canvas class="pl-holo-canvas" data-holo-canvas role="img" aria-label="Interactive {{ $visualMode }} proposal status visualization. Each visible floor represents up to the current proposals-per-floor scale."></canvas>
                        <div class="pl-holo-canvas-hint">Select a status to explore · Drag to rotate · Scroll to zoom</div>
                    </div>
                </div>
            @endforeach

            <div class="pl-holo-controls" aria-label="Visualization controls">
                <div class="pl-holo-controlgroup">
                    <button type="button" class="pl-holo-tool" data-holo-rotate="left" title="Rotate left" aria-label="Rotate left">↺</button>
                    <button type="button" class="pl-holo-tool" data-holo-rotate="right" title="Rotate right" aria-label="Rotate right">↻</button>
                    <button type="button" class="pl-holo-tool pl-holo-reset" data-holo-action="reset" title="Reset view">⌗ <span>Reset</span></button>
                    <button type="button" class="pl-holo-tool" data-holo-action="autorotate" aria-pressed="false">▷ <span>Auto rotate</span></button>
                </div>
                <button type="button" class="pl-holo-tool pl-holo-effects-button" data-holo-action="effects" aria-pressed="true">✧ <span>Effects on</span></button>
                <button type="button" class="pl-holo-tool" data-holo-action="explode" aria-pressed="false">▤ Floors</button>
                <button type="button" class="pl-holo-tool" data-holo-zoom="out" aria-label="Zoom out">−</button>
                <span class="pl-holo-zoom-value" data-holo-zoom-value>100%</span>
                <button type="button" class="pl-holo-tool" data-holo-zoom="in" aria-label="Zoom in">+</button>
                <span class="pl-holo-controls-hint">Drag · Arrow keys · Scroll zoom</span>
            </div>
        </div>

        <aside class="pl-holo-legend-panel" aria-label="Proposal review stages">
            <div class="pl-holo-legend-head"><span>Review stage</span><span>Count</span><span>Share</span></div>
            <div class="pl-holo-stage-list">
                @foreach($ringItems as $item)
                    @php $percent = $total > 0 ? $item['count'] / $total * 100 : 0; @endphp
                    <button type="button" class="pl-holo-stage-row" data-holo-status="{{ $item['key'] }}">
                        <span><i style="--status-color:{{ $item['color'] }}"></i>{{ $item['label'] }}</span><strong>{{ $item['count'] > 0 ? $item['count'] : '×' }}</strong><small>{{ round($percent) }}%</small>
                    </button>
                @endforeach
            </div>
            <div class="pl-holo-selection-detail">
                <div class="pl-holo-building-icon">▥</div>
                <div><b data-holo-selection-title>Explore your proposal city</b><p data-holo-selection-text>Each building represents a review stage. Click a building or its status to explore.</p></div>
            </div>
            <div class="pl-holo-legend-foot"><span data-holo-selection-note>Select a status to explore.</span><b>{{ $displayTotal }} total</b></div>
        </aside>
        <aside class="pl-holo-inspector" data-holo-inspector hidden aria-live="polite">
            <div class="pl-holo-inspector-heading"><span data-holo-inspector-kicker>Proposal inspection</span><button type="button" data-holo-clear aria-label="Close proposal inspection">×</button></div>
            <div data-holo-inspector-body></div>
        </aside>
    </div>

    <div class="pl-holo-settings">
        <div class="pl-holo-settings-title"><b>Display settings</b><span>Personalize this chart only</span></div>
        <label>Theme <select data-holo-theme aria-label="Choose visualization theme"><option value="emerald">Emerald hologram</option><option value="blue">Cyber blue</option><option value="violet">Cosmic violet</option><option value="light">Professional light</option></select></label>
        <label class="pl-holo-range-label">Glow <input type="range" min="0" max="100" value="75" data-holo-glow aria-label="Adjust glow intensity"><output data-holo-glow-value>75%</output></label>
        <label class="pl-holo-toggle"><input type="checkbox" data-holo-effects checked><span>Effects on</span></label>
        <button type="button" class="pl-holo-tool" data-holo-action="export">↓ Save image</button>
        <span class="pl-holo-settings-note" data-holo-settings-note>Live proposal data · no sample records</span>
    </div>

    <details class="pl-holo-data">
        <summary><span>View proposal data</span><span data-holo-data-count>{{ count($recordPayload) }} records</span></summary>
        <div class="pl-holo-data-scroll"><table><caption>{{ $title }} — live proposal records</caption><thead><tr><th scope="col">Reference</th><th scope="col">Proposal</th><th scope="col">Status</th><th scope="col">Updated</th><th scope="col"><span class="pl-sr-only">Action</span></th></tr></thead><tbody>
            @forelse($recordPayload as $record)
                <tr><th scope="row">{{ $record['reference'] }}</th><td>{{ $record['title'] }}</td><td>{{ $record['statusLabel'] }}</td><td>{{ $record['updatedAt'] ? \Illuminate\Support\Carbon::parse($record['updatedAt'])->format('M j, Y') : '—' }}</td><td><a href="{{ $record['url'] }}">Track</a></td></tr>
            @empty
                <tr><td colspan="5">No proposals recorded yet.</td></tr>
            @endforelse
        </tbody></table></div>
    </details>

    <p class="pl-chart-empty" data-holo-empty @if($total > 0) hidden @endif>No proposals recorded yet.</p>
    <p class="pl-chart-footnote">Buildings use the current proposal statuses from ProjectLink. No sample or simulated proposals are included.</p>
    <script type="application/json" data-holo-stages>@json($ringItems)</script>
    <script type="application/json" data-holo-records>@json($recordPayload)</script>
    <p class="pl-sr-only" data-holo-announcement role="status" aria-live="polite"></p>
</section>
