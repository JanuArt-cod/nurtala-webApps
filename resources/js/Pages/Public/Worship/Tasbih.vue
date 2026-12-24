<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import TasbihResetModal from '@/Components/Tasbih/TasbihResetModal.vue';
import TasbihTargetModal from '@/Components/Tasbih/TasbihTargetModal.vue';
import TasbihZikirSheet from '@/Components/Tasbih/TasbihZikirSheet.vue';
import { useReducedMotion } from '@/Composables/useReducedMotion';
import { ROUTES } from '@/Config/routes';
import TasbihLayout from '@/Layouts/TasbihLayout.vue';
import {
    deleteTasbihSession,
    loadTasbihSessions,
    loadTasbihState,
    saveTasbihSession,
    saveTasbihState,
} from '@/Services/indexeddb/tasbihStorage';
import {
    DEFAULT_PRESET_ID,
    formatCounter,
    formatDuration,
    isVibrationSupported,
    resolveActiveZikir,
    triggerVibration,
} from '@/Services/tasbih/tasbihConfig';

defineProps({
    policy: { type: Object, default: () => ({}) },
    meta: { type: Object, default: () => ({}) },
});

const RING_RADIUS = 102;
const RING_CIRCUMFERENCE = 2 * Math.PI * RING_RADIUS;

const { prefersReduced } = useReducedMotion();

// State utama sesi
const activePresetId = ref(DEFAULT_PRESET_ID);
const customZikir = ref(null);
const target = ref(100);
const round = ref(1);
const count = ref(0);
const totalTaps = ref(0);
const elapsedSeconds = ref(0);
const vibrationEnabled = ref(false);
const vibrationSupported = ref(false);

// State penyimpanan & feedback
const storageSupported = ref(true);
const storageWarning = ref('');
const sessions = ref([]);
const loadingSessions = ref(false);
const isSavingSession = ref(false);
const toastMessage = ref('');
const liveAnnouncement = ref('');

// State modal
const showZikirSheet = ref(false);
const zikirSheetInitialTab = ref('presets');
const showTargetModal = ref(false);
const showResetModal = ref(false);

// State timer & motion
const timerRunning = ref(false);
const countPulsing = ref(false);
const roundGlowActive = ref(false);
const ripples = ref([]);

let timerHandle = null;
let lastTickMs = 0;
let elapsedMsAccum = 0;
let persistTimeout = null;
let toastTimeout = null;
let pulseTimeout = null;
let glowTimeout = null;
let rippleSeq = 0;
const rippleTimers = new Set();

const activeZikir = computed(() => resolveActiveZikir(activePresetId.value, customZikir.value));
const formattedCount = computed(() => formatCounter(count.value));
const formattedTimer = computed(() => formatDuration(elapsedSeconds.value));
const hasActiveProgress = computed(() => count.value > 0 || totalTaps.value > 0 || elapsedSeconds.value > 0);
const isTargetComplete = computed(() => target.value > 0 && count.value >= target.value);

const progressRatio = computed(() => {
    if (target.value <= 0) return 0;
    return Math.min(1, Math.max(0, count.value / target.value));
});

const progressDashOffset = computed(() => {
    if (target.value <= 0) return RING_CIRCUMFERENCE;
    return RING_CIRCUMFERENCE * (1 - progressRatio.value);
});

const countButtonLabel = computed(() => {
    if (target.value > 0) {
        return `Ketuk zikir ${activeZikir.value.transliteration}. Hitungan ${count.value} dari ${target.value}, putaran ${round.value}.`;
    }
    return `Ketuk zikir ${activeZikir.value.transliteration}. Hitungan ${count.value}, mode bebas.`;
});

function showToast(message, durationMs = 2800) {
    toastMessage.value = message;
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toastMessage.value = '';
    }, durationMs);
}

function announce(message) {
    liveAnnouncement.value = '';
    requestAnimationFrame(() => {
        liveAnnouncement.value = message;
    });
}

function currentStatePayload() {
    return {
        active_preset_id: activePresetId.value,
        custom_zikir: customZikir.value,
        target: target.value,
        round: round.value,
        count: count.value,
        total_taps: totalTaps.value,
        elapsed_seconds: elapsedSeconds.value,
        vibration_enabled: vibrationEnabled.value,
    };
}

