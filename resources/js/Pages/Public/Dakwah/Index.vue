<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import KebaikanBannerCarousel from '@/Components/Kebaikan/KebaikanBannerCarousel.vue';
import DakwahContentCard from '@/Components/Dakwah/DakwahContentCard.vue';
import { ROUTES } from '@/Config/routes';
import { isSafeDakwahPath } from '@/Services/dakwah/formatters';
import { getDakwahBookmarks } from '@/Services/indexeddb/dakwahStorage';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    featuredHadith: { type: Object, default: null },
    items: {
        type: Object,
        default: () => ({
            data: [],
            meta: { current_page: 1, per_page: 12, total: 0, last_page: 1 },
        }),
    },
    categories: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    counts: { type: Object, default: null },
    activeFilters: {
        type: Object,
        default: () => ({ tab: 'semua', kategori: '', tag: '', q: '', page: 1 }),
    },
    meta: { type: Object, required: true },
});

const isHub = computed(() => props.counts !== null);
const currentMode = computed(() => {
    if (isHub.value) return 'hub';
    const tab = props.activeFilters?.tab;
    return ['artikel', 'hadis', 'video'].includes(tab) ? tab : 'hub';
});

const routeTarget = computed(() => {
    if (currentMode.value === 'artikel') return ROUTES.kebaikanArticles;
    if (currentMode.value === 'hadis') return ROUTES.kebaikanHadiths;
    if (currentMode.value === 'video') return ROUTES.kebaikanVideos;
    return ROUTES.kebaikan;
});

const pageHeading = computed(() => {
    if (currentMode.value === 'artikel') {
        return {
            title: 'Daftar Artikel',
            subtitle: 'Bacaan & edukasi pilihan yang dapat dilengkapi gambar atau video YouTube.',
        };
    }
    if (currentMode.value === 'hadis') {
        return {
            title: 'Daftar Hadis',
            subtitle: 'Hadis pilihan dengan rujukan kitab, perawi, nomor, dan derajat yang dapat ditelusuri.',
        };
    }
    if (currentMode.value === 'video') {
        return {
            title: 'Video Pilihan',
            subtitle: 'Kumpulan video berbagi kebaikan dari YouTube.',
        };
    }
    return {
        title: 'Berbagi Kebaikan',
        subtitle: 'Artikel, hadis dengan rujukan jelas, dan video pilihan.',
    };
});

const hubSections = computed(() => [
    {
        key: 'artikel',
        title: 'Artikel',
        description: 'Bacaan & edukasi dengan gambar atau video opsional.',
        href: ROUTES.kebaikanArticles,
        icon: 'file-text',
        count: props.counts?.artikel ?? 0,
        badgeClass: 'bg-sage-soft text-emerald-brand',
    },
    {
        key: 'hadis',
        title: 'Hadis',
        description: 'Hadis berrujukan kitab, perawi, dan derajat.',
        href: ROUTES.kebaikanHadiths,
        icon: 'scroll',
        count: props.counts?.hadis ?? 0,
        badgeClass: 'bg-gold-brand/20 text-[#7A5812]',
    },
    {
        key: 'video',
        title: 'Video YouTube',
        description: 'Tonton video kebaikan pilihan dari YouTube.',
        href: ROUTES.kebaikanVideos,
        icon: 'play',
        count: props.counts?.video ?? 0,
        badgeClass: 'bg-dark-brand text-gold-brand',
    },
]);

const tabs = computed(() => [
    { key: 'semua', label: 'Semua', count: props.counts?.semua ?? null },
    { key: 'artikel', label: 'Artikel', count: props.counts?.artikel ?? null },
    { key: 'hadis', label: 'Hadis', count: props.counts?.hadis ?? null },
    { key: 'video', label: 'Video', count: props.counts?.video ?? null },
]);

const searchInput = ref(props.activeFilters?.q || '');
const savedBookmarks = ref([]);

