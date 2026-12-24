<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { fetchWorshipData } from '@/Services/worship/worshipUtils';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Pilih Wilayah' },
    subtitle: { type: String, default: 'Pilih provinsi dan kabupaten/kota untuk menampilkan jadwal.' },
    provincesEndpoint: { type: String, required: true },
    regenciesEndpoint: { type: String, required: true },
    initialProvince: { type: String, default: '' },
    initialRegency: { type: String, default: '' },
    cachedProvinces: { type: Array, default: () => [] },
    isOnline: { type: Boolean, default: true },
});

const emit = defineEmits(['close', 'select', 'provinces-loaded']);

const provinces = ref([]);
const regencies = ref([]);
const selectedProvince = ref('');
const selectedRegency = ref('');
const provinceSearch = ref('');
const regencySearch = ref('');

const loadingProvinces = ref(false);
const loadingRegencies = ref(false);
const provinceError = ref(null);
const regencyError = ref(null);

let provinceController = null;
let regencyController = null;
const regenciesMemory = new Map();

const filteredProvinces = computed(() => {
    const query = provinceSearch.value.trim().toLowerCase();
    if (!query) return provinces.value;
    return provinces.value.filter((item) => item.toLowerCase().includes(query));
});

const filteredRegencies = computed(() => {
    const query = regencySearch.value.trim().toLowerCase();
    if (!query) return regencies.value;
    return regencies.value.filter((item) => item.toLowerCase().includes(query));
});

const canConfirm = computed(() => Boolean(selectedProvince.value && selectedRegency.value));

function handleKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

function lockBodyScroll(locked) {
    if (typeof document === 'undefined') return;
    document.body.style.overflow = locked ? 'hidden' : '';
}

async function loadProvinces({ force = false } = {}) {
    if (!force && props.cachedProvinces.length > 0) {
        provinces.value = [...props.cachedProvinces];
        provinceError.value = null;
        return;
    }

    if (!props.isOnline) {
        provinceError.value = 'Anda sedang offline. Sambungkan internet untuk memuat daftar provinsi.';
        return;
    }

    provinceController?.abort();
    provinceController = new AbortController();
    loadingProvinces.value = true;
    provinceError.value = null;

    const result = await fetchWorshipData(
        props.provincesEndpoint,
        {},
        { signal: provinceController.signal },
    );

    if (result.aborted) return;
    loadingProvinces.value = false;

    if (!result.ok) {
        provinceError.value = result.error?.message || 'Daftar provinsi belum dapat dimuat.';
        return;
    }

    const items = Array.isArray(result.data?.items) ? result.data.items : [];
    provinces.value = items;
    emit('provinces-loaded', items);
}

async function loadRegencies(province, { force = false } = {}) {
    if (!province) {
        regencies.value = [];
        regencyError.value = null;
        return;
    }

    if (!force && regenciesMemory.has(province)) {
        regencies.value = regenciesMemory.get(province);
        regencyError.value = null;
        return;
    }

    if (!props.isOnline) {
        regencies.value = [];
        regencyError.value = 'Anda sedang offline. Sambungkan internet untuk memuat daftar kabupaten/kota.';
        return;
    }

    regencyController?.abort();
    regencyController = new AbortController();
    loadingRegencies.value = true;
    regencyError.value = null;

    const result = await fetchWorshipData(
        props.regenciesEndpoint,
        { provinsi: province },
        { signal: regencyController.signal },
    );

    if (result.aborted) return;
    loadingRegencies.value = false;

    if (!result.ok) {
        regencies.value = [];
        regencyError.value = result.error?.message || 'Daftar kabupaten/kota belum dapat dimuat.';
        return;
    }

    const items = Array.isArray(result.data?.items) ? result.data.items : [];
    regenciesMemory.set(province, items);
    regencies.value = items;

    if (selectedRegency.value && !items.includes(selectedRegency.value)) {
        selectedRegency.value = '';
    }
}

function chooseProvince(province) {
    if (selectedProvince.value === province) return;
    selectedProvince.value = province;
    selectedRegency.value = '';
    regencySearch.value = '';
    loadRegencies(province);
}

