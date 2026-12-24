<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { WORSHIP_ENDPOINTS, fetchWorshipData, formatRetrievedAt } from '@/Services/worship/worshipUtils';

const props = defineProps({
    isOnline: { type: Boolean, default: true },
});

const PAGE_SIZE = 12;
const INITIAL_GROUP_LIMIT = 7;

const loading = ref(false);
const errorState = ref(null);
const retryCountdown = ref(0);
const sourceMeta = ref(null);
const allDuas = ref([]);
const groups = ref([]);

const searchQuery = ref('');
const selectedGroup = ref('');
const showAllGroups = ref(false);
const selectedDuaId = ref(null); // null = mode daftar (seperti Quran/Index), angka = mode baca (seperti Quran/Show)
const currentPage = ref(1);

const copyFeedbackId = ref(null);
let copyTimer = null;
let abortController = null;
let retryTimer = null;

const groupCounts = computed(() => {
    const map = {};
    for (const item of allDuas.value) {
        const key = item.group || 'Lainnya';
        map[key] = (map[key] || 0) + 1;
    }
    return map;
});

const visibleGroups = computed(() => {
    if (showAllGroups.value || groups.value.length <= INITIAL_GROUP_LIMIT) {
        return groups.value;
    }
    const base = groups.value.slice(0, INITIAL_GROUP_LIMIT);
    if (selectedGroup.value && !base.includes(selectedGroup.value)) {
        return [selectedGroup.value, ...base.slice(0, INITIAL_GROUP_LIMIT - 1)];
    }
    return base;
});

const hiddenGroupCount = computed(() => Math.max(0, groups.value.length - visibleGroups.value.length));

const filteredDuas = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    const group = selectedGroup.value;

    return allDuas.value.filter((item) => {
        if (group && item.group !== group) {
            return false;
        }
        if (!query) return true;

        const haystacks = [
            item.title,
            item.group,
            item.arabic_text,
            item.transliteration || '',
            item.translation_id || '',
            Array.isArray(item.tags) ? item.tags.join(' ') : '',
        ];

        return haystacks.some((text) => typeof text === 'string' && text.toLowerCase().includes(query));
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredDuas.value.length / PAGE_SIZE)));

const paginatedDuas = computed(() => {
    const safePage = Math.min(currentPage.value, totalPages.value);
    const start = (safePage - 1) * PAGE_SIZE;
    return filteredDuas.value.slice(start, start + PAGE_SIZE);
});

const activeDua = computed(() => {
    if (selectedDuaId.value === null) return null;
    return allDuas.value.find((item) => item.id === selectedDuaId.value) || null;
});

const activeFilteredIndex = computed(() => {
    if (!activeDua.value) return -1;
    return filteredDuas.value.findIndex((item) => item.id === activeDua.value.id);
});

const prevDua = computed(() => {
    const idx = activeFilteredIndex.value;
    if (idx <= 0) return null;
    return filteredDuas.value[idx - 1] || null;
});

const nextDua = computed(() => {
    const idx = activeFilteredIndex.value;
    if (idx === -1 || idx >= filteredDuas.value.length - 1) return null;
    return filteredDuas.value[idx + 1] || null;
});

const formattedRetrieved = computed(() => formatRetrievedAt(sourceMeta.value?.retrieved_at));

function readInitialDuaQuery() {
    if (typeof window === 'undefined') return null;
    const raw = new URLSearchParams(window.location.search).get('doa');
    if (!raw || !/^\d+$/.test(raw)) return null;
    return Number.parseInt(raw, 10);
}

function syncDuaQuery(id) {
    if (typeof window === 'undefined') return;
    const url = new URL(window.location.href);
    if (id === null) {
        url.searchParams.delete('doa');
    } else {
        url.searchParams.set('doa', String(id));
    }
    window.history.replaceState(window.history.state, '', url.toString());
}

function startRetryCountdown(seconds) {
    clearInterval(retryTimer);
    retryCountdown.value = seconds;
    retryTimer = setInterval(() => {
        retryCountdown.value -= 1;
        if (retryCountdown.value <= 0) {
            clearInterval(retryTimer);
            retryTimer = null;
        }
    }, 1000);
}