watch(
    () => props.activeFilters?.q,
    (next) => {
        searchInput.value = next || '';
    },
);

async function loadBookmarks() {
    if (!isHub.value) return;
    try {
        const list = await getDakwahBookmarks();
        savedBookmarks.value = Array.isArray(list)
            ? list.filter((entry) => entry && isSafeDakwahPath(entry.url)).slice(0, 6)
            : [];
    } catch {
        savedBookmarks.value = [];
    }
}

onMounted(loadBookmarks);
watch(isHub, (val) => {
    if (val) loadBookmarks();
});

const hasActiveFilter = computed(() => {
    const f = props.activeFilters || {};
    const tabActive = isHub.value && (f.tab || 'semua') !== 'semua';
    return tabActive || Boolean(f.kategori) || Boolean(f.tag) || Boolean(f.q) || Number(f.page || 1) > 1;
});

const safeFeaturedHadithHref = computed(() => (
    props.featuredHadith && isSafeDakwahPath(props.featuredHadith.url)
        ? props.featuredHadith.url
        : ROUTES.kebaikanHadiths
));

const itemRows = computed(() => (Array.isArray(props.items?.data) ? props.items.data : []));
const metaPage = computed(() => props.items?.meta || { current_page: 1, per_page: 12, total: 0, last_page: 1 });

function navigateWithFilters(overrides = {}, preserveScroll = true) {
    const next = {
        tab: props.activeFilters?.tab || 'semua',
        kategori: props.activeFilters?.kategori || '',
        tag: props.activeFilters?.tag || '',
        q: props.activeFilters?.q || '',
        page: 1,
        ...overrides,
    };

    const query = {};
    if (isHub.value && next.tab && next.tab !== 'semua') {
        query.tab = next.tab;
    }
    if (next.kategori) {
        query.kategori = next.kategori;
    }
    if (next.tag && props.tags.length > 0 && next.tab !== 'hadis' && next.tab !== 'video') {
        query.tag = next.tag;
    }
    if (next.q && next.q.trim() !== '') {
        query.q = next.q.trim();
    }
    if (Number(next.page) > 1) {
        query.page = Number(next.page);
    }

    router.get(routeTarget.value, query, {
        preserveState: true,
        preserveScroll,
        replace: false,
    });
}

function handleTabChange(tabKey) {
    navigateWithFilters({
        tab: tabKey,
        tag: tabKey === 'hadis' || tabKey === 'video' ? '' : (props.activeFilters?.tag || ''),
        page: 1,
    });
}

function handleCategoryChange(event) {
    navigateWithFilters({ kategori: event.target.value || '', page: 1 });
}

function handleTagChange(event) {
    navigateWithFilters({ tag: event.target.value || '', page: 1 });
}

function handleSearchSubmit() {
    navigateWithFilters({ q: searchInput.value.trim(), page: 1 });
}

function handleResetFilters() {
    searchInput.value = '';
    router.get(routeTarget.value, {}, { preserveState: true, preserveScroll: true });
}

