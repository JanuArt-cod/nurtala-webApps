<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    type: { type: String, default: 'content' }, // 'content' | 'verification' | 'boolean'
});

const badge = computed(() => {
    if (props.type === 'verification') {
        switch (props.status) {
            case 'reviewed':
                return { label: 'Ditinjau', cls: 'bg-[#E1F5EE] text-emerald-brand' };
            case 'needs_correction':
                return { label: 'Perlu Koreksi', cls: 'bg-[#FDECEC] text-[#9B1C1C]' };
            default:
                return { label: 'Belum Ditinjau', cls: 'bg-[#FDF3DC] text-[#7A5812]' };
        }
    }

    if (props.type === 'boolean') {
        return props.status === 'active'
            ? { label: 'Aktif', cls: 'bg-[#E1F5EE] text-emerald-brand' }
            : { label: 'Nonaktif', cls: 'bg-[#EEF1EF] text-ink-muted' };
    }

    switch (props.status) {
        case 'published':
            return { label: 'Tayang', cls: 'bg-[#E1F5EE] text-emerald-brand' };
        case 'archived':
            return { label: 'Arsip', cls: 'bg-[#FDF3DC] text-[#7A5812]' };
        default:
            return { label: 'Draf', cls: 'bg-[#EEF1EF] text-ink-muted' };
    }
});
</script>

<template>
    <span
        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap"
        :class="badge.cls"
    >
        {{ badge.label }}
    </span>
</template>