async function loadDuas() {
    if (!props.isOnline) {
        if (allDuas.value.length === 0) {
            errorState.value = {
                message: 'Anda sedang offline. Sambungkan internet untuk memuat kumpulan doa harian.',
                retryable: true,
            };
        }
        return;
    }

    abortController?.abort();
    abortController = new AbortController();
    loading.value = true;
    errorState.value = null;

    const result = await fetchWorshipData(WORSHIP_ENDPOINTS.duas, {}, { signal: abortController.signal });

    if (result.aborted) return;
    loading.value = false;

    if (!result.ok) {
        errorState.value = result.error;
        if (result.error?.retryAfterSeconds) {
            startRetryCountdown(result.error.retryAfterSeconds);
        }
        return;
    }

    const items = Array.isArray(result.data?.items) ? result.data.items : [];
    const groupList = Array.isArray(result.data?.groups) ? result.data.groups : [];

    allDuas.value = items;
    groups.value = groupList;
    sourceMeta.value = result.data?.source || null;

    const initialId = readInitialDuaQuery();
    if (initialId !== null && items.some((d) => d.id === initialId)) {
        selectedDuaId.value = initialId;
    }
}

function selectGroupChip(grp) {
    selectedGroup.value = selectedGroup.value === grp ? '' : grp;
}

