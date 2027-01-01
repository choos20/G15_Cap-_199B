@props(['name' => 'User', 'photoUrl' => null, 'size' => 40, 'viewable' => false, 'role' => '', 'email' => '', 'initials' => null])

@php
    $avatarSize = max(24, (int) $size);
    $resolvedInitials = filled($initials)
        ? (string) $initials
        : collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
@endphp

@if($viewable)
    <button
        type="button"
        class="profile-photo-trigger"
        data-profile-photo-trigger
        data-profile-photo-url="{{ $photoUrl ?? '' }}"
        data-profile-photo-name="{{ $name }}"
        data-profile-photo-role="{{ $role }}"
        data-profile-photo-email="{{ $email }}"
        data-profile-photo-initials="{{ $resolvedInitials }}"
        aria-label="View profile of {{ $name }}"
        title="View profile"
    >
@endif
<span aria-hidden="true" style="display:inline-flex; align-items:center; justify-content:center; width:{{ $avatarSize }}px; height:{{ $avatarSize }}px; flex:0 0 {{ $avatarSize }}px; overflow:hidden; border:1px solid rgba(209,231,220,0.8); border-radius:50%; background:#0b7656; color:#fff; font-size:{{ max(12, (int) ($avatarSize * 0.38)) }}px; font-weight:800; line-height:1">
    @if($photoUrl)
        <img src="{{ $photoUrl }}" alt="" style="width:100%; height:100%; object-fit:cover" onerror="this.hidden=true; this.nextElementSibling.hidden=false">
    @endif
    <span @if($photoUrl) hidden @endif>{{ $resolvedInitials }}</span>
</span>
@if($viewable)
        <span class="profile-photo-expand" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="M9 4H4v5M15 4h5v5M9 20H4v-5M20 15v5h-5M4 4l6 6M20 4l-6 6M4 20l6-6M20 20l-6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
    </button>
@endif