async function flushPersist() {
    clearTimeout(persistTimeout);
    persistTimeout = null;
    if (!storageSupported.value) return;

    try {
        await saveTasbihState(currentStatePayload());
        storageWarning.value = '';
    } catch (err) {
        storageWarning.value = err?.message || 'Progres tasbih belum dapat disimpan ke penyimpanan lokal.';
    }
}

function schedulePersist() {
    if (!storageSupported.value) return;
    clearTimeout(persistTimeout);
    persistTimeout = setTimeout(() => {
        void flushPersist();
    }, 450);
}

function startTimer() {
    if (timerRunning.value) return;
    timerRunning.value = true;
    lastTickMs = Date.now();
    elapsedMsAccum = elapsedSeconds.value * 1000;

    timerHandle = setInterval(() => {
        const now = Date.now();
        const delta = Math.max(0, Math.min(now - lastTickMs, 2000));
        lastTickMs = now;
        elapsedMsAccum += delta;
        elapsedSeconds.value = Math.floor(elapsedMsAccum / 1000);
    }, 500);
}

function stopTimer() {
    if (timerHandle !== null) {
        clearInterval(timerHandle);
        timerHandle = null;
    }
    if (timerRunning.value) {
        const now = Date.now();
        const delta = Math.max(0, Math.min(now - lastTickMs, 2000));
        elapsedMsAccum += delta;
        elapsedSeconds.value = Math.floor(elapsedMsAccum / 1000);
    }
    timerRunning.value = false;
}

function toggleTimer() {
    if (!hasActiveProgress.value && !timerRunning.value) {
        startTimer();
        showToast('Timer dimulai.');
        return;
    }
    if (timerRunning.value) {
        stopTimer();
        void flushPersist();
        showToast('Timer dijeda.');
    } else {
        startTimer();
        showToast('Timer dilanjutkan.');
    }
}

function triggerTapMotion() {
    if (prefersReduced.value) return;

    countPulsing.value = false;
    clearTimeout(pulseTimeout);
    requestAnimationFrame(() => {
        countPulsing.value = true;
        pulseTimeout = setTimeout(() => {
            countPulsing.value = false;
        }, 160);
    });

    const id = (rippleSeq += 1);
    ripples.value = [...ripples.value.slice(-2), id];
    const t = setTimeout(() => {
        ripples.value = ripples.value.filter((item) => item !== id);
        rippleTimers.delete(t);
    }, 440);
    rippleTimers.add(t);
}

function triggerRoundGlow() {
    if (prefersReduced.value) return;
    roundGlowActive.value = false;
    clearTimeout(glowTimeout);
    requestAnimationFrame(() => {
        roundGlowActive.value = true;
        glowTimeout = setTimeout(() => {
            roundGlowActive.value = false;
        }, 560);
    });
}

function handleTap() {
    if (!timerRunning.value) {
        startTimer();
    }

    let completedThisTap = false;

    if (target.value > 0 && count.value >= target.value) {
        // Ketukan setelah target penuh langsung memulai putaran baru di angka 1 (tidak kehilangan tap)
        round.value += 1;
        count.value = 1;
    } else {
        count.value += 1;
        if (target.value > 0 && count.value === target.value) {
            completedThisTap = true;
        }
    }

    totalTaps.value += 1;
    triggerTapMotion();

    if (completedThisTap) {
        triggerRoundGlow();
        if (vibrationEnabled.value && vibrationSupported.value) {
            triggerVibration([45, 70, 45]);
        }
        announce(`Target ${target.value} tercapai pada putaran ${round.value}. Ketuk lagi untuk memulai putaran ${round.value + 1}.`);
        showToast(`Putaran ${round.value} selesai (${target.value}×).`, 2600);
    } else if (vibrationEnabled.value && vibrationSupported.value) {
        triggerVibration(18);
    }

    schedulePersist();
}

function openZikirSheet(tab = 'presets') {
    zikirSheetInitialTab.value = tab;
    showZikirSheet.value = true;
}

function resetCounterState() {
    stopTimer();
    count.value = 0;
    round.value = 1;
    totalTaps.value = 0;
    elapsedSeconds.value = 0;
    elapsedMsAccum = 0;
}

