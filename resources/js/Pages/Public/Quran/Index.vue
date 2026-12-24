<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { getAllBookmarks, getLastRead, removeBookmarkById } from '@/Services/indexeddb/quranStorage';
import { isIndexedDbSupported } from '@/Services/indexeddb/db';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    catalog: { type: Object, default: null },
    initialQuery: { type: String, default: '' },
    error: { type: Object, default: null },
    meta: { type: Object, required: true },
});

const query = ref(props.initialQuery || '');
const placeFilter = ref('all'); // 'all' | 'Mekah' | 'Madinah'
const lastRead = ref(null);
const bookmarks = ref([]);
const showBookmarks = ref(false);
const localStorageError = ref(null);
const localSupported = ref(true);
const isReloading = ref(false);

const surahs = computed(() => (Array.isArray(props.catalog?.surahs) ? props.catalog.surahs : []));

const revelationCounts = computed(() => {
    const counts = { Mekah: 0, Madinah: 0 };
    for (const s of surahs.value) {
        if (s.revelation_place === 'Mekah') counts.Mekah += 1;
        else if (s.revelation_place === 'Madinah') counts.Madinah += 1;
    }
    return counts;
});

const filteredSurahs = computed(() => {
    const q = query.value.trim().toLowerCase();
    const numericQ = /^\d+$/.test(q) ? Number(q) : null;

    return surahs.value.filter((s) => {
        if (placeFilter.value !== 'all' && s.revelation_place !== placeFilter.value) {
            return false;
        }
        if (!q) return true;
        if (numericQ !== null && Number(s.number) === numericQ) return true;

        const haystack = [s.latin_name, s.slug, s.meaning_id, s.revelation_place]
            .map((v) => String(v || '').toLowerCase())
            .join(' ');
        return haystack.includes(q) || String(s.arabic_name || '').includes(query.value.trim());
    });
});

function formatNumber(val) {
    const n = Number(val);
    return Number.isFinite(n) ? new Intl.NumberFormat('id-ID').format(n) : '0';
}

function getLastReadHref(item) {
    if (!item?.surah_slug) return '/quran';
    const ayah = Number(item.ayah_number);
    return ayah > 0 ? `/quran/surah/${item.surah_slug}?ayat=${ayah}` : `/quran/surah/${item.surah_slug}`;
}

function getBookmarkHref(item) {
    if (!item?.surah_slug) return '/quran';
    const ayah = Number(item.ayah_number);
    return item.target_type === 'ayah' && ayah > 0
        ? `/quran/surah/${item.surah_slug}?ayat=${ayah}`
        : `/quran/surah/${item.surah_slug}`;
}

function syncQueryUrl(val) {
    if (typeof window === 'undefined') return;
    const url = new URL(window.location.href);
    const trimmed = val.trim();
    if (trimmed) {
        url.searchParams.set('q', trimmed.slice(0, 80));
    } else {
        url.searchParams.delete('q');
    }
    // Gunakan replaceState agar tombol Back browser tidak penuh riwayat ketikan.
    window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
}

let syncTimer = null;
watch(query, (val) => {
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => syncQueryUrl(val), 250);
});

async function loadLocalData() {
    localSupported.value = isIndexedDbSupported();
    if (!localSupported.value) return;

    try {
        const [lr, bms] = await Promise.all([getLastRead(), getAllBookmarks()]);
        lastRead.value = lr;
        bookmarks.value = bms;
        localStorageError.value = null;
    } catch (err) {
        localStorageError.value = err?.message || 'Data yang tersimpan di browser belum dapat dibaca.';
    }
}

async function handleDeleteBookmark(id) {
    try {
        await removeBookmarkById(id);
        bookmarks.value = bookmarks.value.filter((item) => item.id !== id);
        localStorageError.value = null;
    } catch (err) {
        localStorageError.value = err?.message || 'Bookmark belum berhasil dihapus. Silakan coba lagi.';
    }
}

function reloadCatalog() {
    isReloading.value = true;
    router.reload({
        only: ['catalog', 'error'],
        onFinish: () => {
            isReloading.value = false;
        },
    });
}

