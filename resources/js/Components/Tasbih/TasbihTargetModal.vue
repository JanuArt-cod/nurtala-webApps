<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { MAX_CUSTOM_TARGET, TASBIH_TARGET_PRESETS } from '@/Services/tasbih/tasbihConfig';

const props = defineProps({
    open: { type: Boolean, default: false },
    currentTarget: { type: Number, default: 100 },
});

const emit = defineEmits(['close', 'select-target']);

const customInput = ref('');
const errorMsg = ref('');
const closeBtnRef = ref(null);
const lastFocused = ref(null);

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
            lastFocused.value = document.activeElement;
            customInput.value = props.currentTarget > 0 ? String(props.currentTarget) : '';
            errorMsg.value = '';
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', handleKeydown);
            await nextTick();
            closeBtnRef.value?.focus();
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

function pickPreset(value) {
    emit('select-target', value);
    emit('close');
}

function submitCustom() {
    const trimmed = String(customInput.value ?? '').trim();
    if (!/^\d+$/.test(trimmed)) {
        errorMsg.value = 'Masukkan angka bulat positif (1 sampai 99.999).';
        return;
    }

    const parsed = Number(trimmed);
    if (!Number.isInteger(parsed) || parsed < 1 || parsed > MAX_CUSTOM_TARGET) {
        errorMsg.value = `Target harus berada di antara 1 dan ${MAX_CUSTOM_TARGET.toLocaleString('id-ID')}.`;
        return;
    }

    errorMsg.value = '';
    emit('select-target', parsed);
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
            aria-labelledby="tasbih-target-title"
            @click.self="emit('close')"
        >
            <div class="w-full max-w-[400px] bg-[#13302A] text-[#F8F8F3] border border-white/12 rounded-t-3xl sm:rounded-3xl shadow-2xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="tasbih-target-title" class="text-base font-semibold">Target Hitungan</h2>
                    <button
                        ref="closeBtnRef"
                        type="button"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-white/8 hover:bg-white/15 border border-white/12 transition"
                        aria-label="Tutup pilihan target"
                        @click="emit('close')"
                    >
                        <AppIcon name="close" :size="18" />
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="preset in TASBIH_TARGET_PRESETS"
                        :key="preset"
                        type="button"
                        class="min-h-[48px] rounded-2xl border text-sm font-semibold tabular-nums flex items-center justify-center gap-1.5 transition"
                        :class="[
                            preset === 0 ? 'col-span-2' : '',
                            preset === currentTarget
                                ? 'bg-[#D6AD55] text-[#142E2A] border-[#D6AD55]'
                                : 'bg-white/6 text-[#F8F8F3] border-white/12 hover:bg-white/12',
                        ]"
                        @click="pickPreset(preset)"
                    >
                        <AppIcon v-if="preset === currentTarget" name="check" :size="15" />
                        <span>{{ preset === 0 ? 'Bebas (Tanpa Target)' : preset }}</span>
                    </button>
                </div>

                <form class="pt-3 border-t border-white/10 space-y-2.5" @submit.prevent="submitCustom">
                    <label for="tasbih-custom-target" class="block text-xs font-medium text-[#CFE0DA]">
                        Target Kustom (1 – 99.999)
                    </label>
                    <div class="flex gap-2">
                        <input
                            id="tasbih-custom-target"
                            v-model="customInput"
                            type="text"
                            inputmode="numeric"
                            placeholder="Misal: 500"
                            class="flex-1 min-w-0 min-h-[44px] px-3 rounded-xl bg-[#0D211D] border border-white/15 text-sm text-[#F8F8F3] placeholder-[#7B928A] tabular-nums focus:border-[#D6AD55] focus:outline-none"
                        />
                        <button
                            type="submit"
                            class="shrink-0 min-h-[44px] px-4 rounded-xl bg-[#D6AD55] text-[#142E2A] text-sm font-semibold hover:bg-[#e1bc6c] transition"
                        >
                            Terapkan
                        </button>
                    </div>
                    <p v-if="errorMsg" class="text-xs text-[#FCA5A5]" role="alert">{{ errorMsg }}</p>
                </form>
            </div>
        </div>
    </Teleport>
</template>
