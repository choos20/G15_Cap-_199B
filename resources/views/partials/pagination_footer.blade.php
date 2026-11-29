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
            .pl-page-footer { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:16px 20px; border-top:1px solid #eef2f7; }
            .pl-page-summary { color:#52665d; font-size:.78rem; line-height:1.4; }
            .pl-page-actions { display:flex; align-items:center; justify-content:flex-end; gap:16px; margin-left:auto; }
            .pl-page-size { display:inline-flex; align-items:center; gap:8px; color:#52665d; font-size:.78rem; white-space:nowrap; }
            .pl-page-size select { min-height:36px; padding:7px 28px 7px 9px; border:1px solid #dbe7e1; border-radius:8px; background:#fff; color:#334155; font:inherit; font-size:.78rem; }
            .pl-page-size select:focus { border-color:#12b886; outline:0; box-shadow:0 0 0 3px rgba(18,184,134,.12); }
            .pl-page-single { color:#52665d; font-size:.78rem; }
            @media (max-width:640px) {
                .pl-page-footer { align-items:stretch; padding:14px 16px; }
                .pl-page-summary { flex:1 0 100%; }
                .pl-page-actions { justify-content:space-between; gap:10px; margin-left:0; }
                .pl-page-actions .pg { justify-content:flex-end; }
            }
        </style>
    @endonce

    <div class="pl-page-footer">
        <div class="pl-page-summary">
            @if($paginator->total() > 0)
                Showing {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }} records
            @else
                Showing 0 of 0 records
            @endif
        </div>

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

            @if($paginator->hasPages())
                <div class="pl-page-nav">{{ $paginator->links('partials.pagination') }}</div>
            @else
                <span class="pl-page-single">Page 1 of 1</span>
            @endif
        </div>
    </div>
@endif