onMounted(() => {
    loadLocalData();
});
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta v-if="meta.description" name="description" :content="meta.description" />
        <link v-if="meta.canonical" rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout transition-name="nurtala-reader">
        <section class="bg-[#075B48] text-[#F8F8F3] pt-5 pb-12 px-4 lg:px-6">
            <div class="mx-auto max-w-[1100px] space-y-4">
                <Link :href="ROUTES.home" class="inline-flex items-center gap-2 lg:hidden">
                    <img src="/favicon.svg" alt="" class="w-7 h-7 rounded-lg ring-1 ring-white/25 shrink-0" />
                    <span class="text-xs font-extrabold tracking-[0.12em] text-[#F8F8F3]">NURTALA</span>
                </Link>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <!-- <p class="text-[11px] uppercase tracking-wider text-[#D6AD55] font-semibold">Pilar 1</p> -->
                        <h1 class="text-xl sm:text-2xl font-bold leading-tight">Al-Qur'an</h1>
                        <p v-if="catalog" class="text-xs sm:text-sm text-[#F8F8F3]/80 mt-0.5 tabular-nums">
                            {{ formatNumber(catalog.total_surahs) }} Surat · {{ formatNumber(catalog.total_ayahs) }} Ayat
                        </p>
                    </div>

                    <button
                        v-if="localSupported && bookmarks.length > 0"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white/10 hover:bg-white/15 text-xs font-semibold border border-white/15 whitespace-nowrap"
                        :aria-expanded="showBookmarks"
                        @click="showBookmarks = !showBookmarks"
                    >
                        <AppIcon name="bookmark-filled" :size="14" class="text-[#D6AD55]" />
                        Bookmark ({{ bookmarks.length }})
                    </button>
                </div>

                <div class="relative max-w-[600px]">
                    <label for="quran-search-input" class="sr-only">Cari surat berdasarkan nomor, nama, atau arti</label>
                    <AppIcon
                        name="search"
                        :size="18"
                        class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#55645C] pointer-events-none"
                    />
                    <input
                        id="quran-search-input"
                        v-model="query"
                        type="search"
                        placeholder="Cari surat (mis. Yasin, Al-Kahfi, 36)…"
                        class="w-full min-w-0 rounded-full bg-white text-[#25312B] placeholder:text-[#55645C] pl-10 pr-9 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-[#D6AD55]"
                    />
                    <button
                        v-if="query"
                        type="button"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full text-[#55645C] hover:bg-[#E7EFE9] grid place-items-center"
                        aria-label="Hapus kata kunci pencarian"
                        @click="query = ''"
                    >
                        <AppIcon name="close" :size="14" />
                    </button>
                </div>
            </div>
        </section>

        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-5 pb-10">
            <div class="mx-auto max-w-[1100px] space-y-4">
                <p
                    v-if="localStorageError"
                    role="status"
                    class="rounded-[1rem] bg-[#FDF3DC] text-[#7A5812] border border-[#D6AD55]/40 px-4 py-2.5 text-xs"
                >
                    {{ localStorageError }}
                </p>

                <!-- Ringkasan lokal: Terakhir Dibaca -->
                <Link
                    v-if="lastRead"
                    :href="getLastReadHref(lastRead)"
                    class="interactive-card flex items-center justify-between gap-3 rounded-[1.25rem] bg-[#142E2A] text-[#F8F8F3] p-4 shadow-[var(--shadow-card)]"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-full bg-[#075B48] text-[#D6AD55] grid place-items-center shrink-0">
                            <AppIcon name="book" :size="18" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] uppercase tracking-wider text-[#D6AD55] font-semibold">
                                Terakhir Dibaca
                            </p>
                            <p class="text-sm font-bold truncate">
                                {{ lastRead.surah_name }}
                                <span v-if="lastRead.ayah_number > 0">· Ayat {{ lastRead.ayah_number }}</span>
                            </p>
                        </div>
                    </div>
                    <AppIcon name="chevron-right" :size="18" class="text-[#D6AD55] shrink-0" />
                </Link>

                <!-- Panel Bookmark Tersimpan -->
                <section
                    v-if="showBookmarks && bookmarks.length > 0"
                    aria-label="Daftar bookmark tersimpan di perangkat ini"
                    class="rounded-[1.25rem] bg-white p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-[#075B48]">Bookmark Tersimpan</h2>
                        <button
                            type="button"
                            class="text-xs font-semibold text-[#55645C] hover:text-[#142E2A]"
                            @click="showBookmarks = false"
                        >
                            Tutup
                        </button>
                    </div>

                    <ul class="divide-y divide-black/6">
                        <li
                            v-for="bm in bookmarks"
                            :key="bm.id"
                            class="py-2.5 flex items-center justify-between gap-3"
                        >
                            <Link :href="getBookmarkHref(bm)" class="min-w-0 flex-1 group">
                                <p class="text-sm font-semibold text-[#25312B] group-hover:text-[#075B48] truncate">
                                    {{ bm.surah_name }}
                                    <span v-if="bm.target_type === 'ayah' && bm.ayah_number > 0">
                                        · Ayat {{ bm.ayah_number }}
                                    </span>
                                    <span v-else class="text-xs font-normal text-[#55645C]">· Surat</span>
                                </p>
                            </Link>
                            <button
                                type="button"
                                class="w-8 h-8 rounded-full text-[#55645C] hover:bg-[#FDECEC] hover:text-[#9B1C1C] grid place-items-center shrink-0"
                                :aria-label="`Hapus bookmark ${bm.surah_name}`"
                                @click="handleDeleteBookmark(bm.id)"
                            >
                                <AppIcon name="trash" :size="15" />
                            </button>
                        </li>
                    </ul>
                </section>

                <!-- Error state dari backend -->
                <div
                    v-if="error"
                    role="alert"
                    class="rounded-[1.375rem] bg-white p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                >
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-full bg-[#FDECEC] text-[#9B1C1C] grid place-items-center shrink-0">
                            <AppIcon name="alert" :size="18" />
                        </span>
                        <div class="min-w-0 space-y-1">
                            <h2 class="text-sm font-bold text-[#142E2A]">Daftar Surat Belum Dapat Dimuat</h2>
                            <p class="text-sm text-[#55645C]">{{ error.message }}</p>
                            <p v-if="error.retry_after_seconds" class="text-xs text-[#7A5812]">
                                Silakan coba lagi setelah sekitar {{ error.retry_after_seconds }} detik.
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="error.retryable"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#075B48] text-[#F8F8F3] text-xs font-semibold disabled:opacity-50"
                        :disabled="isReloading"
                        @click="reloadCatalog"
                    >
                        <AppIcon name="refresh" :size="14" />
                        {{ isReloading ? 'Memuat ulang…' : 'Coba Lagi' }}
                    </button>
                </div>

                <!-- Katalog 114 Surat -->
                <template v-else-if="catalog">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter tempat turun surat">
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors whitespace-nowrap"
                                :class="
                                    placeFilter === 'all'
                                        ? 'bg-[#075B48] text-[#F8F8F3]'
                                        : 'bg-white text-[#55645C] border border-black/8 hover:text-[#075B48]'
                                "
                                @click="placeFilter = 'all'"
                            >
                                Semua ({{ surahs.length }})
                            </button>
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors whitespace-nowrap"
                                :class="
                                    placeFilter === 'Mekah'
                                        ? 'bg-[#075B48] text-[#F8F8F3]'
                                        : 'bg-white text-[#55645C] border border-black/8 hover:text-[#075B48]'
                                "
                                @click="placeFilter = 'Mekah'"
                            >
                                Mekah ({{ revelationCounts.Mekah }})
                            </button>
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors whitespace-nowrap"
                                :class="
                                    placeFilter === 'Madinah'
                                        ? 'bg-[#075B48] text-[#F8F8F3]'
                                        : 'bg-white text-[#55645C] border border-black/8 hover:text-[#075B48]'
                                "
                                @click="placeFilter = 'Madinah'"
                            >
                                Madinah ({{ revelationCounts.Madinah }})
                            </button>
                        </div>

                        <p class="text-xs text-[#55645C] tabular-nums">
                            Menampilkan {{ filteredSurahs.length }} surat
                        </p>
                    </div>

                    <div
                        v-if="filteredSurahs.length === 0"
                        class="rounded-[1.375rem] bg-white p-6 text-center border border-black/5 shadow-[var(--shadow-card)] space-y-2"
                    >
                        <p class="text-sm font-semibold text-[#142E2A]">Surat tidak ditemukan</p>
                        <p class="text-xs text-[#55645C]">
                            Pencarian saat ini hanya mencakup metadata surat (nomor, nama, dan arti). Coba kata kunci lain.
                        </p>
                        <button
                            type="button"
                            class="mt-2 inline-flex px-3.5 py-1.5 rounded-full bg-[#E7EFE9] text-[#075B48] text-xs font-semibold"
                            @click="query = ''; placeFilter = 'all'"
                        >
                            Reset Pencarian
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <Link
                            v-for="surah in filteredSurahs"
                            :key="surah.number"
                            :href="`/quran/surah/${surah.slug}`"
                            class="interactive-card nurtala-card flex items-center justify-between gap-3 rounded-[1.125rem] bg-white p-3.5 border border-black/5 shadow-[var(--shadow-card)]"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="w-10 h-10 rounded-[0.75rem] bg-[#E7EFE9] text-[#075B48] font-bold text-xs grid place-items-center shrink-0 tabular-nums"
                                >
                                    {{ surah.number }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#142E2A] truncate">{{ surah.latin_name }}</p>
                                    <p class="text-[11px] text-[#55645C] truncate">
                                        {{ surah.meaning_id }} · {{ surah.ayah_count }} ayat
                                    </p>
                                    <p class="text-[10px] text-[#075B48]/80 font-medium mt-0.5">
                                        {{ surah.revelation_place }}
                                    </p>
                                </div>
                            </div>

                            <p
                                class="text-lg sm:text-xl text-[#075B48] shrink-0 text-right leading-normal"
                                style="font-family: var(--font-arabic);"
                                dir="rtl"
                                lang="ar"
                            >
                                {{ surah.arabic_name }}
                            </p>
                        </Link>
                    </div>

                    <footer class="pt-4 space-y-1.5 text-center text-[11px] text-[#55645C]">
                        <p>
                            Bookmark dan terakhir dibaca tersimpan di browser perangkat ini saja (tidak otomatis berpindah ke perangkat lain) dan dapat terhapus bila data browser dibersihkan.
                        </p>
                        <p v-if="catalog.source?.attribution?.name">
                            Sumber data:
                            <a
                                v-if="catalog.source.attribution.url"
                                :href="catalog.source.attribution.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="underline font-medium text-[#075B48]"
                            >
                                {{ catalog.source.attribution.name }}
                            </a>
                            <span v-else>{{ catalog.source.attribution.name }}</span>
                            <span v-if="catalog.features?.offline_allowed === false">
                                · Memerlukan koneksi internet (offline penuh belum diaktifkan).
                            </span>
                        </p>
                    </footer>
                </template>
            </div>
        </div>
    </PublicLayout>
</template>