function goToPage(pageNumber) {
    const clamped = Math.max(1, Math.min(Number(pageNumber), Number(metaPage.value.last_page || 1)));
    navigateWithFilters({ page: clamped }, false);
}
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta name="description" :content="meta.description" />
        <meta name="robots" :content="meta.robots" />
        <link rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <!-- Header emerald -->
        <section class="bg-gradient-to-br from-emerald-brand to-teal-brand text-warm-white pt-5 pb-11 px-4 lg:px-6">
            <div class="mx-auto max-w-[1120px] space-y-4">
                <div class="space-y-1.5">
                    <Link
                        v-if="!isHub"
                        :href="ROUTES.kebaikan"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-warm-white/90 hover:text-gold-brand"
                    >
                        <AppIcon name="back" :size="16" />
                        <span>Berbagi Kebaikan</span>
                    </Link>

                    <h1 class="text-xl sm:text-2xl lg:text-[1.75rem] font-bold leading-tight break-words">
                        {{ pageHeading.title }}
                    </h1>
                    <p class="text-xs sm:text-sm text-warm-white/85 max-w-2xl leading-relaxed break-words">
                        {{ pageHeading.subtitle }}
                    </p>
                </div>

                <!-- Carousel banner dinamis khusus Hub /kebaikan -->
                <KebaikanBannerCarousel v-if="isHub" :banners="banners" />
            </div>
        </section>

        <!-- Permukaan konten warm white -->
        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-5 pb-12">
            <div class="mx-auto max-w-[1120px] space-y-6 min-w-0">
                <!-- Menu 3 sub-halaman bergaya /ibadah khusus Hub /kebaikan -->
                <section v-if="isHub" aria-label="Kategori utama Berbagi Kebaikan" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <Link
                        v-for="section in hubSections"
                        :key="section.key"
                        :href="section.href"
                        class="nurtala-card interactive-card group flex items-center justify-between gap-3 bg-white rounded-[var(--radius-lg)] p-4 border border-black/5 shadow-[var(--shadow-card)] min-w-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-brand"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                                :class="section.badgeClass"
                                aria-hidden="true"
                            >
                                <AppIcon :name="section.icon" :size="20" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                    <h2 class="text-sm sm:text-[15px] font-bold text-ink-primary group-hover:text-emerald-brand transition-colors">
                                        {{ section.title }}
                                    </h2>
                                    <span class="text-[11px] font-semibold text-ink-muted tabular-nums">
                                        ({{ section.count }})
                                    </span>
                                </div>
                                <p class="text-[11px] sm:text-xs text-ink-muted leading-snug line-clamp-2 break-words">
                                    {{ section.description }}
                                </p>
                            </div>
                        </div>

                        <AppIcon name="chevron-right" :size="18" class="text-ink-muted shrink-0 group-hover:text-emerald-brand transition-colors" />
                    </Link>
                </section>

                <!-- Hadis Pilihan khusus Hub /kebaikan -->
                <section v-if="isHub && featuredHadith" aria-label="Hadis pilihan">
                    <Link
                        :href="safeFeaturedHadithHref"
                        class="block bg-white rounded-[var(--radius-lg)] p-5 sm:p-6 border border-gold-brand/40 shadow-[var(--shadow-card)] space-y-3 hover:border-emerald-brand/40 transition-colors min-w-0"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-gold-brand/20 text-[#7A5812] text-[11px] font-semibold">
                                Hadis Pilihan
                            </span>
                            <span v-if="featuredHadith.collection_name" class="text-[11px] font-medium text-ink-muted break-words">
                                {{ featuredHadith.collection_name }}<template v-if="featuredHadith.reference_number"> · No. {{ featuredHadith.reference_number }}</template>
                            </span>
                        </div>

                        <p
                            v-if="featuredHadith.arabic_text"
                            dir="rtl"
                            lang="ar"
                            class="arabic-text text-xl sm:text-2xl leading-[2.05] text-right text-ink-primary break-words"
                        >
                            {{ featuredHadith.arabic_text }}
                        </p>

                        <p v-if="featuredHadith.translation" class="text-xs sm:text-sm text-ink-muted leading-relaxed break-words">
                            {{ featuredHadith.translation }}
                        </p>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] font-semibold text-emerald-brand">
                            <span class="text-ink-muted font-medium">
                                <template v-if="featuredHadith.narrator">{{ featuredHadith.narrator }}</template>
                                <template v-if="featuredHadith.narrator && featuredHadith.grading"> · </template>
                                <template v-if="featuredHadith.grading">{{ featuredHadith.grading }}</template>
                            </span>
                            <span class="inline-flex items-center gap-0.5">
                                <span>Baca rujukan</span>
                                <AppIcon name="chevron-right" :size="14" />
                            </span>
                        </div>
                    </Link>
                </section>

                <!-- Daftar Tersimpan lokal khusus Hub bila ada -->
                <section v-if="isHub && savedBookmarks.length > 0" class="space-y-2.5">
                    <div class="flex items-center gap-2">
                        <AppIcon name="bookmark-filled" :size="16" class="text-emerald-brand shrink-0" />
                        <h2 class="text-sm sm:text-base font-bold text-ink-primary">Tersimpan di Perangkat Ini</h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <Link
                            v-for="bm in savedBookmarks"
                            :key="bm.id"
                            :href="bm.url"
                            class="flex items-center justify-between gap-2 bg-white rounded-[var(--radius-md)] px-3.5 py-2.5 border border-black/5 shadow-sm hover:border-emerald-brand/35 min-w-0"
                        >
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-ink-primary truncate">{{ bm.title }}</p>
                                <p v-if="bm.subtitle" class="text-[11px] text-ink-muted truncate">{{ bm.subtitle }}</p>
                            </div>
                            <AppIcon name="chevron-right" :size="15" class="text-ink-muted shrink-0" />
                        </Link>
                    </div>
                </section>

                <!-- Bar filter & pencarian (wrap, bebas horizontal scroll) -->
                <section class="bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3.5 min-w-0">
                    <!-- Tab jenis konten khusus Hub -->
                    <div v-if="isHub" class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter jenis konten">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            role="tab"
                            :aria-selected="activeFilters.tab === tab.key"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                            :class="activeFilters.tab === tab.key
                                ? 'bg-emerald-brand text-warm-white'
                                : 'bg-sage-soft text-emerald-brand hover:bg-emerald-brand/15'"
                            @click="handleTabChange(tab.key)"
                        >
                            {{ tab.label }}
                            <span v-if="tab.count !== null" class="opacity-80 tabular-nums ml-1">{{ tab.count }}</span>
                        </button>
                    </div>

                    <!-- Form cari + dropdown kategori & tag -->
                    <form class="grid grid-cols-1 sm:grid-cols-12 gap-2.5" @submit.prevent="handleSearchSubmit">
                        <div class="sm:col-span-5 min-w-0">
                            <label for="kebaikan-search" class="sr-only">Cari konten</label>
                            <input
                                id="kebaikan-search"
                                v-model="searchInput"
                                type="search"
                                maxlength="100"
                                placeholder="Cari judul, ringkasan, atau perawi..."
                                class="w-full min-w-0 rounded-[var(--radius-md)] border border-black/15 bg-warm-white/60 px-3 py-2 text-xs sm:text-sm text-ink-primary placeholder:text-ink-muted/80 focus:border-emerald-brand focus:outline-none"
                            />
                        </div>

                        <div v-if="categories.length > 0" class="sm:col-span-3 min-w-0">
                            <label for="kebaikan-category" class="sr-only">Filter kategori</label>
                            <select
                                id="kebaikan-category"
                                :value="activeFilters.kategori || ''"
                                class="w-full min-w-0 rounded-[var(--radius-md)] border border-black/15 bg-warm-white/60 px-3 py-2 text-xs sm:text-sm text-ink-primary focus:border-emerald-brand focus:outline-none"
                                @change="handleCategoryChange"
                            >
                                <option value="">Semua Kategori</option>
                                <option v-for="cat in categories" :key="cat.slug" :value="cat.slug">
                                    {{ cat.name }}
                                </option>
                            </select>
                        </div>

                        <div
                            v-if="tags.length > 0 && activeFilters.tab !== 'hadis' && activeFilters.tab !== 'video'"
                            class="sm:col-span-2 min-w-0"
                        >
                            <label for="kebaikan-tag" class="sr-only">Filter tag</label>
                            <select
                                id="kebaikan-tag"
                                :value="activeFilters.tag || ''"
                                class="w-full min-w-0 rounded-[var(--radius-md)] border border-black/15 bg-warm-white/60 px-3 py-2 text-xs sm:text-sm text-ink-primary focus:border-emerald-brand focus:outline-none"
                                @change="handleTagChange"
                            >
                                <option value="">Semua Tag</option>
                                <option v-for="tag in tags" :key="tag.slug" :value="tag.slug">
                                    #{{ tag.name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-center gap-2 sm:col-span-2 min-w-0">
                            <button
                                type="submit"
                                class="flex-1 px-3.5 py-2 rounded-[var(--radius-md)] bg-emerald-brand text-warm-white text-xs sm:text-sm font-semibold hover:bg-teal-brand transition-colors cursor-pointer"
                            >
                                Cari
                            </button>
                            <button
                                v-if="hasActiveFilter"
                                type="button"
                                class="px-3 py-2 rounded-[var(--radius-md)] border border-black/15 text-xs font-semibold text-ink-muted hover:text-emerald-brand hover:border-emerald-brand/40 cursor-pointer"
                                @click="handleResetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Ringkasan jumlah hasil -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                    <p class="tabular-nums">
                        Menampilkan <span class="font-semibold text-ink-primary">{{ itemRows.length }}</span>
                        dari <span class="font-semibold text-ink-primary">{{ metaPage.total }}</span> konten
                    </p>
                </div>

                <!-- Grid kartu konten -->
                <section v-if="itemRows.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 min-w-0">
                    <DakwahContentCard
                        v-for="item in itemRows"
                        :key="`${item.type}-${item.id}`"
                        :item="item"
                    />
                </section>

                <!-- Empty state -->
                <section
                    v-else
                    class="bg-white rounded-[var(--radius-lg)] p-8 border border-black/5 shadow-[var(--shadow-card)] text-center space-y-2.5"
                >
                    <h2 class="text-sm sm:text-base font-bold text-ink-primary">
                        {{ hasActiveFilter ? 'Tidak ada konten yang cocok dengan filter ini' : 'Belum ada konten yang diterbitkan' }}
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-muted max-w-md mx-auto leading-relaxed">
                        {{ hasActiveFilter
                            ? 'Coba ubah kata kunci pencarian, kategori, atau reset filter untuk melihat semua konten tersedia.'
                            : 'Konten berbagi kebaikan akan tampil di sini setelah diterbitkan melalui Panel Admin.' }}
                    </p>
                    <div v-if="hasActiveFilter" class="pt-1">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-full bg-sage-soft text-emerald-brand text-xs font-semibold hover:bg-emerald-brand/15 cursor-pointer"
                            @click="handleResetFilters"
                        >
                            Reset Filter
                        </button>
                    </div>
                </section>

                <!-- Pagination -->
                <nav
                    v-if="metaPage.last_page > 1"
                    aria-label="Navigasi halaman"
                    class="flex flex-wrap items-center justify-center gap-3 pt-2"
                >
                    <button
                        type="button"
                        :disabled="metaPage.current_page <= 1"
                        class="inline-flex items-center gap-1 px-3.5 py-2 rounded-full border border-black/15 bg-white text-xs font-semibold text-ink-primary hover:border-emerald-brand/40 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                        @click="goToPage(metaPage.current_page - 1)"
                    >
                        <AppIcon name="chevron-left" :size="15" />
                        <span>Sebelumnya</span>
                    </button>

                    <span class="text-xs text-ink-muted tabular-nums">
                        Halaman <strong class="text-ink-primary">{{ metaPage.current_page }}</strong> / {{ metaPage.last_page }}
                    </span>

                    <button
                        type="button"
                        :disabled="metaPage.current_page >= metaPage.last_page"
                        class="inline-flex items-center gap-1 px-3.5 py-2 rounded-full border border-black/15 bg-white text-xs font-semibold text-ink-primary hover:border-emerald-brand/40 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                        @click="goToPage(metaPage.current_page + 1)"
                    >
                        <span>Berikutnya</span>
                        <AppIcon name="chevron-right" :size="15" />
                    </button>
                </nav>
            </div>
        </div>
    </PublicLayout>
</template>
