@props(['source' => [], 'size' => 44])

@php
    $source = is_array($source) ? $source : [];
    $avatarSize = max(30, (int) $size);
    $avatarType = (string) ($source['avatar_type'] ?? (($source['fallback'] ?? false) ? 'fallback' : 'person'));
    $avatarUrl = is_string($source['avatar_url'] ?? null) ? $source['avatar_url'] : null;
    $isLogo = $avatarType === 'fallback' || ($avatarType === 'organization' && $avatarUrl !== null);
    $initials = trim((string) ($source['initials'] ?? 'PL')) ?: 'PL';
    $fallback = (bool) ($source['fallback'] ?? false);
    // Keep the neutral ProjectLink identity for deleted or unknown senders.
    $usesProjectLinkFallback = $avatarType === 'fallback' && $avatarUrl === null;
    if ($usesProjectLinkFallback) {
        $avatarUrl = asset('images/Logo_nobg.png');
        $initials = 'PL';
        $fallback = true;
    }

@endphp

<span class="notification-avatar{{ $isLogo ? ' is-logo' : '' }}{{ $fallback ? ' is-fallback' : '' }}" style="--notification-avatar-size: {{ $avatarSize }}px" aria-hidden="true">
    @if($avatarUrl)
        <img src="{{ $avatarUrl }}" alt="" data-fallback-logo="{{ $isLogo ? asset('images/Logo_nobg.png') : '' }}" data-fallback-initials="{{ $initials }}" onerror="this.onerror=null; if (this.dataset.fallbackLogo) { this.src=this.dataset.fallbackLogo; } else { const fallback=document.createElement('span'); fallback.className='notification-avatar__initials'; fallback.textContent=this.dataset.fallbackInitials; this.replaceWith(fallback); }">
    @else
        <span class="notification-avatar__initials">{{ $initials }}</span>
    @endif
</span>
