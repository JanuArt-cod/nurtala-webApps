<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    MEMORIZATION_STATUSES,
    getMemorizationStatusMeta,
    normalizePositiveInt,
    validateSurahAyahRange,
} from '@/Services/learning/calculations';
import { buildMemorizationId } from '@/Services/indexeddb/learningRepo';

const props = defineProps({
    features: { type: Object, required: true },
    isOnline: { type: Boolean, default: true },
    storageSupported: { type: Boolean, default: true },
    surahs: { type: Array, default: () => [] },
    surahsLoading: { type: Boolean, default: false },
    surahsError: { type: String, default: '' },
    surahsRetryable: { type: Boolean, default: false },
    surahsRetryAfter: { type: Number, default: null },
    activeSurahDetail: { type: Object, default: null },
    surahLoading: { type: Boolean, default: false },
    surahError: { type: String, default: '' },
    surahRetryable: { type: Boolean, default: false },
    surahRetryAfter: { type: Number, default: null },
    memorizationMap: { type: Object, required: true },
    preferences: { type: Object, default: null },
    busyKeys: { type: Object, default: () => ({}) },
    lastRead: { type: Object, default: null },
});

const emit = defineEmits([
    'retry-surahs',
    'load-surah',
    'retry-surah',
    'save-prefs',
    'set-status',
    'save-note',
    'repeat-ayah',
    'apply-range-status',
    'delete-record',
]);

const searchQuery = ref('');
const showSurahPicker = ref(false);
const selectedSlug = ref('');
const startAyahInput = ref('1');
const endAyahInput = ref('7');
const rangeError = ref('');

const hideArabic = ref(Boolean(props.preferences?.hideArabicDefault));
const hideTransliteration = ref(Boolean(props.preferences?.hideTransliterationDefault));
const hideTranslation = ref(Boolean(props.preferences?.hideTranslationDefault));
const repeatTargetInput = ref(String(props.preferences?.repeatTarget || 3));

const bulkStatus = ref('sedang_dihafal');
const revealedArabic = ref({});
const revealedTranslit = ref({});
const revealedTranslation = ref({});
const editingNoteKey = ref('');
const noteDraft = ref('');

// Audio streaming opsional (tanpa auto-download & tanpa cache)
const playingKey = ref('');
const activeAudioError = ref('');
let audioEl = null;

function stopAudio() {
    if (audioEl) {
        audioEl.pause();
        audioEl.src = '';
        audioEl = null;
    }
    playingKey.value = '';
    activeAudioError.value = '';
}

onBeforeUnmount(stopAudio);

watch(
    () => props.preferences,
    (prefs) => {
        if (!prefs) return;
        hideArabic.value = Boolean(prefs.hideArabicDefault);
        hideTransliteration.value = Boolean(prefs.hideTransliterationDefault);
        hideTranslation.value = Boolean(prefs.hideTranslationDefault);
        repeatTargetInput.value = String(prefs.repeatTarget || 3);

        if (!selectedSlug.value && prefs.lastSurahSlug) {
            selectedSlug.value = prefs.lastSurahSlug;
            startAyahInput.value = String(prefs.lastStartAyah || 1);
            endAyahInput.value = String(prefs.lastEndAyah || 7);
        }
    },
    { immediate: true },
);

watch(
    () => props.activeSurahDetail?.surah?.slug,
    (newSlug) => {
        stopAudio();
        revealedArabic.value = {};
        revealedTranslit.value = {};
        revealedTranslation.value = {};
        editingNoteKey.value = '';
        noteDraft.value = '';
        rangeError.value = '';

        if (!newSlug || !props.activeSurahDetail?.surah) return;
        selectedSlug.value = newSlug;

        const maxAyah = props.activeSurahDetail.surah.ayah_count;
        const parsedStart = normalizePositiveInt(startAyahInput.value, { min: 1, max: maxAyah }) ?? 1;
        const defaultEnd = Math.min(maxAyah, Math.max(parsedStart, Math.min(parsedStart + 6, maxAyah)));
        const parsedEnd = normalizePositiveInt(endAyahInput.value, { min: parsedStart, max: maxAyah }) ?? defaultEnd;

        startAyahInput.value = String(parsedStart);
        endAyahInput.value = String(parsedEnd);
    },
);

const filteredSurahs = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.surahs;

    return props.surahs.filter((item) => {
        const latin = String(item.latin_name || '').toLowerCase();
        const meaning = String(item.meaning_id || '').toLowerCase();
        const num = String(item.number || '');
        return latin.includes(q) || meaning.includes(q) || num === q;
    });
});