function openDua(item) {
    selectedDuaId.value = item.id;
    syncDuaQuery(item.id);

    if (typeof document !== 'undefined') {
        const el = document.getElementById('doa-harian');
        el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function backToList() {
    selectedDuaId.value = null;
    syncDuaQuery(null);
}

function goToPage(pageNum) {
    const safe = Math.min(Math.max(1, pageNum), totalPages.value);
    currentPage.value = safe;
    if (typeof document !== 'undefined') {
        const el = document.getElementById('doa-list-top');
        el?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

async function copyDua(dua) {
    if (!dua || typeof navigator === 'undefined' || !navigator.clipboard?.writeText) {
        return;
    }

    const parts = [dua.title, '', dua.arabic_text];
    if (dua.transliteration) parts.push('', dua.transliteration);
    if (dua.translation_id) parts.push('', dua.translation_id);
    if (dua.about) parts.push('', `Rujukan: ${dua.about}`);

    try {
        await navigator.clipboard.writeText(parts.join('\n'));
        copyFeedbackId.value = dua.id;
        clearTimeout(copyTimer);
        copyTimer = setTimeout(() => {
            copyFeedbackId.value = null;
        }, 2000);
    } catch {
        // Clipboard ditolak browser — abaikan diam-diam agar tidak memecah UI
    }
}

function resetFilters() {
    searchQuery.value = '';
    selectedGroup.value = '';
    currentPage.value = 1;
}

watch([searchQuery, selectedGroup], () => {
    currentPage.value = 1;
});

watch(
    () => props.isOnline,
    (online) => {
        if (online && allDuas.value.length === 0 && !loading.value) {
            loadDuas();
        }
    },
);

onMounted(() => {
    loadDuas();
});

onUnmounted(() => {
    abortController?.abort();
    clearInterval(retryTimer);
    clearTimeout(copyTimer);
});
</script>

<template>
    <section
        id="doa-harian"
        class="reveal-item nurtala-card overflow-hidden rounded-[var(--radius-lg)] border border-black/5 bg-white shadow-[var(--shadow-card)] min-w-0"
        style="--reveal-delay: 80ms"
        aria-labelledby="doa-heading"
    >
        <!-- Header Bernuansa Al-Qur'an Digital -->
        <div class="relative overflow-hidden bg-gradient-to-br from-[#075B48] via-[#087E78] to-[#142E2A] px-4 py-5 text-[#F8F8F3] sm:px-6">
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-[#D6AD55]/15 blur-2xl" aria-hidden="true" />
            <div class="pointer-events-none absolute -bottom-10 left-8 h-24 w-24 rounded-full bg-white/10 blur-xl" aria-hidden="true" />

            <div class="relative flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="worship-float flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-[#D6AD55] ring-1 ring-white/20 backdrop-blur-sm">
                        <AppIcon name="pray" :size="22" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#D6AD55]">
                            Kumpulan Doa
                        </p>
                        <h2 id="doa-heading" class="text-lg font-bold leading-tight text-white sm:text-xl">
                            Doa Harian
                        </h2>
                        <p class="mt-0.5 text-xs text-[#F8F8F3]/80">
                            <template v-if="allDuas.length > 0">
                                {{ filteredDuas.length }} doa · {{ groups.length }} kategori
                            </template>
                            <template v-else>
                                Cari, pilih kategori, dan baca dengan nyaman
                            </template>
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="group inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[11px] font-semibold text-[#F8F8F3] ring-1 ring-white/20 transition-colors hover:bg-white/25 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                    :disabled="loading || retryCountdown > 0"
                    :aria-label="loading ? 'Sedang memuat doa' : 'Muat ulang daftar doa'"
                    @click="loadDuas"
                >
                    <AppIcon
                        name="refresh"
                        :size="13"
                        :class="loading ? 'animate-spin' : 'worship-spin-once'"
                    />
                    <span>{{ loading ? 'Memuat...' : retryCountdown > 0 ? `${retryCountdown}d` : 'Segarkan' }}</span>
                </button>
            </div>

            <!-- Kolom Pencarian Bulat Gaya Quran/Index.vue -->
            <div v-if="allDuas.length > 0 && !activeDua" class="relative mt-4 min-w-0">
                <label for="dua-search-input" class="sr-only">Cari doa</label>
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#55645C]">
                    <AppIcon name="search" :size="17" />
                </span>
                <input
                    id="dua-search-input"
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari doa (mis. tidur, makan, perjalanan, perlindungan)…"
                    class="w-full min-w-0 rounded-full bg-white py-2.5 pl-10 pr-10 text-xs text-[#25312B] shadow-sm placeholder:text-[#55645C]/80 focus:outline-none focus:ring-2 focus:ring-[#D6AD55] sm:text-sm"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    aria-label="Hapus pencarian"
                    class="absolute right-2.5 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full text-[#55645C] hover:bg-[#E7EFE9] hover:text-[#075B48] cursor-pointer"
                    @click="searchQuery = ''"
                >
                    <AppIcon name="close" :size="15" />
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="space-y-4 p-4 sm:p-5 min-w-0">
            <!-- State Loading Skeleton -->
            <div v-if="loading && allDuas.length === 0" class="space-y-3" aria-live="polite">
                <div class="flex flex-wrap gap-2">
                    <div v-for="n in 4" :key="n" class="skeleton h-7 w-24 rounded-full" />
                </div>
                <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                    <div v-for="n in 6" :key="n" class="skeleton h-[76px] rounded-[var(--radius-md)]" />
                </div>
            </div>

            <!-- State Error Tanpa Data -->
            <div
                v-else-if="errorState && allDuas.length === 0"
                class="rounded-[var(--radius-md)] bg-[#FDECEC] p-4 text-xs text-[#9B1C1C] space-y-2.5"
                role="alert"
            >
                <p class="leading-relaxed">{{ errorState.message }}</p>
                <button
                    v-if="errorState.retryable"
                    type="button"
                    :disabled="retryCountdown > 0"
                    class="inline-flex items-center gap-1.5 rounded-full border border-[#9B1C1C]/20 bg-white px-3.5 py-1.5 font-semibold text-[#9B1C1C] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                    @click="loadDuas"
                >
                    <AppIcon name="refresh" :size="14" />
                    {{ retryCountdown > 0 ? `Coba lagi dalam ${retryCountdown} detik` : 'Coba Lagi' }}
                </button>
            </div>

            <!-- Konten Utama -->
            <template v-else-if="allDuas.length > 0">
                <p
                    v-if="errorState"
                    class="rounded-[var(--radius-sm)] bg-[#FDF3DC] px-3 py-2 text-[11px] text-[#7A5812]"
                    role="status"
                >
                    {{ errorState.message }} Menampilkan daftar yang sudah termuat di halaman ini.
                </p>

                <Transition name="worship-view" mode="out-in">
                    <!-- MODE BACA DOA (Ala Quran/Show.vue) -->
                    <div v-if="activeDua" :key="`detail-${activeDua.id}`" class="space-y-4 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#E7EFE9] px-3.5 py-1.5 text-xs font-semibold text-[#075B48] transition-colors hover:bg-[#075B48] hover:text-white cursor-pointer"
                                @click="backToList"
                            >
                                <AppIcon name="arrow-left" :size="15" />
                                <span>Daftar Doa</span>
                            </button>

                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border border-black/10 bg-[#F8F8F3] px-3 py-1.5 text-xs font-semibold text-[#25312B] transition-colors hover:border-[#075B48]/30 hover:bg-[#E7EFE9] cursor-pointer"
                                @click="copyDua(activeDua)"
                            >
                                <AppIcon :name="copyFeedbackId === activeDua.id ? 'check' : 'copy'" :size="14" :class="copyFeedbackId === activeDua.id ? 'text-[#075B48]' : ''" />
                                <span>{{ copyFeedbackId === activeDua.id ? 'Tersalin' : 'Salin Doa' }}</span>
                            </button>
                        </div>

                        <article class="space-y-4 rounded-[var(--radius-lg)] border border-[#075B48]/12 bg-[#F8F8F3] p-4 sm:p-5 min-w-0">
                            <!-- Identitas Doa -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#075B48] text-xs font-bold tabular-nums text-[#D6AD55]">
                                        {{ activeDua.id }}
                                    </span>
                                    <span class="inline-block max-w-full break-words rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-[#075B48] ring-1 ring-[#075B48]/15">
                                        {{ activeDua.group }}
                                    </span>
                                </div>
                                <span v-if="activeFilteredIndex !== -1" class="text-[11px] font-medium tabular-nums text-[#55645C]">
                                    {{ activeFilteredIndex + 1 }} / {{ filteredDuas.length }}
                                </span>
                            </div>

                            <h3 class="text-base font-bold leading-snug text-[#142E2A] sm:text-lg">
                                {{ activeDua.title }}
                            </h3>

                            <!-- Teks Arab RTL Verbatim (tanpa transformasi string) -->
                            <div class="rounded-[var(--radius-md)] border border-black/5 bg-white px-4 py-5 shadow-xs">
                                <p
                                    class="arabic-text text-2xl text-[#142E2A] sm:text-[1.75rem]"
                                    dir="rtl"
                                    lang="ar"
                                >{{ activeDua.arabic_text }}</p>
                            </div>

                            <p
                                v-if="activeDua.transliteration"
                                class="text-xs italic leading-relaxed text-[#075B48] sm:text-sm"
                            >{{ activeDua.transliteration }}</p>

                            <div v-if="activeDua.translation_id" class="space-y-1">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-[#55645C]">Artinya</p>
                                <p class="text-sm leading-relaxed text-[#25312B]">{{ activeDua.translation_id }}</p>
                            </div>

                            <div
                                v-if="activeDua.about"
                                class="space-y-1.5 rounded-[var(--radius-md)] border border-[#075B48]/10 bg-white px-3.5 py-3"
                            >
                                <p class="flex items-center gap-1.5 text-[11px] font-semibold text-[#075B48]">
                                    <AppIcon name="info" :size="14" />
                                    <span>Keterangan &amp; Rujukan</span>
                                </p>
                                <p class="whitespace-pre-line text-xs leading-relaxed text-[#55645C]">{{ activeDua.about }}</p>
                            </div>

                            <div v-if="Array.isArray(activeDua.tags) && activeDua.tags.length > 0" class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="tag in activeDua.tags"
                                    :key="tag"
                                    class="inline-flex items-center gap-1 rounded-full border border-black/8 bg-white px-2.5 py-0.5 text-[10px] font-medium text-[#55645C]"
                                >
                                    <AppIcon name="tag" :size="10" />
                                    {{ tag }}
                                </span>
                            </div>
                        </article>

                        <!-- Navigasi Sebelumnya / Berikutnya Gaya Quran/Show.vue -->
                        <nav aria-label="Navigasi antar doa" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <button
                                v-if="prevDua"
                                type="button"
                                class="worship-hover-card flex min-w-0 items-center gap-2.5 rounded-[var(--radius-md)] border border-black/10 bg-white px-3.5 py-3 text-left cursor-pointer"
                                @click="openDua(prevDua)"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#E7EFE9] text-[#075B48]">
                                    <AppIcon name="chevron-left" :size="16" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-[#55645C]">Sebelumnya</span>
                                    <span class="block truncate text-xs font-bold text-[#142E2A]">{{ prevDua.title }}</span>
                                </span>
                            </button>
                            <div v-else class="hidden sm:block" />

                            <button
                                v-if="nextDua"
                                type="button"
                                class="worship-hover-card flex min-w-0 items-center justify-end gap-2.5 rounded-[var(--radius-md)] bg-[#142E2A] px-3.5 py-3 text-right text-[#F8F8F3] cursor-pointer"
                                @click="openDua(nextDua)"
                            >
                                <span class="min-w-0">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-[#D6AD55]">Berikutnya</span>
                                    <span class="block truncate text-xs font-bold text-white">{{ nextDua.title }}</span>
                                </span>
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-[#D6AD55]">
                                    <AppIcon name="chevron-right" :size="16" />
                                </span>
                            </button>
                        </nav>
                    </div>

                    <!-- MODE DAFTAR DOA (Ala Quran/Index.vue — Tanpa Dropdown) -->
                    <div v-else key="dua-list" id="dua-list-top" class="space-y-4 min-w-0">
                        <!-- Chip Kategori (flex-wrap, bebas horizontal scroll) -->
                        <div class="space-y-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter kategori doa">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-[11px] font-semibold transition-all cursor-pointer"
                                    :class="
                                        selectedGroup === ''
                                            ? 'bg-[#075B48] text-white shadow-xs'
                                            : 'bg-[#E7EFE9]/80 text-[#25312B] hover:bg-[#E7EFE9]'
                                    "
                                    :aria-pressed="selectedGroup === ''"
                                    @click="selectedGroup = ''"
                                >
                                    <span>Semua</span>
                                    <span
                                        class="tabular-nums text-[10px]"
                                        :class="selectedGroup === '' ? 'text-[#D6AD55]' : 'text-[#55645C]'"
                                    >{{ allDuas.length }}</span>
                                </button>

                                <button
                                    v-for="grp in visibleGroups"
                                    :key="grp"
                                    type="button"
                                    class="inline-flex max-w-full items-center gap-1 rounded-full px-3 py-1.5 text-left text-[11px] font-semibold transition-all cursor-pointer break-words"
                                    :class="
                                        selectedGroup === grp
                                            ? 'bg-[#075B48] text-white shadow-xs'
                                            : 'bg-[#F8F8F3] text-[#25312B] ring-1 ring-black/8 hover:bg-[#E7EFE9]'
                                    "
                                    :aria-pressed="selectedGroup === grp"
                                    @click="selectGroupChip(grp)"
                                >
                                    <span class="break-words">{{ grp }}</span>
                                    <span
                                        v-if="groupCounts[grp]"
                                        class="shrink-0 tabular-nums text-[10px]"
                                        :class="selectedGroup === grp ? 'text-[#D6AD55]' : 'text-[#55645C]'"
                                    >{{ groupCounts[grp] }}</span>
                                </button>

                                <button
                                    v-if="groups.length > INITIAL_GROUP_LIMIT"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-full border border-dashed border-[#075B48]/40 bg-white px-3 py-1.5 text-[11px] font-semibold text-[#075B48] transition-colors hover:bg-[#E7EFE9]/70 cursor-pointer"
                                    @click="showAllGroups = !showAllGroups"
                                >
                                    <AppIcon :name="showAllGroups ? 'chevron-up' : 'plus'" :size="12" />
                                    <span>{{ showAllGroups ? 'Ringkas' : `Kategori lainnya (+${hiddenGroupCount})` }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Kosong karena filter -->
                        <div
                            v-if="filteredDuas.length === 0"
                            class="space-y-2.5 rounded-[var(--radius-md)] bg-[#F8F8F3] p-6 text-center"
                        >
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#E7EFE9] text-[#075B48]">
                                <AppIcon name="search" :size="20" />
                            </span>
                            <p class="text-xs font-medium text-[#55645C]">
                                Tidak ada doa yang cocok dengan kata kunci atau kategori yang dipilih.
                            </p>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#075B48] px-4 py-1.5 text-xs font-semibold text-white cursor-pointer"
                                @click="resetFilters"
                            >
                                Atur ulang filter
                            </button>
                        </div>

                        <!-- Grid Kartu Daftar Doa (Persis nuansa 114 Surat di Al-Qur'an) -->
                        <template v-else>
                            <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                                <button
                                    v-for="(item, idx) in paginatedDuas"
                                    :key="item.id"
                                    type="button"
                                    class="worship-hover-card worship-stagger-item group flex w-full min-w-0 items-center gap-3 rounded-[var(--radius-md)] border border-black/8 bg-white p-3.5 text-left hover:border-[#075B48]/35 hover:bg-[#F8F8F3] cursor-pointer"
                                    :style="{ '--worship-delay': `${Math.min(idx * 30, 270)}ms` }"
                                    @click="openDua(item)"
                                >
                                    <!-- Badge Nomor Doa -->
                                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center">
                                        <span
                                            class="absolute inset-0 rotate-45 rounded-lg bg-[#E7EFE9] ring-1 ring-[#075B48]/15 transition-colors group-hover:bg-[#075B48]"
                                            aria-hidden="true"
                                        />
                                        <span class="relative text-xs font-bold tabular-nums text-[#075B48] transition-colors group-hover:text-[#D6AD55]">
                                            {{ item.id }}
                                        </span>
                                    </span>

                                    <!-- Judul & Ringkasan -->
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <p class="text-sm font-bold leading-snug text-[#142E2A] group-hover:text-[#075B48] break-words">
                                            {{ item.title }}
                                        </p>
                                        <p class="truncate text-[11px] font-medium text-[#087E78]">
                                            {{ item.group }}
                                        </p>
                                        <p
                                            v-if="item.translation_id"
                                            class="line-clamp-1 text-[11px] text-[#55645C]"
                                        >
                                            {{ item.translation_id }}
                                        </p>
                                    </div>

                                    <!-- Aksi Buka -->
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#F8F8F3] text-[#55645C] transition-all group-hover:translate-x-0.5 group-hover:bg-[#075B48] group-hover:text-[#D6AD55]">
                                        <AppIcon name="chevron-right" :size="15" />
                                    </span>
                                </button>
                            </div>

                            <!-- Paginasi -->
                            <div
                                v-if="totalPages > 1"
                                class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-black/5"
                            >
                                <button
                                    type="button"
                                    :disabled="currentPage <= 1"
                                    class="inline-flex items-center gap-1 rounded-full bg-[#E7EFE9] px-3.5 py-1.5 text-xs font-semibold text-[#075B48] transition-colors hover:bg-[#075B48] hover:text-white disabled:cursor-not-allowed disabled:opacity-40 cursor-pointer"
                                    @click="goToPage(currentPage - 1)"
                                >
                                    <AppIcon name="chevron-left" :size="14" />
                                    <span>Sebelumnya</span>
                                </button>

                                <span class="text-xs font-medium tabular-nums text-[#55645C]">
                                    Halaman {{ currentPage }} / {{ totalPages }}
                                </span>

                                <button
                                    type="button"
                                    :disabled="currentPage >= totalPages"
                                    class="inline-flex items-center gap-1 rounded-full bg-[#075B48] px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[#087E78] disabled:cursor-not-allowed disabled:opacity-40 cursor-pointer"
                                    @click="goToPage(currentPage + 1)"
                                >
                                    <span>Berikutnya</span>
                                    <AppIcon name="chevron-right" :size="14" />
                                </button>
                            </div>
                        </template>
                    </div>
                </Transition>

                <!-- Atribusi Sumber -->
                <p
                    v-if="sourceMeta?.attribution"
                    class="border-t border-black/5 pt-2.5 text-[11px] leading-relaxed text-[#55645C]"
                >
                    Sumber doa:
                    <a
                        :href="sourceMeta.attribution.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-[#075B48] underline underline-offset-2"
                    >{{ sourceMeta.attribution.name }}</a>
                    <template v-if="formattedRetrieved"> · Diperbarui {{ formattedRetrieved }}</template>
                </p>
            </template>
        </div>
    </section>
</template>
