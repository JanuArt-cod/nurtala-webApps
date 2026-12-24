<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    content: { type: Object, required: true },
    defaults: { type: Object, required: true },
    generalEmail: { type: String, default: '' },
    updatedAt: { type: String, default: null },
});

const page = usePage();
const permissions = computed(() => {
    const list = page.props.auth?.user?.permissions;
    return Array.isArray(list) ? list : [];
});
const hasPermission = (slug) => !slug || permissions.value.includes(slug);

const cloneList = (arr, mapper) => (Array.isArray(arr) ? arr.map(mapper) : []);

const form = useForm({
    page_title: props.content.page_title ?? 'Tentang NURTALA',
    subtitle: props.content.subtitle ?? '',
    description: props.content.description ?? '',
    vision: props.content.vision ?? '',
    missions: cloneList(props.content.missions, (v) => String(v ?? '')),
    sources: cloneList(props.content.sources, (item) => ({
        category: item?.category ?? '',
        name: item?.name ?? '',
        url: item?.url ?? '',
        note: item?.note ?? '',
    })),
    privacy_title: props.content.privacy_title ?? 'Privasi & Penyimpanan Data Lokal',
    privacy_body: props.content.privacy_body ?? '',
    disclaimer_body: props.content.disclaimer_body ?? '',
    maintainer_name: props.content.maintainer_name ?? '',
    contact_email: props.content.contact_email ?? '',
    contact_links: cloneList(props.content.contact_links, (item) => ({
        label: item?.label ?? '',
        url: item?.url ?? '',
    })),
    meta_title: props.content.meta_title ?? '',
    meta_description: props.content.meta_description ?? '',
});

let nextKey = 1;
const createKey = () => `k-${nextKey++}`;

const missionKeys = ref(form.missions.map(createKey));
const sourceKeys = ref(form.sources.map(createKey));
const contactLinkKeys = ref(form.contact_links.map(createKey));
const confirmResetSources = ref(false);

const formattedUpdatedAt = computed(() => {
    if (!props.updatedAt) return 'Belum pernah disimpan (menggunakan bawaan)';
    try {
        return (
            new Date(props.updatedAt).toLocaleString('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: 'Asia/Jakarta',
            }) + ' WIB'
        );
    } catch {
        return props.updatedAt;
    }
});

const errorMessages = computed(() => Object.values(form.errors).filter(Boolean));
const hasDefaultSources = computed(
    () => Array.isArray(props.defaults?.sources) && props.defaults.sources.length > 0
);

function isInvalidHttpsUrl(raw) {
    const trimmed = String(raw ?? '').trim();
    if (!trimmed) return false;
    try {
        const parsed = new URL(trimmed);
        return parsed.protocol !== 'https:' || !parsed.hostname;
    } catch {
        return true;
    }
}

function movePair(items, keys, index, delta) {
    const target = index + delta;
    if (target < 0 || target >= items.length) return null;
    const nextItems = [...items];
    const nextKeys = [...keys];
    [nextItems[index], nextItems[target]] = [nextItems[target], nextItems[index]];
    [nextKeys[index], nextKeys[target]] = [nextKeys[target], nextKeys[index]];
    return { nextItems, nextKeys };
}

function addMission() {
    if (form.missions.length >= 10) return;
    form.missions.push('');
    missionKeys.value.push(createKey());
}
function removeMission(idx) {
    form.missions.splice(idx, 1);
    missionKeys.value.splice(idx, 1);
}
function moveMission(idx, delta) {
    const swapped = movePair(form.missions, missionKeys.value, idx, delta);
    if (!swapped) return;
    form.missions = swapped.nextItems;
    missionKeys.value = swapped.nextKeys;
}

function addSource() {
    if (form.sources.length >= 30) return;
    form.sources.push({ category: '', name: '', url: '', note: '' });
    sourceKeys.value.push(createKey());
    confirmResetSources.value = false;
}
function removeSource(idx) {
    form.sources.splice(idx, 1);
    sourceKeys.value.splice(idx, 1);
    if (form.sources.length === 0) confirmResetSources.value = false;
}
function moveSource(idx, delta) {
    const swapped = movePair(form.sources, sourceKeys.value, idx, delta);
    if (!swapped) return;
    form.sources = swapped.nextItems;
    sourceKeys.value = swapped.nextKeys;
}