const selectedSurahSummary = computed(() => {
    if (selectedSlug.value) {
        const hit = props.surahs.find((s) => s.slug === selectedSlug.value);
        if (hit) return hit;
    }
    return props.activeSurahDetail?.surah || null;
});

const repeatTarget = computed(() => normalizePositiveInt(repeatTargetInput.value, { min: 1, max: 100 }) ?? 3);

const activeRange = computed(() => {
    const surah = props.activeSurahDetail?.surah;
    if (!surah) return null;

    const checked = validateSurahAyahRange(startAyahInput.value, endAyahInput.value, surah.ayah_count);
    if (!checked.valid) {
        return { startAyah: 1, endAyah: Math.min(7, surah.ayah_count), valid: false, message: checked.message };
    }
    return checked;
});

const displayedVerses = computed(() => {
    const detail = props.activeSurahDetail;
    if (!detail?.verses?.length || !activeRange.value?.valid) return [];

    const { startAyah, endAyah } = activeRange.value;
    return detail.verses.filter((v) => v.ayah_number >= startAyah && v.ayah_number <= endAyah);
});

// const safeAttributionUrl = computed(() => {
//     const url = props.activeSurahDetail?.source?.attribution?.url;
//     return typeof url === 'string' && url.startsWith('https://') ? url : null;
// });

const formattedRetrievedAt = computed(() => {
    const raw = props.activeSurahDetail?.source?.retrieved_at;
    if (!raw) return '';
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return String(raw);
    return d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
});

function pickSurah(item) {
    selectedSlug.value = item.slug;
    startAyahInput.value = '1';
    endAyahInput.value = String(Math.min(7, item.ayah_count));
    rangeError.value = '';
    showSurahPicker.value = false;
    searchQuery.value = '';

    emit('load-surah', {
        slug: item.slug,
        number: item.number,
        latinName: item.latin_name,
        startAyah: 1,
        endAyah: Math.min(7, item.ayah_count),
    });
}

function submitLoadRange() {
    rangeError.value = '';
    const targetSurah = selectedSurahSummary.value;
    if (!targetSurah) {
        rangeError.value = 'Pilih surat terlebih dahulu.';
        return;
    }

    const check = validateSurahAyahRange(startAyahInput.value, endAyahInput.value, targetSurah.ayah_count);
    if (!check.valid) {
        rangeError.value = check.message;
        return;
    }

    if (props.activeSurahDetail?.surah?.slug === targetSurah.slug) {
        revealedArabic.value = {};
        revealedTranslit.value = {};
        revealedTranslation.value = {};
        emit('save-prefs', buildCurrentPrefs(targetSurah, check.startAyah, check.endAyah));
        return;
    }

    emit('load-surah', {
        slug: targetSurah.slug,
        number: targetSurah.number,
        latinName: targetSurah.latin_name,
        startAyah: check.startAyah,
        endAyah: check.endAyah,
    });
}

function buildCurrentPrefs(surah = props.activeSurahDetail?.surah, startAyah = null, endAyah = null) {
    return {
        lastSurahSlug: surah?.slug || props.preferences?.lastSurahSlug || null,
        lastSurahNumber: surah?.number || props.preferences?.lastSurahNumber || null,
        lastSurahLatinName: surah?.latin_name || props.preferences?.lastSurahLatinName || null,
        lastStartAyah: startAyah ?? (normalizePositiveInt(startAyahInput.value, { min: 1, max: 300 }) ?? 1),
        lastEndAyah: endAyah ?? (normalizePositiveInt(endAyahInput.value, { min: 1, max: 300 }) ?? 7),
        hideArabicDefault: hideArabic.value,
        hideTranslationDefault: hideTranslation.value,
        hideTransliterationDefault: hideTransliteration.value,
        repeatTarget: repeatTarget.value,
    };
}

function persistViewPrefs() {
    emit('save-prefs', buildCurrentPrefs());
}

function toggleHideArabic() {
    hideArabic.value = !hideArabic.value;
    revealedArabic.value = {};
    persistViewPrefs();
}

function toggleHideTransliteration() {
    hideTransliteration.value = !hideTransliteration.value;
    revealedTranslit.value = {};
    persistViewPrefs();
}

function toggleHideTranslation() {
    hideTranslation.value = !hideTranslation.value;
    revealedTranslation.value = {};
    persistViewPrefs();
}

function onRepeatTargetChange() {
    const valid = normalizePositiveInt(repeatTargetInput.value, { min: 1, max: 100 });
    if (valid === null) {
        repeatTargetInput.value = String(props.preferences?.repeatTarget || 3);
        return;
    }
    repeatTargetInput.value = String(valid);
    persistViewPrefs();
}

