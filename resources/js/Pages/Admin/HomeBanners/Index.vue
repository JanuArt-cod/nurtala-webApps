<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: '', q: '' }) },
    limits: { type: Object, required: true },
    can: { type: Object, required: true },
    meta: { type: Object, required: true },
});

const page = usePage();
const permissions = computed(() => {
    const list = page.props.auth?.user?.permissions;
    return Array.isArray(list) ? list : [];
});
const hasPermission = (slug) => !slug || permissions.value.includes(slug);
const searchQuery = ref(props.filters?.q ?? '');
const isBusy = ref(false);
const actionErrors = ref([]);

const archiveTarget = ref(null);
const archiveConfirmFallback = ref(false);
const archiveError = ref('');

const isFiltered = computed(() => Boolean(props.filters?.status) || Boolean(props.filters?.q));
const canReorder = computed(() => props.can.update && !isFiltered.value && props.banners.length > 1);
const isLastActiveArchive = computed(() =>
    Boolean(archiveTarget.value?.is_currently_active) && props.summary.active <= 1,
);

const statusOptions = [
    { value: '', label: 'Semua' },
    { value: 'published', label: 'Terbit' },
    { value: 'scheduled', label: 'Terjadwal' },
    { value: 'draft', label: 'Draft' },
    { value: 'archived', label: 'Arsip' },
];

const stateMeta = {
    active: { label: 'Aktif Tayang', cls: 'bg-[#E1F5EE] text-emerald-brand' },
    upcoming: { label: 'Mendatang', cls: 'bg-[#FDF3DC] text-[#7A5812]' },
    expired: { label: 'Berakhir', cls: 'bg-[#FDECEC] text-[#9B1C1C]' },
    draft: { label: 'Draft', cls: 'bg-[#EEF1EF] text-ink-primary' },
    archived: { label: 'Arsip', cls: 'bg-[#EEF1EF] text-ink-muted' },
};

const pageErrorMessages = computed(() => {
    const errors = page.props.errors || {};
    return Object.values(errors).flat().filter(Boolean);
});

const displayErrors = computed(() =>
    actionErrors.value.length > 0 ? actionErrors.value : pageErrorMessages.value,
);

function getStateBadge(state) {
    return stateMeta[state] || stateMeta.draft;
}

