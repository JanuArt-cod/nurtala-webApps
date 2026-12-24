<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    mode: { type: String, required: true }, // 'create' | 'edit'
    banner: { type: Object, required: true },
    activeBannerCount: { type: Number, default: 0 },
    focalPointOptions: { type: Array, default: () => [] },
    internalRouteSuggestions: { type: Array, default: () => [] },
    limits: { type: Object, required: true },
    can: { type: Object, required: true },
    meta: { type: Object, required: true },
});

const isEdit = computed(() => props.mode === 'edit' && Boolean(props.banner?.id));
const previewDevice = ref('mobile'); // 'mobile' | 'desktop'
const mobileInputRef = ref(null);
const desktopInputRef = ref(null);
const mobileObjectUrl = ref(null);
const desktopObjectUrl = ref(null);
const clientImageError = ref({ mobile: '', desktop: '' });

const form = useForm({
    label: props.banner.label ?? '',
    title: props.banner.title ?? '',
    subtitle: props.banner.subtitle ?? '',
    image_mobile: null,
    image_desktop: null,
    remove_desktop_image: false,
    image_alt: props.banner.image_alt ?? '',
    focal_point_mobile: props.banner.focal_point_mobile ?? 'center center',
    focal_point_desktop: props.banner.focal_point_desktop ?? 'center center',
    cta_label: props.banner.cta_label ?? '',
    cta_type: props.banner.cta_type ?? 'none',
    cta_target: props.banner.cta_target ?? '',
    sort_order: props.banner.sort_order ?? 10,
    status: props.banner.status ?? 'draft',
    starts_at: props.banner.starts_at_input ?? '',
    ends_at: props.banner.ends_at_input ?? '',
    confirm_fallback: false,
});

const wasActive = computed(() => isEdit.value && Boolean(props.banner.is_currently_active));
const wasPublishedOrScheduled = computed(() =>
    isEdit.value && ['published', 'scheduled'].includes(props.banner.status),
);

const canUseStatus = (status) => {
    if (status === props.banner.status && isEdit.value) return true;
    if (status === 'published' || status === 'scheduled') return Boolean(props.can.publish);
    if (status === 'archived') return Boolean(props.can.archive);
    if (status === 'draft' && wasPublishedOrScheduled.value) return Boolean(props.can.archive);
    return true;
};

const willLikelyDeactivateLastBanner = computed(() => {
    if (!wasActive.value || props.activeBannerCount > 1) return false;
    if (form.status !== 'published' && form.status !== 'scheduled') return true;
    if (form.status === 'scheduled' && !form.starts_at) return true;

    const now = Date.now();
    if (form.starts_at) {
        const startMs = Date.parse(`${form.starts_at}:00+07:00`);
        if (!Number.isNaN(startMs) && startMs > now) return true;
    }
    if (form.ends_at) {
        const endMs = Date.parse(`${form.ends_at}:00+07:00`);
        if (!Number.isNaN(endMs) && endMs < now) return true;
    }
    return false;
});

const showFallbackConfirm = computed(() =>
    willLikelyDeactivateLastBanner.value || Boolean(form.errors.confirm_fallback),
);

const previewMobileSrc = computed(() => mobileObjectUrl.value || props.banner.image_mobile_url || null);
const previewDesktopSrc = computed(() => {
    if (desktopObjectUrl.value) return desktopObjectUrl.value;
    if (form.remove_desktop_image) return previewMobileSrc.value;
    return props.banner.image_desktop_url || previewMobileSrc.value || null;
});

const activePreviewSrc = computed(() =>
    previewDevice.value === 'desktop' ? previewDesktopSrc.value : previewMobileSrc.value,
);
const activePreviewFocal = computed(() =>
    previewDevice.value === 'desktop' ? form.focal_point_desktop : form.focal_point_mobile,
);

const errorList = computed(() => Object.values(form.errors).flat().filter(Boolean));

function revokeUrl(refObj) {
    if (refObj.value) {
        URL.revokeObjectURL(refObj.value);
        refObj.value = null;
    }
}

