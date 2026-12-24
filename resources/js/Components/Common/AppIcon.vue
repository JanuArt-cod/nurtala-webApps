<script setup>
defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 20 },
});
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.9"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        class="shrink-0"
    >
        <path v-if="name === 'home'" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
        <path v-else-if="name === 'book'" d="M12 6.5A3.5 3.5 0 0 0 8.5 3H3v15h5.5a3.5 3.5 0 0 1 3.5 3.5V6.5Zm0 0A3.5 3.5 0 0 1 15.5 3H21v15h-5.5a3.5 3.5 0 0 0-3.5 3.5" />
        <g v-else-if="name === 'clock'">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </g>
        <path v-else-if="name === 'cap'" d="M22 10 12 5 2 10l10 5 10-5ZM6 12v5c3 2 9 2 12 0v-5" />
        <g v-else-if="name === 'compass'">
            <circle cx="12" cy="12" r="9" />
            <path d="m15.5 8.5-2 5-5 2 2-5 5-2Z" />
        </g>
        <g v-else-if="name === 'bead'">
            <circle cx="12" cy="10" r="6.5" />
            <circle cx="12" cy="3.5" r="1.2" />
            <circle cx="12" cy="16.5" r="1.2" />
            <path d="M12 17.7v3.8M10.2 21.5h3.6" />
        </g>
        <path v-else-if="name === 'pray'" d="M12 4.5v2M6.5 7.5l1.4 1.4M17.5 7.5l-1.4 1.4M4 13.5l4.2 4.2a2.8 2.8 0 0 0 2 .8H12v-5.2l-2.5-2.5M20 13.5l-4.2 4.2a2.8 2.8 0 0 1-2 .8H12v-5.2l2.5-2.5" />
        <path v-else-if="name === 'scroll'" d="M6 4h11a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM8 8h7M8 12h7M8 16h4" />
        <path v-else-if="name === 'bell'" d="M6 16v-5a6 6 0 1 1 12 0v5l2 2H4l2-2ZM10 20a2 2 0 0 0 4 0" />
        <g v-else-if="name === 'settings'">
            <circle cx="12" cy="12" r="3" />
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09c-.66 0-1.25.4-1.51 1Z" />
        </g>
        <g v-else-if="name === 'grid'">
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        </g>
        <path v-else-if="name === 'menu'" d="M4 7h16M4 12h16M4 17h16" />
        <path v-else-if="name === 'close'" d="M6 6l12 12M18 6 6 18" />
        <path v-else-if="name === 'back'" d="m15 18-6-6 6-6" />
        <path v-else-if="name === 'chevron-right'" d="m9 18 6-6-6-6" />
        <path v-else-if="name === 'logout'" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5m5 5H3" />
        <g v-else-if="name === 'shield'">
            <path d="M12 3 5 6v6c0 4.5 3 8 7 9 4-1 7-4.5 7-9V6l-7-3Z" />
            <path d="m9.5 12 2 2 4-4" />
        </g>
        <g v-else-if="name === 'eye'">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
            <circle cx="12" cy="12" r="3" />
        </g>
        <g v-else-if="name === 'eye-off'">
            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
            <path d="m2 2 20 20" />
        </g>
        <g v-else-if="name === 'repeat'">
            <path d="m17 2 4 4-4 4" />
            <path d="M3 11v-1a4 4 0 0 1 4-4h14" />
            <path d="m7 22-4-4 4-4" />
            <path d="M21 13v1a4 4 0 0 1-4 4H3" />
        </g>
        <path v-else-if="name === 'check'" d="m5 12 4.5 4.5L19 7" />
        <path v-else-if="name === 'flame'" d="M12 2.5c2 3.5 6 5.6 6 10a6 6 0 1 1-12 0c0-2.5 1.3-4.6 3-6.2 0 1.8.8 2.8 1.5 3.2.2-2.7 1-4.8 1.5-7Z" />
        <g v-else-if="name === 'target'">
            <circle cx="12" cy="12" r="9" />
            <circle cx="12" cy="12" r="5" />
            <circle cx="12" cy="12" r="1.5" />
        </g>
        <path v-else-if="name === 'chart'" d="M4 20h16M7 16v-4M12 16V8M17 16v-6" />
        <path v-else-if="name === 'plus'" d="M12 5v14M5 12h14" />
        <path v-else-if="name === 'minus'" d="M5 12h14" />
        <path v-else-if="name === 'trash'" d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6" />
        <path v-else-if="name === 'play'" d="m7 4 13 8-13 8V4Z" />
        <path v-else-if="name === 'pause'" d="M8 5h3v14H8zM13 5h3v14h-3z" />
        <g v-else-if="name === 'refresh'">
            <path d="M21 12a9 9 0 1 1-2.64-6.36L21 8" />
            <path d="M21 3v5h-5" />
        </g>
        <path v-else-if="name === 'bookmark'" d="M6 4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18l-6-4-6 4V4Z" />
        <g v-else-if="name === 'info'">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </g>
        <g v-else-if="name === 'search'">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </g>
        <g v-else-if="name === 'alert'">
            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
            <path d="M12 9v4M12 17h.01" />
        </g>
        <path v-else-if="name === 'arrow-left'" d="M19 12H5m6 6-6-6 6-6" />
        <path v-else-if="name === 'swap'" d="m7 4-4 4 4 4M3 8h13m1 12 4-4-4-4m4 4H8" />
        <path v-else-if="name === 'chevron-down'" d="m6 9 6 6 6-6" />
        <g v-else-if="name === 'timer'">
            <circle cx="12" cy="13" r="8" />
            <path d="M12 9v4l2.5 2M9 2h6M12 2v3" />
        </g>
        <g v-else-if="name === 'touch'">
            <path d="M12 4v6M9.5 6.5a3.5 3.5 0 0 1 5 0" />
            <path d="M10.5 14V9.5a1.5 1.5 0 0 1 3 0V13l3.1.8a2 2 0 0 1 1.4 2.4l-.8 3.2A2.5 2.5 0 0 1 14.8 21H11a3 3 0 0 1-2.5-1.3l-2.3-3.5a1.4 1.4 0 0 1 2.2-1.7L10.5 16" />
        </g>
        <path v-else-if="name === 'rotate-ccw'" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" />
        <path v-else-if="name === 'bookmark-plus'" d="M19 21l-7-4.5L5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16ZM12 7v6m-3-3h6" />
        <g v-else-if="name === 'vibrate'">
            <rect x="8.5" y="4.5" width="7" height="15" rx="1.5" />
            <path d="M5.5 8.5v7M3 10.5v3M18.5 8.5v7M21 10.5v3" />
        </g>
                <path v-else-if="name === 'moon'" d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.7 6.7 0 0 0 9.8 9.8Z" />
        <g v-else-if="name === 'moon-stars'">
            <path d="M19.5 14.2A7.5 7.5 0 1 1 9.8 4.5a5.8 5.8 0 0 0 9.7 9.7Z" />
            <path d="M17.5 3.5v3M16 5h3M20.5 7.5v2M19.5 8.5h2" />
        </g>
        <g v-else-if="name === 'sun'">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2.5v2M12 19.5v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2.5 12h2M19.5 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </g>
        <path v-else-if="name === 'sunrise'" d="M12 3v4m-2-2 2-2 2 2M7.4 8.4l1.4 1.4m7.8-1.4-1.4 1.4M3 17h18M5 20h14m-11-3a4 4 0 0 1 8 0" />
        <path v-else-if="name === 'sunset'" d="M12 9V3m-2 4 2 2 2-2M7.4 10.4l1.4 1.4m7.8-1.4-1.4 1.4M3 17h18M5 20h14m-11-3a4 4 0 0 1 8 0" />
        <g v-else-if="name === 'cloud-sun'">
            <path d="M12 3v1.5M5.6 5.6l1.1 1.1M18.4 5.6l-1.1 1.1M4 12h1.5" />
            <path d="M8.5 12.2a3.5 3.5 0 0 1 6.4-1.9" />
            <path d="M7 19h9.5a3.5 3.5 0 0 0 .4-6.98A4.8 4.8 0 0 0 7.6 11.4 3.8 3.8 0 0 0 7 19Z" />
        </g>
        <g v-else-if="name === 'calendar'">
            <rect x="3" y="4.5" width="18" height="16.5" rx="2.5" />
            <path d="M8 2.5v4M16 2.5v4M3 9.5h18" />
        </g>
        <g v-else-if="name === 'map-pin'">
            <path d="M12 21s7-5.7 7-11.2a7 7 0 1 0-14 0C5 15.3 12 21 12 21Z" />
            <circle cx="12" cy="9.8" r="2.5" />
        </g>
        <path v-else-if="name === 'chevron-left'" d="m15 18-6-6 6-6" />
        <path v-else-if="name === 'chevron-up'" d="m18 15-6-6-6 6" />
        <path v-else-if="name === 'sparkles'" d="m12 3 1.4 4.2L17.5 8.5l-4.1 1.3L12 14l-1.4-4.2L6.5 8.5l4.1-1.3L12 3ZM18.5 14.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8.8-2.2ZM5.5 15l.6 1.6 1.6.6-1.6.6-.6 1.6-.6-1.6-1.6-.6 1.6-.6.6-1.6Z" />
        <path v-else-if="name === 'list'" d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01" />
        <path v-else-if="name === 'star'" d="m12 3.5 2.6 5.3 5.9.8-4.2 4.1 1 5.8-5.3-2.8-5.3 2.8 1-5.8-4.2-4.1 5.9-.8L12 3.5Z" />
                <g v-else-if="name === 'copy'">
            <rect x="9" y="9" width="11" height="11" rx="2" />
            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
        </g>
        <g v-else-if="name === 'tag'">
            <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z" />
            <circle cx="7.5" cy="7.5" r="1.2" />
        </g>
                <g v-else-if="name === 'share'">
            <circle cx="18" cy="5" r="2.8" />
            <circle cx="6" cy="12" r="2.8" />
            <circle cx="18" cy="19" r="2.8" />
            <path d="m8.5 13.4 7 4.2m0-11.2-7 4.2" />
        </g>
        <path v-else-if="name === 'bookmark-filled'" d="M6 4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18l-6-4-6 4V4Z" fill="currentColor" />
        <path v-else-if="name === 'external-link'" d="M14 4h6v6M10 14 20 4M19 14v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5" />
        <g v-else-if="name === 'file-text'">
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" />
            <path d="M14 3v5h5M9 13h6M9 17h4" />
        </g>
        <g v-else-if="name === 'user'">
            <circle cx="12" cy="8" r="3.8" />
            <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
        </g>
        <circle v-else cx="12" cy="12" r="8" />
    </svg>
</template>