function verseKey(verse) {
    return buildMemorizationId(verse.surah_number, verse.ayah_number);
}

function recordFor(verse) {
    return props.memorizationMap[verseKey(verse)] || null;
}

function isArabicVisible(verse) {
    return !hideArabic.value || Boolean(revealedArabic.value[verseKey(verse)]);
}

function isTranslitVisible(verse) {
    return !hideTransliteration.value || Boolean(revealedTranslit.value[verseKey(verse)]);
}

function isTranslationVisible(verse) {
    return !hideTranslation.value || Boolean(revealedTranslation.value[verseKey(verse)]);
}

function toggleReveal(bucketRef, key) {
    bucketRef.value = {
        ...bucketRef.value,
        [key]: !bucketRef.value[key],
    };
}

function handleBulkApply() {
    rangeError.value = '';
    const surah = props.activeSurahDetail?.surah;
    if (!surah) return;

    const check = validateSurahAyahRange(startAyahInput.value, endAyahInput.value, surah.ayah_count);
    if (!check.valid) {
        rangeError.value = check.message;
        return;
    }

    emit('apply-range-status', {
        surahNumber: surah.number,
        startAyah: check.startAyah,
        endAyah: check.endAyah,
        maxAyah: surah.ayah_count,
        surahSlug: surah.slug,
        surahLatinName: surah.latin_name,
        status: bulkStatus.value,
    });
}

function startNoteEdit(verse) {
    const key = verseKey(verse);
    editingNoteKey.value = key;
    noteDraft.value = recordFor(verse)?.note || '';
}

function submitNote(verse) {
    const surah = props.activeSurahDetail?.surah;
    if (!surah) return;

    const existing = recordFor(verse);
    emit('save-note', {
        surahNumber: verse.surah_number,
        ayahNumber: verse.ayah_number,
        surahSlug: surah.slug,
        surahLatinName: surah.latin_name,
        status: existing?.status || 'sedang_dihafal',
        note: noteDraft.value,
    });
    editingNoteKey.value = '';
}

function cancelNoteEdit() {
    editingNoteKey.value = '';
    noteDraft.value = '';
}

function getSafeAudioTrack(verse) {
    if (!props.features?.audio_streaming || !Array.isArray(verse?.audio)) return null;
    return verse.audio.find((t) => typeof t?.url === 'string' && t.url.startsWith('https://')) || null;
}

function formatReciterLabel(track) {
    if (track?.label_verified && track?.reciter_label) {
        return track.reciter_label;
    }
    return `Qari ${track?.reciter_id || '-'}`;
}

function toggleVerseAudio(verse) {
    const key = verseKey(verse);
    const track = getSafeAudioTrack(verse);
    if (!track) return;

    if (playingKey.value === key) {
        stopAudio();
        return;
    }

    stopAudio();
    activeAudioError.value = '';

    const el = new Audio();
    el.preload = 'none';
    el.src = track.url;
    el.addEventListener('ended', () => {
        if (playingKey.value === key) playingKey.value = '';
    });
    el.addEventListener('error', () => {
        if (playingKey.value === key) {
            playingKey.value = '';
            activeAudioError.value = `Audio ayat ${verse.ayah_number} gagal diputar. Pastikan koneksi aktif.`;
        }
    });

    audioEl = el;
    playingKey.value = key;
    el.play().catch(() => {
        playingKey.value = '';
        activeAudioError.value = `Audio ayat ${verse.ayah_number} tidak dapat diputar di perangkat ini.`;
    });
}

function isBusy(key) {
    return Boolean(props.busyKeys?.[key]);
}

function loadFromLastRead() {
    const lr = props.lastRead;
    if (!lr) return;
    const slug = lr.surah_slug || lr.slug;
    const num = normalizePositiveInt(lr.surah_number, { min: 1, max: 114 });
    const ayah = normalizePositiveInt(lr.ayah_number, { min: 1, max: 300 }) ?? 1;
    const found = props.surahs.find((s) => (slug && s.slug === slug) || (num && s.number === num));
    if (!found) return;

    const endAyah = Math.min(found.ayah_count, ayah + 6);
    selectedSlug.value = found.slug;
    startAyahInput.value = String(ayah);
    endAyahInput.value = String(endAyah);
    emit('load-surah', {
        slug: found.slug,
        number: found.number,
        latinName: found.latin_name,
        startAyah: ayah,
        endAyah,
    });
}

const hasMatchingLastRead = computed(() => {
    const lr = props.lastRead;
    if (!lr || !props.surahs.length) return false;
    const slug = lr.surah_slug || lr.slug;
    const num = normalizePositiveInt(lr.surah_number, { min: 1, max: 114 });
    return props.surahs.some((s) => (slug && s.slug === slug) || (num && s.number === num));
});
</script>

