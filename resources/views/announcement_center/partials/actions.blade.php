<div class="announcement-center-card__actions">
    @if($showPreview ?? true)
        <a class="announcement-center-button is-quiet" href="{{ route('announcement_center.show', $announcement) }}" aria-label="Preview {{ $announcement->title }}">
            <x-ui-icon name="eye" :size="17" />
            <span>Preview</span>
        </a>
    @endif
    <a class="announcement-center-button is-quiet" href="{{ route('announcement_center.edit', $announcement) }}" aria-label="Edit {{ $announcement->title }}">
        <x-ui-icon name="pencil" :size="17" />
        <span>Edit</span>
    </a>
    @if($announcement->archived_at)
        <form method="POST" action="{{ route('announcement_center.restore', $announcement) }}">
            @csrf
            <button class="announcement-center-button is-restore" type="submit" aria-label="Restore {{ $announcement->title }} as a draft">
                <x-ui-icon name="restore" :size="17" />
                <span>Restore</span>
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('announcement_center.archive', $announcement) }}">
            @csrf
            <button class="announcement-center-button is-archive" type="submit" aria-label="Archive {{ $announcement->title }}">
                <x-ui-icon name="archive" :size="17" />
                <span>Archive</span>
            </button>
        </form>
    @endif
</div>
