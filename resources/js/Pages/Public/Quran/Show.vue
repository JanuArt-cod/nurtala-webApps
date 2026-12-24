<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import QuranVerseCard from '@/Components/Quran/QuranVerseCard.vue';
import QuranAudioPlayer from '@/Components/Quran/QuranAudioPlayer.vue';
import QuranTafsirDrawer from '@/Components/Quran/QuranTafsirDrawer.vue';
import { useQuranAudio } from '@/Composables/useQuranAudio';
import { useReducedMotion } from '@/Composables/useReducedMotion';
import {
    DEFAULT_READER_PREFS,
    getBookmarksForSurah,
    getLastRead,
    getReaderPreferences,
    makeAyahBookmarkId,
    makeSurahBookmarkId,
    saveLastRead,
    saveReaderPreferences,
    toggleAyahBookmark,
    toggleSurahBookmark,
} from '@/Services/indexeddb/quranStorage';

const props = defineProps({
    detail: { type: Object, default: null },
    surahOptions: { type: Array, default: () => [] },
    initialAyah: { type: Number, default: null },
    error: { type: Object, default: null },
    meta: { type: Object, required: true },
});

const { prefersReduced } = useReducedMotion();

const detailRef = computed(() => props.detail);
const surah = computed(() => props.detail?.surah ?? null);
const verses = computed(() => (Array.isArray(props.detail?.verses) ? props.detail.verses : []));

const serverAllowsTransliteration = computed(() => props.detail?.features?.display_transliteration !== false);
const serverAllowsTranslation = computed(() => props.detail?.features?.display_translation !== false);
const serverAllowsTafsir = computed(() => props.detail?.features?.display_tafsir !== false);
const serverAllowsAudio = computed(() => props.detail?.features?.audio_streaming !== false);

const prefs = ref({ ...DEFAULT_READER_PREFS });
const autoNextAudio = computed({
    get: () => prefs.value.auto_next_audio,
    set: (val) => {
        updatePref({ auto_next_audio: Boolean(val) });
    },
});

const showSettings = ref(false);
const highlightedAyah = ref(props.initialAyah);
const bookmarkedIds = ref(new Set());
const lastReadAyahInThisSurah = ref(null);
const toastMessage = ref(null);
const toastTone = ref('info'); // 'info' | 'error'
const isReloading = ref(false);
let toastTimer = null;
let localStateToken = 0;
const pendingBookmarkIds = new Set();

// State tafsir di memori halaman saja (tidak disimpan ke IndexedDB / Cache Storage).
const tafsirOpen = ref(false);
const tafsirAyah = ref(null);
const tafsirLoading = ref(false);
const tafsirError = ref(null);
const tafsirCacheSlug = ref(null);
const tafsirItemsMap = ref(new Map());
const tafsirAttribution = ref(null);
let tafsirController = null;
let tafsirRequestToken = 0;
let tafsirInFlightSlug = null;

function scrollToAyah(ayahNumber) {
    if (typeof document === 'undefined' || !ayahNumber) return;
    const el = document.getElementById(`ayat-${ayahNumber}`);
    if (!el) return;
    el.scrollIntoView({
        behavior: prefersReduced.value ? 'auto' : 'smooth',
        block: 'center',
    });
}

const audio = useQuranAudio(detailRef, {
    autoNext: autoNextAudio,
    onVerseChange: (ayahNumber) => {
        highlightedAyah.value = ayahNumber;
        scrollToAyah(ayahNumber);
    },
});

const normalizedSurahOptions = computed(() =>
    props.surahOptions
        .filter((opt) => opt && opt.slug)
        .map((opt) => ({
            number: opt.number,
            slug: opt.slug,
            label: `${opt.number}. ${opt.latin_name || opt.slug}`,
        })),
);

const isSurahBookmarked = computed(() => {
    if (!surah.value) return false;
    return bookmarkedIds.value.has(makeSurahBookmarkId(surah.value.number));
});

const currentTafsirText = computed(() => {
    if (!tafsirAyah.value) return null;
    return tafsirItemsMap.value.get(Number(tafsirAyah.value)) ?? null;
});

function showToast(message, tone = 'info') {
    toastMessage.value = message;
    toastTone.value = tone;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastMessage.value = null;
    }, 3200);
}

function abortTafsirRequest() {
    tafsirRequestToken += 1;
    tafsirInFlightSlug = null;
    if (tafsirController) {
        tafsirController.abort();
        tafsirController = null;
    }
}

