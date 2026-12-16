@php
    // Line icons on a 24x24 grid; they take the topic's text color through currentColor.
    $paths = [
        'all' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        '3d-art' => '<path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="m3 7 9 5 9-5M12 12v10"/>',
        'animation' => '<path d="M15 4V2M15 16v-2M8 9h2M20 9h2M17.8 11.8 19 13M17.8 6.2 19 5M3 21l9-9M12.2 6.2 11 5"/>',
        'architecture' => '<rect x="4" y="2" width="16" height="20" rx="1.5"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'calligraphy' => '<path d="m12 19 7-7 3 3-7 7z"/><path d="m18 13-1.5-7.5L2 2l3.5 14.5L13 18z"/><path d="m2 2 7.6 7.6"/><circle cx="11" cy="11" r="2"/>',
        'comics' => '<path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.6A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 10h.01M12 10h.01M15 10h.01"/>',
        'concept-art' => '<path d="M9 18h6M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/>',
        'dance' => '<circle cx="13" cy="4" r="2"/><path d="m4 9 5-1 3 3-2 5 3 5M12 11l5-2 3 3M10 16l-4 5"/>',
        'digital-painting' => '<path d="m9.1 11.9 8-8.1a2.9 2.9 0 1 1 4.1 4.1l-8.1 8"/><path d="M7.1 14.9c-1.7 0-3 1.4-3 3 0 1.4-2.6 1.6-2 2 1 1.1 2.5 2.1 4 2.1 2.2 0 4-1.8 4-4a3 3 0 0 0-3-3.1z"/>',
        'drawing' => '<path d="M14.5 3.5a2.1 2.1 0 0 1 3 3L9 15l-4 1 1-4z"/><path d="M3 21c2.5-2 4.5-2 6.5 0s4 2 6.5 0 3.5-2 5 0"/>',
        'fashion' => '<path d="M20.4 3.5 16 2a4 4 0 0 1-8 0L3.6 3.5a2 2 0 0 0-1.3 2.2l.6 3.5a1 1 0 0 0 1 .8H6v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V10h2.1a1 1 0 0 0 1-.8l.6-3.5a2 2 0 0 0-1.3-2.2z"/>',
        'film' => '<path d="M4 11v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8z"/><path d="m4 11-.9-2.9a2 2 0 0 1 1.3-2.5l11.5-3.5a2 2 0 0 1 2.5 1.3l.9 2.9z"/><path d="m6.6 5 3.4 4.2M11.9 3.4l3.4 4.2"/>',
        'graphic-design' => '<path d="M8.3 10a.7.7 0 0 1-.6-1.1L11.4 3a.7.7 0 0 1 1.2 0l3.7 5.9a.7.7 0 0 1-.6 1.1z"/><rect x="3" y="14" width="7" height="7" rx="1"/><circle cx="17.5" cy="17.5" r="3.5"/>',
        'illustration' => '<path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"/><path d="m15 5 4 4"/>',
        'motion-graphics' => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'music' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'painting' => '<path d="M12 2a10 10 0 0 0 0 20c.9 0 1.6-.7 1.6-1.7 0-.4-.2-.8-.4-1.1-.3-.3-.5-.7-.5-1.1a1.7 1.7 0 0 1 1.7-1.7h2a5.6 5.6 0 0 0 5.6-5.5C22 6 17.5 2 12 2z"/><circle cx="13.5" cy="6.5" r="1"/><circle cx="17.5" cy="10.5" r="1"/><circle cx="8.5" cy="7.5" r="1"/><circle cx="6.5" cy="12.5" r="1"/>',
        'photography' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>',
        'pixel-art' => '<path d="M4 4h4v4H4zM16 4h4v4h-4zM10 10h4v4h-4zM4 16h4v4H4zM16 16h4v4h-4z"/>',
        'sculpture' => '<path d="M9 2h6M10 2v3C7 6 6 9 6 12s2 6 3 7H8v3h8v-3h-1c1-1 3-4 3-7s-1-6-4-7V2"/>',
        'songwriting' => '<path d="M3 6h11M3 11h11M3 16h7"/><path d="M19 15V4l3 1.5"/><circle cx="17" cy="17" r="2.5"/>',
        'typography' => '<path d="M4 7V4h16v3M9 20h6M12 4v16"/>',
        'ui-ux-design' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
    ];
@endphp
@isset($paths[$slug])
    <svg class="topic-icon" viewBox="0 0 24 24" width="{{ $size ?? 14 }}" height="{{ $size ?? 14 }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$slug] !!}</svg>
@endisset