function handleFileChange(event, variant) {
    const file = event.target?.files?.[0] || null;
    clientImageError.value[variant] = '';

    if (!file) {
        if (variant === 'mobile') {
            form.image_mobile = null;
            revokeUrl(mobileObjectUrl);
        } else {
            form.image_desktop = null;
            revokeUrl(desktopObjectUrl);
        }
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const ext = file.name.split('.').pop()?.toLowerCase() || '';
    if (ext === 'svg' || ext === 'svgz' || !allowedTypes.includes(file.type)) {
        clientImageError.value[variant] = 'Hanya file JPG, PNG, atau WebP yang diizinkan (SVG ditolak).';
        event.target.value = '';
        return;
    }

    const maxBytes = (props.limits.max_size_kb || 2048) * 1024;
    if (file.size > maxBytes) {
        clientImageError.value[variant] = `Ukuran file melebihi batas maksimal ${props.limits.max_size_label}.`;
        event.target.value = '';
        return;
    }

    if (variant === 'mobile') {
        revokeUrl(mobileObjectUrl);
        form.image_mobile = file;
        mobileObjectUrl.value = URL.createObjectURL(file);
    } else {
        revokeUrl(desktopObjectUrl);
        form.image_desktop = file;
        form.remove_desktop_image = false;
        desktopObjectUrl.value = URL.createObjectURL(file);
    }
}

function clearSelectedFile(variant) {
    clientImageError.value[variant] = '';
    if (variant === 'mobile') {
        form.image_mobile = null;
        revokeUrl(mobileObjectUrl);
        if (mobileInputRef.value) mobileInputRef.value.value = '';
    } else {
        form.image_desktop = null;
        revokeUrl(desktopObjectUrl);
        if (desktopInputRef.value) desktopInputRef.value.value = '';
    }
}

function applyInternalRoute(path, label) {
    form.cta_type = 'internal';
    form.cta_target = path;
    if (!form.cta_label.trim()) {
        form.cta_label = `Buka ${label}`;
    }
}

function submit() {
    if (form.processing) return;
    const url = isEdit.value
        ? `${ROUTES.adminHomeBanners}/${props.banner.id}`
        : ROUTES.adminHomeBanners;

    // Kirim boolean sebagai 1/0 agar lulus aturan 'boolean' Laravel pada multipart/form-data
    form.transform((data) => ({
        ...data,
        remove_desktop_image: data.remove_desktop_image ? 1 : 0,
        confirm_fallback: data.confirm_fallback ? 1 : 0,
    })).post(url, {
        forceFormData: true,
        preserveScroll: true,
    });
}

onBeforeUnmount(() => {
    revokeUrl(mobileObjectUrl);
    revokeUrl(desktopObjectUrl);
});
</script>

<template>
    <AdminLayout>
        <Head :title="meta.title" />

        <div class="space-y-5 min-w-0">
            <!-- Header -->
            <div class="space-y-2">
                <Link
                    :href="ROUTES.adminHomeBanners"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-brand hover:underline"
                >
                    <AppIcon name="arrow-left" :size="14" />
                    <span>Kembali ke Daftar Banner</span>
                </Link>
                <div class="space-y-1">
                    <h1 class="text-xl sm:text-2xl font-bold text-ink-primary">
                        {{ isEdit ? 'Ubah Banner Beranda' : 'Tambah Banner Beranda' }}
                    </h1>
                    <p class="text-sm text-ink-muted">
                        Atur konten, gambar mobile/desktop, titik fokus crop, CTA aman, dan jadwal tayang (WIB).
                    </p>
                </div>
            </div>

            <!-- Ringkasan Error Server -->
            <div
                v-if="errorList.length > 0"
                role="alert"
                class="rounded-[var(--radius-md)] bg-[#FDECEC] text-[#9B1C1C] border border-[#9B1C1C]/20 p-4 text-sm space-y-1"
            >
                <p class="font-bold">Periksa kembali isian berikut:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                    <li v-for="(msg, i) in errorList" :key="i">{{ msg }}</li>
                </ul>
            </div>

            <form class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start" @submit.prevent="submit">
                <!-- Kolom Kiri: Form -->
                <div class="xl:col-span-7 space-y-5 min-w-0">
                    <!-- Konten Utama -->
                    <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4">
                        <h2 class="text-base font-bold text-ink-primary">Konten Utama</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="banner-label" class="block text-xs font-semibold text-ink-primary">
                                    Label Kecil / Kicker <span class="text-ink-muted font-normal">(opsional)</span>
                                </label>
                                <input
                                    id="banner-label"
                                    v-model="form.label"
                                    type="text"
                                    maxlength="80"
                                    placeholder="Misal: Program Pilihan"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                                />
                                <p v-if="form.errors.label" class="text-xs text-[#9B1C1C]">{{ form.errors.label }}</p>
                            </div>

                            <div class="space-y-1">
                                <label for="banner-sort" class="block text-xs font-semibold text-ink-primary">
                                    Urutan Tampil
                                </label>
                                <input
                                    id="banner-sort"
                                    v-model="form.sort_order"
                                    type="number"
                                    min="0"
                                    max="9999"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                                />
                                <p v-if="form.errors.sort_order" class="text-xs text-[#9B1C1C]">{{ form.errors.sort_order }}</p>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="banner-title" class="block text-xs font-semibold text-ink-primary">
                                Judul Utama <span class="text-[#9B1C1C]">*</span>
                            </label>
                            <input
                                id="banner-title"
                                v-model="form.title"
                                type="text"
                                required
                                maxlength="160"
                                placeholder="Tuliskan headline singkat yang jelas"
                                class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                            />
                            <p v-if="form.errors.title" class="text-xs text-[#9B1C1C]">{{ form.errors.title }}</p>
                        </div>

                        <div class="space-y-1">
                            <label for="banner-subtitle" class="block text-xs font-semibold text-ink-primary">
                                Subjudul / Deskripsi Singkat <span class="text-ink-muted font-normal">(opsional)</span>
                            </label>
                            <textarea
                                id="banner-subtitle"
                                v-model="form.subtitle"
                                rows="3"
                                maxlength="500"
                                placeholder="Tambahkan penjelasan singkat tanpa memasukkan teks ayat/hadis yang belum terverifikasi."
                                class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                            />
                            <p v-if="form.errors.subtitle" class="text-xs text-[#9B1C1C]">{{ form.errors.subtitle }}</p>
                        </div>

                        <div class="space-y-1">
                            <label for="banner-alt" class="block text-xs font-semibold text-ink-primary">
                                Teks Alternatif Gambar (Alt Text)
                                <span v-if="['published', 'scheduled'].includes(form.status)" class="text-[#9B1C1C]">*</span>
                            </label>
                            <input
                                id="banner-alt"
                                v-model="form.image_alt"
                                type="text"
                                maxlength="255"
                                placeholder="Jelaskan isi visual gambar secara faktual"
                                class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-brand/40"
                            />
                            <p class="text-[11px] text-ink-muted">Wajib diisi sebelum menerbitkan atau menjadwalkan banner.</p>
                            <p v-if="form.errors.image_alt" class="text-xs text-[#9B1C1C]">{{ form.errors.image_alt }}</p>
                        </div>
                    </section>

                    <!-- Media Responsif -->
                    <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4">
                        <div class="space-y-1">
                            <h2 class="text-base font-bold text-ink-primary">Gambar Responsif</h2>
                            <p class="text-xs text-ink-muted">
                                Format: {{ limits.allowed_formats }} · Maks {{ limits.max_size_label }} · Maks dimensi {{ limits.max_dimension }}.
                            </p>
                        </div>

                        <!-- Gambar Mobile -->
                        <div class="rounded-xl bg-warm-white/70 p-4 border border-black/10 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="image-mobile" class="text-xs font-bold text-ink-primary">
                                    Gambar Mobile (utama)
                                    <span v-if="['published', 'scheduled'].includes(form.status)" class="text-[#9B1C1C]">*</span>
                                </label>
                                <span class="text-[11px] text-ink-muted">Rekomendasi {{ limits.mobile_recommended }}</span>
                            </div>

                            <input
                                id="image-mobile"
                                ref="mobileInputRef"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-ink-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-brand file:text-warm-white file:font-semibold file:cursor-pointer"
                                @change="(e) => handleFileChange(e, 'mobile')"
                            />

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <button
                                    v-if="form.image_mobile"
                                    type="button"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#EEF1EF] text-ink-primary font-semibold cursor-pointer"
                                    @click="clearSelectedFile('mobile')"
                                >
                                    <AppIcon name="close" :size="12" />
                                    <span>Batalkan file baru</span>
                                </button>
                                <span class="text-[11px] text-ink-muted">Min {{ limits.mobile_min }}</span>
                            </div>

                            <p v-if="clientImageError.mobile || form.errors.image_mobile" class="text-xs text-[#9B1C1C]">
                                {{ clientImageError.mobile || form.errors.image_mobile }}
                            </p>

                            <div class="space-y-1">
                                <label for="focal-mobile" class="block text-xs font-semibold text-ink-primary">Titik Fokus Mobile</label>
                                <select
                                    id="focal-mobile"
                                    v-model="form.focal_point_mobile"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-white text-sm"
                                >
                                    <option v-for="opt in focalPointOptions" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Gambar Desktop -->
                        <div class="rounded-xl bg-warm-white/70 p-4 border border-black/10 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="image-desktop" class="text-xs font-bold text-ink-primary">
                                    Gambar Desktop <span class="text-ink-muted font-normal">(opsional)</span>
                                </label>
                                <span class="text-[11px] text-ink-muted">Rekomendasi {{ limits.desktop_recommended }}</span>
                            </div>

                            <input
                                id="image-desktop"
                                ref="desktopInputRef"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-ink-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-teal-brand file:text-warm-white file:font-semibold file:cursor-pointer"
                                @change="(e) => handleFileChange(e, 'desktop')"
                            />

                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <button
                                    v-if="form.image_desktop"
                                    type="button"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#EEF1EF] text-ink-primary font-semibold cursor-pointer"
                                    @click="clearSelectedFile('desktop')"
                                >
                                    <AppIcon name="close" :size="12" />
                                    <span>Batalkan file baru</span>
                                </button>
                                <label
                                    v-if="isEdit && banner.has_desktop_image && !form.image_desktop"
                                    class="inline-flex items-center gap-1.5 text-[#9B1C1C] font-semibold cursor-pointer"
                                >
                                    <input
                                        v-model="form.remove_desktop_image"
                                        type="checkbox"
                                        class="rounded border-black/30 accent-[#9B1C1C]"
                                    />
                                    <span>Hapus varian desktop (pakai gambar mobile)</span>
                                </label>
                                <span class="text-[11px] text-ink-muted">Min {{ limits.desktop_min }}</span>
                            </div>

                            <p v-if="clientImageError.desktop || form.errors.image_desktop" class="text-xs text-[#9B1C1C]">
                                {{ clientImageError.desktop || form.errors.image_desktop }}
                            </p>

                            <div class="space-y-1">
                                <label for="focal-desktop" class="block text-xs font-semibold text-ink-primary">Titik Fokus Desktop</label>
                                <select
                                    id="focal-desktop"
                                    v-model="form.focal_point_desktop"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-white text-sm"
                                >
                                    <option v-for="opt in focalPointOptions" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- CTA -->
                    <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4">
                        <h2 class="text-base font-bold text-ink-primary">Tombol Aksi (CTA)</h2>

                        <div class="space-y-1">
                            <label for="cta-type" class="block text-xs font-semibold text-ink-primary">Tipe Tautan</label>
                            <select
                                id="cta-type"
                                v-model="form.cta_type"
                                class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm"
                            >
                                <option value="none">Tanpa Tombol CTA</option>
                                <option value="internal">Halaman Internal NURTALA (/...)</option>
                                <option value="external">Tautan Eksternal (khusus HTTPS)</option>
                            </select>
                            <p v-if="form.errors.cta_type" class="text-xs text-[#9B1C1C]">{{ form.errors.cta_type }}</p>
                        </div>

                        <template v-if="form.cta_type !== 'none'">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label for="cta-label" class="block text-xs font-semibold text-ink-primary">
                                        Label Tombol <span class="text-[#9B1C1C]">*</span>
                                    </label>
                                    <input
                                        id="cta-label"
                                        v-model="form.cta_label"
                                        type="text"
                                        maxlength="80"
                                        placeholder="Misal: Buka Al-Qur'an"
                                        class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm"
                                    />
                                    <p v-if="form.errors.cta_label" class="text-xs text-[#9B1C1C]">{{ form.errors.cta_label }}</p>
                                </div>

                                <div class="space-y-1">
                                    <label for="cta-target" class="block text-xs font-semibold text-ink-primary">
                                        {{ form.cta_type === 'internal' ? 'Path Internal' : 'URL HTTPS Eksternal' }}
                                        <span class="text-[#9B1C1C]">*</span>
                                    </label>
                                    <input
                                        id="cta-target"
                                        v-model="form.cta_target"
                                        type="text"
                                        maxlength="500"
                                        :placeholder="form.cta_type === 'internal' ? '/quran' : 'https://contoh.org/panduan'"
                                        class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm"
                                    />
                                    <p v-if="form.errors.cta_target" class="text-xs text-[#9B1C1C]">{{ form.errors.cta_target }}</p>
                                </div>
                            </div>

                            <div v-if="form.cta_type === 'internal'" class="space-y-2">
                                <p class="text-[11px] font-semibold text-ink-muted">Pintasan route internal aman:</p>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="item in internalRouteSuggestions"
                                        :key="item.path"
                                        type="button"
                                        class="px-2.5 py-1 rounded-full bg-[#E7EFE9] hover:bg-emerald-brand hover:text-warm-white text-[11px] font-semibold text-emerald-brand transition-colors cursor-pointer"
                                        @click="applyInternalRoute(item.path, item.label)"
                                    >
                                        {{ item.label }}
                                    </button>
                                </div>
                            </div>

                            <p v-else class="text-[11px] text-ink-muted flex items-start gap-1.5">
                                <AppIcon name="info" :size="13" class="shrink-0 mt-0.5" />
                                <span>Hanya skema HTTPS tanpa kredensial yang diterima. Tautan dibuka di tab baru secara aman.</span>
                            </p>
                        </template>
                    </section>

                    <!-- Status & Jadwal -->
                    <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4">
                        <h2 class="text-base font-bold text-ink-primary">Status &amp; Periode Tayang (WIB)</h2>

                        <div class="space-y-1">
                            <label for="banner-status" class="block text-xs font-semibold text-ink-primary">Status Banner</label>
                            <select
                                id="banner-status"
                                v-model="form.status"
                                class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm"
                            >
                                <option value="draft" :disabled="!canUseStatus('draft')">Draft (tidak tampil publik)</option>
                                <option value="scheduled" :disabled="!canUseStatus('scheduled')">Terjadwal (tampil sesuai waktu mulai)</option>
                                <option value="published" :disabled="!canUseStatus('published')">Terbit (tampil aktif di Beranda)</option>
                                <option value="archived" :disabled="!canUseStatus('archived')">Arsip (dinonaktifkan)</option>
                            </select>
                            <p v-if="!can.publish" class="text-[11px] text-ink-muted">
                                Akun Anda tidak memiliki izin <code>home_banners.publish</code> untuk menerbitkan atau menjadwalkan.
                            </p>
                            <p v-if="form.errors.status" class="text-xs text-[#9B1C1C]">{{ form.errors.status }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="starts-at" class="block text-xs font-semibold text-ink-primary">
                                    Mulai Tayang (WIB)
                                    <span v-if="form.status === 'scheduled'" class="text-[#9B1C1C]">*</span>
                                </label>
                                <input
                                    id="starts-at"
                                    v-model="form.starts_at"
                                    type="datetime-local"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm tabular-nums"
                                />
                                <p v-if="form.errors.starts_at" class="text-xs text-[#9B1C1C]">{{ form.errors.starts_at }}</p>
                            </div>

                            <div class="space-y-1">
                                <label for="ends-at" class="block text-xs font-semibold text-ink-primary">
                                    Berakhir Tayang (WIB) <span class="text-ink-muted font-normal">(opsional)</span>
                                </label>
                                <input
                                    id="ends-at"
                                    v-model="form.ends_at"
                                    type="datetime-local"
                                    class="w-full px-3 py-2 rounded-xl border border-black/15 bg-warm-white/60 text-sm tabular-nums"
                                />
                                <p v-if="form.errors.ends_at" class="text-xs text-[#9B1C1C]">{{ form.errors.ends_at }}</p>
                            </div>
                        </div>

                        <!-- Konfirmasi Fallback bila menonaktifkan satu-satunya banner aktif -->
                        <div
                            v-if="showFallbackConfirm"
                            class="rounded-xl bg-[#FDF3DC] border border-[#D6AD55]/45 p-3.5 text-xs text-[#7A5812] space-y-2.5"
                        >
                            <p class="font-bold flex items-center gap-1.5">
                                <AppIcon name="alert" :size="15" class="shrink-0" />
                                <span>Perhatian: satu-satunya banner aktif akan berhenti tayang</span>
                            </p>
                            <p class="leading-relaxed">
                                Perubahan ini dapat membuat Beranda beralih ke fallback brand lokal sementara. Centang konfirmasi di bawah untuk melanjutkan.
                            </p>
                            <label class="flex items-start gap-2 cursor-pointer font-semibold text-ink-primary">
                                <input
                                    v-model="form.confirm_fallback"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-black/30 accent-emerald-brand"
                                />
                                <span>Saya menyetujui penggunaan fallback brand lokal sementara di Beranda.</span>
                            </label>
                            <p v-if="form.errors.confirm_fallback" class="text-xs text-[#9B1C1C] font-semibold">
                                {{ form.errors.confirm_fallback }}
                            </p>
                        </div>
                    </section>

                    <!-- Tombol Simpan -->
                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="interactive-card inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-emerald-brand text-warm-white text-sm font-semibold cursor-pointer disabled:opacity-60"
                        >
                            <AppIcon name="check" :size="17" />
                            <span>{{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Banner') }}</span>
                        </button>
                        <Link
                            :href="ROUTES.adminHomeBanners"
                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-full bg-[#EEF1EF] text-ink-primary text-sm font-semibold"
                        >
                            Batal
                        </Link>
                    </div>
                </div>

                <!-- Kolom Kanan: Preview Responsif Live -->
                <aside class="xl:col-span-5 xl:sticky xl:top-6 space-y-4 min-w-0">
                    <section class="nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-ink-primary flex items-center gap-1.5">
                                <AppIcon name="eye" :size="17" class="text-emerald-brand" />
                                <span>Preview Responsif</span>
                            </h2>

                            <div class="flex items-center gap-1 p-1 rounded-full bg-warm-white border border-black/10">
                                <button
                                    type="button"
                                    class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer transition-colors"
                                    :class="previewDevice === 'mobile' ? 'bg-emerald-brand text-warm-white' : 'text-ink-muted hover:text-ink-primary'"
                                    @click="previewDevice = 'mobile'"
                                >
                                    Mobile
                                </button>
                                <button
                                    type="button"
                                    class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer transition-colors"
                                    :class="previewDevice === 'desktop' ? 'bg-emerald-brand text-warm-white' : 'text-ink-muted hover:text-ink-primary'"
                                    @click="previewDevice = 'desktop'"
                                >
                                    Desktop
                                </button>
                            </div>
                        </div>

                        <p class="text-xs text-ink-muted">
                            {{ previewDevice === 'mobile'
                                ? 'Simulasi rasio kartu smartphone (focal point mobile).'
                                : 'Simulasi rasio landscape desktop (otomatis memakai gambar mobile jika varian desktop kosong).' }}
                        </p>

                        <!-- Frame Preview (max-w aman agar tidak overflow di 320px) -->
                        <div
                            class="relative overflow-hidden rounded-[var(--radius-lg)] bg-dark-brand border border-black/10 shadow-md mx-auto transition-all"
                            :class="previewDevice === 'mobile' ? 'w-full max-w-[360px] min-h-[212px]' : 'w-full min-h-[200px]'"
                        >
                            <img
                                v-if="activePreviewSrc"
                                :src="activePreviewSrc"
                                :alt="form.image_alt || 'Preview gambar banner'"
                                class="absolute inset-0 w-full h-full object-cover"
                                :style="{ objectPosition: activePreviewFocal }"
                            />
                            <div
                                v-else
                                aria-hidden="true"
                                class="absolute inset-0 bg-[radial-gradient(circle_at_85%_18%,rgba(214,173,85,0.24),transparent_45%),linear-gradient(135deg,#142e2a_0%,#075b48_65%,#087e78_100%)]"
                            />

                            <div
                                aria-hidden="true"
                                class="absolute inset-0"
                                :class="previewDevice === 'desktop'
                                    ? 'bg-gradient-to-r from-dark-brand/90 via-dark-brand/55 to-transparent'
                                    : 'bg-gradient-to-t from-dark-brand/92 via-dark-brand/55 to-dark-brand/15'"
                            />

                            <div class="relative z-10 p-5 flex flex-col justify-end min-h-[200px] space-y-2">
                                <span
                                    v-if="form.label.trim()"
                                    class="inline-flex self-start items-center px-2.5 py-0.5 rounded-full bg-gold-brand/25 text-gold-brand text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ form.label }}
                                </span>
                                <p class="text-lg font-bold leading-snug text-warm-white break-words">
                                    {{ form.title.trim() || 'Judul banner akan tampil di sini' }}
                                </p>
                                <p v-if="form.subtitle.trim()" class="text-xs text-warm-white/90 leading-relaxed break-words">
                                    {{ form.subtitle }}
                                </p>
                                <div v-if="form.cta_type !== 'none' && form.cta_label.trim()" class="pt-1">
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gold-brand text-dark-brand text-xs font-semibold">
                                        <span>{{ form.cta_label }}</span>
                                        <AppIcon :name="form.cta_type === 'external' ? 'external-link' : 'chevron-right'" :size="13" />
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p v-if="!previewMobileSrc" class="text-[11px] text-[#7A5812] flex items-center gap-1.5">
                            <AppIcon name="info" :size="13" class="shrink-0" />
                            <span>Belum ada gambar mobile dipilih. Draft tetap boleh disimpan, namun publish wajib menyertakan gambar mobile.</span>
                        </p>
                    </section>

                    <!-- Jejak Audit Edit -->
                    <section
                        v-if="isEdit"
                        class="nurtala-card bg-white rounded-[var(--radius-lg)] p-4 border border-black/5 shadow-[var(--shadow-card)] text-xs text-ink-muted space-y-1"
                    >
                        <p class="font-bold text-ink-primary">Riwayat Perubahan</p>
                        <p>Dibuat oleh: <strong class="text-ink-primary">{{ banner.creator_name || 'Sistem' }}</strong></p>
                        <p>Diperbarui oleh: <strong class="text-ink-primary">{{ banner.updater_name || 'Sistem' }}</strong></p>
                        <p>Waktu pembaruan: <strong class="text-ink-primary tabular-nums">{{ banner.updated_at_display || '-' }}</strong></p>
                    </section>
                </aside>
            </form>
        </div>
    </AdminLayout>
</template>
