@extends('layouts.admin')

@section('title', 'Organizations')
@section('subtitle', 'Registered student organizations, colleges and departments')

@section('content')
    <style>
        .od-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:16px; }
        .od-toolbar-form { display:flex; align-items:center; gap:10px; flex:1; flex-wrap:wrap; }
        .od-search { display:flex; align-items:center; gap:8px; flex:1 1 280px; min-width:0; max-width:520px;
                     background:#fff; border:1px solid #e2e8f0; border-radius:999px; padding:8px 14px; }
        .od-search input { border:none; outline:none; font:inherit; font-size:0.92rem; width:100%; min-width:0; background:transparent; color:#0f172a; }
        .od-classification, .od-sort { display:flex; align-items:center; gap:8px; min-height:40px; padding:0 12px;
                             border:1px solid #e2e8f0; border-radius:999px; background:#fff; color:#475569; }
        .od-classification svg, .od-sort svg { width:16px; height:16px; flex:0 0 16px; color:#52665d; }
        .od-classification select, .od-sort select { max-width:195px; border:0; outline:0; background:transparent; color:#334155;
                                   font:inherit; font-size:0.84rem; cursor:pointer; }
        .od-sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .od-chips { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; }
        .od-chip { display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:999px; background:#fff;
                   border:1px solid #e2e8f0; color:#334155; text-decoration:none; font-size:0.86rem; font-weight:700; }
        .od-chip:hover { border-color:#cbd5e1; background:#f8fafc; }
        .od-chip.is-on { background:#0b6a4a; border-color:#0b6a4a; color:#fff; }

        .od-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(330px,100%),1fr)); align-items:stretch; gap:16px; }
        .od-card { position:relative; display:flex; min-width:0; height:100%; flex-direction:column; background:#fff; border-radius:16px; padding:24px;
                   box-shadow:0 6px 18px rgba(11,42,42,0.06); text-decoration:none; color:inherit;
                   animation:od-card-enter 420ms cubic-bezier(.2,.75,.25,1) both; animation-delay:var(--od-card-delay,0ms);
                   transition:box-shadow 180ms ease, transform 180ms ease, border-color 180ms ease; }
        .od-card:hover, .od-card:focus-visible { box-shadow:0 14px 30px rgba(11,42,42,0.12); transform:translateY(-3px); }
        .od-card:focus-visible { outline:3px solid rgba(11,106,74,.28); outline-offset:3px; }
        .od-card:hover .od-head > [aria-hidden="true"], .od-card:focus-visible .od-head > [aria-hidden="true"] { transform:rotate(2deg) scale(1.04); }
        .od-head { display:flex; min-height:76px; align-items:center; gap:14px; }
        .od-head > [aria-hidden="true"] { width:60px !important; height:60px !important; flex:0 0 60px !important; transition:transform 220ms ease; }
        .od-head > [aria-hidden="true"] img { object-fit:contain !important; }
        .od-head > div { min-width:0; }
        .od-name { font-weight:700; font-size:1.02rem; color:#0f172a; line-height:1.35; text-align:left; overflow-wrap:anywhere; }
        .od-sub { color:#52665d; font-size:0.84rem; line-height:1.45; margin-top:3px; overflow-wrap:anywhere; }
        .od-desc { color:#475569; font-size:0.89rem; line-height:1.6; text-align:justify; margin-top:14px;
                   overflow:hidden; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; }
        .od-tags { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); grid-auto-rows:24px; align-content:start;
                   gap:6px; min-height:54px; margin-top:14px; overflow:hidden; }
        .od-tag { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; background:#ecfdf5; color:#047857;
                  font-size:0.74rem; font-weight:700; padding:4px 10px; border-radius:999px; }
        .od-tag-more { background:#f1f5f9; color:#475569; }
        .od-tag-accessible { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .od-foot { display:flex; align-items:center; gap:14px; margin-top:auto; padding-top:14px;
                   border-top:1px solid #f1f5f9; color:#5b7067; font-size:0.8rem; font-weight:600; }
        .od-card-cta { display:flex; align-items:center; justify-content:flex-end; gap:4px; min-height:18px; margin-top:10px;
                       color:#0b6a4a; font-size:.78rem; font-weight:750; opacity:0; transform:translateX(-5px);
                       transition:opacity 160ms ease, transform 160ms ease; }
        .od-card-cta span { font-size:1rem; line-height:1; }
        .od-card:hover .od-card-cta, .od-card:focus-visible .od-card-cta { opacity:1; transform:translateX(0); }
        .od-grid.is-loading { visibility:hidden; }
        .od-skeleton-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(330px,100%),1fr)); gap:16px; }
        .od-skeleton-grid[hidden] { display:none !important; }
        .od-skeleton-card { min-width:0; padding:24px; border-radius:16px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,0.05); }
        .od-skeleton-head { display:flex; align-items:center; gap:14px; }
        .od-skeleton-copy { display:grid; flex:1; gap:9px; }
        .od-skeleton-block { display:block; border-radius:7px; background:#e5eee9; animation:od-skeleton-pulse 1.15s ease-in-out infinite; }
        .od-skeleton-logo { width:60px; height:60px; flex:0 0 60px; border-radius:14px; }
        .od-skeleton-title { width:82%; height:15px; }
        .od-skeleton-subtitle { width:54%; height:11px; }
        .od-skeleton-line { width:100%; height:11px; margin-top:18px; }
        .od-skeleton-line + .od-skeleton-line { width:92%; margin-top:9px; }
        .od-skeleton-line:last-of-type { width:67%; }
        .od-skeleton-foot { display:flex; gap:18px; margin-top:116px; padding-top:14px; border-top:1px solid #f1f5f9; }
        .od-skeleton-foot .od-skeleton-block { width:70px; height:10px; margin-top:0; }
        .od-skeleton-foot .od-skeleton-block:last-child { width:56px; }
        @keyframes od-card-enter { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
        @keyframes od-skeleton-pulse { 0%,100% { opacity:.52; } 50% { opacity:1; } }
        .od-empty { padding:24px; text-align:center; color:#52665d; }
        .od-thin { color:#52665d; font-style:italic; }
        @media (max-width: 640px) {
            .od-toolbar { gap:10px; margin-bottom:12px; }
            .od-toolbar-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; flex-basis:100%; min-width:0; }
            .od-search { grid-column:1 / -1; max-width:none; min-height:46px; border-radius:12px; }
            .od-classification, .od-sort { min-width:0; min-height:46px; border-radius:12px; }
            .od-classification select, .od-sort select { width:100%; min-width:0; font-size:14px; }
            .od-toolbar > span { margin-left:0 !important; padding:0 !important; background:transparent !important; }
            .od-chips { flex-wrap:nowrap; overflow-x:auto; overscroll-behavior-x:contain; -webkit-overflow-scrolling:touch; scroll-behavior:smooth; padding:2px 0 8px; margin-bottom:10px; }
            .od-chip { flex:0 0 auto; min-height:44px; white-space:nowrap; }
            .od-grid { grid-template-columns:minmax(0,1fr); grid-auto-rows:auto; align-items:stretch; }
            .od-skeleton-grid { grid-template-columns:minmax(0,1fr); }
            .od-card { min-height:0; }
        }
        @media (prefers-reduced-motion:reduce) {
            .od-card, .od-card:hover, .od-card:focus-visible, .od-head > [aria-hidden="true"], .od-card-cta, .od-skeleton-block { animation:none; transition:none; }
            .od-card:hover, .od-card:focus-visible { transform:none; }
            .od-card-cta { opacity:1; transform:none; }
        }
    </style>

    <div class="od-toolbar">
        <form method="GET" action="{{ route('organizations.index') }}" class="od-toolbar-form">
            <label class="od-search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="#5b7067" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="#5b7067" stroke-width="2" stroke-linecap="round"/></svg>
                <input type="search" name="q" value="{{ $term }}" placeholder="Search organizations..." aria-label="Search organizations">
            </label>
            @if($advocacy)<input type="hidden" name="advocacy" value="{{ $advocacy }}">@endif
            <label class="od-classification">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16l-6.2 7.1v5.2l-3.6 1.8v-7L4 5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="od-sr-only">Filter by organization classification</span>
                <select name="classification" aria-label="Filter by organization classification" onchange="this.form.submit()">
                    <option value="">All classifications</option>
                    @foreach(\App\Models\User::ORG_CLASSIFICATIONS as $key => $label)
                        <option value="{{ $key }}" @selected($classification === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="od-sort">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 5v14m0 0-3-3m3 3 3-3M16 19V5m0 0-3 3m3-3 3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="od-sr-only">Sort organizations</span>
                <select name="sort" aria-label="Sort organizations" onchange="this.form.submit()">
                    @foreach($sortOptions as $sortKey => $sortLabel)
                        <option value="{{ $sortKey }}" @selected($sort === $sortKey)>{{ $sortLabel }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <span style="margin-left:auto; background:#f1f5f9; color:#334155; font-weight:700; padding:8px 16px; border-radius:999px; font-size:0.9rem">
            {{ $organizations->total() }} of {{ $totalCount }} {{ \Illuminate\Support\Str::plural('organization', $totalCount) }}
        </span>
    </div>

    @if($advocacyOptions->isNotEmpty())
        <div class="od-chips" aria-label="Organization categories">
            <a href="{{ route('organizations.index', array_filter(['q' => $term, 'classification' => $classification, 'sort' => $sort])) }}"
               class="od-chip {{ $advocacy ? '' : 'is-on' }}">All</a>
            @foreach($advocacyOptions as $key => $label)
                <a href="{{ route('organizations.index', array_filter(['advocacy' => $key, 'q' => $term, 'classification' => $classification, 'sort' => $sort])) }}"
                   class="od-chip {{ $advocacy === $key ? 'is-on' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    @endif

    <script>
        (function () {
            var bar = document.querySelector('.od-chips');
            var selected = bar && bar.querySelector('.is-on');
            if (bar && selected && window.matchMedia('(max-width: 640px)').matches) {
                bar.scrollLeft = Math.max(0, selected.offsetLeft - bar.offsetLeft - (bar.clientWidth - selected.offsetWidth) / 2);
            }
        }());
    </script>
    @if($organizations->isEmpty())
        <div class="card od-empty">
            <div style="font-size:2rem; margin-bottom:10px">🏛️</div>
            @if($term !== '' || $advocacy || $classification)
                No organizations match this search.
            @else
                No organizations have been registered yet.
            @endif
        </div>
    @else
        <div class="od-skeleton-grid" data-od-skeleton aria-hidden="true" hidden>
            @for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)
                <div class="od-skeleton-card">
                    <div class="od-skeleton-head">
                        <span class="od-skeleton-block od-skeleton-logo"></span>
                        <span class="od-skeleton-copy">
                            <span class="od-skeleton-block od-skeleton-title"></span>
                            <span class="od-skeleton-block od-skeleton-subtitle"></span>
                        </span>
                    </div>
                    <span class="od-skeleton-block od-skeleton-line"></span>
                    <span class="od-skeleton-block od-skeleton-line"></span>
                    <span class="od-skeleton-block od-skeleton-line"></span>
                    <div class="od-skeleton-foot">
                        <span class="od-skeleton-block"></span>
                        <span class="od-skeleton-block"></span>
                    </div>
                </div>
            @endfor
        </div>
        <div class="od-grid">
            @foreach($organizations as $o)
                @php
                    $activityCount = $activityCounts[$o->id] ?? 0;
                    $advocacyLabels = $o->advocacyLabels();
                    $visibleAdvocacyLabels = array_slice($advocacyLabels, 0, 3);
                    $hiddenAdvocacyCount = max(0, count($advocacyLabels) - count($visibleAdvocacyLabels));
                @endphp
                <a href="{{ route('organizations.show', $o) }}" class="od-card" style="--od-card-delay:{{ min($loop->index, 8) * 55 }}ms"
                   aria-label="View {{ $o->organization_name ?? $o->name }} organization profile">
                    <div class="od-head">
                        <x-organization-avatar :organization="$o" :size="60" />
                        <div style="min-width:0">
                            <div class="od-name">{{ $o->organization_name ?? $o->name }}</div>
                            <div class="od-sub">
                                {{ $o->org_acronym ? $o->org_acronym . ' · ' : '' }}{{ $o->initiatorTypeLabel() ?: 'Student Organization' }}
                            </div>
                        </div>
                    </div>

                    <div class="od-desc">
                        @if($o->org_description)
                            {{ $o->org_description }}
                        @else
                            <span class="od-thin">This organization hasn't written its profile yet.</span>
                        @endif
                    </div>

                    <div class="od-tags" aria-label="Organization categories: {{ implode(', ', $advocacyLabels) }}">
                        @foreach($visibleAdvocacyLabels as $label)
                            <span class="od-tag" title="{{ $label }}">{{ $label }}</span>
                        @endforeach
                        @if($hiddenAdvocacyCount > 0)
                            <span class="od-tag od-tag-more" title="{{ implode(', ', array_slice($advocacyLabels, 3)) }}">+{{ $hiddenAdvocacyCount }} more</span>
                            <span class="od-tag-accessible">{{ implode(', ', array_slice($advocacyLabels, 3)) }}</span>
                        @endif
                    </div>

                    <div class="od-foot">
                        <span>{{ $activityCount }} {{ \Illuminate\Support\Str::plural('activity', $activityCount) }}</span>
                        @php $officerCount = $o->officers_count + ($o->role === 'student_org' ? 1 : 0); @endphp
                        <span>{{ $officerCount }} {{ \Illuminate\Support\Str::plural('officer', $officerCount) }}</span>
                        @if($o->org_year_founded)<span>Est. {{ $o->org_year_founded }}</span>@endif
                    </div>
                    <span class="od-card-cta" aria-hidden="true">View <span>›</span></span>
                </a>
            @endforeach
        </div>
    @endif

    <div style="margin-top:20px">{{ $organizations->links('partials.pagination') }}</div>

    <script>
        (() => {
            const skeleton = document.querySelector('[data-od-skeleton]');
            const grid = document.querySelector('.od-grid');
            if (!skeleton || !grid) return;

            const showLoadingState = () => {
                skeleton.hidden = false;
                grid.classList.add('is-loading');
                grid.setAttribute('aria-busy', 'true');
            };

            document.querySelector('.od-toolbar-form')?.addEventListener('submit', showLoadingState);
            document.querySelectorAll('.pl-pagination form').forEach((form) => form.addEventListener('submit', showLoadingState));
            document.querySelectorAll('.pl-pagination a[href]').forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                    showLoadingState();
                });
            });
        })();
    </script>
@endsection