async function loadLocalState() {
    const token = ++localStateToken;
    const targetSurahNumber = surah.value?.number ?? null;

    try {
        const loadedPrefs = await getReaderPreferences();
        if (token !== localStateToken) return;
        prefs.value = loadedPrefs;
        if (
            loadedPrefs.reciter_id
            && audio.availableReciters.value.some((r) => r.reciterId === loadedPrefs.reciter_id)
        ) {
            await audio.setReciter(loadedPrefs.reciter_id);
        }
    } catch {
        // Jika preferensi lokal gagal dibaca, tetap gunakan default memori.
    }

    if (token !== localStateToken || !targetSurahNumber || surah.value?.number !== targetSurahNumber) return;
    try {
        const [surahBookmarks, lastRead] = await Promise.all([
            getBookmarksForSurah(targetSurahNumber),
            getLastRead(),
        ]);
        if (token !== localStateToken || surah.value?.number !== targetSurahNumber) return;
        bookmarkedIds.value = new Set(surahBookmarks.map((b) => b.id));
        lastReadAyahInThisSurah.value =
            lastRead && Number(lastRead.surah_number) === Number(targetSurahNumber) && Number(lastRead.ayah_number) > 0
                ? Number(lastRead.ayah_number)
                : null;
    } catch (err) {
        if (token !== localStateToken) return;
        showToast(err?.message || 'Fitur simpan di browser belum tersedia saat ini.', 'error');
    }
}

async function updatePref(partial) {
    const previous = { ...prefs.value };
    prefs.value = { ...prefs.value, ...partial };
    try {
        await saveReaderPreferences(partial);
    } catch (err) {
        prefs.value = previous;
        showToast(err?.message || 'Pengaturan tampilan belum berhasil disimpan.', 'error');
    }
}

async function handleReciterChange(reciterId) {
    await audio.setReciter(reciterId);
    await updatePref({ reciter_id: reciterId });
}

async function handleToggleSurahBookmark() {
    if (!surah.value) return;
    const id = makeSurahBookmarkId(surah.value.number);
    if (pendingBookmarkIds.has(id)) return;
    pendingBookmarkIds.add(id);

    try {
        const saved = await toggleSurahBookmark({
            surahNumber: surah.value.number,
            surahSlug: surah.value.slug,
            surahName: surah.value.latin_name,
        });
        const next = new Set(bookmarkedIds.value);
        if (saved) next.add(id);
        else next.delete(id);
        bookmarkedIds.value = next;
        showToast(saved ? 'Bookmark surat disimpan di perangkat.' : 'Bookmark surat dihapus.');
    } catch (err) {
        showToast(err?.message || 'Gagal menyimpan bookmark di perangkat.', 'error');
    } finally {
        pendingBookmarkIds.delete(id);
    }
}

async function handleToggleAyahBookmark(ayahNumber) {
    if (!surah.value) return;
    const id = makeAyahBookmarkId(surah.value.number, ayahNumber);
    if (pendingBookmarkIds.has(id)) return;
    pendingBookmarkIds.add(id);

    try {
        const saved = await toggleAyahBookmark({
            surahNumber: surah.value.number,
            ayahNumber,
            surahSlug: surah.value.slug,
            surahName: surah.value.latin_name,
        });
        const next = new Set(bookmarkedIds.value);
        if (saved) next.add(id);
        else next.delete(id);
        bookmarkedIds.value = next;
        showToast(saved ? `Ayat ${ayahNumber} disimpan ke bookmark.` : `Bookmark ayat ${ayahNumber} dihapus.`);
    } catch (err) {
        showToast(err?.message || 'Gagal menyimpan bookmark di perangkat.', 'error');
    } finally {
        pendingBookmarkIds.delete(id);
    }
}

async function handleMarkLastRead(ayahNumber) {
    if (!surah.value) return;
    try {
        await saveLastRead({
            surahNumber: surah.value.number,
            ayahNumber,
            surahSlug: surah.value.slug,
            surahName: surah.value.latin_name,
            mode: 'list',
        });
        lastReadAyahInThisSurah.value = Number(ayahNumber);
        highlightedAyah.value = Number(ayahNumber);
        showToast(`Ditandai terakhir dibaca: ${surah.value.latin_name} ayat ${ayahNumber}.`);
    } catch (err) {
        showToast(err?.message || 'Gagal menyimpan penanda terakhir dibaca.', 'error');
    }
}

