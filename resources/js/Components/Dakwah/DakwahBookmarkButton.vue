<script setup>
import AppIcon from '@/Components/Common/AppIcon.vue';

defineProps({
    bookmarked: { type: Boolean, default: false },
    busy: { type: Boolean, default: false },
    variant: { type: String, default: 'icon' }, // 'icon' | 'pill'
    label: { type: String, default: 'Simpan' },
    savedLabel: { type: String, default: 'Tersimpan' },
    ariaLabel: { type: String, default: '' },
});

const emit = defineEmits(['toggle']);
</script>

<template>
    <button
        type="button"
        :disabled="busy"
        :aria-pressed="bookmarked ? 'true' : 'false'"
        :aria-label="ariaLabel || (bookmarked ? 'Hapus dari tersimpan' : 'Simpan ke daftar tersimpan')"
        class="inline-flex items-center justify-center gap-1.5 rounded-full transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
        :class="[
            variant === 'pill'
                ? (bookmarked
                    ? 'px-3.5 py-2 text-xs font-semibold bg-gold-brand/25 text-dark-brand border border-gold-brand/60'
                    : 'px-3.5 py-2 text-xs font-semibold bg-white text-ink-primary border border-black/10 hover:border-emerald-brand/40 hover:text-emerald-brand')
                : (bookmarked
                    ? 'w-9 h-9 bg-gold-brand/20 text-emerald-brand'
                    : 'w-9 h-9 bg-warm-white text-ink-muted hover:text-emerald-brand hover:bg-sage-soft'),
        ]"
        @click.stop.prevent="emit('toggle')"
    >
        <AppIcon :name="bookmarked ? 'bookmark-filled' : 'bookmark'" :size="17" />
        <span v-if="variant === 'pill'">{{ bookmarked ? savedLabel : label }}</span>
    </button>
</template>
