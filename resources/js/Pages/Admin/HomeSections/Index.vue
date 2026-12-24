<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    sections: { type: Array, default: () => [] },
    isDefaultPreset: { type: Boolean, default: false },
    updatedAt: { type: String, default: null },
    pickerOptions: {
        type: Object,
        default: () => ({ articles: [], hadiths: [], categories: [] }),
    },
    iconOptions: { type: Array, default: () => [] },
    layoutOptions: { type: Array, default: () => [] },
    sourceOptions: { type: Array, default: () => [] },
});

function uid(prefix = 'sec') {
    return `${prefix}-${Math.random().toString(36).slice(2, 10)}`;
}

function cloneSections(list) {
    return JSON.parse(JSON.stringify(Array.isArray(list) ? list : []));
}

const form = useForm({
    sections: cloneSections(props.sections),
});

const expandedIds = ref(
    form.sections.length > 0 ? [form.sections[0].id] : [],
);

const pickDraft = ref({});
const uploadState = ref({});
const uploadErrors = ref({});

const activeCount = computed(() => form.sections.filter((s) => s.is_active).length);

const isAutoSource = (sourceType) =>
    ['latest_all', 'latest_articles', 'latest_videos', 'latest_hadiths'].includes(sourceType);

const hasCategoryFilter = (sourceType) =>
    ['latest_all', 'latest_articles', 'latest_videos', 'latest_hadiths'].includes(sourceType);

const layoutLabel = (value) => props.layoutOptions.find((o) => o.value === value)?.label || value;
const sourceLabel = (value) => props.sourceOptions.find((o) => o.value === value)?.label || value;

function isExpanded(id) {
    return expandedIds.value.includes(id);
}

function toggleExpand(id) {
    if (isExpanded(id)) {
        expandedIds.value = expandedIds.value.filter((x) => x !== id);
    } else {
        expandedIds.value.push(id);
    }
}

function addSection() {
    if (form.sections.length >= 12) return;
    const newId = uid('sec');
    form.sections.push({
        id: newId,
        title: 'Bagian Baru',
        subtitle: '',
        icon: 'sparkles',
        layout: 'cards',
        source_type: 'custom_cards',
        category_slug: '',
        limit: 3,
        cta_label: '',
        cta_url: '',
        is_active: true,
        sort_order: form.sections.length + 1,
        picked_items: [],
        custom_items: [],
    });
    expandedIds.value.push(newId);
}

function removeSection(index) {
    const id = form.sections[index]?.id;
    form.sections.splice(index, 1);
    expandedIds.value = expandedIds.value.filter((x) => x !== id);
}

function moveSection(index, direction) {
    const target = index + direction;
    if (target < 0 || target >= form.sections.length) return;
    const temp = form.sections[index];
    form.sections[index] = form.sections[target];
    form.sections[target] = temp;
}

function addPickedItem(section) {
    const raw = pickDraft.value[section.id];
    if (!raw) return;
    const [type, idStr] = String(raw).split(':');
    const id = Number(idStr);
    if (!type || !id) return;

    if (!Array.isArray(section.picked_items)) section.picked_items = [];
    if (section.picked_items.length >= 12) return;
    if (section.picked_items.some((p) => p.type === type && Number(p.id) === id)) return;

    section.picked_items.push({ type, id });
    pickDraft.value[section.id] = '';
}

function removePickedItem(section, idx) {
    section.picked_items.splice(idx, 1);
}

function movePickedItem(section, idx, direction) {
    const target = idx + direction;
    if (target < 0 || target >= section.picked_items.length) return;
    const temp = section.picked_items[idx];
    section.picked_items[idx] = section.picked_items[target];
    section.picked_items[target] = temp;
}

function resolvePickedMeta(pick) {
    const list = pick.type === 'hadith' ? props.pickerOptions.hadiths : props.pickerOptions.articles;
    return list.find((item) => Number(item.id) === Number(pick.id)) || {
        title: `${pick.type === 'hadith' ? 'Hadis' : 'Artikel'} #${pick.id} (tidak tersedia / belum publik)`,
        badge: pick.type === 'hadith' ? 'Hadis' : 'Artikel',
    };
}