function handleSurahSelect(slug) {
    if (!slug || slug === surah.value?.slug) return;
    router.visit(`/quran/surah/${slug}`);
}

function handleJumpAyah(rawVal) {
    const num = Number(rawVal);
    if (!surah.value || !Number.isInteger(num) || num < 1 || num > surah.value.ayah_count) return;
    highlightedAyah.value = num;
    scrollToAyah(num);

    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        url.searchParams.set('ayat', String(num));
        window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
    }
}

function verseHasPlayableAudio(verse) {
    if (!serverAllowsAudio.value || !verse?.audio || typeof verse.audio !== 'object') return false;
    return Object.values(verse.audio).some((track) => track && typeof track.url === 'string' && track.url.startsWith('https://'));
}

async function fetchTafsirForCurrentSurah() {
    if (!surah.value) return;
    const slug = surah.value.slug;
    if (tafsirCacheSlug.value === slug && tafsirError.value === null) {
        return;
    }
    if (tafsirLoading.value && tafsirInFlightSlug === slug) {
        return;
    }

    abortTafsirRequest();
    const token = tafsirRequestToken;
    const controller = new AbortController();
    tafsirController = controller;
    tafsirInFlightSlug = slug;
    tafsirLoading.value = true;
    tafsirError.value = null;

    try {
        const res = await fetch(`/quran/surah/${encodeURIComponent(slug)}/tafsir`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        const body = await res.json().catch(() => null);

        if (token !== tafsirRequestToken || surah.value?.slug !== slug) return;

        if (!res.ok) {
            tafsirError.value =
                body?.error?.message || body?.message || 'Tafsir belum dapat dimuat untuk surat ini.';
            return;
        }

        const items = Array.isArray(body?.data?.items) ? body.data.items : [];
        const map = new Map();
        for (const item of items) {
            map.set(Number(item.ayah_number), String(item.text ?? ''));
        }
        tafsirCacheSlug.value = slug;
        tafsirItemsMap.value = map;
        tafsirAttribution.value = body?.data?.source?.attribution ?? props.detail?.source?.attribution ?? null;
    } catch (err) {
        if (err?.name === 'AbortError' || token !== tafsirRequestToken || surah.value?.slug !== slug) return;
        tafsirError.value = 'Tafsir belum dapat dimuat. Periksa koneksi internet Anda lalu coba lagi.';
    } finally {
        if (token === tafsirRequestToken) {
            tafsirLoading.value = false;
            tafsirController = null;
            tafsirInFlightSlug = null;
        }
    }
}

async function openTafsir(ayahNumber) {
    tafsirAyah.value = Number(ayahNumber);
    tafsirOpen.value = true;
    await fetchTafsirForCurrentSurah();
}

function reloadSurah() {
    isReloading.value = true;
    router.reload({
        only: ['detail', 'surahOptions', 'error'],
        onFinish: () => {
            isReloading.value = false;
        },
    });
}

watch(
    () => props.detail?.surah?.number,
    async () => {
        abortTafsirRequest();
        tafsirOpen.value = false;
        tafsirAyah.value = null;
        tafsirLoading.value = false;
        tafsirError.value = null;
        tafsirCacheSlug.value = null;
        tafsirItemsMap.value = new Map();
        tafsirAttribution.value = null;
        highlightedAyah.value = props.initialAyah;
        await loadLocalState();
        if (props.initialAyah) {
            await nextTick();
            scrollToAyah(props.initialAyah);
        }
    },
);

onMounted(async () => {
    await loadLocalState();
    if (props.initialAyah) {
        await nextTick();
        scrollToAyah(props.initialAyah);
    }
});

onBeforeUnmount(() => {
    clearTimeout(toastTimer);
    abortTafsirRequest();
    localStateToken += 1;
});
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta v-if="meta.description" name="description" :content="meta.description" />
        <link v-if="meta.canonical" rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout transition-name="nurtala-reader">
        <!-- Sticky compact topbar -->
        <div class="bg-[#075B48] text-[#F8F8F3] pt-4 pb-10 px-3 sm:px-4 lg:px-6">
            <div class="mx-auto max-w-[780px] space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Link
                        href="/quran"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-white/10 hover:bg-white/15 text-xs font-semibold whitespace-nowrap"
                    >
                        <AppIcon name="back" :size="16" />
                        Daftar Surat
                    </Link>

                    <div v-if="surah" class="flex flex-wrap items-center gap-1.5">
                        <label v-if="normalizedSurahOptions.length > 0" class="sr-only" for="jump-surah">Pindah surat</label>
                        <select
                            v-if="normalizedSurahOptions.length > 0"
                            id="jump-surah"
                            :value="surah.slug"
                            class="max-w-[145px] rounded-full bg-white/10 border border-white/15 text-[#F8F8F3] text-xs font-medium px-2.5 py-1.5 focus:outline-none focus:border-[#D6AD55]"
                            @change="handleSurahSelect($event.target.value)"
                        >
                            <option
                                v-for="opt in normalizedSurahOptions"
                                :key="opt.slug"
                                :value="opt.slug"
                                class="text-[#142E2A] bg-white"
                            >
                                {{ opt.label }}
                            </option>
                        </select>

                        <label class="sr-only" for="jump-ayah">Lompat ke ayat</label>
                        <select
                            id="jump-ayah"
                            :value="highlightedAyah ?? ''"
                            class="max-w-[96px] rounded-full bg-white/10 border border-white/15 text-[#F8F8F3] text-xs font-medium px-2 py-1.5 focus:outline-none focus:border-[#D6AD55]"
                            @change="handleJumpAyah($event.target.value)"
                        >
                            <option value="" class="text-[#142E2A] bg-white">Ayat…</option>
                            <option
                                v-for="n in surah.ayah_count"
                                :key="n"
                                :value="n"
                                class="text-[#142E2A] bg-white"
                            >
                                Ayat {{ n }}
                            </option>
                        </select>

                        <button
                            type="button"
                            class="w-8 h-8 rounded-full grid place-items-center border border-white/15 transition-colors"
                            :class="isSurahBookmarked ? 'bg-[#D6AD55] text-[#142E2A]' : 'bg-white/10 hover:bg-white/15 text-[#F8F8F3]'"
                            :aria-pressed="isSurahBookmarked"
                            :aria-label="isSurahBookmarked ? 'Hapus bookmark surat' : 'Bookmark surat ini'"
                            @click="handleToggleSurahBookmark"
                        >
                            <AppIcon :name="isSurahBookmarked ? 'bookmark-filled' : 'bookmark'" :size="15" />
                        </button>

                        <button
                            type="button"
                            class="w-8 h-8 rounded-full grid place-items-center border border-white/15 bg-white/10 hover:bg-white/15 text-[#F8F8F3]"
                            :aria-expanded="showSettings"
                            aria-label="Pengaturan tampilan baca"
                            @click="showSettings = !showSettings"
                        >
                            <AppIcon name="sliders" :size="15" />
                        </button>
                    </div>
                </div>

                <!-- Kartu header surat -->
                <div
                    v-if="surah"
                    class="rounded-[1.375rem] bg-gradient-to-br from-[#087E78] to-[#142E2A] border border-white/10 p-4 sm:p-5 shadow-lg space-y-3"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#F8F8F3]/85">
                        <span class="font-semibold text-[#D6AD55]">
                            Surat ke-{{ surah.number }} · {{ surah.revelation_place }} · {{ surah.ayah_count }} Ayat
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/10 text-[10px] font-medium">
                            Mode: Daftar Ayat
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="text-xl sm:text-2xl font-bold">{{ surah.latin_name }}</h1>
                            <p class="text-sm text-[#F8F8F3]/85">{{ surah.meaning_id }}</p>
                        </div>
                        <p
                            class="text-3xl sm:text-4xl leading-relaxed text-[#F8F8F3]"
                            style="font-family: var(--font-arabic);"
                            dir="rtl"
                            lang="ar"
                        >
                            {{ surah.arabic_name }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button
                            v-if="serverAllowsAudio && audio.hasFullAudio.value"
                            type="button"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#D6AD55] text-[#142E2A] text-xs font-bold hover:brightness-95 transition-transform active:scale-95"
                            @click="audio.playFullSurah()"
                        >
                            <AppIcon
                                :name="audio.activeScope.value === 'surah' && audio.isPlaying.value ? 'pause' : 'play'"
                                :size="14"
                            />
                            {{
                                audio.activeScope.value === 'surah' && audio.isPlaying.value
                                    ? 'Jeda Audio Surat'
                                    : 'Putar Surat Penuh'
                            }}
                        </button>

                        <span
                            v-if="detail?.features?.msi_page_mode_enabled === false"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-white/10 text-[10px] text-[#F8F8F3]/80"
                        >
                            <AppIcon name="info" :size="12" />
                            Halaman Mushaf MSI belum diaktifkan
                        </span>
                    </div>

                    <details v-if="surah.description_plain" class="pt-1 text-xs text-[#F8F8F3]/85">
                        <summary class="cursor-pointer font-semibold text-[#D6AD55] hover:underline">
                            Ringkasan keterangan surat
                        </summary>
                        <p class="mt-2 leading-relaxed whitespace-pre-line">{{ surah.description_plain }}</p>
                    </details>
                </div>

                <h1 v-else class="text-xl font-bold">Al-Qur'an Digital</h1>
            </div>
        </div>

        <div
            class="curved-sheet -mt-6 px-3 sm:px-4 lg:px-6 pt-5"
            :class="audio.isVisible.value ? 'pb-44 lg:pb-32' : 'pb-10'"
        >
            <div class="mx-auto max-w-[780px] space-y-4">
                <!-- Panel pengaturan tampilan -->
                <section
                    v-if="showSettings && surah"
                    aria-label="Pengaturan tampilan baca Al-Qur'an"
                    class="rounded-[1.25rem] bg-white p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#075B48]">Pengaturan Baca</h2>
                        <button
                            type="button"
                            class="text-xs font-semibold text-[#55645C]"
                            @click="showSettings = false"
                        >
                            Selesai
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-[#25312B]">Ukuran Teks Arab</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="opt in [
                                    { key: 'sm', label: 'Kecil' },
                                    { key: 'md', label: 'Sedang' },
                                    { key: 'lg', label: 'Besar' },
                                ]"
                                :key="opt.key"
                                type="button"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors"
                                :class="
                                    prefs.arabic_scale === opt.key
                                        ? 'bg-[#075B48] text-[#F8F8F3] border-[#075B48]'
                                        : 'bg-[#F8F8F3] text-[#25312B] border-black/10'
                                "
                                @click="updatePref({ arabic_scale: opt.key })"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4 pt-1">
                        <label
                            v-if="serverAllowsTransliteration"
                            class="inline-flex items-center gap-2 text-xs font-medium text-[#25312B] cursor-pointer"
                        >
                            <input
                                type="checkbox"
                                :checked="prefs.show_transliteration"
                                class="accent-[#075B48]"
                                @change="updatePref({ show_transliteration: $event.target.checked })"
                            />
                            Tampilkan Transliterasi Latin
                        </label>

                        <label
                            v-if="serverAllowsTranslation"
                            class="inline-flex items-center gap-2 text-xs font-medium text-[#25312B] cursor-pointer"
                        >
                            <input
                                type="checkbox"
                                :checked="prefs.show_translation"
                                class="accent-[#075B48]"
                                @change="updatePref({ show_translation: $event.target.checked })"
                            />
                            Tampilkan Terjemahan Indonesia
                        </label>
                    </div>
                </section>

                <!-- Toast lokal -->
                <div
                    v-if="toastMessage"
                    role="status"
                    aria-live="polite"
                    class="fixed left-1/2 -translate-x-1/2 z-40 bottom-[calc(var(--bottom-nav-height)+env(safe-area-inset-bottom,0px)+1rem)] lg:bottom-6 max-w-[calc(100vw-2rem)] px-4 py-2 rounded-full shadow-lg text-xs font-semibold text-center"
                    :class="toastTone === 'error' ? 'bg-[#9B1C1C] text-white' : 'bg-[#142E2A] text-[#F8F8F3]'"
                >
                    {{ toastMessage }}
                </div>

                <!-- Error state -->
                <div
                    v-if="error"
                    role="alert"
                    class="rounded-[1.375rem] bg-white p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3"
                >
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-full bg-[#FDECEC] text-[#9B1C1C] grid place-items-center shrink-0">
                            <AppIcon name="alert" :size="18" />
                        </span>
                        <div class="space-y-1 min-w-0">
                            <h2 class="text-sm font-bold text-[#142E2A]">Surat Belum Dapat Dimuat</h2>
                            <p class="text-sm text-[#55645C]">{{ error.message }}</p>
                        </div>
                    </div>
                    <button
                        v-if="error.retryable"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#075B48] text-[#F8F8F3] text-xs font-semibold"
                        :disabled="isReloading"
                        @click="reloadSurah"
                    >
                        <AppIcon name="refresh" :size="14" />
                        {{ isReloading ? 'Memuat ulang…' : 'Coba Lagi' }}
                    </button>
                </div>

                <!-- Daftar kartu ayat -->
                <template v-else-if="detail">
                    <div class="space-y-3.5">
                        <QuranVerseCard
                            v-for="verse in verses"
                            :key="`${verse.surah_number}-${verse.ayah_number}`"
                            :verse="verse"
                            :is-highlighted="Number(highlightedAyah) === Number(verse.ayah_number)"
                            :is-playing="
                                audio.activeScope.value === 'verse' &&
                                Number(audio.activeAyahNumber.value) === Number(verse.ayah_number) &&
                                audio.isPlaying.value
                            "
                            :is-bookmarked="bookmarkedIds.has(makeAyahBookmarkId(verse.surah_number, verse.ayah_number))"
                            :is-last-read="Number(lastReadAyahInThisSurah) === Number(verse.ayah_number)"
                            :show-transliteration="serverAllowsTransliteration && prefs.show_transliteration"
                            :show-translation="serverAllowsTranslation && prefs.show_translation"
                            :arabic-scale="prefs.arabic_scale"
                            :can-play-audio="verseHasPlayableAudio(verse)"
                            :can-view-tafsir="serverAllowsTafsir"
                            @play="audio.playVerse"
                            @bookmark="handleToggleAyahBookmark"
                            @mark-last-read="handleMarkLastRead"
                            @open-tafsir="openTafsir"
                        />
                    </div>

                    <!-- Navigasi antar surat -->
                    <nav aria-label="Navigasi antar surat" class="flex flex-wrap items-center justify-between gap-3 pt-3">
                        <Link
                            v-if="detail.previous_surah"
                            :href="`/quran/surah/${detail.previous_surah.slug}`"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white border border-black/10 text-xs sm:text-sm font-semibold text-[#142E2A] hover:border-[#075B48]/40"
                        >
                            <AppIcon name="chevron-left" :size="16" />
                            {{ detail.previous_surah.latin_name }}
                        </Link>
                        <span v-else />

                        <Link
                            v-if="detail.next_surah"
                            :href="`/quran/surah/${detail.next_surah.slug}`"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-[#142E2A] text-[#F8F8F3] text-xs sm:text-sm font-semibold hover:bg-[#075B48] transition-colors"
                        >
                            {{ detail.next_surah.latin_name }}
                            <AppIcon name="chevron-right" :size="16" />
                        </Link>
                    </nav>

                    <footer class="pt-3 text-center text-[11px] text-[#55645C] space-y-1">
                        <p>
                            Bookmark dan terakhir dibaca tersimpan di browser perangkat ini.
                        </p>
                        <!-- <p v-if="detail.source?.attribution?.name">
                            Sumber data:
                            <a
                                v-if="detail.source.attribution.url"
                                :href="detail.source.attribution.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="underline font-medium text-[#075B48]"
                            >
                                {{ detail.source.attribution.name }}
                            </a>
                            <span v-else>{{ detail.source.attribution.name }}</span>
                        </p> -->
                    </footer>
                </template>
            </div>
        </div>

        <QuranAudioPlayer
            v-if="surah && serverAllowsAudio"
            :visible="audio.isVisible.value"
            :surah-name="surah.latin_name"
            :ayah-count="surah.ayah_count"
            :scope="audio.activeScope.value"
            :active-ayah="audio.activeAyahNumber.value"
            :reciters="audio.availableReciters.value"
            :selected-reciter-id="audio.selectedReciterId.value"
            :is-playing="audio.isPlaying.value"
            :is-loading="audio.isLoading.value"
            :current-time="audio.currentTime.value"
            :duration="audio.duration.value"
            :error="audio.audioError.value"
            :auto-next="prefs.auto_next_audio"
            @toggle-play="audio.togglePlayPause"
            @prev="audio.playPrevVerse"
            @next="audio.playNextVerse"
            @seek="audio.seekTo"
            @change-reciter="handleReciterChange"
            @toggle-auto-next="updatePref({ auto_next_audio: !prefs.auto_next_audio })"
            @close="audio.stopAndClose"
        />

        <QuranTafsirDrawer
            v-if="surah"
            :open="tafsirOpen"
            :surah-name="surah.latin_name"
            :surah-number="surah.number"
            :ayah-number="tafsirAyah"
            :ayah-count="surah.ayah_count"
            :loading="tafsirLoading"
            :error="tafsirError"
            :item-text="currentTafsirText"
            :attribution="tafsirAttribution"
            @close="tafsirOpen = false"
            @select-ayah="openTafsir"
            @retry="fetchTafsirForCurrentSurah"
        />
    </PublicLayout>
</template>