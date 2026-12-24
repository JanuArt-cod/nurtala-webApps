<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import {
    CUSTOM_PRESET_ID,
    ZIKIR_PRESETS,
    clampTarget,
    formatDuration,
    formatSessionTimestamp,
    sanitizeText,
} from '@/Services/tasbih/tasbihConfig';

const props = defineProps({
    open: { type: Boolean, default: false },
    initialTab: { type: String, default: 'presets' },
    activePresetId: { type: String, default: 'allahu-akbar' },
    customZikir: { type: Object, default: null },
    hasActiveProgress: { type: Boolean, default: false },
    sessions: { type: Array, default: () => [] },
    storageSupported: { type: Boolean, default: true },
    loadingSessions: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'select-preset', 'save-custom', 'delete-session', 'request-sessions']);

const activeTab = ref('presets');
const showCustomForm = ref(false);
const customTransliteration = ref('');
const customArabic = ref('');
const customMeaning = ref('');
const customDefaultTarget = ref(33);
const customError = ref('');
const pendingPreset = ref(null);
const closeBtnRef = ref(null);
const lastFocusedElement = ref(null);

function syncCustomFields() {
    customTransliteration.value = props.customZikir?.transliteration || '';
    customArabic.value = props.customZikir?.arabic || '';
    customMeaning.value = props.customZikir?.meaning || '';
    customDefaultTarget.value = props.customZikir?.defaultTarget ?? 33;
    customError.value = '';
}

function handleKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        event.preventDefault();
        emit('close');
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (typeof document === 'undefined') return;

        if (isOpen) {
            lastFocusedElement.value = document.activeElement;
            activeTab.value = props.initialTab === 'history' ? 'history' : 'presets';
            pendingPreset.value = null;
            showCustomForm.value = props.activePresetId === CUSTOM_PRESET_ID;
            syncCustomFields();
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', handleKeydown);

            if (activeTab.value === 'history') {
                emit('request-sessions');
            }

            await nextTick();
            closeBtnRef.value?.focus();
        } else {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', handleKeydown);
            lastFocusedElement.value?.focus?.();
        }
    },
);

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
        window.removeEventListener('keydown', handleKeydown);
    }
});

function switchTab(tab) {
    activeTab.value = tab;
    pendingPreset.value = null;
    if (tab === 'history') {
        emit('request-sessions');
    }
}

function choosePreset(preset) {
    if (preset.id === props.activePresetId) {
        emit('close');
        return;
    }

    if (props.hasActiveProgress) {
        pendingPreset.value = { type: 'preset', preset };
        return;
    }

    emit('select-preset', preset);
    emit('close');
}

function applyCustomZikir() {
    const transliteration = sanitizeText(customTransliteration.value, 80);
    const arabic = sanitizeText(customArabic.value, 200);
    const meaning = sanitizeText(customMeaning.value, 120);

    if (!transliteration && !arabic) {
        customError.value = 'Isi minimal nama/transliterasi atau teks Arab zikir.';
        return;
    }

    customError.value = '';
    const payload = {
        id: CUSTOM_PRESET_ID,
        arabic,
        transliteration: transliteration || 'Zikir Kustom',
        meaning: meaning || 'Bacaan pilihan pribadi',
        defaultTarget: clampTarget(customDefaultTarget.value),
        sourceNote: 'Zikir kustom (tersimpan di perangkat)',
    };

    if (props.hasActiveProgress && props.activePresetId !== CUSTOM_PRESET_ID) {
        pendingPreset.value = { type: 'custom', payload };
        return;
    }

    emit('save-custom', payload);
    emit('close');
}

