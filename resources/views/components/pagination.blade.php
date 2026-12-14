@props([
    'paginator' => null,
    'showPerPage' => false,
    'perPage' => null,
    'perPageOptions' => [10],
    'action' => null,
])

@php
    $pageName = $paginator?->getPageName() ?? 'page';
    $selectedPerPage = (int) ($perPage ?? $paginator?->perPage() ?? 10);
    $actionUrl = $action ?? url()->current();
    $preservedQuery = request()->except([$pageName, 'per_page']);
@endphp

@if($paginator && ($paginator->hasPages() || $paginator->total() > 0))
    @once
        <style>
            .pl-pagination { display:flex; align-items:center; justify-content:flex-end; gap:14px; flex-wrap:wrap; margin-top:18px; }
            .pl-pagination__per-page { display:inline-flex; align-items:center; gap:8px; color:#52665d; font-size:.78rem; white-space:nowrap; }
            .pl-pagination__per-page select { min-height:36px; padding:7px 28px 7px 9px; border:1px solid #dbe7e1; border-radius:8px; background:#fff; color:#334155; font:inherit; font-size:.78rem; }
            .pl-pagination__per-page select:focus { border-color:#12b886; outline:0; box-shadow:0 0 0 3px rgba(18,184,134,.12); }
            .pl-pagination__range { color:#52665d; font-size:.8rem; font-variant-numeric:tabular-nums; white-space:nowrap; }
            .pl-pagination__nav { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; max-width:100%; gap:6px; }
            .pl-pagination__button { display:inline-flex; align-items:center; justify-content:center; width:60px; height:40px; padding:0; border:1px solid #dbe3df; border-radius:999px; background:#fff; color:#334155; text-decoration:none; cursor:pointer; transition:background-color 160ms ease, border-color 160ms ease, color 160ms ease; }
            .pl-pagination__button:hover { border-color:#b9d8c5; background:#f0fdf4; color:#145c46; }
            .pl-pagination__button:focus-visible { outline:3px solid rgba(18,184,134,.2); outline-offset:2px; }
            .pl-pagination__button.is-disabled { border-color:#e7ece9; background:#fafcfb; color:#b8c4be; cursor:default; }
            .pl-pagination__button svg { width:19px; height:19px; }
            .pl-pagination__page { display:inline-flex; align-items:center; justify-content:center; min-width:36px; height:40px; padding:0 8px; border:1px solid transparent; border-radius:999px; color:#334155; text-decoration:none; font-size:.82rem; font-variant-numeric:tabular-nums; }
            .pl-pagination__page:hover { border-color:#b9d8c5; background:#f0fdf4; color:#145c46; }
            .pl-pagination__page.is-current { border-color:#087c5b; background:#087c5b; color:#fff; font-weight:800; }
            @media (max-width:640px) {
                .pl-pagination { gap:10px; }
                .pl-pagination__per-page { margin-right:auto; }
                .pl-pagination__button { width:56px; height:40px; }
            }
        </style>
    @endonce

    <div class="pl-pagination" data-pagination>
        @if($showPerPage && count($perPageOptions) > 1)
            <form class="pl-pagination__per-page" method="GET" action="{{ $actionUrl }}">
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
                        <option value="{{ $option }}" @selected((int) $option === $selectedPerPage)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
        @endif

        <span class="pl-pagination__range">
            @if($paginator->total() > 0)
                {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}
            @else
                0 of 0
            @endif
        </span>

        <nav class="pl-pagination__nav" role="navigation" aria-label="Pagination, page {{ $paginator->currentPage() }} of {{ max(1, $paginator->lastPage()) }}">
            @if($paginator->onFirstPage())
                <span class="pl-pagination__button is-disabled" aria-disabled="true" aria-label="Previous page" title="Previous page">
                    <x-ui-icon name="chevron-left" :size="19" />
                </span>
            @else
                <a class="pl-pagination__button" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" title="Previous page">
                    <x-ui-icon name="chevron-left" :size="19" />
                </a>
            @endif

            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if($page === $paginator->currentPage())
                    <span class="pl-pagination__page is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pl-pagination__page" href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a class="pl-pagination__button" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" title="Next page">
                    <x-ui-icon name="chevron-right" :size="19" />
                </a>
            @else
                <span class="pl-pagination__button is-disabled" aria-disabled="true" aria-label="Next page" title="Next page">
                    <x-ui-icon name="chevron-right" :size="19" />
                </span>
            @endif
        </nav>
    </div>
@endif
