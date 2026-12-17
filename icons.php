<?php
function icon(string $name): string {
    static $items = [
        'arrow'=>'<path d="M4 12h16m-7-7 7 7-7 7"/>',
        'down'=>'<path d="M12 4v16m-7-7 7 7 7-7"/>',
        'phone'=>'<path fill="currentColor" stroke="none" d="M6 2.5c.7 0 1.1.2 1.5 1l2 4c.3.7.1 1.2-.4 1.8l-1.6 1.6a16 16 0 0 0 5.8 5.8l1.7-1.8c.5-.5 1-.6 1.7-.3l4 2c.7.4.9.9.8 1.6l-.5 2.5c-.2.9-.9 1.3-1.8 1.3C11 21.9 2 12.8 2 4.8 2 4 2.4 3.3 3.3 3z"/>',
        'pin'=>'<path d="M20 10c0 5.6-8 12-8 12S4 15.6 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.8"/>',
        'speed'=>'<path d="M3 19a10.6 10.6 0 1 1 18 0M4 14h1.5M6 8l1.3 1.3M12 6v1.5M18.5 14H20M12 16l5.4-7.5"/><circle cx="12" cy="16" r="1.4"/>',
        'infinity'=>'<path d="M12 12C10 9.5 8.4 7 5.7 7a5 5 0 0 0 0 10c2.7 0 4.3-2.5 6.3-5s3.6-5 6.3-5a5 5 0 0 1 0 10c-2.7 0-4.3-2.5-6.3-5Z"/>',
        'tv'=>'<rect x="1.5" y="4" rx="2.5" width="21" height="14"/><path d="M8 21h8m-4-3v3"/><path d="m10 8 5 3-5 3Z"/>',
        'support'=>'<path d="M2.5 14v-2a9.5 9.5 0 0 1 19 0v4a5 5 0 0 1-5 5H13"/><rect x="2.5" y="11" width="4.5" height="7" rx="2"/><rect x="17" y="11" width="4.5" height="7" rx="2"/><path d="M11 21h2"/>',
        'menu'=>'<path d="M3 5h18M3 12h18M3 19h18"/>',
        'close'=>'<path d="M5 5l14 14M19 5 5 19"/>',
        'plus'=>'<path d="M4 12h16M12 4v16"/>',
        'ok'=>'<path d="m4 12 5 5L20 6"/>',
        'clock'=>'<circle cx="12" cy="12" r="9.5"/><path d="M12 6v6l4 2"/>',
        'wifi'=>'<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8.5 16a5.5 5.5 0 0 1 7 0M12 20h.01"/>',
        'edit'=>'<path d="m15 5 4 4M4 16 17 3q1-1 2 0l2 2q1 1 0 2L8 20l-5 1z"/>',
    ];
    return '<svg aria-hidden="true" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.85">'.$items[$name].'</svg>';
}
