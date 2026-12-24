<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { formatDuration } from '@/Services/tasbih/tasbihConfig';

const props = defineProps({
    open: { type: Boolean, default: false },
    totalTaps: { type: Number, default: 0 },
    round: { type: Number, default: 1 },
    elapsedSeconds: { type: Number, default: 0 },
    target: { type: Number, default: 100 },
});

const emit = defineEmits(['cancel', 'confirm']);

const cancelBtnRef = ref(null);
const lastFocused = ref(null);

function handleKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        event.preventDefault();
        emit('cancel');
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (typeof document === 'undefined') return;
        if (isOpen) {
            lastFocused.value = document.activeElement;
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', handleKeydown);
            await nextTick();
            cancelBtnRef.value?.focus();
        } else {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', handleKeydown);
            lastFocused.value?.focus?.();
        }
    },
);

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
        window.removeEventListener('keydown', handleKeydown);
    }
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 backdrop-blur-[2px] p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tasbih-reset-title"
            @click.self="emit('cancel')"
        >
            <div class="w-full max-w-[360px] bg-[#13302A] text-[#F8F8F3] border border-white/12 rounded-3xl shadow-2xl p-5 space-y-4">
                <div class="space-y-1.5">
                    <h2 id="tasbih-reset-title" class="text-base font-semibold">Ulangi Hitungan?</h2>
                    <p class="text-sm text-[#C1D1CB] leading-relaxed">
                        Hitungan aktif akan dikembalikan ke <strong class="text-[#F2D38B]">000</strong>
                        <span v-if="target > 0">, Putaran 1</span>, dan timer ke 00:00.
                        Riwayat yang sudah disimpan tidak akan terhapus.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/5 border border-white/10 px-3.5 py-2.5 text-xs text-[#D5E1DC] flex flex-wrap items-center justify-between gap-2 tabular-nums">
                    <span>Total sesi: <strong>{{ totalTaps }}</strong></span>
                    <span v-if="target > 0">Putaran: <strong>{{ round }}</strong></span>
                    <span>Durasi: <strong>{{ formatDuration(elapsedSeconds) }}</strong></span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        ref="cancelBtnRef"
                        type="button"
                        class="min-h-[44px] rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-sm font-medium text-[#F8F8F3] transition"
                        @click="emit('cancel')"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] rounded-xl bg-[#D6AD55] hover:bg-[#e1bc6c] text-sm font-semibold text-[#142E2A] transition"
                        @click="emit('confirm')"
                    >
                        Ya, Ulangi
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
