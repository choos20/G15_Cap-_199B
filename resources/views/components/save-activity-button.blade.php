@props(['announcement', 'saved' => false])
@once
    <style>
        .activity-save-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:10px 14px;border:1px solid #cbd5e1;border-radius:12px;background:#fff;color:#334155;font:inherit;font-size:.88rem;font-weight:700;cursor:pointer}
        .activity-save-button:hover{border-color:#078d70;background:#f0fdf9;color:#065f46}
        .activity-save-button:focus-visible{outline:3px solid #078d70;outline-offset:3px}
        .activity-save-button.is-saved{border-color:#a7f3d0;background:#ecfdf5;color:#065f46}
        .activity-save-button.is-saved svg{fill:currentColor}
    </style>
@endonce
<form method="POST" action="{{ route($saved ? 'participant.activities.unsave' : 'participant.activities.save', $announcement) }}" style="margin:0">
    @csrf
    @if($saved) @method('DELETE') @endif
    <button type="submit" class="activity-save-button {{ $saved ? 'is-saved' : '' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? 'Remove saved activity: ' : 'Save activity: ' }}{{ $announcement->title }}"
            title="{{ $saved ? 'Remove from Saved Activities' : 'Save for later' }}">
        <x-ui-icon name="bookmark" :size="18" /> {{ $saved ? 'Saved' : 'Save activity' }}
    </button>
</form>