function handleSelectPreset(preset, options = { resetCounter: true }) {
    activePresetId.value = preset.id;
    target.value = preset.defaultTarget;
    if (options.resetCounter) {
        resetCounterState();
    }
    void flushPersist();
    announce(`Zikir diganti ke ${preset.transliteration}.`);
}

function handleSaveCustom(customPayload, options = { resetCounter: true }) {
    customZikir.value = customPayload;
    activePresetId.value = customPayload.id;
    target.value = customPayload.defaultTarget;
    if (options.resetCounter) {
        resetCounterState();
    }
    void flushPersist();
    announce(`Zikir kustom ${customPayload.transliteration} diaktifkan.`);
}

function handleSelectTarget(nextTarget) {
    target.value = nextTarget;
    if (nextTarget === 0) {
        showToast('Mode bebas aktif (tanpa target putaran).');
    } else if (count.value >= nextTarget) {
        showToast(`Target diubah ke ${nextTarget}. Ketuk untuk lanjut ke putaran ${round.value + 1}.`, 3000);
    } else {
        showToast(`Target diatur ke ${nextTarget}.`);
    }
    void flushPersist();
}

function requestReset() {
    if (!hasActiveProgress.value) {
        showToast('Belum ada hitungan untuk diulang.');
        return;
    }
    showResetModal.value = true;
}

function confirmReset() {
    showResetModal.value = false;
    resetCounterState();
    void flushPersist();
    announce('Hitungan tasbih diulang ke 0.');
    showToast('Hitungan diulang ke 000.');
}

async function fetchSessions() {
    if (!storageSupported.value) return;
    loadingSessions.value = true;
    try {
        const res = await loadTasbihSessions();
        storageSupported.value = res.supported;
        sessions.value = res.sessions;
    } catch {
        storageWarning.value = 'Riwayat tasbih belum dapat dibaca dari penyimpanan lokal.';
    } finally {
        loadingSessions.value = false;
    }
}

async function handleSaveSession() {
    if (isSavingSession.value) return;

    if (totalTaps.value <= 0 && count.value <= 0) {
        showToast('Belum ada hitungan untuk disimpan.');
        return;
    }

    if (!storageSupported.value) {
        showToast('Penyimpanan lokal tidak tersedia pada browser ini.');
        return;
    }

    isSavingSession.value = true;
    try {
        const completedRounds = target.value > 0
            ? (count.value >= target.value ? round.value : Math.max(0, round.value - 1))
            : 0;

        const saved = await saveTasbihSession({
            presetId: activeZikir.value.id,
            title: activeZikir.value.transliteration,
            arabic: activeZikir.value.arabic,
            transliteration: activeZikir.value.transliteration,
            target: target.value,
            round: round.value,
            currentCount: count.value,
            completedRounds,
            totalTaps: Math.max(totalTaps.value, count.value),
            durationSeconds: elapsedSeconds.value,
        });

        await flushPersist();
        sessions.value = [saved, ...sessions.value.filter((item) => item.id !== saved.id)].slice(0, 50);
        announce(`Sesi ${saved.amount} hitungan tersimpan di perangkat.`);
        showToast(`Sesi disimpan (${saved.amount} hitungan). Hitungan tetap dilanjutkan.`, 3400);
    } catch (err) {
        showToast(err?.message || 'Gagal menyimpan sesi tasbih ke perangkat.');
    } finally {
        isSavingSession.value = false;
    }
}

async function handleDeleteSession(id) {
    try {
        await deleteTasbihSession(id);
        sessions.value = sessions.value.filter((item) => item.id !== id);
        showToast('Riwayat sesi dihapus.');
    } catch (err) {
        showToast(err?.message || 'Gagal menghapus riwayat sesi.');
    }
}

function toggleVibration() {
    if (!vibrationSupported.value) {
        showToast('Fitur getar tidak didukung di perangkat atau browser ini.');
        return;
    }

    vibrationEnabled.value = !vibrationEnabled.value;
    if (vibrationEnabled.value) {
        triggerVibration(25);
        showToast('Getar aktif.');
        announce('Getar tasbih diaktifkan.');
    } else {
        showToast('Getar dinonaktifkan.');
        announce('Getar tasbih dinonaktifkan.');
    }
    void flushPersist();
}