function addCustomCard(section) {
    if (!Array.isArray(section.custom_items)) section.custom_items = [];
    if (section.custom_items.length >= 12) return;
    section.custom_items.push({
        id: uid('card'),
        badge: 'Info',
        title: '',
        summary: '',
        image_path: '',
        image_url: null,
        image_alt: '',
        youtube_url: '',
        cta_label: '',
        cta_url: '',
    });
}

function removeCustomCard(section, idx) {
    section.custom_items.splice(idx, 1);
}

function moveCustomCard(section, idx, direction) {
    const target = idx + direction;
    if (target < 0 || target >= section.custom_items.length) return;
    const temp = section.custom_items[idx];
    section.custom_items[idx] = section.custom_items[target];
    section.custom_items[target] = temp;
}

function getXsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function handleImageUpload(section, card, event) {
    const file = event.target?.files?.[0];
    if (!file) return;

    const key = `${section.id}:${card.id}`;
    uploadState.value[key] = true;
    uploadErrors.value[key] = '';

    try {
        const body = new FormData();
        body.append('image', file);

        const res = await fetch(ROUTES.adminHomeSectionsUploadImage, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body,
        });

        const payload = await res.json().catch(() => ({}));
        if (!res.ok) {
            uploadErrors.value[key] = payload?.message || payload?.errors?.image?.[0] || 'Gagal mengunggah gambar.';
            return;
        }

        card.image_path = payload.path;
        card.image_url = payload.url;
    } catch {
        uploadErrors.value[key] = 'Gagal terhubung ke server saat mengunggah gambar.';
    } finally {
        uploadState.value[key] = false;
        if (event.target) event.target.value = '';
    }
}

function clearCardImage(card) {
    card.image_path = '';
    card.image_url = null;
}

