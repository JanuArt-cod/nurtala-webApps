<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    surahName: { type: String, default: '' },
    surahNumber: { type: Number, default: 0 },
    ayahNumber: { type: Number, default: null },
    ayahCount: { type: Number, default: 0 },
    loading: { type: Boolean, default: false },
    error: { type: String, default: null },
    itemText: { type: String, default: null },
    attribution: { type: Object, default: null },
});

const emit = defineEmits(['close', 'select-ayah', 'retry']);

const closeBtnRef = ref(null);

function handleKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', handleKeydown);
            await nextTick();
            closeBtnRef.value?.focus();
        } else {
            window.removeEventListener('keydown', handleKeydown);
        }
    }
);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Transition name="nurtala-reader">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="`Tafsir Surat ${surahName} ayat ${ayahNumber ?? ''}`"
        >
            <div class="absolute inset-0 bg-[#142E2A]/60" @click="emit('close')" />

            <div
                class="relative z-10 w-full max-w-[680px] max-h-[85dvh] bg-[#F8F8F3] text-[#25312B] rounded-t-[1.5rem] sm:rounded-[1.5rem] shadow-2xl flex flex-col overflow-hidden"
            >
                <header class="flex items-center justify-between gap-3 px-4 py-3.5 bg-[#075B48] text-[#F8F8F3] shrink-0">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wider text-[#D6AD55] font-semibold">Tafsir</p>
                        <h2 class="text-sm sm:text-base font-bold truncate">
                            {{ surahName }} ({{ surahNumber }}:{{ ayahNumber }})
                        </h2>
                    </div>

                    <button
                        ref="closeBtnRef"
                        type="button"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 grid place-items-center shrink-0"
                        aria-label="Tutup panel tafsir"
                        @click="emit('close')"
                    >
                        <AppIcon name="close" :size="18" />
                    </button>
                </header>

                <div class="flex-1 overflow-y-auto px-4 py-4 sm:px-5 space-y-4">
                    <div v-if="loading" class="space-y-2.5" aria-live="polite">
                        <div class="skeleton h-4 w-3/4 rounded-md" />
                        <div class="skeleton h-4 w-full rounded-md" />
                        <div class="skeleton h-4 w-11/12 rounded-md" />
                        <div class="skeleton h-4 w-2/3 rounded-md" />
                    </div>

                    <div
                        v-else-if="error"
                        role="alert"
                        class="bg-white rounded-[1rem] p-4 border border-black/5 space-y-3"
                    >
                        <p class="text-sm text-[#9B1C1C] font-medium">{{ error }}</p>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#075B48] text-[#F8F8F3] text-xs font-semibold"
                            @click="emit('retry')"
                        >
                            <AppIcon name="refresh" :size="14" />
                            Coba Lagi
                        </button>
                    </div>

                    <div
                        v-else-if="itemText"
                        class="bg-white rounded-[1rem] p-4 border border-black/5 shadow-[var(--shadow-card)]"
                    >
                        <p class="text-sm leading-relaxed text-[#25312B] whitespace-pre-line">{{ itemText }}</p>
                    </div>

                    <div
                        v-else
                        class="bg-white rounded-[1rem] p-4 border border-black/5 text-sm text-[#55645C]"
                    >
                        Tafsir belum tersedia untuk ayat ini.
                    </div>

                    <p v-if="attribution?.name" class="text-[11px] text-[#55645C]">
                        <!-- Tafsir adalah penjelasan terpisah dari teks ayat. Sumber: -->
                        <!-- <a
                            v-if="attribution.url"
                            :href="attribution.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="underline font-medium text-[#075B48]"
                        >
                            {{ attribution.name }}
                        </a>
                        <span v-else>{{ attribution.name }}</span>. -->
                    </p>
                </div>

                <footer class="flex items-center justify-between gap-2 px-4 py-3 bg-white border-t border-black/8 shrink-0">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-full text-xs font-semibold bg-[#E7EFE9] text-[#075B48] disabled:opacity-40"
                        :disabled="!ayahNumber || ayahNumber <= 1"
                        @click="emit('select-ayah', ayahNumber - 1)"
                    >
                        <AppIcon name="chevron-left" :size="14" />
                        Ayat sebelumnya
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-full text-xs font-semibold bg-[#075B48] text-[#F8F8F3] disabled:opacity-40"
                        :disabled="!ayahNumber || ayahNumber >= ayahCount"
                        @click="emit('select-ayah', ayahNumber + 1)"
                    >
                        Ayat berikutnya
                        <AppIcon name="chevron-right" :size="14" />
                    </button>
                </footer>
            </div>
        </div>
    </Transition>
</template>