function addContactLink() {
    if (form.contact_links.length >= 10) return;
    form.contact_links.push({ label: '', url: '' });
    contactLinkKeys.value.push(createKey());
}
function removeContactLink(idx) {
    form.contact_links.splice(idx, 1);
    contactLinkKeys.value.splice(idx, 1);
}
function moveContactLink(idx, delta) {
    const swapped = movePair(form.contact_links, contactLinkKeys.value, idx, delta);
    if (!swapped) return;
    form.contact_links = swapped.nextItems;
    contactLinkKeys.value = swapped.nextKeys;
}

function applyDefaultSources() {
    if (!hasDefaultSources.value) return;
    form.sources = cloneList(props.defaults.sources, (item) => ({
        category: item?.category ?? '',
        name: item?.name ?? '',
        url: item?.url ?? '',
        note: item?.note ?? '',
    }));
    sourceKeys.value = form.sources.map(createKey);
    confirmResetSources.value = false;
}

function requestResetSources() {
    if (!hasDefaultSources.value) return;
    if (form.sources.length === 0) {
        applyDefaultSources();
        return;
    }
    confirmResetSources.value = !confirmResetSources.value;
}

function submit() {
    confirmResetSources.value = false;
    form.put(ROUTES.adminAboutPage, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Halaman Tentang — Panel Admin NURTALA" />

    <AdminLayout>
        <div class="mx-auto max-w-4xl space-y-6 pb-8 min-w-0">
            <!-- Header & Tab Navigasi Pengaturan -->
            <div class="space-y-4">
                <nav
                    aria-label="Sub-navigasi pengaturan"
                    class="flex flex-wrap items-center gap-2 text-xs font-semibold"
                >
                    <Link
                        v-if="hasPermission('settings.manage')"
                        :href="ROUTES.adminSettings"
                        class="inline-flex items-center min-h-[36px] rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary hover:border-emerald-brand/30 transition-colors motion-reduce:transition-none"
                    >
                        Pengaturan Umum
                    </Link>
                    <Link
                        v-if="hasPermission('home_banners.view')"
                        :href="ROUTES.adminHomeBanners"
                        class="inline-flex items-center min-h-[36px] rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary hover:border-emerald-brand/30 transition-colors motion-reduce:transition-none"
                    >
                        Banner Beranda
                    </Link>
                    <Link
                        v-if="hasPermission('settings.manage')"
                        :href="ROUTES.adminHomeSections"
                        class="inline-flex items-center min-h-[36px] rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary hover:border-emerald-brand/30 transition-colors motion-reduce:transition-none"
                    >
                        Bagian Beranda
                    </Link>
                    <span
                        aria-current="page"
                        class="inline-flex items-center min-h-[36px] rounded-xl bg-emerald-brand px-3 py-1.5 text-warm-white"
                    >
                        Halaman Tentang
                    </span>
                </nav>

                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <h1 class="text-2xl font-bold tracking-tight text-ink-primary break-words">
                            Halaman Tentang
                        </h1>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            Atur profil aplikasi, daftar sumber data terpusat, catatan privasi, dan kontak pada halaman
                            <code class="rounded bg-sage-soft px-1.5 py-0.5 text-xs font-semibold text-emerald-brand">/tentang</code>.
                        </p>
                        <p class="text-xs text-ink-muted/90 tabular-nums">
                            Terakhir disimpan: {{ formattedUpdatedAt }}
                        </p>
                    </div>

                    <a
                        :href="ROUTES.about"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[40px] rounded-xl border border-black/10 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-brand hover:bg-sage-soft/60 transition-colors motion-reduce:transition-none shrink-0 self-start"
                    >
                        <span>Lihat /tentang</span>
                        <AppIcon name="external-link" :size="14" />
                    </a>
                </div>
            </div>

            <!-- Ringkasan Error Global -->
            <div
                v-if="form.hasErrors"
                role="alert"
                class="rounded-[var(--radius-md)] border border-[#9B1C1C]/20 bg-[#FDECEC] p-4 text-[#9B1C1C] space-y-1.5"
            >
                <div class="flex items-center gap-2 text-sm font-bold">
                    <AppIcon name="alert" :size="17" />
                    <span>Periksa kembali {{ errorMessages.length }} isian yang belum valid</span>
                </div>
                <ul class="list-disc pl-5 text-xs space-y-0.5 break-words">
                    <li v-for="(msg, i) in errorMessages.slice(0, 3)" :key="i">{{ msg }}</li>
                    <li v-if="errorMessages.length > 3">
                        Dan {{ errorMessages.length - 3 }} catatan validasi lainnya pada formulir di bawah.
                    </li>
                </ul>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- 1. Identitas & Profil -->
                <section class="nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-5 sm:p-6 shadow-[var(--shadow-card)] min-w-0">
                    <div class="flex items-start gap-3 pb-2 border-b border-black/5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sage-soft text-xs font-bold text-emerald-brand tabular-nums shrink-0">
                            01
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink-primary">Identitas &amp; Profil Aplikasi</h2>
                            <p class="text-xs text-ink-muted">Judul, ringkasan, deskripsi utama, serta visi dan misi.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="min-w-0">
                            <div class="flex items-baseline justify-between gap-2 mb-1">
                                <label for="page_title" class="text-xs font-semibold text-ink-primary">
                                    Judul Halaman <span class="text-[#9B1C1C]">*</span>
                                </label>
                                <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                    {{ form.page_title.length }}/120
                                </span>
                            </div>
                            <input
                                id="page_title"
                                v-model="form.page_title"
                                type="text"
                                maxlength="120"
                                required
                                :aria-invalid="Boolean(form.errors.page_title)"
                                :aria-describedby="form.errors.page_title ? 'err-page_title' : undefined"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                            />
                            <p v-if="form.errors.page_title" id="err-page_title" class="mt-1 text-xs text-[#9B1C1C]">
                                {{ form.errors.page_title }}
                            </p>
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-baseline justify-between gap-2 mb-1">
                                <label for="subtitle" class="text-xs font-semibold text-ink-primary">
                                    Subjudul / Ringkasan
                                </label>
                                <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                    {{ form.subtitle.length }}/220
                                </span>
                            </div>
                            <input
                                id="subtitle"
                                v-model="form.subtitle"
                                type="text"
                                maxlength="220"
                                :aria-invalid="Boolean(form.errors.subtitle)"
                                :aria-describedby="form.errors.subtitle ? 'err-subtitle' : undefined"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                placeholder="Kosongkan untuk memakai Tagline Pengaturan Umum"
                            />
                            <p v-if="form.errors.subtitle" id="err-subtitle" class="mt-1 text-xs text-[#9B1C1C]">
                                {{ form.errors.subtitle }}
                            </p>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="description" class="text-xs font-semibold text-ink-primary">
                                Deskripsi Aplikasi <span class="text-[#9B1C1C]">*</span>
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.description.length }}/2000
                            </span>
                        </div>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            maxlength="2000"
                            required
                            :aria-invalid="Boolean(form.errors.description)"
                            :aria-describedby="form.errors.description ? 'err-description' : undefined"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.description" id="err-description" class="mt-1 text-xs text-[#9B1C1C]">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="vision" class="text-xs font-semibold text-ink-primary">
                                Visi (Opsional)
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.vision.length }}/1000
                            </span>
                        </div>
                        <textarea
                            id="vision"
                            v-model="form.vision"
                            rows="2"
                            maxlength="1000"
                            :aria-invalid="Boolean(form.errors.vision)"
                            :aria-describedby="form.errors.vision ? 'err-vision' : undefined"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.vision" id="err-vision" class="mt-1 text-xs text-[#9B1C1C]">
                            {{ form.errors.vision }}
                        </p>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-primary">
                                Daftar Misi <span class="text-ink-muted font-normal tabular-nums">({{ form.missions.length }}/10)</span>
                            </span>
                            <button
                                type="button"
                                :disabled="form.missions.length >= 10"
                                class="inline-flex items-center gap-1 min-h-[36px] rounded-xl bg-sage-soft px-3 py-1.5 text-xs font-semibold text-emerald-brand hover:bg-emerald-brand/15 disabled:opacity-50 transition-colors motion-reduce:transition-none cursor-pointer"
                                @click="addMission"
                            >
                                <AppIcon name="plus" :size="14" />
                                <span>Tambah Misi</span>
                            </button>
                        </div>

                        <p v-if="!form.missions.length" class="rounded-xl bg-warm-white border border-black/5 px-3.5 py-3 text-xs text-ink-muted">
                            Belum ada poin misi.
                        </p>

                        <div
                            v-for="(mission, idx) in form.missions"
                            :key="missionKeys[idx]"
                            class="space-y-1 min-w-0"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 min-w-0">
                                <input
                                    :id="`mission-${missionKeys[idx]}`"
                                    v-model="form.missions[idx]"
                                    type="text"
                                    maxlength="300"
                                    :aria-label="`Poin misi ${idx + 1}`"
                                    :aria-invalid="Boolean(form.errors[`missions.${idx}`])"
                                    :placeholder="`Poin misi ${idx + 1}`"
                                    class="flex-1 min-w-0 w-full rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                />
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        :disabled="idx === 0"
                                        :aria-label="`Naikkan urutan misi ${idx + 1}`"
                                        class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                        @click="moveMission(idx, -1)"
                                    >
                                        <AppIcon name="chevron-up" :size="14" />
                                    </button>
                                    <button
                                        type="button"
                                        :disabled="idx === form.missions.length - 1"
                                        :aria-label="`Turunkan urutan misi ${idx + 1}`"
                                        class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                        @click="moveMission(idx, 1)"
                                    >
                                        <AppIcon name="chevron-down" :size="14" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Hapus misi ${idx + 1}`"
                                        class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-[#9B1C1C]/20 bg-white text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                        @click="removeMission(idx)"
                                    >
                                        <AppIcon name="trash" :size="14" />
                                    </button>
                                </div>
                            </div>
                            <p v-if="form.errors[`missions.${idx}`]" class="text-xs text-[#9B1C1C]">
                                {{ form.errors[`missions.${idx}`] }}
                            </p>
                        </div>

                        <p v-if="form.errors.missions" class="text-xs text-[#9B1C1C]">{{ form.errors.missions }}</p>
                    </div>
                </section>

                <!-- 2. Daftar Sumber Data & Atribusi -->
                <section class="nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-5 sm:p-6 shadow-[var(--shadow-card)] min-w-0">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 pb-2 border-b border-black/5">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sage-soft text-xs font-bold text-emerald-brand tabular-nums shrink-0">
                                02
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-base font-bold text-ink-primary">
                                    Sumber Data &amp; Atribusi
                                    <span class="text-xs font-normal text-ink-muted tabular-nums">({{ form.sources.length }}/30)</span>
                                </h2>
                                <p class="text-xs text-ink-muted leading-relaxed">
                                    Semua atribusi ditampilkan terpusat di <code class="text-[11px] font-semibold text-emerald-brand">/tentang</code>. Tautan eksternal wajib diawali <code class="text-[11px] font-semibold text-emerald-brand">https://</code>.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                v-if="hasDefaultSources"
                                type="button"
                                class="inline-flex items-center gap-1 min-h-[36px] rounded-xl border border-black/10 bg-white px-3 py-1.5 text-xs font-semibold text-ink-primary hover:bg-sage-soft/60 transition-colors motion-reduce:transition-none cursor-pointer"
                                @click="requestResetSources"
                            >
                                <AppIcon name="refresh" :size="13" />
                                <span>Muat Bawaan</span>
                            </button>
                            <button
                                type="button"
                                :disabled="form.sources.length >= 30"
                                class="inline-flex items-center gap-1 min-h-[36px] rounded-xl bg-emerald-brand px-3 py-1.5 text-xs font-semibold text-warm-white hover:opacity-95 disabled:opacity-50 cursor-pointer"
                                @click="addSource"
                            >
                                <AppIcon name="plus" :size="14" />
                                <span>Tambah Sumber</span>
                            </button>
                        </div>
                    </div>

                    <!-- Konfirmasi Inline Muat Bawaan -->
                    <div
                        v-if="confirmResetSources"
                        role="status"
                        class="rounded-xl border border-gold-brand/40 bg-[#FDF3DC]/75 p-3.5 text-[#7A5812] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                    >
                        <p class="text-xs leading-relaxed">
                            Ganti <strong>{{ form.sources.length }}</strong> sumber saat ini dengan daftar bawaan? Perubahan belum tersimpan ke database sebelum Anda menekan tombol Simpan.
                        </p>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                class="min-h-[34px] rounded-lg bg-[#7A5812] px-3 py-1 text-xs font-semibold text-warm-white hover:opacity-90 cursor-pointer"
                                @click="applyDefaultSources"
                            >
                                Ya, Ganti
                            </button>
                            <button
                                type="button"
                                class="min-h-[34px] rounded-lg border border-[#7A5812]/30 bg-white px-3 py-1 text-xs font-semibold text-[#7A5812] hover:bg-warm-white cursor-pointer"
                                @click="confirmResetSources = false"
                            >
                                Batal
                            </button>
                        </div>
                    </div>

                    <p v-if="form.errors.sources" class="text-xs text-[#9B1C1C]">{{ form.errors.sources }}</p>

                    <p
                        v-if="!form.sources.length"
                        class="rounded-xl bg-warm-white border border-black/5 p-4 text-xs text-ink-muted"
                    >
                        Belum ada sumber data. Klik "Tambah Sumber" atau "Muat Bawaan".
                    </p>

                    <div
                        v-for="(source, idx) in form.sources"
                        :key="sourceKeys[idx]"
                        class="rounded-2xl border border-black/10 bg-warm-white/70 p-4 space-y-3 min-w-0"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full bg-[#E1F5EE] px-2.5 py-0.5 text-xs font-bold text-[#075B48] tabular-nums">
                                Sumber #{{ idx + 1 }}
                            </span>
                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    :disabled="idx === 0"
                                    :aria-label="`Naikkan urutan sumber ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[34px] min-w-[34px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                    @click="moveSource(idx, -1)"
                                >
                                    <AppIcon name="chevron-up" :size="14" />
                                </button>
                                <button
                                    type="button"
                                    :disabled="idx === form.sources.length - 1"
                                    :aria-label="`Turunkan urutan sumber ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[34px] min-w-[34px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                    @click="moveSource(idx, 1)"
                                >
                                    <AppIcon name="chevron-down" :size="14" />
                                </button>
                                <button
                                    type="button"
                                    :aria-label="`Hapus sumber ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[34px] min-w-[34px] rounded-lg border border-[#9B1C1C]/20 bg-white text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                    @click="removeSource(idx)"
                                >
                                    <AppIcon name="trash" :size="14" />
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label :for="`source-${sourceKeys[idx]}-category`" class="block text-xs font-semibold text-ink-primary mb-1">
                                    Kategori <span class="text-[#9B1C1C]">*</span>
                                </label>
                                <input
                                    :id="`source-${sourceKeys[idx]}-category`"
                                    v-model="source.category"
                                    type="text"
                                    maxlength="80"
                                    required
                                    :aria-invalid="Boolean(form.errors[`sources.${idx}.category`])"
                                    placeholder="Mis. Al-Qur'an & Tafsir"
                                    class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                />
                                <p v-if="form.errors[`sources.${idx}.category`]" class="mt-1 text-xs text-[#9B1C1C]">
                                    {{ form.errors[`sources.${idx}.category`] }}
                                </p>
                            </div>

                            <div class="min-w-0">
                                <label :for="`source-${sourceKeys[idx]}-name`" class="block text-xs font-semibold text-ink-primary mb-1">
                                    Nama Sumber <span class="text-[#9B1C1C]">*</span>
                                </label>
                                <input
                                    :id="`source-${sourceKeys[idx]}-name`"
                                    v-model="source.name"
                                    type="text"
                                    maxlength="120"
                                    required
                                    :aria-invalid="Boolean(form.errors[`sources.${idx}.name`])"
                                    placeholder="Mis. EQuran.id"
                                    class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                />
                                <p v-if="form.errors[`sources.${idx}.name`]" class="mt-1 text-xs text-[#9B1C1C]">
                                    {{ form.errors[`sources.${idx}.name`] }}
                                </p>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <label :for="`source-${sourceKeys[idx]}-url`" class="block text-xs font-semibold text-ink-primary mb-1">
                                Tautan Resmi (Opsional, wajib https://)
                            </label>
                            <input
                                :id="`source-${sourceKeys[idx]}-url`"
                                v-model="source.url"
                                type="url"
                                maxlength="300"
                                pattern="https://.+"
                                title="Gunakan tautan yang diawali https://"
                                :aria-invalid="Boolean(form.errors[`sources.${idx}.url`] || isInvalidHttpsUrl(source.url))"
                                placeholder="https://equran.id"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                            />
                            <p v-if="isInvalidHttpsUrl(source.url)" class="mt-1 text-xs text-[#7A5812]">
                                Format tautan harus diawali <code>https://</code> agar tampil di halaman publik.
                            </p>
                            <p v-if="form.errors[`sources.${idx}.url`]" class="mt-1 text-xs text-[#9B1C1C]">
                                {{ form.errors[`sources.${idx}.url`] }}
                            </p>
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-baseline justify-between gap-2 mb-1">
                                <label :for="`source-${sourceKeys[idx]}-note`" class="text-xs font-semibold text-ink-primary">
                                    Catatan Atribusi (Opsional)
                                </label>
                                <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                    {{ (source.note || '').length }}/400
                                </span>
                            </div>
                            <textarea
                                :id="`source-${sourceKeys[idx]}-note`"
                                v-model="source.note"
                                rows="2"
                                maxlength="400"
                                :aria-invalid="Boolean(form.errors[`sources.${idx}.note`])"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                            />
                            <p v-if="form.errors[`sources.${idx}.note`]" class="mt-1 text-xs text-[#9B1C1C]">
                                {{ form.errors[`sources.${idx}.note`] }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 3. Privasi & Penafian -->
                <section class="nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-5 sm:p-6 shadow-[var(--shadow-card)] min-w-0">
                    <div class="flex items-start gap-3 pb-2 border-b border-black/5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sage-soft text-xs font-bold text-emerald-brand tabular-nums shrink-0">
                            03
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink-primary">Privasi Data Lokal &amp; Penafian</h2>
                            <p class="text-xs text-ink-muted">Penjelasan penyimpanan di perangkat pengguna dan batasan informasi.</p>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="privacy_title" class="text-xs font-semibold text-ink-primary">
                                Judul Bagian Privasi <span class="text-[#9B1C1C]">*</span>
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.privacy_title.length }}/120
                            </span>
                        </div>
                        <input
                            id="privacy_title"
                            v-model="form.privacy_title"
                            type="text"
                            maxlength="120"
                            required
                            :aria-invalid="Boolean(form.errors.privacy_title)"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.privacy_title" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.privacy_title }}</p>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="privacy_body" class="text-xs font-semibold text-ink-primary">
                                Penjelasan Privasi Data Lokal <span class="text-[#9B1C1C]">*</span>
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.privacy_body.length }}/2000
                            </span>
                        </div>
                        <textarea
                            id="privacy_body"
                            v-model="form.privacy_body"
                            rows="4"
                            maxlength="2000"
                            required
                            :aria-invalid="Boolean(form.errors.privacy_body)"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.privacy_body" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.privacy_body }}</p>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="disclaimer_body" class="text-xs font-semibold text-ink-primary">
                                Catatan &amp; Penafian (Opsional)
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.disclaimer_body.length }}/2000
                            </span>
                        </div>
                        <textarea
                            id="disclaimer_body"
                            v-model="form.disclaimer_body"
                            rows="3"
                            maxlength="2000"
                            :aria-invalid="Boolean(form.errors.disclaimer_body)"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.disclaimer_body" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.disclaimer_body }}</p>
                    </div>
                </section>

                <!-- 4. Kontak & Pengelola -->
                <section class="nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-5 sm:p-6 shadow-[var(--shadow-card)] min-w-0">
                    <div class="flex items-start gap-3 pb-2 border-b border-black/5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sage-soft text-xs font-bold text-emerald-brand tabular-nums shrink-0">
                            04
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink-primary">Kontak &amp; Pengelola</h2>
                            <p class="text-xs text-ink-muted">Informasi pengelola, email kontak, dan tautan resmi.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="min-w-0">
                            <label for="maintainer_name" class="block text-xs font-semibold text-ink-primary mb-1">
                                Nama Pengelola / Pengembang
                            </label>
                            <input
                                id="maintainer_name"
                                v-model="form.maintainer_name"
                                type="text"
                                maxlength="120"
                                :aria-invalid="Boolean(form.errors.maintainer_name)"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                            />
                            <p v-if="form.errors.maintainer_name" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.maintainer_name }}</p>
                        </div>

                        <div class="min-w-0">
                            <label for="contact_email" class="block text-xs font-semibold text-ink-primary mb-1">
                                Email Kontak
                            </label>
                            <input
                                id="contact_email"
                                v-model="form.contact_email"
                                type="email"
                                maxlength="150"
                                :aria-invalid="Boolean(form.errors.contact_email)"
                                :placeholder="generalEmail ? `Default: ${generalEmail}` : 'Kosongkan bila tidak ditampilkan'"
                                class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                            />
                            <p class="mt-1 text-[11px] text-ink-muted">
                                Jika dikosongkan, otomatis mengikuti Email Kontak di Pengaturan Umum.
                            </p>
                            <p v-if="form.errors.contact_email" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.contact_email }}</p>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-primary">
                                Tautan Web / Sosial
                                <span class="text-ink-muted font-normal tabular-nums">({{ form.contact_links.length }}/10 · wajib https://)</span>
                            </span>
                            <button
                                type="button"
                                :disabled="form.contact_links.length >= 10"
                                class="inline-flex items-center gap-1 min-h-[36px] rounded-xl bg-sage-soft px-3 py-1.5 text-xs font-semibold text-emerald-brand hover:bg-emerald-brand/15 disabled:opacity-50 transition-colors motion-reduce:transition-none cursor-pointer"
                                @click="addContactLink"
                            >
                                <AppIcon name="plus" :size="14" />
                                <span>Tambah Tautan</span>
                            </button>
                        </div>

                        <p v-if="!form.contact_links.length" class="rounded-xl bg-warm-white border border-black/5 px-3.5 py-3 text-xs text-ink-muted">
                            Belum ada tautan web atau media sosial tambahan.
                        </p>

                        <div
                            v-for="(link, idx) in form.contact_links"
                            :key="contactLinkKeys[idx]"
                            class="flex flex-col sm:flex-row sm:items-start gap-2 min-w-0"
                        >
                            <div class="sm:w-44 shrink-0 min-w-0">
                                <input
                                    :id="`clink-${contactLinkKeys[idx]}-label`"
                                    v-model="link.label"
                                    type="text"
                                    maxlength="60"
                                    required
                                    :aria-label="`Label tautan kontak ${idx + 1}`"
                                    :aria-invalid="Boolean(form.errors[`contact_links.${idx}.label`])"
                                    placeholder="Label (mis. Situs Web)"
                                    class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                />
                                <p v-if="form.errors[`contact_links.${idx}.label`]" class="mt-1 text-xs text-[#9B1C1C]">
                                    {{ form.errors[`contact_links.${idx}.label`] }}
                                </p>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input
                                    :id="`clink-${contactLinkKeys[idx]}-url`"
                                    v-model="link.url"
                                    type="url"
                                    maxlength="300"
                                    required
                                    pattern="https://.+"
                                    title="Gunakan tautan yang diawali https://"
                                    :aria-label="`URL tautan kontak ${idx + 1}`"
                                    :aria-invalid="Boolean(form.errors[`contact_links.${idx}.url`] || isInvalidHttpsUrl(link.url))"
                                    placeholder="https://contoh.id"
                                    class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted/60 focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                                />
                                <p v-if="isInvalidHttpsUrl(link.url)" class="mt-1 text-xs text-[#7A5812]">
                                    Gunakan awalan <code>https://</code>.
                                </p>
                                <p v-if="form.errors[`contact_links.${idx}.url`]" class="mt-1 text-xs text-[#9B1C1C]">
                                    {{ form.errors[`contact_links.${idx}.url`] }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    :disabled="idx === 0"
                                    :aria-label="`Naikkan urutan tautan ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                    @click="moveContactLink(idx, -1)"
                                >
                                    <AppIcon name="chevron-up" :size="14" />
                                </button>
                                <button
                                    type="button"
                                    :disabled="idx === form.contact_links.length - 1"
                                    :aria-label="`Turunkan urutan tautan ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-black/10 bg-white text-ink-muted hover:text-ink-primary hover:bg-sage-soft/50 disabled:opacity-35 cursor-pointer"
                                    @click="moveContactLink(idx, 1)"
                                >
                                    <AppIcon name="chevron-down" :size="14" />
                                </button>
                                <button
                                    type="button"
                                    :aria-label="`Hapus tautan ${idx + 1}`"
                                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] rounded-lg border border-[#9B1C1C]/20 bg-white text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                    @click="removeContactLink(idx)"
                                >
                                    <AppIcon name="trash" :size="14" />
                                </button>
                            </div>
                        </div>

                        <p v-if="form.errors.contact_links" class="text-xs text-[#9B1C1C]">{{ form.errors.contact_links }}</p>
                    </div>
                </section>

                <!-- 5. Metadata SEO -->
                <section class="nurtala-card space-y-4 rounded-[var(--radius-lg)] border border-black/5 bg-white p-5 sm:p-6 shadow-[var(--shadow-card)] min-w-0">
                    <div class="flex items-start gap-3 pb-2 border-b border-black/5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sage-soft text-xs font-bold text-emerald-brand tabular-nums shrink-0">
                            05
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink-primary">Metadata SEO</h2>
                            <p class="text-xs text-ink-muted">Judul dan ringkasan untuk tab browser serta mesin pencari.</p>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="meta_title" class="text-xs font-semibold text-ink-primary">
                                Meta Title
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.meta_title.length }}/120
                            </span>
                        </div>
                        <input
                            id="meta_title"
                            v-model="form.meta_title"
                            type="text"
                            maxlength="120"
                            :aria-invalid="Boolean(form.errors.meta_title)"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.meta_title" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.meta_title }}</p>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <label for="meta_description" class="text-xs font-semibold text-ink-primary">
                                Meta Description
                            </label>
                            <span class="text-[11px] text-ink-muted tabular-nums shrink-0">
                                {{ form.meta_description.length }}/250
                            </span>
                        </div>
                        <textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="2"
                            maxlength="250"
                            :aria-invalid="Boolean(form.errors.meta_description)"
                            class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none focus:ring-2 focus:ring-emerald-brand/20"
                        />
                        <p v-if="form.errors.meta_description" class="mt-1 text-xs text-[#9B1C1C]">{{ form.errors.meta_description }}</p>
                    </div>
                </section>

                <!-- Action Bar -->
                <div class="rounded-[var(--radius-lg)] border border-black/5 bg-white p-4 shadow-[var(--shadow-card)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs min-w-0">
                        <span
                            v-if="form.recentlySuccessful"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#E1F5EE] px-3 py-1 font-semibold text-[#075B48]"
                        >
                            <AppIcon name="check" :size="14" />
                            <span>Perubahan tersimpan.</span>
                        </span>
                        <span
                            v-else-if="form.isDirty && !form.processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#FDF3DC] px-3 py-1 font-semibold text-[#7A5812]"
                        >
                            <AppIcon name="info" :size="14" />
                            <span>Ada perubahan belum disimpan.</span>
                        </span>
                        <span
                            v-else-if="form.hasErrors"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#FDECEC] px-3 py-1 font-semibold text-[#9B1C1C]"
                        >
                            <AppIcon name="alert" :size="14" />
                            <span>{{ errorMessages.length }} isian perlu diperbaiki.</span>
                        </span>
                        <span v-else class="text-ink-muted">
                            Perubahan langsung berlaku di <code class="font-semibold text-ink-primary">/tentang</code> setelah disimpan.
                        </span>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full sm:w-auto min-h-[42px] rounded-xl bg-emerald-brand px-5 py-2.5 text-sm font-semibold text-warm-white shadow-sm hover:opacity-95 disabled:opacity-60 transition-opacity motion-reduce:transition-none cursor-pointer shrink-0"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Halaman Tentang' }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>