function confirmPendingSwitch(resetCounter) {
    if (!pendingPreset.value) return;

    if (pendingPreset.value.type === 'preset') {
        emit('select-preset', pendingPreset.value.preset, { resetCounter });
    } else if (pendingPreset.value.type === 'custom') {
        emit('save-custom', pendingPreset.value.payload, { resetCounter });
    }

    pendingPreset.value = null;
    emit('close');
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/65 backdrop-blur-[2px] p-0 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tasbih-zikir-title"
            @click.self="emit('close')"
        >
            <div
                class="w-full max-w-[460px] max-h-[88dvh] bg-[#13302A] text-[#F8F8F3] border border-white/12 rounded-t-3xl sm:rounded-3xl shadow-2xl flex flex-col overflow-hidden"
            >
                <!-- Header -->
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-white/10 shrink-0">
                    <h2 id="tasbih-zikir-title" class="text-base font-semibold tracking-tight">
                        Zikir &amp; Riwayat
                    </h2>
                    <button
                        ref="closeBtnRef"
                        type="button"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-white/8 hover:bg-white/15 border border-white/12 transition"
                        aria-label="Tutup panel zikir"
                        @click="emit('close')"
                    >
                        <AppIcon name="close" :size="18" />
                    </button>
                </div>

                <!-- Tab Grid (2 kolom, tanpa scroll horizontal) -->
                <div class="grid grid-cols-2 gap-2 px-5 pt-4 pb-2 shrink-0" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'presets'"
                        class="min-h-[42px] rounded-xl text-sm font-medium border transition"
                        :class="activeTab === 'presets'
                            ? 'bg-[#D6AD55]/18 text-[#F2D38B] border-[#D6AD55]/60'
                            : 'bg-white/5 text-[#C1D1CB] border-white/10 hover:bg-white/10'"
                        @click="switchTab('presets')"
                    >
                        Pilih Zikir
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'history'"
                        class="min-h-[42px] rounded-xl text-sm font-medium border transition"
                        :class="activeTab === 'history'
                            ? 'bg-[#D6AD55]/18 text-[#F2D38B] border-[#D6AD55]/60'
                            : 'bg-white/5 text-[#C1D1CB] border-white/10 hover:bg-white/10'"
                        @click="switchTab('history')"
                    >
                        Riwayat ({{ sessions.length }})
                    </button>
                </div>

                <!-- Body Scroll Vertikal -->
                <div class="flex-1 overflow-y-auto px-5 py-3 space-y-3 min-w-0">
                    <!-- Konfirmasi jika ganti zikir saat hitungan sedang berjalan -->
                    <div
                        v-if="pendingPreset"
                        class="rounded-2xl bg-[#1D433B] border border-[#D6AD55]/50 p-4 space-y-3"
                    >
                        <p class="text-sm text-[#F8F8F3]">
                            Hitungan sesi saat ini masih berjalan. Bagaimana Anda ingin melanjutkan?
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="min-h-[42px] px-3 rounded-xl bg-[#D6AD55] text-[#142E2A] text-sm font-semibold hover:bg-[#e1bc6c] transition"
                                @click="confirmPendingSwitch(true)"
                            >
                                Ganti &amp; Mulai 0
                            </button>
                            <button
                                type="button"
                                class="min-h-[42px] px-3 rounded-xl bg-white/10 text-[#F8F8F3] border border-white/15 text-sm font-medium hover:bg-white/15 transition"
                                @click="confirmPendingSwitch(false)"
                            >
                                Ganti, Simpan Angka
                            </button>
                        </div>
                        <button
                            type="button"
                            class="w-full py-1.5 text-xs text-[#C1D1CB] hover:text-white underline underline-offset-2"
                            @click="pendingPreset = null"
                        >
                            Batal
                        </button>
                    </div>

                    <!-- Tab: Pilih Zikir -->
                    <template v-else-if="activeTab === 'presets'">
                        <div class="space-y-2">
                            <button
                                v-for="item in ZIKIR_PRESETS"
                                :key="item.id"
                                type="button"
                                class="w-full text-left rounded-2xl p-3.5 border transition flex flex-col gap-1"
                                :class="item.id === activePresetId
                                    ? 'bg-[#0A624E]/45 border-[#D6AD55]/70'
                                    : 'bg-white/5 border-white/10 hover:bg-white/10'"
                                @click="choosePreset(item)"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <p
                                        class="text-xl leading-relaxed text-[#F8F8F3] flex-1 min-w-0"
                                        style="font-family: var(--font-arabic); text-align: right;"
                                        dir="rtl"
                                        lang="ar"
                                    >
                                        {{ item.arabic }}
                                    </p>
                                    <span
                                        v-if="item.id === activePresetId"
                                        class="shrink-0 w-6 h-6 rounded-full bg-[#D6AD55] text-[#142E2A] flex items-center justify-center mt-1"
                                        aria-label="Sedang dipilih"
                                    >
                                        <AppIcon name="check" :size="14" />
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2 pt-0.5">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-[#7AD2B6]">{{ item.transliteration }}</p>
                                        <p class="text-xs text-[#B7C7C0]">{{ item.meaning }}</p>
                                    </div>
                                    <span class="shrink-0 text-[11px] font-medium px-2.5 py-1 rounded-full bg-white/8 text-[#E5ECE9] border border-white/10">
                                        {{ item.defaultTarget }}×
                                    </span>
                                </div>
                            </button>
                        </div>

                        <!-- Zikir Kustom -->
                        <div class="pt-2 border-t border-white/10">
                            <button
                                type="button"
                                class="w-full min-h-[44px] flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-white/5 border border-white/12 hover:bg-white/10 transition text-sm font-medium text-[#F2D38B]"
                                @click="showCustomForm = !showCustomForm"
                            >
                                <span class="flex items-center gap-2">
                                    <AppIcon name="plus" :size="16" />
                                    <span>{{ customZikir ? 'Ubah Zikir Kustom' : 'Buat Zikir Kustom' }}</span>
                                </span>
                                <AppIcon
                                    name="chevron-down"
                                    :size="16"
                                    class="transition-transform"
                                    :class="showCustomForm ? 'rotate-180' : ''"
                                />
                            </button>

                            <form v-if="showCustomForm" class="mt-3 space-y-3 bg-white/4 border border-white/10 rounded-2xl p-4" @submit.prevent="applyCustomZikir">
                                <div>
                                    <label for="custom-translit" class="block text-xs font-medium text-[#CFE0DA] mb-1">
                                        Nama / Transliterasi
                                    </label>
                                    <input
                                        id="custom-translit"
                                        v-model="customTransliteration"
                                        type="text"
                                        maxlength="80"
                                        placeholder="Contoh: Shalawat Ibrahimiyah"
                                        class="w-full min-h-[42px] px-3 rounded-xl bg-[#0D211D] border border-white/15 text-sm text-[#F8F8F3] placeholder-[#7B928A] focus:border-[#D6AD55] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="custom-arabic" class="block text-xs font-medium text-[#CFE0DA] mb-1">
                                        Teks Arab (opsional)
                                    </label>
                                    <input
                                        id="custom-arabic"
                                        v-model="customArabic"
                                        type="text"
                                        maxlength="200"
                                        dir="rtl"
                                        lang="ar"
                                        placeholder="اَللّٰهُمَّ صَلِّ عَلَى..."
                                        class="w-full min-h-[42px] px-3 rounded-xl bg-[#0D211D] border border-white/15 text-base text-[#F8F8F3] placeholder-[#7B928A] focus:border-[#D6AD55] focus:outline-none"
                                        style="font-family: var(--font-arabic); text-align: right;"
                                    />
                                </div>
                                <div>
                                    <label for="custom-meaning" class="block text-xs font-medium text-[#CFE0DA] mb-1">
                                        Arti / Catatan (opsional)
                                    </label>
                                    <input
                                        id="custom-meaning"
                                        v-model="customMeaning"
                                        type="text"
                                        maxlength="120"
                                        placeholder="Terjemahan atau pengingat pribadi"
                                        class="w-full min-h-[42px] px-3 rounded-xl bg-[#0D211D] border border-white/15 text-sm text-[#F8F8F3] placeholder-[#7B928A] focus:border-[#D6AD55] focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="custom-target" class="block text-xs font-medium text-[#CFE0DA] mb-1">
                                        Target Bawaan (0 = Bebas)
                                    </label>
                                    <input
                                        id="custom-target"
                                        v-model.number="customDefaultTarget"
                                        type="number"
                                        min="0"
                                        max="99999"
                                        class="w-full min-h-[42px] px-3 rounded-xl bg-[#0D211D] border border-white/15 text-sm text-[#F8F8F3] focus:border-[#D6AD55] focus:outline-none"
                                    />
                                </div>
                                <p v-if="customError" class="text-xs text-[#FCA5A5]" role="alert">
                                    {{ customError }}
                                </p>
                                <button
                                    type="submit"
                                    class="w-full min-h-[44px] rounded-xl bg-[#D6AD55] text-[#142E2A] text-sm font-semibold hover:bg-[#e1bc6c] transition"
                                >
                                    Gunakan Zikir Kustom
                                </button>
                            </form>
                        </div>

                        <p class="text-[11px] leading-relaxed text-[#9DB1A9] pt-1">
                            Bacaan bawaan menggunakan lafaz zikir umum yang lazim dibaca. Seluruh pengaturan dan riwayat tersimpan lokal pada browser perangkat ini.
                        </p>
                    </template>

                    <!-- Tab: Riwayat -->
                    <template v-else>
                        <div
                            v-if="!storageSupported"
                            class="rounded-2xl bg-[#FDF3DC]/10 border border-[#D6AD55]/40 p-4 text-xs text-[#F2D38B]"
                        >
                            Penyimpanan lokal IndexedDB tidak didukung di browser ini, sehingga riwayat sesi tidak dapat dimuat.
                        </div>
                        <div v-else-if="loadingSessions" class="py-8 text-center text-sm text-[#B7C7C0]">
                            Memuat riwayat sesi...
                        </div>
                        <div
                            v-else-if="!sessions.length"
                            class="rounded-2xl bg-white/5 border border-white/10 p-6 text-center space-y-1.5"
                        >
                            <p class="text-sm font-medium text-[#E5ECE9]">Belum ada sesi tersimpan</p>
                            <p class="text-xs text-[#A9BCB4]">
                                Tekan tombol <strong class="text-[#F2D38B]">Simpan</strong> pada layar utama tasbih untuk mencatat sesi ke perangkat ini.
                            </p>
                        </div>
                        <div v-else class="space-y-2.5">
                            <div
                                v-for="session in sessions"
                                :key="session.id"
                                class="rounded-2xl bg-white/5 border border-white/10 p-3.5 flex items-start justify-between gap-3"
                            >
                                <div class="min-w-0 space-y-1">
                                    <p class="text-sm font-semibold text-[#F8F8F3]">
                                        {{ session.title }}
                                    </p>
                                    <p class="text-xs text-[#7AD2B6] tabular-nums">
                                        {{ session.amount }} hitungan
                                        <span v-if="session.target > 0"> · Target {{ session.target }} · Putaran {{ session.round }}</span>
                                        <span v-else> · Mode Bebas</span>
                                        · {{ formatDuration(session.duration_seconds) }}
                                    </p>
                                    <p class="text-[11px] text-[#9DB1A9]">
                                        {{ formatSessionTimestamp(session.occurred_at) }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="shrink-0 w-9 h-9 rounded-full flex items-center justify-center bg-white/5 hover:bg-[#9B1C1C]/35 text-[#B7C7C0] hover:text-[#FCA5A5] border border-white/10 transition"
                                    :aria-label="`Hapus riwayat ${session.title} ${session.amount} hitungan`"
                                    @click="emit('delete-session', session.id)"
                                >
                                    <AppIcon name="trash" :size="15" />
                                </button>
                            </div>

                            <p class="text-[11px] leading-relaxed text-[#9DB1A9] pt-1">
                                Riwayat hanya tersimpan di perangkat ini (maksimal 50 sesi terbaru) dan dapat terhapus bila data browser dibersihkan.
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </Teleport>
</template>
