@props([
    'title',
    'description' => '',
    'items',
    'totalLabel' => 'Proposals',
    'links' => [],
    'records' => [],
    'preferenceKey' => 'default',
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
    $recordPayload = collect($records)->map(function ($record) {
        $statusKey = match (true) {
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

<section class="pl-analytics pl-radial-card pl-holocity-card" data-analytics-radial data-proposal-holocity
    data-preference-key="{{ $preferenceKey }}" aria-labelledby="{{ $chartId }}-title">
    <header class="pl-analytics-header pl-holo-header">
        <div class="pl-analytics-heading">
            <span class="pl-analytics-icon" aria-hidden="true"><x-ui-icon name="chart" :size="21" /></span>
            <div>
                <h3 id="{{ $chartId }}-title">{{ $title }}</h3>
                @if($description)<p>{{ $description }}</p>@endif
            </div>
        </div>
        <span class="pl-holo-live-badge"><i aria-hidden="true"></i> Live proposal data</span>
    </header>

    <div class="pl-holo-modebar" role="tablist" aria-label="Proposal visualization mode">
        <button type="button" class="pl-holo-mode is-active" data-holo-mode="2d" role="tab" aria-selected="true">2D View</button>
        <button type="button" class="pl-holo-mode" data-holo-mode="rings" role="tab" aria-selected="false">3D Rings</button>
        <button type="button" class="pl-holo-mode" data-holo-mode="city" role="tab" aria-selected="false">HoloCity</button>
    </div>

    <div class="pl-holo-toolbar" aria-label="Visualization controls">
        <label class="pl-holo-select-label">Theme
            <select data-holo-theme aria-label="Choose visualization theme">
                <option value="emerald">Emerald Hologram</option>
                <option value="blue">Cyber Blue</option>
                <option value="violet">Cosmic Violet</option>
                <option value="light">Professional Light</option>
            </select>
        </label>
        <label class="pl-holo-range-label">Glow <input type="range" min="0" max="100" value="75" data-holo-glow aria-label="Adjust glow intensity"><output data-holo-glow-value>75%</output></label>
        <label class="pl-holo-toggle"><input type="checkbox" data-holo-effects checked><span>Effects</span></label>
        <span class="pl-holo-toolbar-divider" aria-hidden="true"></span>
        <button type="button" class="pl-holo-tool" data-holo-rotate="left" title="Rotate left" aria-label="Rotate left">↺</button>
        <button type="button" class="pl-holo-tool" data-holo-rotate="right" title="Rotate right" aria-label="Rotate right">↻</button>
        <button type="button" class="pl-holo-tool" data-holo-rotate="up" title="Tilt upward" aria-label="Tilt upward">↑</button>
        <button type="button" class="pl-holo-tool" data-holo-rotate="down" title="Tilt downward" aria-label="Tilt downward">↓</button>
        <button type="button" class="pl-holo-tool" data-holo-zoom="out" title="Zoom out" aria-label="Zoom out">−</button>
        <span class="pl-holo-zoom-value" data-holo-zoom-value>100%</span>
        <button type="button" class="pl-holo-tool" data-holo-zoom="in" title="Zoom in" aria-label="Zoom in">+</button>
        <button type="button" class="pl-holo-tool" data-holo-action="explode" title="Explode floors" aria-label="Separate proposal floors">▦</button>
        <button type="button" class="pl-holo-tool" data-holo-action="fullscreen" title="Fullscreen" aria-label="Open visualization fullscreen">⛶</button>
        <button type="button" class="pl-holo-tool" data-holo-action="export" title="Export PNG" aria-label="Export visualization as PNG">⇩</button>
    </div>

    <div class="pl-holo-view" data-holo-view="2d" role="tabpanel" aria-label="2D proposal status breakdown">
        <div class="pl-radial-layout pl-holo-2d-layout">
            <div class="pl-radial-visual">
                <svg viewBox="0 0 250 250" class="pl-radial-svg" role="img" aria-label="{{ $title }}: {{ collect($ringItems)->map(fn ($item) => $item['label'].' '.$item['count'])->implode(', ') }}">
                    @foreach($ringItems as $item)
                        @php
                            $radius = 105 - ($loop->index * min(17, 65 / max(count($ringItems) - 1, 1)));
                            $circumference = 2 * M_PI * $radius;
                            $percent = $total > 0 ? $item['count'] / $total * 100 : 0;
                            $href = $links[$item['key']] ?? null;
                        @endphp
                        <circle class="pl-ring-track" cx="125" cy="125" r="{{ $radius }}" stroke-width="{{ count($ringItems) > 4 ? 9 : 12 }}" />
                        @if($href)<a href="{{ $href }}" aria-label="{{ $item['label'] }}: {{ $item['count'] }} ({{ round($percent) }}%). View records">@endif
                        <g data-radial-item="{{ $loop->index }}" tabindex="{{ $href ? '-1' : '0' }}" data-tooltip-title="{{ $item['label'] }}" data-tooltip-value="{{ $item['count'] }}" data-tooltip-percent="{{ round($percent, 1) }}" aria-label="{{ $item['label'] }}: {{ $item['count'] }}, {{ round($percent, 1) }} percent">
                            @if($item['count'] > 0)<circle class="pl-ring-value" cx="125" cy="125" r="{{ $radius }}" stroke="{{ $item['color'] }}" stroke-width="{{ count($ringItems) > 4 ? 9 : 12 }}" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $percent / 100) }}" transform="rotate(-90 125 125)" />@endif
                            <title>{{ $item['label'] }}: {{ $item['count'] }} ({{ round($percent, 1) }}%)</title>
                        </g>
                        @if($href)</a>@endif
                    @endforeach
                    <text class="pl-ring-total" x="125" y="124">{{ $total }}</text><text class="pl-ring-caption" x="125" y="145">{{ $totalLabel }}</text>
                </svg>
            </div>
            <div class="pl-radial-legend" aria-label="{{ $title }} legend">
                @foreach($ringItems as $item)
                    @php $percent = $total > 0 ? $item['count'] / $total * 100 : 0; $href = $links[$item['key']] ?? null; @endphp
                    <{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif class="pl-radial-row" data-radial-legend="{{ $loop->index }}" style="--item-color:{{ $item['color'] }}">
                        <span class="pl-legend-dot" aria-hidden="true"></span><span class="pl-radial-name">{{ $item['label'] }}</span><strong>{{ $item['count'] }}</strong><small>{{ round($percent) }}%</small>
                    </{{ $href ? 'a' : 'div' }}>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pl-holo-view pl-holo-canvas-view" data-holo-view="rings" role="tabpanel" aria-label="3D rings proposal status breakdown" hidden>
        <canvas class="pl-holo-canvas" data-holo-canvas role="img" aria-label="Interactive proposal status visualization. Use the controls or select a building to inspect proposals."></canvas>
        <div class="pl-holo-canvas-hint">Drag to rotate · Scroll to zoom · Select a building or floor</div>
    </div>
    <div class="pl-holo-view pl-holo-canvas-view" data-holo-view="city" role="tabpanel" aria-label="HoloCity proposal status breakdown" hidden>
        <canvas class="pl-holo-canvas" data-holo-canvas role="img" aria-label="Interactive HoloCity of proposal statuses. Each floor represents one proposal."></canvas>
        <div class="pl-holo-canvas-hint">Each tower is a proposal status · each floor is a real proposal</div>
    </div>

    <aside class="pl-holo-inspector" data-holo-inspector hidden aria-live="polite">
        <div class="pl-holo-inspector-heading"><span data-holo-inspector-kicker>Proposal inspection</span><button type="button" data-holo-clear aria-label="Close proposal inspection">×</button></div>
        <div data-holo-inspector-body></div>
    </aside>

    <div class="pl-holo-legend-strip" aria-label="Status legend">
        @foreach($ringItems as $item)
            <button type="button" class="pl-holo-legend-item" data-holo-status="{{ $item['key'] }}"><i style="--status-color:{{ $item['color'] }}"></i><span>{{ $item['label'] }}</span><strong>{{ $item['count'] }}</strong></button>
        @endforeach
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