function goBack() {
    void flushPersist();
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
        return;
    }
    router.visit(ROUTES.worship);
}

function handleVisibilityChange() {
    if (document.visibilityState === 'hidden') {
        stopTimer();
        void flushPersist();
    }
}

function handlePageLeave() {
    stopTimer();
    void flushPersist();
}

function handleGlobalKeydown(event) {
    if (event.repeat || event.metaKey || event.ctrlKey || event.altKey) return;
    if (showZikirSheet.value || showTargetModal.value || showResetModal.value) return;
    if (event.code !== 'Space') return;

    const tag = event.target?.tagName;
    if (['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON', 'A'].includes(tag) || event.target?.isContentEditable) {
        return;
    }

    event.preventDefault();
    handleTap();
}

onMounted(async () => {
    vibrationSupported.value = isVibrationSupported();

    try {
        const res = await loadTasbihState();
        storageSupported.value = res.supported;

        if (!res.supported) {
            storageWarning.value = 'Penyimpanan lokal tidak tersedia — hitungan sesi ini tidak tersimpan bila halaman ditutup.';
        } else {
            const s = res.state;
            activePresetId.value = s.active_preset_id;
            customZikir.value = s.custom_zikir;
            target.value = s.target;
            round.value = s.round;
            count.value = s.count;
            totalTaps.value = s.total_taps;
            elapsedSeconds.value = s.elapsed_seconds;
            elapsedMsAccum = s.elapsed_seconds * 1000;
            vibrationEnabled.value = vibrationSupported.value ? s.vibration_enabled : false;
        }
    } catch {
        storageWarning.value = 'Gagal membaca data tersimpan. Tasbih tetap dapat digunakan sementara.';
    }

    if (storageSupported.value) {
        void fetchSessions();
    }

    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('pagehide', handlePageLeave);
    window.addEventListener('beforeunload', handlePageLeave);
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    stopTimer();
    void flushPersist();
    clearTimeout(toastTimeout);
    clearTimeout(pulseTimeout);
    clearTimeout(glowTimeout);
    rippleTimers.forEach((t) => clearTimeout(t));
    rippleTimers.clear();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    window.removeEventListener('pagehide', handlePageLeave);
    window.removeEventListener('beforeunload', handlePageLeave);
    window.removeEventListener('keydown', handleGlobalKeydown);
});
</script>

