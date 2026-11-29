<x-pagination
    :paginator="$paginator ?? null"
    :show-per-page="true"
    :per-page="$perPage ?? null"
    :per-page-options="$perPageOptions ?? [10, 25, 50, 100]"
    :action="$action ?? url()->current()"
/>
