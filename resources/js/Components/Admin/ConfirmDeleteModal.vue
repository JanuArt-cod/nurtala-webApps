<script setup>
import { onMounted, onUnmounted } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi Hapus' },
    message: { type: String, required: true },
    processing: { type: Boolean, default: false },
    confirmLabel: { type: String, default: 'Ya, Hapus' },
});

const emit = defineEmits(['close', 'confirm']);

const onKeydown = (e) => {
    if (e.key === 'Escape' && props.open && !props.processing) {
        emit('close');
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
    >
        <div class="fixed inset-0 bg-black/50" @click="!processing && emit('close')" />
        <div class="relative z-10 w-full max-w-md rounded-[var(--radius-lg)] bg-white p-5 sm:p-6 shadow-2xl space-y-4">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-full bg-[#FDECEC] text-[#9B1C1C] flex items-center justify-center shrink-0">
                    <AppIcon name="alert" :size="20" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink-primary">{{ title }}</h2>
                    <p class="text-sm text-ink-muted mt-1 leading-relaxed break-words">
                        {{ message }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                <button
                    type="button"
                    :disabled="processing"
                    class="px-4 py-2 rounded-full border border-black/15 text-sm font-semibold text-ink-primary hover:bg-black/5 disabled:opacity-60 cursor-pointer"
                    @click="emit('close')"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="processing"
                    class="px-4 py-2 rounded-full bg-[#9B1C1C] text-white text-sm font-semibold hover:bg-[#7f1717] disabled:opacity-60 cursor-pointer"
                    @click="emit('confirm')"
                >
                    {{ processing ? 'Menghapus...' : confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