function chooseRegency(regency) {
    selectedRegency.value = regency;
}

function confirmSelection() {
    if (!canConfirm.value) return;
    emit('select', {
        province: selectedProvince.value,
        regency: selectedRegency.value,
    });
    emit('close');
}

watch(
    () => props.open,
    async (isOpen) => {
        lockBodyScroll(isOpen);
        if (typeof window !== 'undefined') {
            if (isOpen) {
                window.addEventListener('keydown', handleKeydown);
            } else {
                window.removeEventListener('keydown', handleKeydown);
            }
        }

        if (!isOpen) return;

        provinceSearch.value = '';
        regencySearch.value = '';
        selectedProvince.value = props.initialProvince || '';
        selectedRegency.value = props.initialRegency || '';

        await loadProvinces();
        if (selectedProvince.value) {
            await loadRegencies(selectedProvince.value);
        } else {
            regencies.value = [];
        }
    },
);

onUnmounted(() => {
    provinceController?.abort();
    regencyController?.abort();
    lockBodyScroll(false);
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown);
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition name="nurtala-reader">
            <div
                v-if="open"
                class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                @click.self="emit('close')"
            >
                <div class="w-full max-w-[540px] max-h-[88dvh] bg-warm-white text-ink-primary rounded-t-[var(--radius-xl)] sm:rounded-[var(--radius-lg)] shadow-xl flex flex-col min-w-0 overflow-hidden">
                    <!-- Header Modal -->
                    <div class="bg-emerald-brand text-warm-white px-4 py-4 flex items-start justify-between gap-3 shrink-0">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold leading-snug">{{ title }}</h2>
                            <p class="text-xs text-warm-white/80 mt-0.5 leading-relaxed">{{ subtitle }}</p>
                        </div>
                        <button
                            type="button"
                            class="p-2 -mr-1.5 rounded-full bg-white/10 hover:bg-white/20 transition-colors shrink-0 cursor-pointer"
                            aria-label="Tutup pemilih wilayah"
                            @click="emit('close')"
                        >
                            <AppIcon name="close" :size="18" />
                        </button>
                    </div>

                    <!-- Isi Modal (Scroll vertikal saja) -->
                    <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 space-y-5 min-w-0">
                        <!-- Langkah 1: Provinsi -->
                        <section class="space-y-2.5 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <label for="region-province-search" class="text-xs font-bold uppercase tracking-wider text-emerald-brand">
                                    1. Provinsi
                                </label>
                                <span v-if="selectedProvince" class="text-[11px] font-medium text-ink-muted truncate max-w-[60%]">
                                    Dipilih: {{ selectedProvince }}
                                </span>
                            </div>

                            <input
                                id="region-province-search"
                                v-model="provinceSearch"
                                type="search"
                                placeholder="Cari nama provinsi..."
                                class="w-full min-w-0 rounded-[var(--radius-sm)] border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-emerald-brand focus:outline-none"
                            />

                            <div v-if="loadingProvinces" class="space-y-2" aria-live="polite">
                                <div v-for="n in 4" :key="n" class="skeleton h-10 rounded-[var(--radius-sm)]" />
                            </div>

                            <div v-else-if="provinceError" class="rounded-[var(--radius-md)] bg-[#FDECEC] text-[#9B1C1C] p-3 text-xs space-y-2">
                                <p>{{ provinceError }}</p>
                                <button
                                    type="button"
                                    class="inline-flex items-center px-3 py-1.5 rounded-full bg-white text-[#9B1C1C] font-semibold border border-[#9B1C1C]/20 cursor-pointer"
                                    @click="loadProvinces({ force: true })"
                                >
                                    Coba Lagi
                                </button>
                            </div>

                            <div
                                v-else-if="filteredProvinces.length === 0"
                                class="rounded-[var(--radius-sm)] bg-sage-soft/60 px-3 py-4 text-center text-xs text-ink-muted"
                            >
                                Provinsi tidak ditemukan.
                            </div>

                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-48 overflow-y-auto overflow-x-hidden pr-0.5">
                                <button
                                    v-for="prov in filteredProvinces"
                                    :key="prov"
                                    type="button"
                                    class="w-full min-w-0 text-left px-3 py-2 rounded-[var(--radius-sm)] text-xs font-medium border transition-colors cursor-pointer break-words"
                                    :class="
                                        selectedProvince === prov
                                            ? 'bg-emerald-brand text-warm-white border-emerald-brand font-semibold'
                                            : 'bg-white text-ink-primary border-black/10 hover:bg-sage-soft/60'
                                    "
                                    @click="chooseProvince(prov)"
                                >
                                    {{ prov }}
                                </button>
                            </div>
                        </section>

                        <!-- Langkah 2: Kabupaten / Kota -->
                        <section v-if="selectedProvince" class="space-y-2.5 pt-3 border-t border-black/10 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <label for="region-regency-search" class="text-xs font-bold uppercase tracking-wider text-emerald-brand">
                                    2. Kabupaten / Kota
                                </label>
                                <span v-if="selectedRegency" class="text-[11px] font-medium text-ink-muted truncate max-w-[60%]">
                                    Dipilih: {{ selectedRegency }}
                                </span>
                            </div>

                            <input
                                id="region-regency-search"
                                v-model="regencySearch"
                                type="search"
                                placeholder="Cari kabupaten atau kota..."
                                class="w-full min-w-0 rounded-[var(--radius-sm)] border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-emerald-brand focus:outline-none"
                            />

                            <div v-if="loadingRegencies" class="space-y-2" aria-live="polite">
                                <div v-for="n in 4" :key="n" class="skeleton h-10 rounded-[var(--radius-sm)]" />
                            </div>

                            <div v-else-if="regencyError" class="rounded-[var(--radius-md)] bg-[#FDECEC] text-[#9B1C1C] p-3 text-xs space-y-2">
                                <p>{{ regencyError }}</p>
                                <button
                                    type="button"
                                    class="inline-flex items-center px-3 py-1.5 rounded-full bg-white text-[#9B1C1C] font-semibold border border-[#9B1C1C]/20 cursor-pointer"
                                    @click="loadRegencies(selectedProvince, { force: true })"
                                >
                                    Coba Lagi
                                </button>
                            </div>

                            <div
                                v-else-if="filteredRegencies.length === 0"
                                class="rounded-[var(--radius-sm)] bg-sage-soft/60 px-3 py-4 text-center text-xs text-ink-muted"
                            >
                                Kabupaten/kota tidak ditemukan.
                            </div>

                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-52 overflow-y-auto overflow-x-hidden pr-0.5">
                                <button
                                    v-for="reg in filteredRegencies"
                                    :key="reg"
                                    type="button"
                                    class="w-full min-w-0 text-left px-3 py-2 rounded-[var(--radius-sm)] text-xs font-medium border transition-colors cursor-pointer break-words"
                                    :class="
                                        selectedRegency === reg
                                            ? 'bg-emerald-brand text-warm-white border-emerald-brand font-semibold'
                                            : 'bg-white text-ink-primary border-black/10 hover:bg-sage-soft/60'
                                    "
                                    @click="chooseRegency(reg)"
                                >
                                    {{ reg }}
                                </button>
                            </div>
                        </section>
                    </div>

                    <!-- Footer Modal -->
                    <div class="p-4 border-t border-black/10 bg-white flex flex-col-reverse min-[380px]:flex-row items-stretch min-[380px]:items-center justify-end gap-2 shrink-0">
                        <button
                            type="button"
                            class="px-4 py-2.5 rounded-full text-xs font-semibold text-ink-muted bg-sage-soft/70 hover:bg-sage-soft transition-colors cursor-pointer"
                            @click="emit('close')"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            :disabled="!canConfirm"
                            class="px-5 py-2.5 rounded-full text-xs font-semibold transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-emerald-brand text-warm-white hover:bg-teal-brand"
                            @click="confirmSelection"
                        >
                            Gunakan Wilayah
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>