<template>
    <div class="space-y-4 min-w-0 max-w-full">
        <!-- Panel Pilih Surat & Rentang Ayat -->
        <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4 min-w-0">
            <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink-primary">Latihan Hafalan</h2>
                    <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                        Pilih surat dan rentang ayat untuk mulai menghafal atau mengulang bacaan.
                    </p>
                </div>
                <button
                    v-if="hasMatchingLastRead"
                    type="button"
                    class="text-xs font-semibold text-teal-brand bg-sage-soft px-3 py-1.5 rounded-full hover:bg-emerald-brand hover:text-warm-white transition-colors motion-reduce:transition-none"
                    @click="loadFromLastRead"
                >
                    Pakai Terakhir Dibaca
                </button>
            </div>

            <!-- Status daftar 114 surat -->
            <div v-if="surahsLoading" class="rounded-xl bg-sage-soft/60 p-3 text-xs text-ink-muted">
                Memuat daftar surat...
            </div>
            <div v-else-if="surahsError" class="rounded-xl border border-[#E5B8B2] bg-[#FDF2F0] p-3 text-xs text-[#7D2E25] space-y-2">
                <p class="leading-relaxed">{{ surahsError }}</p>
                <p v-if="surahsRetryAfter" class="text-[11px] opacity-85">
                    Coba lagi setelah sekitar {{ surahsRetryAfter }} detik.
                </p>
                <button
                    v-if="surahsRetryable"
                    type="button"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#7D2E25] text-white font-semibold hover:opacity-90"
                    @click="emit('retry-surahs')"
                >
                    Muat Ulang Daftar Surat
                </button>
            </div>

            <!-- Kontrol pemilih surat + rentang -->
            <div v-if="!surahsLoading && surahs.length > 0" class="space-y-3 min-w-0">
                <div class="relative min-w-0">
                    <label class="block text-xs font-semibold text-ink-primary mb-1.5">Surat Latihan</label>
                    <button
                        type="button"
                        class="w-full min-w-0 flex items-center justify-between gap-3 rounded-xl border border-black/10 bg-warm-white px-3.5 py-2.5 text-left text-sm hover:border-emerald-brand transition-colors motion-reduce:transition-none"
                        @click="showSurahPicker = !showSurahPicker"
                    >
                        <span class="min-w-0 truncate font-medium text-ink-primary">
                            <template v-if="selectedSurahSummary">
                                {{ selectedSurahSummary.number }}. {{ selectedSurahSummary.latin_name }}
                                <span class="text-xs font-normal text-ink-muted">({{ selectedSurahSummary.ayah_count }} ayat)</span>
                            </template>
                            <template v-else>
                                Pilih surat (1–114)
                            </template>
                        </span>
                        <svg class="w-4 h-4 shrink-0 text-ink-muted transition-transform motion-reduce:transition-none" :class="showSurahPicker ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <!-- Picker dropdown inline (tanpa overflow horizontal) -->
                    <div
                        v-if="showSurahPicker"
                        class="mt-2 rounded-xl border border-black/10 bg-white p-3 space-y-2 shadow-sm min-w-0"
                    >
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nama, arti, atau nomor surat..."
                            class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm text-ink-primary focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                        />
                        <ul class="max-h-64 overflow-y-auto divide-y divide-black/5">
                            <li v-for="item in filteredSurahs" :key="item.number">
                                <button
                                    type="button"
                                    class="w-full flex items-center justify-between gap-2 px-2.5 py-2 text-left rounded-lg hover:bg-sage-soft transition-colors motion-reduce:transition-none min-w-0"
                                    :class="selectedSurahSummary?.number === item.number ? 'bg-sage-soft font-semibold' : ''"
                                    @click="pickSurah(item)"
                                >
                                    <span class="min-w-0">
                                        <span class="block text-sm text-ink-primary truncate">{{ item.number }}. {{ item.latin_name }}</span>
                                        <span class="block text-[11px] text-ink-muted truncate">{{ item.meaning_id }} · {{ item.ayah_count }} ayat</span>
                                    </span>
                                    <span
                                        class="text-base text-emerald-brand shrink-0"
                                        dir="rtl"
                                        lang="ar"
                                        style="font-family: var(--font-arabic);"
                                    >{{ item.arabic_name }}</span>
                                </button>
                            </li>
                            <li v-if="filteredSurahs.length === 0" class="py-4 text-center text-xs text-ink-muted">
                                Tidak ada surat yang cocok dengan pencarian.
                            </li>
                        </ul>
                    </div>
                </div>

                <form class="grid grid-cols-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] gap-2.5 items-end" @submit.prevent="submitLoadRange">
                    <div class="min-w-0">
                        <label for="learning-start-ayah" class="block text-xs font-semibold text-ink-primary mb-1">Ayat Awal</label>
                        <input
                            id="learning-start-ayah"
                            v-model="startAyahInput"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            :max="selectedSurahSummary?.ayah_count || 286"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary bg-white focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                        />
                    </div>
                    <div class="min-w-0">
                        <label for="learning-end-ayah" class="block text-xs font-semibold text-ink-primary mb-1">Ayat Akhir</label>
                        <input
                            id="learning-end-ayah"
                            v-model="endAyahInput"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            :max="selectedSurahSummary?.ayah_count || 286"
                            class="w-full rounded-xl border border-black/15 px-3 py-2 text-sm text-ink-primary bg-white focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="surahLoading || !selectedSurahSummary"
                        class="col-span-2 sm:col-span-1 rounded-xl bg-emerald-brand text-warm-white px-4 py-2.5 text-sm font-semibold hover:bg-dark-brand disabled:opacity-50 transition-colors motion-reduce:transition-none"
                    >
                        {{ surahLoading ? 'Memuat...' : 'Muat Ayat' }}
                    </button>
                </form>

                <p v-if="rangeError" class="text-xs font-medium text-[#7D2E25]" role="alert">
                    {{ rangeError }}
                </p>
            </div>
        </section>

        <!-- Error / Loading detail surat -->
        <div v-if="surahLoading" class="nurtala-card bg-white rounded-[var(--radius-lg)] p-6 border border-black/5 shadow-[var(--shadow-card)] text-center text-sm text-ink-muted">
            Memuat ayat...
        </div>

        <div v-else-if="surahError" class="nurtala-card rounded-[var(--radius-lg)] border border-[#E5B8B2] bg-[#FDF2F0] p-4 text-sm text-[#7D2E25] space-y-2">
            <p class="leading-relaxed">{{ surahError }}</p>
            <p v-if="surahRetryAfter" class="text-xs opacity-90">
                Batas permintaan tercapai. Silakan coba lagi setelah sekitar {{ surahRetryAfter }} detik.
            </p>
            <button
                v-if="surahRetryable"
                type="button"
                class="inline-flex items-center px-3.5 py-2 rounded-xl bg-[#7D2E25] text-white text-xs font-semibold hover:opacity-90"
                @click="emit('retry-surah')"
            >
                Coba Lagi
            </button>
        </div>

        <!-- Empty state jika belum memuat surat -->
        <div
            v-else-if="!activeSurahDetail"
            class="nurtala-card bg-white rounded-[var(--radius-lg)] p-6 border border-dashed border-emerald-brand/25 text-center space-y-1.5"
        >
            <p class="text-sm font-semibold text-ink-primary">Belum ada surat dibuka</p>
            <p class="text-xs text-ink-muted leading-relaxed">
                Pilih surat di atas lalu tekan <strong>Muat Ayat</strong> untuk mulai berlatih hafalan.
            </p>
        </div>

        <!-- Workspace Latihan Ayat -->
        <template v-else>
            <!-- Kontrol Hide/Show & Pengulangan -->
            <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4 min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-teal-brand">Sedang Dilatih</p>
                        <h3 class="text-base font-bold text-ink-primary break-words">
                            {{ activeSurahDetail.surah.number }}. {{ activeSurahDetail.surah.latin_name }}
                            <span
                                class="font-normal text-emerald-brand ml-1.5"
                                dir="rtl"
                                lang="ar"
                                style="font-family: var(--font-arabic);"
                            >{{ activeSurahDetail.surah.arabic_name }}</span>
                        </h3>
                        <p class="text-xs text-ink-muted">
                            Menampilkan ayat {{ activeRange?.startAyah }}–{{ activeRange?.endAyah }} dari {{ activeSurahDetail.surah.ayah_count }} ayat
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <label for="repeat-target" class="text-xs text-ink-muted">Target ulang:</label>
                        <input
                            id="repeat-target"
                            v-model="repeatTargetInput"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="100"
                            class="w-16 rounded-lg border border-black/15 px-2 py-1 text-xs text-center font-semibold text-ink-primary"
                            @change="onRepeatTargetChange"
                        />
                        <span class="text-xs text-ink-muted">x</span>
                    </div>
                </div>

                <!-- Toggle Hide/Show -->
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors motion-reduce:transition-none"
                        :class="hideArabic
                            ? 'bg-emerald-brand text-warm-white border-emerald-brand'
                            : 'bg-warm-white text-ink-primary border-black/10 hover:border-emerald-brand'"
                        @click="toggleHideArabic"
                    >
                        {{ hideArabic ? 'Teks Arab: Tersembunyi' : 'Sembunyikan Arab' }}
                    </button>
                    <button
                        v-if="features.display_transliteration"
                        type="button"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors motion-reduce:transition-none"
                        :class="hideTransliteration
                            ? 'bg-emerald-brand text-warm-white border-emerald-brand'
                            : 'bg-warm-white text-ink-primary border-black/10 hover:border-emerald-brand'"
                        @click="toggleHideTransliteration"
                    >
                        {{ hideTransliteration ? 'Latin: Tersembunyi' : 'Sembunyikan Latin' }}
                    </button>
                    <button
                        v-if="features.display_translation"
                        type="button"
                        class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors motion-reduce:transition-none"
                        :class="hideTranslation
                            ? 'bg-emerald-brand text-warm-white border-emerald-brand'
                            : 'bg-warm-white text-ink-primary border-black/10 hover:border-emerald-brand'"
                        @click="toggleHideTranslation"
                    >
                        {{ hideTranslation ? 'Terjemahan: Tersembunyi' : 'Sembunyikan Terjemahan' }}
                    </button>
                </div>

                <!-- Tandai Status Rentang -->
                <div v-if="storageSupported" class="pt-3 border-t border-black/5 flex flex-wrap items-center gap-2">
                    <label for="bulk-status" class="text-xs font-semibold text-ink-muted">Tandai rentang:</label>
                    <select
                        id="bulk-status"
                        v-model="bulkStatus"
                        class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs text-ink-primary"
                    >
                        <option v-for="st in MEMORIZATION_STATUSES" :key="st.value" :value="st.value">
                            {{ st.label }}
                        </option>
                    </select>
                    <button
                        type="button"
                        :disabled="isBusy('bulk')"
                        class="px-3 py-1.5 rounded-lg bg-sage-soft text-emerald-brand text-xs font-semibold hover:bg-emerald-brand hover:text-warm-white disabled:opacity-50 transition-colors motion-reduce:transition-none"
                        @click="handleBulkApply"
                    >
                        {{ isBusy('bulk') ? 'Menyimpan...' : `Terapkan (${activeRange?.count || 0} ayat)` }}
                    </button>
                </div>

                <p v-if="activeAudioError" class="text-xs text-[#7D2E25]" role="alert">
                    {{ activeAudioError }}
                </p>
            </section>

            <!-- Daftar Kartu Ayat -->
            <div class="space-y-3 min-w-0">
                <article
                    v-for="verse in displayedVerses"
                    :key="verseKey(verse)"
                    class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 sm:p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-3 min-w-0"
                >
                    <!-- Header Kartu Ayat -->
                    <div class="flex flex-wrap items-center justify-between gap-2 min-w-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2 rounded-full bg-emerald-brand text-warm-white text-xs font-bold">
                                {{ verse.ayah_number }}
                            </span>
                            <span
                                class="text-[11px] font-semibold px-2.5 py-1 rounded-full"
                                :class="getMemorizationStatusMeta(recordFor(verse)?.status || 'belum').badgeClass"
                            >
                                {{ getMemorizationStatusMeta(recordFor(verse)?.status || 'belum').label }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                v-if="getSafeAudioTrack(verse)"
                                type="button"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border border-black/10 hover:border-teal-brand text-ink-primary transition-colors motion-reduce:transition-none"
                                :aria-label="playingKey === verseKey(verse) ? `Jeda audio ayat ${verse.ayah_number}` : `Putar audio ayat ${verse.ayah_number}`"
                                @click="toggleVerseAudio(verse)"
                            >
                                <span>{{ playingKey === verseKey(verse) ? 'Jeda' : 'Audio' }}</span>
                            </button>
                            <button
                                v-if="storageSupported && recordFor(verse)"
                                type="button"
                                class="px-2.5 py-1 rounded-full text-[11px] font-medium text-[#7D2E25] hover:bg-[#FDF2F0] transition-colors motion-reduce:transition-none"
                                @click="emit('delete-record', { surahNumber: verse.surah_number, ayahNumber: verse.ayah_number })"
                            >
                                Reset
                            </button>
                        </div>
                    </div>

                    <p v-if="playingKey === verseKey(verse) && getSafeAudioTrack(verse)" class="text-[11px] text-teal-brand">
                        Memutar audio: {{ formatReciterLabel(getSafeAudioTrack(verse)) }}
                    </p>

                    <!-- Teks Arab Verbatim (RTL) -->
                    <div class="min-w-0">
                        <Transition name="learning-reveal" mode="out-in">
                            <p
                                v-if="isArabicVisible(verse)"
                                :key="`ar-show-${verseKey(verse)}`"
                                class="w-full text-right text-[1.5rem] sm:text-[1.75rem] leading-[2.15] text-ink-primary break-words"
                                dir="rtl"
                                lang="ar"
                                style="font-family: var(--font-arabic);"
                            >{{ verse.arabic_text }}</p>
                            <button
                                v-else
                                :key="`ar-hide-${verseKey(verse)}`"
                                type="button"
                                class="w-full rounded-xl border border-dashed border-emerald-brand/30 bg-sage-soft/50 px-4 py-5 text-center text-xs font-semibold text-emerald-brand hover:bg-sage-soft transition-colors motion-reduce:transition-none"
                                @click="toggleReveal(revealedArabic, verseKey(verse))"
                            >
                                Teks Arab disembunyikan — ketuk untuk melihat ayat {{ verse.ayah_number }}
                            </button>
                        </Transition>
                        <button
                            v-if="hideArabic && isArabicVisible(verse)"
                            type="button"
                            class="mt-1 text-[11px] font-medium text-ink-muted underline hover:text-ink-primary"
                            @click="toggleReveal(revealedArabic, verseKey(verse))"
                        >
                            Sembunyikan lagi teks Arab
                        </button>
                    </div>

                    <!-- Transliterasi (jika diaktifkan server) -->
                    <div v-if="features.display_transliteration && verse.transliteration" class="min-w-0">
                        <Transition name="learning-reveal" mode="out-in">
                            <p
                                v-if="isTranslitVisible(verse)"
                                :key="`tr-show-${verseKey(verse)}`"
                                class="text-xs italic text-teal-brand leading-relaxed break-words"
                            >{{ verse.transliteration }}</p>
                            <button
                                v-else
                                :key="`tr-hide-${verseKey(verse)}`"
                                type="button"
                                class="w-full rounded-lg border border-dashed border-black/15 px-3 py-2 text-left text-[11px] text-ink-muted hover:bg-warm-white"
                                @click="toggleReveal(revealedTranslit, verseKey(verse))"
                            >
                                Transliterasi disembunyikan — ketuk untuk membuka
                            </button>
                        </Transition>
                    </div>

                    <!-- Terjemahan (jika diaktifkan server) -->
                    <div v-if="features.display_translation && verse.translation_id" class="min-w-0">
                        <Transition name="learning-reveal" mode="out-in">
                            <p
                                v-if="isTranslationVisible(verse)"
                                :key="`id-show-${verseKey(verse)}`"
                                class="text-sm text-ink-muted leading-relaxed break-words"
                            >{{ verse.translation_id }}</p>
                            <button
                                v-else
                                :key="`id-hide-${verseKey(verse)}`"
                                type="button"
                                class="w-full rounded-lg border border-dashed border-black/15 px-3 py-2 text-left text-[11px] text-ink-muted hover:bg-warm-white"
                                @click="toggleReveal(revealedTranslation, verseKey(verse))"
                            >
                                Terjemahan disembunyikan — ketuk untuk membuka
                            </button>
                        </Transition>
                    </div>

                    <!-- Kontrol Hitungan Ulang & Status Hafalan -->
                    <div v-if="storageSupported" class="pt-3 border-t border-black/5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="space-y-1 min-w-0">
                                <p class="text-[11px] font-semibold text-ink-muted">Pengulangan Manual</p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        :disabled="isBusy(verseKey(verse)) || !(recordFor(verse)?.repeat_count > 0)"
                                        class="w-8 h-8 rounded-lg border border-black/15 text-sm font-bold text-ink-primary hover:bg-warm-white disabled:opacity-40"
                                        aria-label="Kurangi pengulangan"
                                        @click="emit('repeat-ayah', {
                                            surahNumber: verse.surah_number,
                                            ayahNumber: verse.ayah_number,
                                            surahSlug: activeSurahDetail.surah.slug,
                                            surahLatinName: activeSurahDetail.surah.latin_name,
                                            delta: -1,
                                        })"
                                    >-</button>
                                    <span class="min-w-[3.75rem] text-center text-sm font-bold text-emerald-brand tabular-nums">
                                        {{ recordFor(verse)?.repeat_count || 0 }} / {{ repeatTarget }}
                                    </span>
                                    <button
                                        type="button"
                                        :disabled="isBusy(verseKey(verse))"
                                        class="px-3 h-8 rounded-lg bg-emerald-brand text-warm-white text-xs font-semibold hover:bg-dark-brand disabled:opacity-50"
                                        @click="emit('repeat-ayah', {
                                            surahNumber: verse.surah_number,
                                            ayahNumber: verse.ayah_number,
                                            surahSlug: activeSurahDetail.surah.slug,
                                            surahLatinName: activeSurahDetail.surah.latin_name,
                                            delta: 1,
                                        })"
                                    >+1 Ulang</button>
                                </div>
                            </div>

                            <!-- Status Hafalan -->
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="st in MEMORIZATION_STATUSES"
                                    :key="st.value"
                                    type="button"
                                    :disabled="isBusy(verseKey(verse))"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors motion-reduce:transition-none disabled:opacity-50"
                                    :class="(recordFor(verse)?.status || 'belum') === st.value
                                        ? 'border-emerald-brand bg-emerald-brand text-warm-white'
                                        : 'border-black/10 bg-warm-white text-ink-primary hover:border-emerald-brand/50'"
                                    @click="emit('set-status', {
                                        surahNumber: verse.surah_number,
                                        ayahNumber: verse.ayah_number,
                                        surahSlug: activeSurahDetail.surah.slug,
                                        surahLatinName: activeSurahDetail.surah.latin_name,
                                        status: st.value,
                                    })"
                                >
                                    {{ st.shortLabel }}
                                </button>
                            </div>
                        </div>

                        <!-- Progress mini pengulangan -->
                        <div class="h-1.5 w-full rounded-full bg-sage-soft overflow-hidden" aria-hidden="true">
                            <div
                                class="h-full rounded-full bg-gold-brand transition-[width] duration-300 ease-out motion-reduce:transition-none"
                                :style="{ width: `${Math.min(100, Math.round(((recordFor(verse)?.repeat_count || 0) / repeatTarget) * 100))}%` }"
                            />
                        </div>

                        <!-- Catatan singkat per ayat -->
                        <div class="space-y-1.5">
                            <div v-if="editingNoteKey === verseKey(verse)" class="flex flex-col sm:flex-row gap-2">
                                <input
                                    v-model="noteDraft"
                                    type="text"
                                    maxlength="160"
                                    placeholder="Catatan singkat pribadi (maks. 160 karakter)..."
                                    class="flex-1 min-w-0 rounded-lg border border-black/15 px-3 py-1.5 text-xs text-ink-primary"
                                />
                                <div class="flex gap-1.5">
                                    <button
                                        type="button"
                                        class="px-3 py-1.5 rounded-lg bg-teal-brand text-white text-xs font-semibold"
                                        @click="submitNote(verse)"
                                    >Simpan</button>
                                    <button
                                        type="button"
                                        class="px-3 py-1.5 rounded-lg bg-sage-soft text-ink-primary text-xs font-medium"
                                        @click="cancelNoteEdit"
                                    >Batal</button>
                                </div>
                            </div>
                            <div v-else class="flex flex-wrap items-center justify-between gap-2">
                                <p v-if="recordFor(verse)?.note" class="text-xs text-ink-muted italic break-words">
                                    Catatan: {{ recordFor(verse).note }}
                                </p>
                                <button
                                    type="button"
                                    class="text-[11px] font-semibold text-teal-brand hover:underline"
                                    @click="startNoteEdit(verse)"
                                >
                                    {{ recordFor(verse)?.note ? 'Ubah Catatan' : '+ Tambah Catatan' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Atribusi Sumber Data -->
            <footer
                v-if="activeSurahDetail.source"
                class="rounded-[var(--radius-lg)] bg-sage-soft/70 border border-black/5 px-4 py-3 text-[11px] text-ink-muted space-y-0.5 leading-relaxed"
            >
                <p>
                    Sumber data ayat:
                    <a
                        v-if="safeAttributionUrl"
                        :href="safeAttributionUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-emerald-brand underline"
                    >{{ activeSurahDetail.source.attribution?.name || activeSurahDetail.source.provider }}</a>
                    <span v-else class="font-semibold text-emerald-brand">{{ activeSurahDetail.source.attribution?.name || activeSurahDetail.source.provider }}</span>
                    <span v-if="formattedRetrievedAt"> · Diambil {{ formattedRetrievedAt }}</span>
                </p>
                <p>Teks Al-Qur'an ditampilkan sesuai sumber aslinya.</p>
            </footer>
        </template>
    </div>
</template>

<style scoped>
.learning-reveal-enter-active,
.learning-reveal-leave-active {
    transition: opacity 180ms ease;
}
.learning-reveal-enter-from,
.learning-reveal-leave-to {
    opacity: 0;
}
@media (prefers-reduced-motion: reduce) {
    .learning-reveal-enter-active,
    .learning-reveal-leave-active {
        transition: none;
    }
}
</style>
