@php
    $paginator = $paginator ?? null;
    $perPage = (int) ($perPage ?? $paginator?->perPage() ?? 10);
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];
    $action = $action ?? url()->current();
    $pageName = $paginator?->getPageName() ?? 'page';
    $preservedQuery = request()->except([$pageName, 'per_page']);
@endphp

@if($paginator)
    @once
        <style>
            .pl-page-footer { display:flex; align-items:center; justify-content:flex-end; gap:16px; flex-wrap:wrap; padding:16px 20px; border-top:1px solid #eef2f7; }
            .pl-page-actions { display:flex; align-items:center; justify-content:flex-end; gap:16px; width:100%; }
            .pl-page-size { display:inline-flex; align-items:center; gap:8px; color:#52665d; font-size:.78rem; white-space:nowrap; }
            .pl-page-size select { min-height:36px; padding:7px 28px 7px 9px; border:1px solid #dbe7e1; border-radius:8px; background:#fff; color:#334155; font:inherit; font-size:.78rem; }
            .pl-page-size select:focus { border-color:#12b886; outline:0; box-shadow:0 0 0 3px rgba(18,184,134,.12); }
            .pl-page-range { color:#52665d; font-size:.8rem; font-variant-numeric:tabular-nums; white-space:nowrap; }
            .pl-page-nav { display:flex; align-items:center; gap:8px; }
            .pl-page-nav-btn { display:inline-flex; align-items:center; justify-content:center; width:60px; height:40px; padding:0; border:1px solid #dbe3df; border-radius:999px; background:#fff; color:#334155; text-decoration:none; cursor:pointer; transition:background-color 160ms ease, border-color 160ms ease, color 160ms ease; }
            .pl-page-nav-btn:hover { border-color:#b9d8c5; background:#f0fdf4; color:#145c46; }
            .pl-page-nav-btn:focus-visible { outline:3px solid rgba(18,184,134,.2); outline-offset:2px; }
            .pl-page-nav-btn.is-disabled { border-color:#e7ece9; background:#fafcfb; color:#b8c4be; cursor:default; }
            .pl-page-nav-btn svg { width:19px; height:19px; fill:none; stroke:currentColor; stroke-linecap:round; stroke-linejoin:round; stroke-width:1.7; }
            @media (max-width:640px) {
                .pl-page-footer { align-items:center; padding:14px 16px; }
                .pl-page-actions { gap:10px; }
                .pl-page-size { margin-right:auto; }
            }
        </style>
    @endonce

    <div class="pl-page-footer">
        <div class="pl-page-actions">
            <form class="pl-page-size" method="GET" action="{{ $action }}">
                @foreach($preservedQuery as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $nestedKey => $nestedValue)
                            @if(! is_array($nestedValue))
                                <input type="hidden" name="{{ $key }}[{{ $nestedKey }}]" value="{{ $nestedValue }}">
                            @endif
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="page-size-{{ $pageName }}">Rows per page:</label>
                <select id="page-size-{{ $pageName }}" name="per_page" onchange="this.form.submit()">
                    @foreach($perPageOptions as $option)
                        <option value="{{ $option }}" @selected((int) $option === $perPage)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>

            <span class="pl-page-range">
                @if($paginator->total() > 0)
                    {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}
                @else
                    0 of 0
                @endif
            </span>

            <div class="pl-page-nav">
                @if($paginator->onFirstPage())
                    <span class="pl-page-nav-btn is-disabled" aria-disabled="true" aria-label="Previous page" title="Previous page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5.5-6.5 6.5 6.5 6.5" /></svg>
                    </span>
                @else
                    <a class="pl-page-nav-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" title="Previous page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5.5-6.5 6.5 6.5 6.5" /></svg>
                    </a>
                @endif

                @if($paginator->hasMorePages())
                    <a class="pl-page-nav-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" title="Next page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 5.5 6.5 6.5-6.5 6.5" /></svg>
                    </a>
                @else
                    <span class="pl-page-nav-btn is-disabled" aria-disabled="true" aria-label="Next page" title="Next page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 5.5 6.5 6.5-6.5 6.5" /></svg>
                    </span>
                @endif
            </div>
        </div>
    </div>
@endif
