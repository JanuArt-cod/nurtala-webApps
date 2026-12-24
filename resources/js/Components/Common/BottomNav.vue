<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const page = usePage();
const currentPath = computed(() => (page.url || '/').split('?')[0]);

const navItems = [
    { label: 'Beranda', href: ROUTES.home, icon: 'home', match: (p) => p === '/' },
    { label: "Qur'an", href: ROUTES.quran, icon: 'book', match: (p) => p.startsWith('/quran') },
    { label: 'Belajar', href: ROUTES.learning, icon: 'cap', match: (p) => p.startsWith('/belajar-al-quran') },
    { label: 'Ibadah', href: ROUTES.worship, icon: 'clock', match: (p) => p.startsWith('/ibadah') },
    { label: 'Kebaikan', href: ROUTES.kebaikan, icon: 'scroll', match: (p) => p.startsWith('/kebaikan') },
];
</script>

<template>
    <nav
        aria-label="Navigasi utama mobile"
        class="lg:hidden fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+0.5rem)] z-40 max-w-[406px] mx-auto rounded-2xl bg-white/92 backdrop-blur-md border border-[#075B48]/12 shadow-[0_12px_30px_rgba(20,46,42,0.14)] px-1.5 py-1.5"
    >
        <ul class="grid grid-cols-5 gap-1">
            <li v-for="item in navItems" :key="item.href">
                <Link
                    :href="item.href"
                    :aria-current="item.match(currentPath) ? 'page' : undefined"
                    class="flex flex-col items-center justify-center gap-0.5 min-h-[48px] rounded-xl px-1 transition-all duration-200 active:scale-95"
                    :class="item.match(currentPath)
                        ? 'bg-[#E1F5EE] text-emerald-brand font-bold'
                        : 'text-ink-muted hover:text-ink-primary font-medium'"
                >
                    <AppIcon :name="item.icon" :size="19" />
                    <span class="text-[10px] leading-tight truncate max-w-full">{{ item.label }}</span>
                    <span
                        aria-hidden="true"
                        class="w-1 h-1 rounded-full transition-opacity duration-200"
                        :class="item.match(currentPath) ? 'bg-[#D6AD55] opacity-100' : 'opacity-0'"
                    />
                </Link>
            </li>
        </ul>
    </nav>
</template>
