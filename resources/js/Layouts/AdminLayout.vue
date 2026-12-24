<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import OnlineStatusBanner from '@/Components/Common/OnlineStatusBanner.vue';
import { ROUTES } from '@/Config/routes';

const page = usePage();
const mobileMenuOpen = ref(false);
const menuButtonRef = ref(null);
const closeButtonRef = ref(null);

const currentPath = computed(() => (page.url || '/admin').split('?')[0].split('#')[0]);
const permissions = computed(() => {
    const list = page.props.auth?.user?.permissions;
    return Array.isArray(list) ? list : [];
});

const hasPermission = (slug) => !slug || permissions.value.includes(slug);

const primaryItems = [
    {
        label: 'Ringkasan',
        href: ROUTES.adminDashboard,
        icon: 'grid',
        ready: true,
        permission: 'dashboard.view',
        match: (p) => p === '/admin',
    },
    { label: "Al-Qur'an Digital", icon: 'book', ready: false, note: 'Publik' },
    { label: "Belajar Al-Qur'an", icon: 'cap', ready: false, note: 'Publik' },
    { label: 'Ibadah Harian', icon: 'clock', ready: false, note: 'Publik' },
];

const kebaikanItems = [
    {
        label: 'Banner Kebaikan',
        href: ROUTES.adminKebaikanBanners,
        icon: 'sparkles',
        permission: 'articles.manage',
        match: (p) => p.startsWith('/admin/kebaikan/banners'),
    },
    {
        label: 'Artikel & Video',
        href: ROUTES.adminKebaikanArticles,
        icon: 'file-text',
        permission: 'articles.manage',
        match: (p) => p.startsWith('/admin/kebaikan/articles'),
    },
    {
        label: 'Hadis',
        href: ROUTES.adminKebaikanHadiths,
        icon: 'scroll',
        permission: 'hadiths.manage',
        match: (p) => p.startsWith('/admin/kebaikan/hadiths'),
    },
    {
        label: 'Kategori',
        href: ROUTES.adminKebaikanCategories,
        icon: 'list',
        permission: 'taxonomy.manage',
        match: (p) => p.startsWith('/admin/kebaikan/categories'),
    },
    {
        label: 'Tag',
        href: ROUTES.adminKebaikanTags,
        icon: 'tag',
        permission: 'taxonomy.manage',
        match: (p) => p.startsWith('/admin/kebaikan/tags'),
    },
    {
        label: 'Sumber Referensi',
        href: ROUTES.adminKebaikanSources,
        icon: 'shield',
        permission: 'sources.manage',
        match: (p) => p.startsWith('/admin/kebaikan/sources'),
    },
];

const systemItems = [
    {
        label: 'Banner Beranda',
        href: ROUTES.adminHomeBanners,
        icon: 'settings',
        permission: 'home_banners.view',
        match: (p) => p.startsWith('/admin/pengaturan/banner-beranda'),
    },
    {
        label: 'Bagian Beranda',
        href: ROUTES.adminHomeSections,
        icon: 'home',
        permission: 'settings.manage',
        match: (p) => p.startsWith('/admin/pengaturan/beranda'),
    },
    {
        label: 'Pengaturan Umum',
        href: ROUTES.adminSettings,
        icon: 'settings',
        permission: 'settings.manage',
        match: (p) => p.startsWith('/admin/pengaturan/umum'),
    },
    {
        label: 'Halaman Tentang',
        href: ROUTES.adminAboutPage,
        icon: 'info',
        permission: 'settings.manage',
        match: (p) => p.startsWith('/admin/pengaturan/tentang'),
    },
    {
        label: 'Pengguna',
        href: ROUTES.adminUsers,
        icon: 'user',
        permission: 'users.manage',
        match: (p) => p.startsWith('/admin/pengguna'),
    },
    {
        label: 'Audit Log',
        href: ROUTES.adminAuditLogs,
        icon: 'shield',
        permission: 'audit_logs.view',
        match: (p) => p.startsWith('/admin/audit-logs'),
    },
];

const visiblePrimaryItems = computed(() =>
    primaryItems.filter((item) => !item.ready || hasPermission(item.permission))
);
const visibleKebaikanItems = computed(() =>
    kebaikanItems.filter((item) => hasPermission(item.permission))
);
const visibleSystemItems = computed(() =>
    systemItems.filter((item) => hasPermission(item.permission))
);

