@props(['name', 'size' => 20])
<svg {{ $attributes->merge(['width' => $size, 'height' => $size, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true', 'focusable' => 'false']) }}>
    @switch($name)
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('info') <circle cx="12" cy="12" r="9"/><path d="M12 10v6m0-9h.01"/> @break
        @case('check-circle') <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('x') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('camera') <path d="M4 8h3l1.5-2h7L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.2"/> @break
        @case('logout') <path d="M13 5H6.5A1.5 1.5 0 0 0 5 6.5v11A1.5 1.5 0 0 0 6.5 19H13"/><path d="M12 12h8m0 0-3.5-3.5M20 12l-3.5 3.5"/> @break
        @case('calendar') <path d="M6.2 7.4h15.5L20 21H4.8L6.2 7.4Z"/><path d="M7.8 7.4V5.1a1.65 1.65 0 0 1 3.3 0v2.3m1 0V5.1a1.65 1.65 0 0 1 3.3 0v2.3m1 0V5.1a1.65 1.65 0 0 1 3.3 0v2.3"/><path d="M6 9.2h15.1"/><path d="M2.2 9.2h11.9a1.9 1.9 0 0 1 1.9 1.9v1a3.1 3.1 0 0 1-3.1 3.1H2.2A1.7 1.7 0 0 1 .5 13.5v-2.6a1.7 1.7 0 0 1 1.7-1.7Z" fill="currentColor" stroke="none"/><path d="M8 17h1m3 0h1m3 0h1M7.5 19.5h1m3 0h1m3 0h1" stroke-width="1.6"/> @break
        @case('calendar-check') <path d="M6.2 7.4h15.5L20 21H4.8L6.2 7.4Z"/><path d="M7.8 7.4V5.1a1.65 1.65 0 0 1 3.3 0v2.3m1 0V5.1a1.65 1.65 0 0 1 3.3 0v2.3m1 0V5.1a1.65 1.65 0 0 1 3.3 0v2.3"/><path d="M6 9.2h15.1"/><path d="M2.2 9.2h11.9a1.9 1.9 0 0 1 1.9 1.9v1a3.1 3.1 0 0 1-3.1 3.1H2.2A1.7 1.7 0 0 1 .5 13.5v-2.6a1.7 1.7 0 0 1 1.7-1.7Z" fill="currentColor" stroke="none"/><path d="m13.4 17.4 1.7 1.7 3.3-3.4" stroke-width="1.8"/> @break
        @case('desktop') <rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/> @break
        @case('smartphone') <rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/> @break
        @case('tablet') <rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M11 18.5h2"/> @break
        @case('laptop') <rect x="4" y="4" width="16" height="12" rx="1.5"/><path d="M2 19h20l-2-3H4z"/> @break
        @case('circle-help') <circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4 2c-1 .7-1.5 1.2-1.5 2.5M12 17h.01"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/> @break
        @case('filter') <path d="M4 5h16l-6.5 7.2v5.3l-3 1.5v-6.8L4 5Z"/> @break
        @case('qr') <path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/><rect x="8" y="8" width="8" height="8" rx="1"/><path d="M12 8v8m-4-4h8"/> @break
        @case('clipboard') <rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h4"/> @break
        @case('bookmark') <path d="M6 3h12v18l-6-4-6 4Z"/> @break
        @case('arrow-right') <path d="M4 12h16m-6-6 6 6-6 6"/> @break
        @case('external-link') <path d="M14 3h7v7m0-7L10 14"/><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5"/> @break
        @case('arrow-left') <path d="M20 12H4m6-6-6 6 6 6"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('pencil') <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15Z"/> @break
        @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m2 4a5 5 0 0 1 3 4v2"/> @break
        @case('star') <path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/> @break
        @case('inbox') <path d="M4 4h16l2 9v7H2v-7Zm-2 9h6l2 3h4l2-3h6"/> @break
        @case('chevron-left') <path d="m15 5-7 7 7 7"/> @break
        @case('chevron-right') <path d="m9 5 7 7-7 7"/> @break
        @case('chevron-up') <path d="m5 15 7-7 7 7"/> @break
        @case('chevron-down') <path d="m5 9 7 7 7-7"/> @break
        @case('table') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M9 10v10m6-10v10"/> @break
        @case('scan-line') <path d="M3 7V5a2 2 0 0 1 2-2h2m10 0h2a2 2 0 0 1 2 2v2M3 17v2a2 2 0 0 0 2 2h2m10 0h2a2 2 0 0 0 2-2v-2M7 12h10"/> @break
        @case('more-horizontal') <circle cx="5" cy="12" r="1" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1" fill="currentColor" stroke="none"/><circle cx="19" cy="12" r="1" fill="currentColor" stroke="none"/> @break
        @case('trash') <path d="M4 7h16m-10 4v6m4-6v6M9 7V4h6v3m-9 0 1 13h10l1-13"/> @break
        @case('mail-open') <path d="m4 8 8-5 8 5v10H4Z"/><path d="m4 8 8 5 8-5M8 19h8"/> @break
        @case('megaphone') <g fill="currentColor" stroke="none"><path d="M1 10.4a3 3 0 0 1 1.3-2.5v6.2A3 3 0 0 1 1 11.6v-1.2ZM3.2 8.1c0-.6.5-1.1 1.1-1.1h4.1c.6 0 1.1.5 1.1 1.1v6.1c0 .6-.5 1.1-1.1 1.1H4.3c-.6 0-1.1-.5-1.1-1.1V8.1ZM10.1 7.2c2.3-.6 4.6-1.7 6.6-3.2v13.6a20.5 20.5 0 0 0-6.6-2.6V7.2ZM17.3 3.1a.85.85 0 0 1 1.7 0v15.6a.85.85 0 0 1-1.7 0V3.1ZM19.5 8a3 3 0 0 1 0 5.7V8ZM4.5 16h2.6l1.2 4.8c.1.4.4.6.7.8.5.2.4.9-.1 1.1l-1.2.4c-.7.2-1.4-.2-1.6-.9L4.5 16ZM7.7 16h.8l.6 1.7-.8.6L7.7 16ZM20.3 5.5l2.5-2 .7.9-2.5 2zM20.8 10.3H24v1.1h-3.2zM20.3 15.8l.6-1 2.8 1.6-.6 1z"/></g> @break
        @case('shield') <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/> @break
        @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/> @break
        @case('send') <path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/> @break
        @case('location') <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/> @break
        @case('link') <path d="m10 13 4-4m-6.5 7.5-1 1a3.5 3.5 0 0 1-5-5l3-3a3.5 3.5 0 0 1 5 0m1-1 1-1a3.5 3.5 0 0 1 5 5l-3 3a3.5 3.5 0 0 1-5 0"/> @break
        @case('image') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 5-5 3 3 2-2 6 6"/> @break
        @case('chart') <path d="M4 4v16h16M8 15v-4m5 4V7m5 8v-6"/> @break
        @case('bell-filled') <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z" fill="currentColor" stroke="none"/><path d="M9.5 20h5a2.5 2.5 0 0 1-5 0Z" fill="currentColor" stroke="none"/> @break
        @case('bell') <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21a2 2 0 0 0 4 0"/> @break
        @case('user') <circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/> @break
        @case('users-group') <circle cx="12" cy="7" r="3.5"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/><circle cx="5" cy="9" r="2.5"/><path d="M1.5 20v-2a5 5 0 0 1 6-4.8M22.5 20v-2a5 5 0 0 0-6-4.8"/> @break
        @case('lock') <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/> @break
        @case('user-lock') <circle cx="8.5" cy="8" r="3"/><path d="M3.5 20v-1.4A4.6 4.6 0 0 1 8.1 14h.8a4.6 4.6 0 0 1 4.6 4.6V20"/><rect x="14" y="13" width="7" height="6.5" rx="1.2"/><path d="M15.8 13v-1.4a1.7 1.7 0 0 1 3.4 0V13"/> @break
        @case('archive') <path d="M4 7h16v13H4z"/><path d="M3 4h18v3H3zM9 11h6"/> @break
        @case('restore') <path d="M3 11a9 9 0 1 1 2.6 7.4M3 4v7h7"/> @break
        @case('building') <path d="M3 21h18M5 21V4h10v17m0-11h4v11M8 8h3m-3 4h3m-3 4h3"/> @break
        @case('file') <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Zm0 0v6h6M8 13h8m-8 4h5"/> @break
        @case('eye') <path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/> @break
        @case('download') <path d="M12 3v11m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/> @break
        @case('printer') <path d="M7 8V3h10v5M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7zM18 11h.01"/> @break
        @case('cloud-upload') <path d="M7 18h10a4 4 0 0 0 .7-7.94A6 6 0 0 0 6.2 9.2 4.5 4.5 0 0 0 7 18Z"/><path d="M12 12v7m0-7-3 3m3-3 3 3"/> @break
        @case('paperclip') <path d="m20.5 11.5-7.6 7.6a5 5 0 0 1-7.1-7.1l8.1-8.1a3.5 3.5 0 0 1 5 5l-8.2 8.2a2 2 0 0 1-2.8-2.8l7.6-7.6"/> @break
        @case('home') <path d="m3 10 9-7 9 7v10H3Zm6 10v-7h6v7"/> @break
        @case('settings') <circle cx="12" cy="12" r="3"/><path d="m9 3-.7 2.3-2.4.5L4 9l1.6 1.8v2.4L4 15l1.9 3.2 2.4.5L9 21h6l.7-2.3 2.4-.5L20 15l-1.6-1.8v-2.4L20 9l-1.9-3.2-2.4-.5L15 3Z"/> @break
        @default <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
    @endswitch
</svg>