function applyFilter(nextStatus = props.filters?.status ?? '') {
    actionErrors.value = [];
    router.get(
        ROUTES.adminHomeBanners,
        {
            ...(nextStatus ? { status: nextStatus } : {}),
            ...(searchQuery.value.trim() ? { q: searchQuery.value.trim() } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    searchQuery.value = '';
    actionErrors.value = [];
    router.get(ROUTES.adminHomeBanners, {}, { preserveState: true, preserveScroll: true, replace: true });
}

function publishBanner(banner) {
    if (isBusy.value || !props.can.publish) return;
    isBusy.value = true;
    actionErrors.value = [];

    router.post(
        `${ROUTES.adminHomeBanners}/${banner.id}/publish`,
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                actionErrors.value = Object.values(errors).flat().filter(Boolean);
            },
            onFinish: () => {
                isBusy.value = false;
            },
        },
    );
}

function moveBanner(index, direction) {
    if (isBusy.value || !canReorder.value) return;
    const swapIndex = index + direction;
    if (swapIndex < 0 || swapIndex >= props.banners.length) return;

    const ordered = props.banners.map((item) => item.id);
    const temp = ordered[index];
    ordered[index] = ordered[swapIndex];
    ordered[swapIndex] = temp;

    isBusy.value = true;
    actionErrors.value = [];

    router.post(
        ROUTES.adminHomeBannersReorder,
        { order: ordered },
        {
            preserveScroll: true,
            onError: (errors) => {
                actionErrors.value = Object.values(errors).flat().filter(Boolean);
            },
            onFinish: () => {
                isBusy.value = false;
            },
        },
    );
}

function openArchiveModal(banner) {
    archiveTarget.value = banner;
    archiveConfirmFallback.value = false;
    archiveError.value = '';
}

function closeArchiveModal() {
    if (isBusy.value) return;
    archiveTarget.value = null;
    archiveConfirmFallback.value = false;
    archiveError.value = '';
}

function confirmArchive() {
    if (!archiveTarget.value || isBusy.value) return;
    if (isLastActiveArchive.value && !archiveConfirmFallback.value) {
        archiveError.value = 'Centang konfirmasi fallback brand lokal terlebih dahulu.';
        return;
    }

    isBusy.value = true;
    archiveError.value = '';

    router.post(
        `${ROUTES.adminHomeBanners}/${archiveTarget.value.id}/archive`,
        { confirm_fallback: archiveConfirmFallback.value ? 1 : 0 },
        {
            preserveScroll: true,
            onSuccess: () => {
                archiveTarget.value = null;
                archiveConfirmFallback.value = false;
            },
            onError: (errors) => {
                const msgs = Object.values(errors).flat().filter(Boolean);
                archiveError.value = msgs[0] || 'Gagal mengarsipkan banner.';
            },
            onFinish: () => {
                isBusy.value = false;
            },
        },
    );
}

function onKeydown(event) {
    if (event.key === 'Escape' && archiveTarget.value) {
        closeArchiveModal();
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <AdminLayout>
        <Head :title="meta.title" />

        <div class="space-y-5 min-w-0">
            <!-- Header & Breadcrumb -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <Link
                            v-if="hasPermission('settings.manage')"
                            :href="ROUTES.adminSettings"
                            class="rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary"
                        >
                            Pengaturan Umum
                        </Link>
                        <span class="rounded-xl bg-emerald-brand px-3 py-1.5 text-warm-white">
                            Banner Beranda
                        </span>
                        <Link
                            v-if="hasPermission('settings.manage')"
                            :href="ROUTES.adminHomeSections"
                            class="rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary"
                        >
                            Bagian Beranda
                        </Link>
                    </div>
                    <p class="text-xs font-medium text-ink-muted">
                        Pengaturan Sistem / Tampilan Beranda / <span class="text-emerald-brand font-semibold">Banner Beranda</span>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-ink-primary">
                        Banner Beranda Dinamis
                    </h1>
                    <p class="text-sm text-ink-muted max-w-2xl">
                        Kelola slide hero banner halaman Beranda, urutan tampil, gambar mobile/desktop, CTA, dan jadwal penayangan (WIB).
                    </p>
                </div>

                <Link
                    v-if="can.create"
                    :href="ROUTES.adminHomeBannersCreate"
                    class="interactive-card inline-flex items-center justify-center gap-2 rounded-full bg-emerald-brand text-warm-white px-4 py-2.5 text-sm font-semibold shrink-0 self-start"
                >
                    <AppIcon name="plus" :size="17" />
                    <span>Tambah Banner</span>
                </Link>
            </div>

            <!-- Sinyal Fallback Aktif -->
            <div
                v-if="summary.using_fallback"
                role="status"
                class="rounded-[var(--radius-md)] bg-[#FDF3DC] text-[#7A5812] border border-[#D6AD55]/40 p-4 flex items-start gap-3"
            >
                <AppIcon name="alert" :size="20" class="shrink-0 mt-0.5" />
                <div class="min-w-0 space-y-0.5 text-sm">
                    <p class="font-bold">Fallback brand lokal sedang aktif di Beranda</p>
                    <p class="text-xs sm:text-sm leading-relaxed">
                        Saat ini tidak ada banner berstatus Terbit atau Terjadwal yang masuk masa tayang. Terbitkan minimal satu banner agar hero bergambar tampil menggantikan fallback.
                    </p>
                </div>
            </div>

            <!-- Pesan Error Validasi Aksi -->
            <div
                v-if="displayErrors.length > 0"
                role="alert"
                class="rounded-[var(--radius-md)] bg-[#FDECEC] text-[#9B1C1C] border border-[#9B1C1C]/20 p-4 space-y-1 text-sm"
            >
                <div class="flex items-start justify-between gap-2">
                    <p class="font-bold">Aksi tidak dapat dilanjutkan:</p>
                    <button
                        v-if="actionErrors.length > 0"
                        type="button"
                        class="p-1 rounded hover:bg-black/5 cursor-pointer"
                        aria-label="Tutup pesan error"
                        @click="actionErrors = []"
                    >
                        <AppIcon name="close" :size="15" />
                    </button>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                    <li v-for="(msg, i) in displayErrors" :key="i">{{ msg }}</li>
                </ul>
            </div>

            <!-- Ringkasan Status -->
            <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <div class="nurtala-card bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]">
                    <p class="text-xs text-ink-muted">Total Banner</p>
                    <p class="text-2xl font-bold tabular-nums text-ink-primary mt-0.5">{{ summary.total }}</p>
                </div>
                <div class="nurtala-card bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]">
                    <p class="text-xs text-ink-muted">Aktif Tayang</p>
                    <p class="text-2xl font-bold tabular-nums text-emerald-brand mt-0.5">{{ summary.active }}</p>
                </div>
                <div class="nurtala-card bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]">
                    <p class="text-xs text-ink-muted">Mendatang</p>
                    <p class="text-2xl font-bold tabular-nums text-[#7A5812] mt-0.5">{{ summary.upcoming }}</p>
                </div>
                <div class="nurtala-card bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]">
                    <p class="text-xs text-ink-muted">Draft</p>
                    <p class="text-2xl font-bold tabular-nums text-ink-primary mt-0.5">{{ summary.draft }}</p>
                </div>
                <div class="nurtala-card col-span-2 sm:col-span-1 bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]">
                    <p class="text-xs text-ink-muted">Berakhir / Arsip</p>
                    <p class="text-2xl font-bold tabular-nums text-ink-muted mt-0.5">{{ summary.expired + summary.archived }}</p>
                </div>
            </section>

            <!-- Filter & Info Batas Upload -->
            <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <!-- Wrap filter buttons (tanpa horizontal scroll) -->
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status banner">
                        <button
                            v-for="opt in statusOptions"
                            :key="opt.value || 'all'"
                            type="button"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                            :class="(filters?.status ?? '') === opt.value ? 'bg-emerald-brand text-warm-white' : 'bg-warm-white text-ink-primary hover:bg-[#E7EFE9]'"
                            @click="applyFilter(opt.value)"
                        >
                            {{ opt.label }}
                        </button>
                    </div>

                    <form class="flex flex-wrap sm:flex-nowrap items-center gap-2 min-w-0" @submit.prevent="applyFilter()">
                        <div class="relative flex-1 min-w-[180px] sm:w-64">
                            <AppIcon name="search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Cari judul atau label..."
                                class="w-full pl-9 pr-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                            />
                        </div>
                        <button
                            type="submit"
                            class="px-3.5 py-2 rounded-xl bg-emerald-brand text-warm-white text-xs font-semibold cursor-pointer shrink-0"
                        >
                            Cari
                        </button>
                        <button
                            v-if="isFiltered"
                            type="button"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-[#EEF1EF] text-ink-primary text-xs font-semibold cursor-pointer shrink-0"
                            @click="resetFilters"
                        >
                            <AppIcon name="refresh" :size="14" />
                            <span>Reset</span>
                        </button>
                    </form>
                </div>

                <div class="pt-2 border-t border-black/5 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-ink-muted">
                    <span>Format: <strong class="text-ink-primary">{{ limits.allowed_formats }}</strong></span>
                    <span>Maks: <strong class="text-ink-primary">{{ limits.max_size_label }}</strong></span>
                    <span>Mobile: <strong class="text-ink-primary">{{ limits.mobile_recommended }}</strong></span>
                    <span>Desktop: <strong class="text-ink-primary">{{ limits.desktop_recommended }}</strong></span>
                </div>

                <p v-if="can.update && isFiltered" class="text-xs text-[#7A5812] flex items-center gap-1.5">
                    <AppIcon name="info" :size="14" class="shrink-0" />
                    <span>Hapus filter/pencarian terlebih dahulu untuk mengubah urutan slide.</span>
                </p>
            </section>

            <!-- Empty State -->
            <section
                v-if="banners.length === 0"
                class="nurtala-card bg-white rounded-[var(--radius-lg)] p-8 border border-black/5 shadow-[var(--shadow-card)] text-center space-y-3"
            >
                <span class="w-12 h-12 mx-auto rounded-2xl bg-[#E1F5EE] text-emerald-brand flex items-center justify-center">
                    <AppIcon name="info" :size="24" />
                </span>
                <div class="space-y-1">
                    <h2 class="text-base font-bold text-ink-primary">
                        {{ isFiltered ? 'Tidak ada banner yang cocok' : 'Belum ada banner beranda' }}
                    </h2>
                    <p class="text-sm text-ink-muted max-w-md mx-auto">
                        {{ isFiltered
                            ? 'Coba ubah filter status atau kata kunci pencarian.'
                            : 'Saat ini Beranda menampilkan fallback brand lokal. Tambahkan banner pertama untuk mulai mengelola hero dinamis.' }}
                    </p>
                </div>
                <div class="pt-1 flex justify-center gap-2">
                    <button
                        v-if="isFiltered"
                        type="button"
                        class="px-4 py-2 rounded-full bg-[#EEF1EF] text-ink-primary text-sm font-semibold cursor-pointer"
                        @click="resetFilters"
                    >
                        Tampilkan Semua
                    </button>
                    <Link
                        v-else-if="can.create"
                        :href="ROUTES.adminHomeBannersCreate"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-emerald-brand text-warm-white text-sm font-semibold"
                    >
                        <AppIcon name="plus" :size="16" />
                        <span>Tambah Banner</span>
                    </Link>
                </div>
            </section>

            <!-- Desktop Table (>= 768px) -->
            <section
                v-else
                class="hidden md:block nurtala-card bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] overflow-hidden"
            >
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-warm-white border-b border-black/10 text-xs text-ink-muted">
                            <th class="py-3 px-4 font-semibold w-24">Urutan</th>
                            <th class="py-3 px-3 font-semibold">Banner</th>
                            <th class="py-3 px-3 font-semibold w-48">Status &amp; Jadwal</th>
                            <th class="py-3 px-3 font-semibold w-44">CTA</th>
                            <th class="py-3 px-3 font-semibold w-40">Diperbarui</th>
                            <th class="py-3 px-4 font-semibold text-right w-44">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(banner, idx) in banners"
                            :key="banner.id"
                            class="border-b border-black/5 last:border-0 hover:bg-warm-white/40 transition-colors"
                        >
                            <td class="py-3 px-4 align-top">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold tabular-nums text-xs text-ink-muted w-6">{{ idx + 1 }}.</span>
                                    <div v-if="canReorder" class="flex flex-col gap-0.5">
                                        <button
                                            type="button"
                                            class="p-1 rounded bg-[#EEF1EF] hover:bg-[#E1F5EE] disabled:opacity-35 cursor-pointer disabled:cursor-not-allowed"
                                            :disabled="idx === 0 || isBusy"
                                            :aria-label="`Naikkan urutan ${banner.title}`"
                                            @click="moveBanner(idx, -1)"
                                        >
                                            <AppIcon name="chevron-up" :size="13" />
                                        </button>
                                        <button
                                            type="button"
                                            class="p-1 rounded bg-[#EEF1EF] hover:bg-[#E1F5EE] disabled:opacity-35 cursor-pointer disabled:cursor-not-allowed"
                                            :disabled="idx === banners.length - 1 || isBusy"
                                            :aria-label="`Turunkan urutan ${banner.title}`"
                                            @click="moveBanner(idx, 1)"
                                        >
                                            <AppIcon name="chevron-down" :size="13" />
                                        </button>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-3 align-top">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-24 aspect-video rounded-lg overflow-hidden bg-dark-brand/90 shrink-0 border border-black/10 flex items-center justify-center">
                                        <img
                                            v-if="banner.image_mobile_url"
                                            :src="banner.image_mobile_url"
                                            :alt="banner.image_alt || banner.title"
                                            class="w-full h-full object-cover"
                                            :style="{ objectPosition: banner.focal_point_mobile }"
                                        />
                                        <span v-else class="text-[10px] text-warm-white/75 text-center px-1">Belum ada gambar</span>
                                    </div>
                                    <div class="min-w-0 space-y-1">
                                        <span
                                            v-if="banner.label"
                                            class="inline-block text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812]"
                                        >
                                            {{ banner.label }}
                                        </span>
                                        <p class="font-bold text-ink-primary leading-snug break-words">{{ banner.title }}</p>
                                        <p v-if="banner.subtitle" class="text-xs text-ink-muted line-clamp-2 break-words">{{ banner.subtitle }}</p>
                                        <div class="flex flex-wrap gap-2 text-[11px] text-ink-muted">
                                            <span>Desktop: <strong :class="banner.has_desktop_image ? 'text-emerald-brand' : 'text-ink-muted'">{{ banner.has_desktop_image ? 'Ada' : 'Ikut mobile' }}</strong></span>
                                            <span>Alt: <strong :class="banner.image_alt ? 'text-emerald-brand' : 'text-[#9B1C1C]'">{{ banner.image_alt ? 'Terisi' : 'Kosong' }}</strong></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-3 align-top space-y-1.5">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="getStateBadge(banner.effective_state).cls"
                                >
                                    {{ getStateBadge(banner.effective_state).label }}
                                </span>
                                <div class="text-[11px] text-ink-muted space-y-0.5 tabular-nums">
                                    <p class="flex items-center gap-1">
                                        <AppIcon name="calendar" :size="12" class="shrink-0" />
                                        <span>{{ banner.starts_at_display || 'Langsung tayang' }}</span>
                                    </p>
                                    <p class="flex items-center gap-1">
                                        <AppIcon name="clock" :size="12" class="shrink-0" />
                                        <span>{{ banner.ends_at_display || 'Tanpa batas akhir' }}</span>
                                    </p>
                                </div>
                            </td>

                            <td class="py-3 px-3 align-top text-xs">
                                <template v-if="banner.cta_type !== 'none' && banner.cta_label">
                                    <p class="font-semibold text-ink-primary break-words">{{ banner.cta_label }}</p>
                                    <p class="text-[11px] text-ink-muted break-all mt-0.5 flex items-center gap-1">
                                        <AppIcon v-if="banner.cta_type === 'external'" name="external-link" :size="11" class="shrink-0" />
                                        <span>{{ banner.cta_target }}</span>
                                    </p>
                                </template>
                                <span v-else class="text-ink-muted">Tanpa CTA</span>
                            </td>

                            <td class="py-3 px-3 align-top text-xs text-ink-muted space-y-0.5">
                                <p class="font-medium text-ink-primary">{{ banner.updater_name || banner.creator_name || 'Sistem' }}</p>
                                <p class="text-[11px] tabular-nums">{{ banner.updated_at_display || '-' }}</p>
                            </td>

                            <td class="py-3 px-4 align-top">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <Link
                                        v-if="can.update"
                                        :href="`${ROUTES.adminHomeBanners}/${banner.id}/edit`"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#EEF1EF] hover:bg-[#E1F5EE] text-ink-primary text-xs font-semibold"
                                    >
                                        <AppIcon name="file-text" :size="13" />
                                        <span>Ubah</span>
                                    </Link>
                                    <button
                                        v-if="can.publish && banner.status !== 'published'"
                                        type="button"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-brand text-warm-white text-xs font-semibold cursor-pointer disabled:opacity-50"
                                        :disabled="isBusy"
                                        @click="publishBanner(banner)"
                                    >
                                        <AppIcon name="check" :size="13" />
                                        <span>Terbitkan</span>
                                    </button>
                                    <button
                                        v-if="can.archive && banner.status !== 'archived'"
                                        type="button"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#FDECEC] text-[#9B1C1C] text-xs font-semibold cursor-pointer disabled:opacity-50"
                                        :disabled="isBusy"
                                        @click="openArchiveModal(banner)"
                                    >
                                        <AppIcon name="trash" :size="13" />
                                        <span>Arsip</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <!-- Mobile Card List (< 768px — tanpa horizontal scroll) -->
            <section v-if="banners.length > 0" class="md:hidden space-y-3">
                <article
                    v-for="(banner, idx) in banners"
                    :key="`m-${banner.id}`"
                    class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 border border-black/5 shadow-[var(--shadow-card)] space-y-3 min-w-0"
                >
                    <div class="w-full aspect-video rounded-xl overflow-hidden bg-dark-brand/90 border border-black/10 flex items-center justify-center">
                        <img
                            v-if="banner.image_mobile_url"
                            :src="banner.image_mobile_url"
                            :alt="banner.image_alt || banner.title"
                            class="w-full h-full object-cover"
                            :style="{ objectPosition: banner.focal_point_mobile }"
                        />
                        <span v-else class="text-xs text-warm-white/75">Belum ada gambar mobile</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-bold tabular-nums text-ink-muted">#{{ idx + 1 }}</span>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                :class="getStateBadge(banner.effective_state).cls"
                            >
                                {{ getStateBadge(banner.effective_state).label }}
                            </span>
                            <span
                                v-if="banner.label"
                                class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812]"
                            >
                                {{ banner.label }}
                            </span>
                        </div>

                        <div v-if="canReorder" class="flex items-center gap-1">
                            <button
                                type="button"
                                class="p-1.5 rounded-lg bg-[#EEF1EF] disabled:opacity-35 cursor-pointer"
                                :disabled="idx === 0 || isBusy"
                                :aria-label="`Naikkan urutan ${banner.title}`"
                                @click="moveBanner(idx, -1)"
                            >
                                <AppIcon name="chevron-up" :size="14" />
                            </button>
                            <button
                                type="button"
                                class="p-1.5 rounded-lg bg-[#EEF1EF] disabled:opacity-35 cursor-pointer"
                                :disabled="idx === banners.length - 1 || isBusy"
                                :aria-label="`Turunkan urutan ${banner.title}`"
                                @click="moveBanner(idx, 1)"
                            >
                                <AppIcon name="chevron-down" :size="14" />
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1 min-w-0">
                        <h2 class="text-sm font-bold text-ink-primary break-words">{{ banner.title }}</h2>
                        <p v-if="banner.subtitle" class="text-xs text-ink-muted break-words">{{ banner.subtitle }}</p>
                    </div>

                    <div class="text-[11px] text-ink-muted space-y-1 pt-2 border-t border-black/5">
                        <p>Mulai: <strong class="text-ink-primary tabular-nums">{{ banner.starts_at_display || 'Langsung tayang' }}</strong></p>
                        <p>Berakhir: <strong class="text-ink-primary tabular-nums">{{ banner.ends_at_display || 'Tanpa batas akhir' }}</strong></p>
                        <p v-if="banner.cta_type !== 'none' && banner.cta_label" class="break-all">
                            CTA: <strong class="text-ink-primary">{{ banner.cta_label }}</strong> ({{ banner.cta_target }})
                        </p>
                        <p>Diperbarui oleh {{ banner.updater_name || banner.creator_name || 'Sistem' }} · {{ banner.updated_at_display || '-' }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <Link
                            v-if="can.update"
                            :href="`${ROUTES.adminHomeBanners}/${banner.id}/edit`"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#EEF1EF] text-ink-primary text-xs font-semibold"
                        >
                            <AppIcon name="file-text" :size="14" />
                            <span>Ubah</span>
                        </Link>
                        <button
                            v-if="can.publish && banner.status !== 'published'"
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-brand text-warm-white text-xs font-semibold cursor-pointer disabled:opacity-50"
                            :disabled="isBusy"
                            @click="publishBanner(banner)"
                        >
                            <AppIcon name="check" :size="14" />
                            <span>Terbitkan</span>
                        </button>
                        <button
                            v-if="can.archive && banner.status !== 'archived'"
                            type="button"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#FDECEC] text-[#9B1C1C] text-xs font-semibold cursor-pointer disabled:opacity-50"
                            :disabled="isBusy"
                            @click="openArchiveModal(banner)"
                        >
                            <AppIcon name="trash" :size="14" />
                            <span>Arsipkan</span>
                        </button>
                    </div>
                </article>
            </section>
        </div>

        <!-- Modal Konfirmasi Arsip -->
        <div
            v-if="archiveTarget"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="archive-modal-title"
        >
            <div class="fixed inset-0 bg-black/50" @click="closeArchiveModal" />
            <div class="relative z-10 w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-[var(--radius-lg)] bg-white p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="archive-modal-title" class="text-base font-bold text-ink-primary">
                        Arsipkan Banner?
                    </h2>
                    <button
                        type="button"
                        class="p-1 rounded-lg hover:bg-black/5 cursor-pointer"
                        aria-label="Tutup dialog"
                        @click="closeArchiveModal"
                    >
                        <AppIcon name="close" :size="18" />
                    </button>
                </div>

                <p class="text-sm text-ink-muted leading-relaxed">
                    Banner <strong class="text-ink-primary break-words">{{ archiveTarget.title }}</strong> tidak akan lagi tampil di Beranda. File gambar tetap aman bila masih dirujuk banner lain, dan tindakan dicatat ke audit log.
                </p>

                <div
                    v-if="isLastActiveArchive"
                    class="rounded-xl bg-[#FDF3DC] border border-[#D6AD55]/45 p-3.5 text-xs text-[#7A5812] space-y-2.5"
                >
                    <p class="font-bold flex items-center gap-1.5">
                        <AppIcon name="alert" :size="15" class="shrink-0" />
                        <span>Ini satu-satunya banner aktif di Beranda</span>
                    </p>
                    <p class="leading-relaxed">
                        Setelah diarsipkan, Beranda otomatis menampilkan fallback brand lokal sampai Anda menerbitkan banner pengganti.
                    </p>
                    <label class="flex items-start gap-2 cursor-pointer font-semibold text-ink-primary">
                        <input
                            v-model="archiveConfirmFallback"
                            type="checkbox"
                            class="mt-0.5 rounded border-black/30 accent-emerald-brand"
                        />
                        <span>Saya memahami dan menyetujui penggunaan fallback brand lokal sementara.</span>
                    </label>
                </div>

                <p v-if="archiveError" role="alert" class="text-xs font-medium text-[#9B1C1C]">
                    {{ archiveError }}
                </p>

                <div class="flex flex-wrap justify-end gap-2 pt-1">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#EEF1EF] text-ink-primary text-sm font-semibold cursor-pointer"
                        :disabled="isBusy"
                        @click="closeArchiveModal"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#9B1C1C] text-white text-sm font-semibold cursor-pointer disabled:opacity-50"
                        :disabled="isBusy || (isLastActiveArchive && !archiveConfirmFallback)"
                        @click="confirmArchive"
                    >
                        {{ isBusy ? 'Memproses...' : 'Ya, Arsipkan' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
