<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ROUTES } from '@/Config/routes';

const page = usePage();
const currentPath = computed(() => (page.url || '/').split('?')[0].split('#')[0]);

const links = [
    { label: 'Beranda', href: ROUTES.home, match: (p) => p === '/' },
    { label: "Al-Qur'an", href: ROUTES.quran, match: (p) => p.startsWith('/quran') },
    { label: 'Belajar', href: ROUTES.learning, match: (p) => p.startsWith('/belajar-al-quran') },
    { label: 'Ibadah', href: ROUTES.worship, match: (p) => p.startsWith('/ibadah') },
    { label: 'Kebaikan', href: ROUTES.kebaikan, match: (p) => p.startsWith('/kebaikan') },
    { label: 'Tentang', href: ROUTES.about, match: (p) => p.startsWith('/tentang') },
];
</script>

<template>
    <header class="hidden lg:block sticky top-0 z-40 bg-emerald-brand text-warm-white shadow-sm">
        <div class="mx-auto max-w-[1200px] px-6 h-16 flex items-center justify-between gap-6">
            <Link :href="ROUTES.home" class="flex items-center gap-2.5 shrink-0">
                <img src="/favicon.svg" alt="" class="w-8 h-8 rounded-lg ring-1 ring-white/25 shrink-0" />
                <span class="font-bold tracking-wider text-base">NURTALA</span>
            </Link>

            <nav aria-label="Navigasi utama desktop" class="flex items-center gap-1">
                <Link
                    v-for="item in links"
                    :key="item.href"
                    :href="item.href"
                    class="px-3.5 py-2 rounded-full text-sm font-medium transition-colors whitespace-nowrap"
                    :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand font-semibold' : 'text-warm-white/90 hover:bg-white/10'"
                    :aria-current="item.match(currentPath) ? 'page' : undefined"
                >
                    {{ item.label }}
                </Link>
            </nav>
        </div>
    </header>
</template>