function submit() {
    form.sections.forEach((sec, idx) => {
        sec.sort_order = idx + 1;
    });
    form.put(ROUTES.adminHomeSectionsUpdate, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Bagian Beranda Dinamis — Panel Admin NURTALA" />

    <AdminLayout>
        <div class="space-y-5 pb-24">
            <!-- Header & Sub-navigasi Pengaturan -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2 text-xs font-semibold">
                        <Link
                            href="/admin/pengaturan/umum"
                            class="px-3 py-1.5 rounded-xl bg-white border border-black/10 text-ink-muted hover:text-ink-primary"
                        >
                            Pengaturan Umum
                        </Link>
                        <Link
                            :href="ROUTES.adminHomeBanners"
                            class="px-3 py-1.5 rounded-xl bg-white border border-black/10 text-ink-muted hover:text-ink-primary"
                        >
                            Banner Beranda
                        </Link>
                        <span class="px-3 py-1.5 rounded-xl bg-emerald-brand text-warm-white">
                            Bagian Beranda
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-ink-primary">Bagian Beranda Dinamis</h1>
                    <p class="text-xs sm:text-sm text-ink-muted mt-0.5">
                        Atur bebas urutan, tata letak, dan isi konten yang tampil di bawah Akses Cepat halaman beranda (<code>/</code>).
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        :disabled="form.sections.length >= 12"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-brand text-emerald-brand hover:bg-[#E1F5EE] disabled:opacity-50 px-3.5 py-2 text-xs font-bold cursor-pointer transition-colors"
                        @click="addSection"
                    >
                        <AppIcon name="plus" :size="15" />
                        Tambah Bagian
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-brand hover:bg-[#064C3C] text-warm-white disabled:opacity-60 px-4 py-2 text-xs font-bold cursor-pointer transition-colors"
                        @click="submit"
                    >
                        <AppIcon name="check" :size="15" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </div>

            <!-- Info status preset / error ringkas -->
            <div
                v-if="isDefaultPreset"
                class="rounded-2xl bg-[#FDF3DC] border border-[#D6AD55]/40 px-4 py-3 text-xs text-[#7A5812]"
            >
                Saat ini beranda memakai <strong>preset bawaan</strong> (Konten Pilihan — 3 konten terbaru). Ubah sesuai kebutuhan lalu klik <strong>Simpan</strong> untuk mengaktifkan susunan kustom Anda.
            </div>

            <div
                v-if="Object.keys(form.errors).length > 0"
                class="rounded-2xl bg-[#FDECEC] border border-[#9B1C1C]/20 px-4 py-3 text-xs text-[#9B1C1C] space-y-1"
            >
                <p class="font-bold">Periksa kembali input berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                </ul>
            </div>

            <!-- Status ringkas -->
            <div class="flex flex-wrap items-center gap-3 text-xs text-ink-muted">
                <span>Total: <strong class="text-ink-primary">{{ form.sections.length }}/12</strong> bagian</span>
                <span>Aktif: <strong class="text-emerald-brand">{{ activeCount }}</strong></span>
                <span v-if="form.isDirty" class="px-2 py-0.5 rounded-full bg-[#FDF3DC] text-[#7A5812] font-semibold">
                    Ada perubahan belum disimpan
                </span>
            </div>

            <!-- Kosong -->
            <div
                v-if="form.sections.length === 0"
                class="rounded-2xl bg-white border border-dashed border-black/15 p-8 text-center space-y-3"
            >
                <p class="text-sm font-semibold text-ink-primary">Belum ada bagian beranda yang ditambahkan.</p>
                <p class="text-xs text-ink-muted">Jika disimpan dalam kondisi kosong, area di bawah Akses Cepat halaman beranda tidak menampilkan bagian apa pun.</p>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-brand text-warm-white px-4 py-2 text-xs font-bold cursor-pointer"
                    @click="addSection"
                >
                    <AppIcon name="plus" :size="15" /> Tambah Bagian Pertama
                </button>
            </div>

            <!-- Daftar Bagian -->
            <div class="space-y-4">
                <section
                    v-for="(section, idx) in form.sections"
                    :key="section.id"
                    class="rounded-2xl bg-white border border-black/8 shadow-[0_4px_16px_rgba(20,46,42,0.04)] overflow-hidden"
                >
                    <!-- Header Akordion -->
                    <div class="flex items-center justify-between gap-3 px-4 py-3.5 bg-[#FAFBF9] border-b border-black/6">
                        <button
                            type="button"
                            class="flex items-center gap-2.5 min-w-0 flex-1 text-left cursor-pointer"
                            @click="toggleExpand(section.id)"
                        >
                            <span class="w-8 h-8 rounded-xl bg-[#E1F5EE] text-emerald-brand flex items-center justify-center shrink-0">
                                <AppIcon :name="section.icon || 'sparkles'" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-ink-primary truncate">
                                        {{ idx + 1 }}. {{ section.title || '(Tanpa Judul)' }}
                                    </span>
                                    <span
                                        class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"
                                        :class="section.is_active ? 'bg-[#E1F5EE] text-emerald-brand' : 'bg-black/8 text-ink-muted'"
                                    >
                                        {{ section.is_active ? 'Tampil' : 'Disembunyikan' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-ink-muted truncate">
                                    {{ sourceLabel(section.source_type) }} · {{ layoutLabel(section.layout) }}
                                </p>
                            </div>
                        </button>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                :disabled="idx === 0"
                                class="p-1.5 rounded-lg hover:bg-black/5 disabled:opacity-30 cursor-pointer"
                                title="Naikkan urutan"
                                @click="moveSection(idx, -1)"
                            >
                                <AppIcon name="chevron-up" :size="16" />
                            </button>
                            <button
                                type="button"
                                :disabled="idx === form.sections.length - 1"
                                class="p-1.5 rounded-lg hover:bg-black/5 disabled:opacity-30 cursor-pointer"
                                title="Turunkan urutan"
                                @click="moveSection(idx, 1)"
                            >
                                <AppIcon name="chevron-down" :size="16" />
                            </button>
                            <button
                                type="button"
                                class="p-1.5 rounded-lg hover:bg-black/5 cursor-pointer"
                                :title="section.is_active ? 'Sembunyikan' : 'Tampilkan'"
                                @click="section.is_active = !section.is_active"
                            >
                                <AppIcon :name="section.is_active ? 'eye' : 'eye-off'" :size="16" />
                            </button>
                            <button
                                type="button"
                                class="p-1.5 rounded-lg text-[#9B1C1C] hover:bg-[#FDECEC] cursor-pointer"
                                title="Hapus bagian"
                                @click="removeSection(idx)"
                            >
                                <AppIcon name="trash" :size="16" />
                            </button>
                        </div>
                    </div>

                    <!-- Isi Form Bagian -->
                    <div v-if="isExpanded(section.id)" class="p-4 sm:p-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <label class="block sm:col-span-2">
                                <span class="text-xs font-semibold text-ink-primary">Judul Bagian *</span>
                                <input
                                    v-model="section.title"
                                    type="text"
                                    maxlength="100"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                                    placeholder="Mis. Kajian Pilihan, Artikel Terbaru, Pengumuman..."
                                />
                            </label>

                            <label class="block">
                                <span class="text-xs font-semibold text-ink-primary">Ikon</span>
                                <select
                                    v-model="section.icon"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm bg-white focus:border-emerald-brand focus:outline-none"
                                >
                                    <option v-for="ic in iconOptions" :key="ic" :value="ic">{{ ic }}</option>
                                </select>
                            </label>

                            <label class="block">
                                <span class="text-xs font-semibold text-ink-primary">Tata Letak</span>
                                <select
                                    v-model="section.layout"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm bg-white focus:border-emerald-brand focus:outline-none"
                                >
                                    <option v-for="opt in layoutOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </label>

                            <label class="block sm:col-span-2">
                                <span class="text-xs font-semibold text-ink-primary">Subjudul (Opsional)</span>
                                <input
                                    v-model="section.subtitle"
                                    type="text"
                                    maxlength="220"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                                    placeholder="Keterangan singkat di bawah judul"
                                />
                            </label>

                            <label class="block">
                                <span class="text-xs font-semibold text-ink-primary">Teks Tombol CTA</span>
                                <input
                                    v-model="section.cta_label"
                                    type="text"
                                    maxlength="40"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                                    placeholder="Mis. Lihat Semua"
                                />
                            </label>

                            <label class="block">
                                <span class="text-xs font-semibold text-ink-primary">Link Tombol CTA</span>
                                <input
                                    v-model="section.cta_url"
                                    type="text"
                                    maxlength="500"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                                    placeholder="/kebaikan atau https://..."
                                />
                            </label>
                        </div>

                        <!-- Sumber Konten -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-2 border-t border-black/6">
                            <label class="block sm:col-span-2">
                                <span class="text-xs font-semibold text-ink-primary">Sumber Konten</span>
                                <select
                                    v-model="section.source_type"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm bg-white focus:border-emerald-brand focus:outline-none"
                                >
                                    <option v-for="opt in sourceOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </label>

                            <label v-if="isAutoSource(section.source_type)" class="block">
                                <span class="text-xs font-semibold text-ink-primary">Jumlah Item (1–8)</span>
                                <input
                                    v-model.number="section.limit"
                                    type="number"
                                    min="1"
                                    max="8"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                                />
                            </label>

                            <label v-if="hasCategoryFilter(section.source_type)" class="block sm:col-span-2">
                                <span class="text-xs font-semibold text-ink-primary">Filter Kategori (Opsional)</span>
                                <select
                                    v-model="section.category_slug"
                                    class="mt-1 w-full rounded-xl border border-black/15 px-3 py-2 text-sm bg-white focus:border-emerald-brand focus:outline-none"
                                >
                                    <option value="">Semua kategori</option>
                                    <option v-for="cat in pickerOptions.categories" :key="cat.slug" :value="cat.slug">
                                        {{ cat.name }} ({{ cat.slug }})
                                    </option>
                                </select>
                            </label>
                        </div>

                        <!-- Panel Kurasi Manual -->
                        <div v-if="section.source_type === 'manual_pick'" class="rounded-2xl bg-[#F6F8F6] border border-black/6 p-3.5 space-y-3">
                            <p class="text-xs text-ink-muted">
                                Pilih artikel/video yang sudah <strong>terbit</strong> atau hadis yang sudah <strong>terverifikasi &amp; bersumber rujukan valid</strong>.
                            </p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <select
                                    v-model="pickDraft[section.id]"
                                    class="flex-1 rounded-xl border border-black/15 px-3 py-2 text-sm bg-white focus:border-emerald-brand focus:outline-none"
                                >
                                    <option value="">-- Pilih konten untuk ditambahkan --</option>
                                    <optgroup label="Artikel & Video">
                                        <option
                                            v-for="art in pickerOptions.articles"
                                            :key="`a-${art.id}`"
                                            :value="`article:${art.id}`"
                                        >
                                            [{{ art.badge }}] {{ art.title }}
                                        </option>
                                    </optgroup>
                                    <optgroup label="Hadis Terverifikasi">
                                        <option
                                            v-for="hd in pickerOptions.hadiths"
                                            :key="`h-${hd.id}`"
                                            :value="`hadith:${hd.id}`"
                                        >
                                            [Hadis] {{ hd.title }}
                                        </option>
                                    </optgroup>
                                </select>
                                <button
                                    type="button"
                                    class="rounded-xl bg-emerald-brand text-warm-white px-4 py-2 text-xs font-bold shrink-0 cursor-pointer"
                                    @click="addPickedItem(section)"
                                >
                                    + Tambahkan
                                </button>
                            </div>

                            <ul v-if="section.picked_items?.length" class="space-y-1.5">
                                <li
                                    v-for="(pick, pIdx) in section.picked_items"
                                    :key="`${pick.type}-${pick.id}`"
                                    class="flex items-center justify-between gap-2 rounded-xl bg-white border border-black/8 px-3 py-2 text-xs"
                                >
                                    <span class="min-w-0 truncate">
                                        <strong class="text-emerald-brand mr-1.5">[{{ resolvePickedMeta(pick).badge }}]</strong>
                                        {{ resolvePickedMeta(pick).title }}
                                    </span>
                                    <div class="flex items-center gap-0.5 shrink-0">
                                        <button type="button" :disabled="pIdx === 0" class="p-1 disabled:opacity-30 cursor-pointer" @click="movePickedItem(section, pIdx, -1)">
                                            <AppIcon name="chevron-up" :size="14" />
                                        </button>
                                        <button type="button" :disabled="pIdx === section.picked_items.length - 1" class="p-1 disabled:opacity-30 cursor-pointer" @click="movePickedItem(section, pIdx, 1)">
                                            <AppIcon name="chevron-down" :size="14" />
                                        </button>
                                        <button type="button" class="p-1 text-[#9B1C1C] cursor-pointer" @click="removePickedItem(section, pIdx)">
                                            <AppIcon name="trash" :size="14" />
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <!-- Panel Kartu Bebas / Custom -->
                        <div v-if="section.source_type === 'custom_cards'" class="rounded-2xl bg-[#F6F8F6] border border-black/6 p-3.5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs text-ink-muted">Buat kartu bebas: info, pengumuman, program, tautan YouTube, atau pintasan khusus.</p>
                                <button
                                    type="button"
                                    :disabled="section.custom_items?.length >= 12"
                                    class="rounded-xl bg-emerald-brand text-warm-white disabled:opacity-50 px-3 py-1.5 text-xs font-bold shrink-0 cursor-pointer"
                                    @click="addCustomCard(section)"
                                >
                                    + Tambah Kartu
                                </button>
                            </div>

                            <div
                                v-for="(card, cIdx) in section.custom_items"
                                :key="card.id"
                                class="rounded-2xl bg-white border border-black/8 p-3.5 space-y-3"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-ink-primary">Kartu #{{ cIdx + 1 }}</span>
                                    <div class="flex items-center gap-0.5">
                                        <button type="button" :disabled="cIdx === 0" class="p-1 disabled:opacity-30 cursor-pointer" @click="moveCustomCard(section, cIdx, -1)">
                                            <AppIcon name="chevron-up" :size="14" />
                                        </button>
                                        <button type="button" :disabled="cIdx === section.custom_items.length - 1" class="p-1 disabled:opacity-30 cursor-pointer" @click="moveCustomCard(section, cIdx, 1)">
                                            <AppIcon name="chevron-down" :size="14" />
                                        </button>
                                        <button type="button" class="p-1 text-[#9B1C1C] cursor-pointer" @click="removeCustomCard(section, cIdx)">
                                            <AppIcon name="trash" :size="14" />
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <label class="block sm:col-span-2">
                                        <span class="text-[11px] font-semibold text-ink-muted">Judul Kartu *</span>
                                        <input
                                            v-model="card.title"
                                            type="text"
                                            maxlength="140"
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>
                                    <label class="block">
                                        <span class="text-[11px] font-semibold text-ink-muted">Label / Badge</span>
                                        <input
                                            v-model="card.badge"
                                            type="text"
                                            maxlength="32"
                                            placeholder="Info / Program / Video"
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>

                                    <label class="block sm:col-span-3">
                                        <span class="text-[11px] font-semibold text-ink-muted">Ringkasan (Opsional)</span>
                                        <textarea
                                            v-model="card.summary"
                                            rows="2"
                                            maxlength="280"
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>

                                    <label class="block">
                                        <span class="text-[11px] font-semibold text-ink-muted">Teks Tombol</span>
                                        <input
                                            v-model="card.cta_label"
                                            type="text"
                                            maxlength="40"
                                            placeholder="Buka"
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>
                                    <label class="block sm:col-span-2">
                                        <span class="text-[11px] font-semibold text-ink-muted">Link Tujuan (Opsional, /... atau https://...)</span>
                                        <input
                                            v-model="card.cta_url"
                                            type="text"
                                            maxlength="500"
                                            placeholder="/quran atau https://..."
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>

                                    <label class="block sm:col-span-3">
                                        <span class="text-[11px] font-semibold text-ink-muted">Link YouTube (Opsional)</span>
                                        <input
                                            v-model="card.youtube_url"
                                            type="text"
                                            maxlength="500"
                                            placeholder="https://youtu.be/... atau https://www.youtube.com/watch?v=..."
                                            class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-sm"
                                        />
                                    </label>

                                    <!-- Upload gambar opsional -->
                                    <div class="sm:col-span-3 flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
                                        <div
                                            v-if="card.image_url"
                                            class="w-24 h-16 rounded-xl overflow-hidden bg-sage-soft border border-black/10 shrink-0"
                                        >
                                            <img :src="card.image_url" :alt="card.image_alt || card.title" class="w-full h-full object-cover" />
                                        </div>
                                        <div class="flex-1 space-y-1.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <label class="inline-flex items-center gap-1.5 rounded-xl border border-black/15 bg-[#FAFBF9] hover:bg-white px-3 py-1.5 text-xs font-semibold cursor-pointer">
                                                    <AppIcon name="plus" :size="13" />
                                                    {{ uploadState[`${section.id}:${card.id}`] ? 'Mengunggah...' : (card.image_url ? 'Ganti Gambar' : 'Upload Gambar') }}
                                                    <input
                                                        type="file"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        class="sr-only"
                                                        :disabled="Boolean(uploadState[`${section.id}:${card.id}`])"
                                                        @change="handleImageUpload(section, card, $event)"
                                                    />
                                                </label>
                                                <button
                                                    v-if="card.image_url"
                                                    type="button"
                                                    class="text-xs font-semibold text-[#9B1C1C] hover:underline cursor-pointer"
                                                    @click="clearCardImage(card)"
                                                >
                                                    Hapus Gambar
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-ink-muted">Opsional. JPG/PNG/WEBP, maks 2 MB.</p>
                                            <p v-if="uploadErrors[`${section.id}:${card.id}`]" class="text-[11px] text-[#9B1C1C]">
                                                {{ uploadErrors[`${section.id}:${card.id}`] }}
                                            </p>
                                        </div>
                                        <label v-if="card.image_url" class="block sm:w-56">
                                            <span class="text-[11px] font-semibold text-ink-muted">Teks Alt Gambar</span>
                                            <input
                                                v-model="card.image_alt"
                                                type="text"
                                                maxlength="160"
                                                class="mt-1 w-full rounded-xl border border-black/15 px-3 py-1.5 text-xs"
                                            />
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Bar Simpan Lengket -->
        <div class="fixed inset-x-0 bottom-0 z-30 lg:left-[248px] bg-white/95 backdrop-blur-md border-t border-black/10 px-4 lg:px-8 py-3">
            <div class="max-w-[1440px] mx-auto flex items-center justify-between gap-3">
                <span class="text-xs text-ink-muted truncate">
                    <template v-if="form.isDirty">Perubahan belum disimpan.</template>
                    <template v-else-if="updatedAt">Terakhir disimpan: {{ updatedAt }}</template>
                    <template v-else>Siap diatur sesuai kebutuhan beranda.</template>
                </span>
                <div class="flex items-center gap-2 shrink-0">
                    <a
                        href="/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden sm:inline-flex items-center gap-1 rounded-xl border border-black/15 px-3 py-2 text-xs font-semibold text-ink-primary hover:bg-black/5"
                    >
                        Lihat Beranda
                        <AppIcon name="external-link" :size="13" />
                    </a>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-brand hover:bg-[#064C3C] text-warm-white disabled:opacity-60 px-4 py-2 text-xs font-bold cursor-pointer"
                        @click="submit"
                    >
                        <AppIcon name="check" :size="15" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Konfigurasi' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