<template>
    <Head :title="meta?.title || 'Tasbih Digital'">
        <meta v-if="meta?.description" name="description" :content="meta.description" />
    </Head>

    <TasbihLayout>
        <div class="flex-1 flex flex-col justify-between gap-4 min-w-0">
            <!-- Header Atas -->
            <header class="space-y-3 shrink-0">
                <div class="grid grid-cols-[auto_1fr_auto] items-center gap-2">
                    <button
                        type="button"
                        class="w-11 h-11 rounded-full bg-white/6 hover:bg-white/12 border border-white/15 flex items-center justify-center text-[#F8F8F3] transition active:scale-95"
                        aria-label="Kembali ke halaman sebelumnya"
                        @click="goBack"
                    >
                        <AppIcon name="arrow-left" :size="20" />
                    </button>

                    <h1 class="text-center text-base sm:text-lg font-semibold tracking-tight text-[#F8F8F3] truncate px-1">
                        Tasbih Digital
                    </h1>

                    <button
                        type="button"
                        class="min-h-[38px] px-3 rounded-full bg-[#D6AD55]/10 hover:bg-[#D6AD55]/18 border border-[#D6AD55]/45 text-[#E8C572] text-xs font-semibold flex items-center gap-1.5 transition active:scale-95"
                        aria-label="Pilih zikir dan lihat riwayat"
                        @click="openZikirSheet('presets')"
                    >
                        <AppIcon name="swap" :size="14" />
                        <span>Zikir</span>
                    </button>
                </div>

                <!-- Bar Putaran & Target -->
                <div class="flex items-center justify-between gap-3 px-0.5 text-sm">
                    <div class="text-[#B7C7C0] tabular-nums min-w-0">
                        <template v-if="target > 0">
                            Putaran: <strong class="text-[#F8F8F3] font-semibold">{{ round }}</strong>
                        </template>
                        <template v-else>
                            Mode: <strong class="text-[#F8F8F3] font-semibold">Bebas</strong>
                        </template>
                        <span v-if="target > 0 && round > 1" class="block text-[11px] text-[#8FA89F]">
                            Total {{ totalTaps }} hitungan
                        </span>
                    </div>

                    <button
                        type="button"
                        class="shrink-0 flex items-center gap-2 text-xs text-[#B7C7C0] hover:text-[#F8F8F3] transition"
                        aria-label="Ubah target hitungan"
                        @click="showTargetModal = true"
                    >
                        <span>Target:</span>
                        <span
                            class="min-h-[32px] px-3 rounded-full border border-[#D6AD55]/55 bg-[#D6AD55]/10 text-[#E8C572] font-semibold tabular-nums flex items-center gap-1"
                        >
                            <span>{{ target > 0 ? target : 'Bebas' }}</span>
                            <AppIcon name="chevron-down" :size="14" />
                        </span>
                    </button>
                </div>

                <!-- Peringatan Storage bila IndexedDB tidak tersedia/penuh -->
                <div
                    v-if="storageWarning"
                    role="status"
                    class="rounded-2xl bg-[#FDF3DC]/12 border border-[#D6AD55]/45 px-3.5 py-2 text-xs text-[#F2D38B] text-center"
                >
                    {{ storageWarning }}
                </div>
            </header>

            <!-- Area Utama Fokus (Zikir, Timer, Hitungan, Tombol Ketuk) -->
            <section class="flex-1 flex flex-col items-center justify-center gap-4 sm:gap-5 py-2 min-w-0">
                <!-- Teks Zikir -->
                <div class="text-center space-y-2 w-full max-w-[380px] min-w-0">
                    <p
                        v-if="activeZikir.arabic"
                        class="text-[clamp(2rem,9.5vw,2.75rem)] leading-[1.75] font-medium text-[#F8F8F3] px-1"
                        style="font-family: var(--font-arabic); text-align: center;"
                        dir="rtl"
                        lang="ar"
                    >
                        {{ activeZikir.arabic }}
                    </p>
                    <p class="text-sm sm:text-base font-medium text-[#60BE9E]">
                        {{ activeZikir.transliteration }}
                    </p>
                    <p class="text-xs sm:text-sm text-[#B7C7C0]">
                        {{ activeZikir.meaning }}
                    </p>
                </div>

                <!-- Pill Timer Sesi (klik untuk jeda/lanjut) -->
                <button
                    type="button"
                    class="min-h-[34px] px-4 rounded-full bg-white/7 hover:bg-white/12 border border-white/14 text-xs sm:text-sm font-semibold tabular-nums text-[#F8F8F3] flex items-center gap-2 transition active:scale-95"
                    :aria-label="timerRunning ? `Jeda timer sesi (${formattedTimer})` : `Lanjutkan timer sesi (${formattedTimer})`"
                    @click="toggleTimer"
                >
                    <AppIcon :name="timerRunning ? 'timer' : hasActiveProgress ? 'pause' : 'timer'" :size="15" class="text-[#C7D8D1]" />
                    <span>{{ formattedTimer }}</span>
                </button>

                <!-- Angka Counter Emas -->
                <div class="text-center select-none pt-1">
                    <p class="text-xs sm:text-sm font-medium text-[#DCE6E1] mb-1">Hitungan Tasbih</p>
                    <p
                        class="text-[clamp(3.75rem,17vw,4.85rem)] leading-none font-bold tracking-[0.04em] text-[#D6AD55] tabular-nums inline-block"
                        :class="{ 'tasbih-count-pulse': countPulsing && !prefersReduced }"
                    >
                        {{ formattedCount }}
                    </p>
                </div>

                <!-- Tombol Lingkaran Besar "Ketuk Zikir" + Progress Ring Emas -->
                <div class="relative flex items-center justify-center w-[clamp(184px,54vw,224px)] h-[clamp(184px,54vw,224px)] my-1">
                    <!-- Ring Progress SVG -->
                    <svg
                        viewBox="0 0 220 220"
                        class="absolute inset-0 w-full h-full pointer-events-none"
                        aria-hidden="true"
                    >
                        <!-- Track Luar Halus -->
                        <circle
                            cx="110"
                            cy="110"
                            :r="RING_RADIUS"
                            fill="none"
                            stroke="rgba(214, 173, 85, 0.2)"
                            stroke-width="2"
                        />
                        <!-- Arc Progres Emas -->
                        <circle
                            v-if="target > 0"
                            cx="110"
                            cy="110"
                            :r="RING_RADIUS"
                            fill="none"
                            stroke="#D6AD55"
                            stroke-width="3.5"
                            stroke-linecap="round"
                            :stroke-dasharray="RING_CIRCUMFERENCE"
                            :stroke-dashoffset="progressDashOffset"
                            transform="rotate(-90 110 110)"
                            :class="prefersReduced ? '' : 'transition-[stroke-dashoffset] duration-200 ease-out'"
                        />
                    </svg>

                    <!-- Ripple saat diketuk -->
                    <span
                        v-for="rippleId in ripples"
                        :key="rippleId"
                        class="tasbih-ripple absolute w-[80%] h-[80%] rounded-full border-2 border-[#D6AD55]/60 pointer-events-none"
                        aria-hidden="true"
                    />

                    <!-- Halo selesai 1 putaran -->
                    <span
                        v-if="roundGlowActive"
                        class="tasbih-round-glow absolute w-[92%] h-[92%] rounded-full border-2 border-[#EED085] pointer-events-none"
                        aria-hidden="true"
                    />

                    <!-- Tombol Ketuk -->
                    <button
                        type="button"
                        class="tasbih-tap-button relative z-10 w-[80%] h-[80%] rounded-full flex flex-col items-center justify-center gap-2 border border-[#D6AD55]/80 text-[#F8F8F3] shadow-[0_14px_34px_-12px_rgba(0,0,0,0.65)] select-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#D6AD55]"
                        :aria-label="countButtonLabel"
                        @click="handleTap"
                    >
                        <AppIcon name="touch" :size="36" class="text-[#E2BF6B]" />
                        <span class="text-sm sm:text-base font-semibold tracking-tight">Ketuk Zikir</span>
                    </button>
                </div>

                <!-- Notifikasi / Feedback Halus -->
                <div class="min-h-[32px] flex items-center justify-center w-full px-2">
                    <div
                        v-if="toastMessage"
                        role="status"
                        aria-live="polite"
                        class="inline-flex items-center gap-2 rounded-full bg-[#1C3F37] border border-[#D6AD55]/35 px-3.5 py-1.5 text-xs text-[#F2D38B] text-center"
                    >
                        <span>{{ toastMessage }}</span>
                        <button
                            v-if="toastMessage.startsWith('Sesi disimpan')"
                            type="button"
                            class="underline underline-offset-2 font-semibold text-[#F8F8F3] hover:text-[#D6AD55]"
                            @click="openZikirSheet('history')"
                        >
                            Riwayat
                        </button>
                    </div>
                    <p
                        v-else-if="isTargetComplete"
                        class="text-xs text-[#E8C572] text-center font-medium"
                    >
                        Putaran {{ round }} selesai — ketuk untuk lanjut ke putaran {{ round + 1 }}
                    </p>
                </div>
            </section>

            <!-- Bar Aksi Bawah: Ulangi, Simpan, Getar -->
            <footer class="shrink-0 border-t border-white/10 pt-4 pb-1">
                <div class="grid grid-cols-3 gap-2 items-start">
                    <!-- Ulangi -->
                    <button
                        type="button"
                        class="group flex flex-col items-center gap-1.5 py-1 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D6AD55] rounded-xl"
                        :disabled="!hasActiveProgress"
                        :class="hasActiveProgress ? 'opacity-100' : 'opacity-45 cursor-not-allowed'"
                        aria-label="Ulangi hitungan tasbih"
                        @click="requestReset"
                    >
                        <span class="w-12 h-12 rounded-full border border-white/25 bg-white/5 group-hover:bg-white/12 group-active:scale-95 flex items-center justify-center transition">
                            <AppIcon name="rotate-ccw" :size="20" />
                        </span>
                        <span class="text-xs font-medium text-[#D5E1DC]">Ulangi</span>
                    </button>

                    <!-- Simpan -->
                    <button
                        type="button"
                        class="group flex flex-col items-center gap-1.5 py-1 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D6AD55] rounded-xl"
                        :disabled="isSavingSession"
                        aria-label="Simpan sesi tasbih ke perangkat"
                        @click="handleSaveSession"
                    >
                        <span class="w-12 h-12 rounded-full border border-[#D6AD55]/80 bg-[#D6AD55]/12 group-hover:bg-[#D6AD55]/22 group-active:scale-95 flex items-center justify-center text-[#E2BF6B] transition">
                            <AppIcon name="bookmark-plus" :size="20" />
                        </span>
                        <span class="text-xs font-semibold text-[#D6AD55]">
                            {{ isSavingSession ? 'Menyimpan...' : 'Simpan' }}
                        </span>
                    </button>

                    <!-- Getar -->
                    <button
                        type="button"
                        class="group flex flex-col items-center gap-1.5 py-1 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D6AD55] rounded-xl"
                        :aria-pressed="vibrationEnabled"
                        :aria-label="vibrationSupported
                            ? (vibrationEnabled ? 'Matikan getar tasbih' : 'Aktifkan getar tasbih')
                            : 'Getar tidak didukung di perangkat ini'"
                        @click="toggleVibration"
                    >
                        <span
                            class="relative w-12 h-12 rounded-full border flex items-center justify-center group-active:scale-95 transition"
                            :class="vibrationEnabled
                                ? 'border-[#60BE9E] bg-[#0B6652]/55 text-[#F8F8F3]'
                                : 'border-white/25 bg-white/5 group-hover:bg-white/12 text-[#E5ECE9]'"
                        >
                            <AppIcon name="vibrate" :size="20" />
                            <span
                                v-if="vibrationEnabled"
                                class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#D6AD55]"
                                aria-hidden="true"
                            />
                        </span>
                        <span
                            class="text-xs font-medium"
                            :class="vibrationEnabled ? 'text-[#7AD2B6]' : 'text-[#D5E1DC]'"
                        >
                            {{ vibrationEnabled ? 'Getar On' : 'Getar' }}
                        </span>
                    </button>
                </div>
            </footer>
        </div>

        <!-- Pengumuman screen reader -->
        <p class="sr-only" aria-live="polite">{{ liveAnnouncement }}</p>

        <!-- Modals -->
        <TasbihZikirSheet
            :open="showZikirSheet"
            :initial-tab="zikirSheetInitialTab"
            :active-preset-id="activePresetId"
            :custom-zikir="customZikir"
            :has-active-progress="hasActiveProgress"
            :sessions="sessions"
            :storage-supported="storageSupported"
            :loading-sessions="loadingSessions"
            @close="showZikirSheet = false"
            @select-preset="handleSelectPreset"
            @save-custom="handleSaveCustom"
            @delete-session="handleDeleteSession"
            @request-sessions="fetchSessions"
        />

        <TasbihTargetModal
            :open="showTargetModal"
            :current-target="target"
            @close="showTargetModal = false"
            @select-target="handleSelectTarget"
        />

        <TasbihResetModal
            :open="showResetModal"
            :total-taps="totalTaps"
            :round="round"
            :elapsed-seconds="elapsedSeconds"
            :target="target"
            @cancel="showResetModal = false"
            @confirm="confirmReset"
        />
    </TasbihLayout>
</template>

<style scoped>
.tasbih-tap-button {
    touch-action: manipulation;
    background: radial-gradient(circle at 50% 34%, #0d7a60 0%, #075946 58%, #053e31 100%);
    transition: transform 110ms ease-out, filter 110ms ease-out;
}

.tasbih-tap-button:hover {
    filter: brightness(1.06);
}

.tasbih-tap-button:active {
    transform: scale(0.95);
    filter: brightness(0.96);
}

@media (prefers-reduced-motion: reduce) {
    .tasbih-tap-button {
        transition: none;
    }

    .tasbih-tap-button:active {
        transform: none;
    }
}
</style>