const openDrawer = () => {
    mobileMenuOpen.value = true;
    requestAnimationFrame(() => closeButtonRef.value?.focus());
};

const closeDrawer = () => {
    if (!mobileMenuOpen.value) return;
    mobileMenuOpen.value = false;
    requestAnimationFrame(() => menuButtonRef.value?.focus());
};

const onKeydown = (event) => {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        closeDrawer();
    }
};

const logout = () => {
    router.post(ROUTES.adminLogout);
};

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="min-h-[100dvh] w-full max-w-full bg-warm-white text-ink-primary flex flex-col lg:flex-row">
        <OnlineStatusBanner class="lg:hidden" />

        <!-- Mobile header bar (< 1024 px) -->
        <header class="lg:hidden flex items-center justify-between bg-emerald-brand text-warm-white px-4 h-14 shrink-0">
            <button
                ref="menuButtonRef"
                type="button"
                class="p-2 -ml-2 rounded-lg hover:bg-white/10 cursor-pointer"
                aria-label="Buka menu navigasi admin"
                :aria-expanded="mobileMenuOpen"
                aria-controls="admin-mobile-drawer"
                @click="openDrawer"
            >
                <AppIcon name="menu" :size="22" />
            </button>
            <span class="font-bold tracking-wider text-sm truncate">NURTALA Admin</span>
            <span class="w-8 shrink-0" aria-hidden="true" />
        </header>

        <!-- Mobile drawer (< 1024 px) -->
        <div
            v-if="mobileMenuOpen"
            id="admin-mobile-drawer"
            class="lg:hidden fixed inset-0 z-50 flex"
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi panel admin"
        >
            <div class="fixed inset-0 bg-black/45" @click="closeDrawer" />
            <aside class="relative z-10 w-[min(17.5rem,85vw)] max-h-[100dvh] h-[100dvh] bg-emerald-brand text-warm-white flex flex-col p-4 shadow-2xl">
                <div class="flex items-center justify-between gap-2 mb-6 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="/favicon.svg" alt="" class="w-8 h-8 rounded-lg shrink-0" />
                        <div class="min-w-0">
                            <p class="font-bold tracking-wider text-sm leading-tight truncate">NURTALA</p>
                            <p class="text-[11px] text-warm-white/75 truncate">Panel Admin</p>
                        </div>
                    </div>
                    <button
                        ref="closeButtonRef"
                        type="button"
                        class="p-1.5 rounded-lg hover:bg-white/10 shrink-0 cursor-pointer"
                        aria-label="Tutup menu navigasi admin"
                        @click="closeDrawer"
                    >
                        <AppIcon name="close" :size="20" />
                    </button>
                </div>

                <nav aria-label="Menu panel admin mobile" class="space-y-4 flex-1 overflow-y-auto min-h-0">
                    <div class="space-y-1">
                        <template v-for="item in visiblePrimaryItems" :key="item.label">
                            <Link
                                v-if="item.ready"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                                :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                                :aria-current="item.match(currentPath) ? 'page' : undefined"
                                @click="closeDrawer"
                            >
                                <AppIcon :name="item.icon" :size="18" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                            <div
                                v-else
                                aria-disabled="true"
                                class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm text-warm-white/55"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <AppIcon :name="item.icon" :size="18" />
                                    <span class="truncate">{{ item.label }}</span>
                                </span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 shrink-0">{{ item.note }}</span>
                            </div>
                        </template>
                    </div>

                    <div v-if="visibleKebaikanItems.length > 0" class="space-y-1">
                        <p class="px-3 text-[10px] font-semibold uppercase tracking-wider text-warm-white/60">
                            Berbagi Kebaikan
                        </p>
                        <Link
                            v-for="item in visibleKebaikanItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                            :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                            :aria-current="item.match(currentPath) ? 'page' : undefined"
                            @click="closeDrawer"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span class="truncate">{{ item.label }}</span>
                        </Link>
                    </div>

                    <div v-if="visibleSystemItems.length > 0" class="space-y-1">
                        <p class="px-3 text-[10px] font-semibold uppercase tracking-wider text-warm-white/60">
                            Pengaturan Sistem
                        </p>
                        <Link
                            v-for="item in visibleSystemItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                            :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                            :aria-current="item.match(currentPath) ? 'page' : undefined"
                            @click="closeDrawer"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span class="truncate">{{ item.label }}</span>
                        </Link>
                    </div>
                </nav>

                <div class="pt-4 mt-4 border-t border-white/15 shrink-0">
                    <p class="text-xs font-semibold truncate">{{ page.props.auth?.user?.name }}</p>
                    <p class="text-[11px] text-warm-white/70 truncate mb-3">{{ page.props.auth?.user?.email }}</p>
                    <button
                        type="button"
                        class="w-full flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs font-semibold bg-white/10 hover:bg-white/20 transition-colors cursor-pointer"
                        @click="logout"
                    >
                        <AppIcon name="logout" :size="16" />
                        <span>Keluar</span>
                    </button>
                </div>
            </aside>
        </div>

        <!-- Desktop sidebar (>= 1024 px) -->
        <aside class="hidden lg:flex lg:flex-col w-[var(--admin-sidebar-width)] shrink-0 bg-emerald-brand text-warm-white sticky top-0 h-[100dvh] p-4">
            <div class="flex items-center gap-3 px-2 py-2 mb-6 shrink-0">
                <img src="/favicon.svg" alt="" class="w-9 h-9 rounded-xl shrink-0" />
                <div class="min-w-0">
                    <p class="font-bold tracking-wider text-base leading-tight truncate">NURTALA</p>
                    <p class="text-xs text-warm-white/75 truncate">Panel Admin</p>
                </div>
            </div>

            <nav aria-label="Menu panel admin" class="space-y-5 flex-1 overflow-y-auto min-h-0">
                <div class="space-y-1">
                    <template v-for="item in visiblePrimaryItems" :key="item.label">
                        <Link
                            v-if="item.ready"
                            :href="item.href"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                            :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                            :aria-current="item.match(currentPath) ? 'page' : undefined"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span class="truncate">{{ item.label }}</span>
                        </Link>
                        <div
                            v-else
                            aria-disabled="true"
                            class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm text-warm-white/60"
                            :title="`Dijadwalkan pada ${item.note}`"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <AppIcon :name="item.icon" :size="18" />
                                <span class="truncate">{{ item.label }}</span>
                            </span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/10 shrink-0">{{ item.note }}</span>
                        </div>
                    </template>
                </div>

                <div v-if="visibleKebaikanItems.length > 0" class="space-y-1">
                    <p class="px-3.5 text-[10px] font-semibold uppercase tracking-wider text-warm-white/60">
                        Berbagi Kebaikan
                    </p>
                    <Link
                        v-for="item in visibleKebaikanItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                        :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                        :aria-current="item.match(currentPath) ? 'page' : undefined"
                    >
                        <AppIcon :name="item.icon" :size="18" />
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                </div>

                <div v-if="visibleSystemItems.length > 0" class="space-y-1">
                    <p class="px-3.5 text-[10px] font-semibold uppercase tracking-wider text-warm-white/60">
                        Pengaturan Sistem
                    </p>
                    <Link
                        v-for="item in visibleSystemItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                        :class="item.match(currentPath) ? 'bg-gold-brand text-dark-brand' : 'text-warm-white/90 hover:bg-white/10'"
                        :aria-current="item.match(currentPath) ? 'page' : undefined"
                    >
                        <AppIcon :name="item.icon" :size="18" />
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <div class="pt-4 mt-4 border-t border-white/15 shrink-0">
                <div class="px-2 mb-3">
                    <p class="text-sm font-semibold truncate">{{ page.props.auth?.user?.name }}</p>
                    <p class="text-xs text-warm-white/70 truncate">{{ page.props.auth?.user?.email }}</p>
                </div>
                <button
                    type="button"
                    class="w-full flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs font-semibold bg-white/10 hover:bg-white/20 transition-colors cursor-pointer"
                    @click="logout"
                >
                    <AppIcon name="logout" :size="16" />
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        <!-- Main workspace -->
        <div class="flex-1 min-w-0 flex flex-col">
            <OnlineStatusBanner class="hidden lg:block" />
            <main class="flex-1 min-w-0 p-4 sm:p-5 lg:p-8 max-w-[1440px] w-full mx-auto">
                <div
                    v-if="page.props.flash?.success"
                    role="status"
                    class="mb-4 rounded-xl bg-[#E1F5EE] text-emerald-brand px-4 py-3 text-sm font-medium"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    role="alert"
                    class="mb-4 rounded-xl bg-[#FDECEC] text-[#9B1C1C] px-4 py-3 text-sm font-medium"
                >
                    {{ page.props.flash.error }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
