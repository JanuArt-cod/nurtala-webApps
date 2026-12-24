<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: { type: Object, required: true },
});

const cleanLabel = (raw) => {
    if (typeof raw !== 'string') return '';
    return raw
        .replace(/&laquo;|&lsaquo;/g, '‹')
        .replace(/&raquo;|&rsaquo;/g, '›')
        .replace(/Previous/gi, 'Sebelumnya')
        .replace(/Next/gi, 'Berikutnya')
        .trim();
};
</script>

<template>
    <div
        v-if="paginator && paginator.last_page > 1"
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4"
    >
        <p class="text-xs text-ink-muted tabular-nums">
            Menampilkan {{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} dari {{ paginator.total ?? 0 }} data
        </p>

        <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1.5">
            <template v-for="(link, idx) in paginator.links" :key="`${idx}-${link.label}`">
                <span
                    v-if="!link.url"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium text-ink-muted/60 bg-black/[0.03] select-none"
                >
                    {{ cleanLabel(link.label) }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors"
                    :class="link.active
                        ? 'bg-emerald-brand text-warm-white'
                        : 'bg-white border border-black/10 text-ink-primary hover:bg-[#E7EFE9]'"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ cleanLabel(link.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>
