<script setup>
import { computed } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';

const props = defineProps({
    visible: { type: Boolean, default: false },
    surahName: { type: String, default: '' },
    ayahCount: { type: Number, default: 0 },
    scope: { type: String, default: null },
    activeAyah: { type: Number, default: null },
    reciters: { type: Array, default: () => [] },
    selectedReciterId: { type: String, default: null },
    isPlaying: { type: Boolean, default: false },
    isLoading: { type: Boolean, default: false },
    currentTime: { type: Number, default: 0 },
    duration: { type: Number, default: 0 },
    error: { type: String, default: null },
    autoNext: { type: Boolean, default: true },
});

const emit = defineEmits([
    'toggle-play',
    'prev',
    'next',
    'seek',
    'change-reciter',
    'toggle-auto-next',
    'close',
]);

function formatTime(sec) {
    if (!Number.isFinite(sec) || sec <= 0) return '0:00';
    const total = Math.floor(sec);
    const m = Math.floor(total / 60);
    const s = total % 60;
    return `${m}:${String(s).padStart(2, '0')}`;
}

const trackTitle = computed(() => {
    if (props.scope === 'verse' && props.activeAyah !== null) {
        return `${props.surahName} · Ayat ${props.activeAyah}`;
    }
    return `${props.surahName} · Surat Penuh`;
});

const canPrev = computed(() => props.scope === 'verse' && props.activeAyah !== null && props.activeAyah > 1);
const canNext = computed(
    () => props.scope === 'verse' && props.activeAyah !== null && props.activeAyah < props.ayahCount
);
</script>

<template>
    <Transition name="nurtala-reader">
        <aside
            v-if="visible"
            aria-label="Pemutar audio murottal"
            class="fixed left-0 right-0 z-30 bottom-[calc(var(--bottom-nav-height)+env(safe-area-inset-bottom,0px))] lg:bottom-0 px-2 pb-2 lg:px-6 lg:pb-4 pointer-events-none"
        >
            <div
                class="pointer-events-auto mx-auto max-w-[780px] rounded-[1.25rem] bg-[#142E2A] text-[#F8F8F3] shadow-xl border border-white/10 p-3 space-y-2.5"
            >
                <div class="flex items-start justify-between gap-2 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-full bg-[#075B48] text-[#D6AD55] grid place-items-center shrink-0">
                            <AppIcon name="volume" :size="16" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold truncate">{{ trackTitle }}</p>
                            <p class="text-[11px] text-[#F8F8F3]/70 truncate">
                                Streaming audio · tidak diunduh otomatis
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="w-7 h-7 rounded-full hover:bg-white/10 grid place-items-center shrink-0 text-[#F8F8F3]/80"
                        aria-label="Tutup pemutar audio"
                        @click="emit('close')"
                    >
                        <AppIcon name="close" :size="16" />
                    </button>
                </div>

                <p v-if="error" role="alert" class="text-[11px] text-[#FDF3DC] bg-white/10 rounded-lg px-2.5 py-1.5">
                    {{ error }}
                </p>

                <div class="space-y-1">
                    <input
                        type="range"
                        min="0"
                        :max="duration > 0 ? duration : 100"
                        step="0.5"
                        :value="duration > 0 ? currentTime : 0"
                        :disabled="duration <= 0"
                        aria-label="Posisi putar audio"
                        class="w-full h-1.5 accent-[#D6AD55] cursor-pointer disabled:opacity-40"
                        @input="emit('seek', Number($event.target.value))"
                    />
                    <div class="flex items-center justify-between text-[10px] text-[#F8F8F3]/70 tabular-nums">
                        <span>{{ formatTime(currentTime) }}</span>
                        <span>{{ isLoading ? 'Memuat audio…' : formatTime(duration) }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <button
                            v-if="scope === 'verse'"
                            type="button"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/15 grid place-items-center disabled:opacity-35"
                            :disabled="!canPrev"
                            aria-label="Ayat sebelumnya"
                            @click="emit('prev')"
                        >
                            <AppIcon name="skip-back" :size="15" />
                        </button>

                        <button
                            type="button"
                            class="w-9 h-9 rounded-full bg-[#D6AD55] text-[#142E2A] hover:brightness-95 grid place-items-center transition-transform active:scale-95"
                            :aria-label="isPlaying ? 'Jeda audio' : 'Putar audio'"
                            @click="emit('toggle-play')"
                        >
                            <AppIcon :name="isPlaying ? 'pause' : 'play'" :size="18" />
                        </button>

                        <button
                            v-if="scope === 'verse'"
                            type="button"
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/15 grid place-items-center disabled:opacity-35"
                            :disabled="!canNext"
                            aria-label="Ayat berikutnya"
                            @click="emit('next')"
                        >
                            <AppIcon name="skip-forward" :size="15" />
                        </button>
                    </div>

                    <div class="flex items-center gap-2 min-w-0 max-w-full">
                        <label v-if="reciters.length > 0" class="sr-only" for="audio-reciter-select">Pilih qari</label>
                        <select
                            v-if="reciters.length > 0"
                            id="audio-reciter-select"
                            :value="selectedReciterId ?? reciters[0].reciterId"
                            class="min-w-0 max-w-[140px] rounded-full bg-white/10 border border-white/15 text-[#F8F8F3] text-[11px] font-medium px-2.5 py-1.5 focus:outline-none focus:border-[#D6AD55]"
                            @change="emit('change-reciter', $event.target.value)"
                        >
                            <option
                                v-for="reciter in reciters"
                                :key="reciter.reciterId"
                                :value="reciter.reciterId"
                                class="text-[#142E2A] bg-white"
                            >
                                {{ reciter.label }}
                            </option>
                        </select>

                        <button
                            v-if="scope === 'verse'"
                            type="button"
                            class="px-2.5 py-1 rounded-full text-[11px] font-medium border transition-colors whitespace-nowrap"
                            :class="
                                autoNext
                                    ? 'bg-[#075B48] border-[#D6AD55]/60 text-[#D6AD55]'
                                    : 'bg-white/5 border-white/15 text-[#F8F8F3]/75'
                            "
                            :aria-pressed="autoNext"
                            @click="emit('toggle-auto-next')"
                        >
                            Lanjut otomatis
                        </button>
                    </div>
                </div>
            </div>
        </aside>
    </Transition>
</template>