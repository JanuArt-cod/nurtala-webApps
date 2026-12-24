<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import { ROUTES } from '@/Config/routes';
import { isSafeMediaUrl } from '@/Services/dakwah/formatters';

const props = defineProps({
    article: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
});

const isEdit = computed(() => props.article !== null);
const previewObjectUrl = ref(null);
const clientImageError = ref('');

const form = useForm({
    content_kind: props.article?.content_kind ?? 'artikel',
    title: props.article?.title ?? '',
    excerpt: props.article?.excerpt ?? '',
    body: props.article?.body ?? '',
    reading_minutes: props.article?.reading_minutes ?? '',
    featured_image: null,
    featured_image_alt: props.article?.featured_image_alt ?? '',
    remove_featured_image: false,
    youtube_url: props.article?.youtube_url ?? '',
    is_featured: Boolean(props.article?.is_featured ?? false),
    status: props.article?.status ?? 'draft',
    published_at: props.article?.published_at ?? '',
    review_note: props.article?.review_note ?? '',
    category_ids: [...(props.article?.category_ids ?? [])],
    tag_ids: [...(props.article?.tag_ids ?? [])],
    source_ids: [...(props.article?.source_ids ?? [])],
});

const previewSrc = computed(() => {
    if (previewObjectUrl.value) return previewObjectUrl.value;
    if (form.remove_featured_image) return null;
    return isSafeMediaUrl(props.article?.featured_image_url) ? props.article.featured_image_url : null;
});

const revokePreview = () => {
    if (previewObjectUrl.value) {
        URL.revokeObjectURL(previewObjectUrl.value);
        previewObjectUrl.value = null;
    }
};

const onFileChange = (event) => {
    clientImageError.value = '';
    const file = event.target.files?.[0] ?? null;
    if (!file) {
        form.featured_image = null;
        revokePreview();
        return;
    }
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        clientImageError.value = 'Format gambar harus JPG, PNG, atau WebP (SVG tidak diizinkan).';
        event.target.value = '';
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        clientImageError.value = 'Ukuran gambar maksimal 2 MB.';
        event.target.value = '';
        return;
    }
    revokePreview();
    form.featured_image = file;
    form.remove_featured_image = false;
    previewObjectUrl.value = URL.createObjectURL(file);
};

const markRemoveImage = () => {
    revokePreview();
    form.featured_image = null;
    form.remove_featured_image = true;
};

const submit = () => {
    const url = isEdit.value
        ? `${ROUTES.adminKebaikanArticles}/${props.article.id}`
        : ROUTES.adminKebaikanArticles;

    form.transform((data) => {
        const payload = {
            ...data,
            is_featured: data.is_featured ? 1 : 0,
            remove_featured_image: data.remove_featured_image ? 1 : 0,
            reading_minutes: data.reading_minutes === '' || data.reading_minutes === null
                ? null
                : Number(data.reading_minutes),
        };
        if (!(payload.featured_image instanceof File)) {
            delete payload.featured_image;
        }
        if (isEdit.value) {
            payload._method = 'put';
        }
        return payload;
    }).post(url, {
        forceFormData: true,
        preserveScroll: true,
    });
};

onBeforeUnmount(revokePreview);
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Konten — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-4xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanArticles"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar artikel & video"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                        {{ isEdit ? 'Ubah Artikel / Video' : 'Tambah Artikel / Video' }}
                    </h1>
                    <p class="text-sm text-ink-muted">
                        Kosongkan isi artikel jika ingin membuat entri Video YouTube saja.
                    </p>
                </div>
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-5"
                @submit.prevent="submit"
            >
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="content_kind" class="block text-xs font-semibold text-ink-primary mb-1.5">Jenis Konten *</label>
                        <select
                            id="content_kind"
                            v-model="form.content_kind"
                            required
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="artikel">Artikel</option>
                            <option value="edukasi">Edukasi</option>
                            <option value="sirah">Sirah</option>
                        </select>
                        <p v-if="form.errors.content_kind" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.content_kind }}</p>
                    </div>

                    <div>
                        <label for="reading_minutes" class="block text-xs font-semibold text-ink-primary mb-1.5">Estimasi Menit Baca</label>
                        <input
                            id="reading_minutes"
                            v-model="form.reading_minutes"
                            type="number"
                            min="1"
                            max="180"
                            placeholder="Otomatis jika kosong"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm tabular-nums focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.reading_minutes" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.reading_minutes }}</p>
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-ink-primary cursor-pointer">
                            <input
                                v-model="form.is_featured"
                                type="checkbox"
                                class="rounded border-black/25 text-emerald-brand focus:ring-emerald-brand"
                            />
                            <span>Tandai sebagai Pilihan</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-semibold text-ink-primary mb-1.5">Judul *</label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        required
                        maxlength="180"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.title" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="excerpt" class="block text-xs font-semibold text-ink-primary mb-1.5">Ringkasan (Excerpt) *</label>
                    <textarea
                        id="excerpt"
                        v-model="form.excerpt"
                        rows="2"
                        required
                        maxlength="500"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.excerpt" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.excerpt }}</p>
                </div>

                <div>
                    <label for="youtube_url" class="block text-xs font-semibold text-ink-primary mb-1.5">Tautan Video YouTube (Opsional)</label>
                    <input
                        id="youtube_url"
                        v-model="form.youtube_url"
                        type="url"
                        maxlength="500"
                        placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..."
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p class="text-[11px] text-ink-muted mt-1">
                        Dipakai untuk mode Video Saja maupun Artikel + Video. URL disanitasi dan dinormalisasi server-side.
                    </p>
                    <p v-if="form.errors.youtube_url" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.youtube_url }}</p>
                </div>

                <div>
                    <label for="body" class="block text-xs font-semibold text-ink-primary mb-1.5">Isi Artikel (Opsional untuk Video Saja)</label>
                    <textarea
                        id="body"
                        v-model="form.body"
                        rows="10"
                        placeholder="Tulis isi artikel (tag HTML dasar yang aman akan disanitasi oleh server)."
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm font-mono focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.body" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.body }}</p>
                </div>

                <!-- Gambar sampul -->
                <div class="rounded-xl border border-black/10 p-4 space-y-3 bg-[#FAFAF7]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="featured_image" class="text-xs font-semibold text-ink-primary">Gambar Sampul (Opsional, JPG/PNG/WebP maks. 2 MB)</label>
                        <button
                            v-if="previewSrc"
                            type="button"
                            class="text-xs font-semibold text-[#9B1C1C] hover:underline cursor-pointer"
                            @click="markRemoveImage"
                        >
                            Hapus gambar saat ini
                        </button>
                    </div>

                    <div v-if="previewSrc" class="max-w-sm rounded-xl overflow-hidden border border-black/10">
                        <img :src="previewSrc" :alt="form.featured_image_alt || 'Pratinjau sampul'" class="w-full aspect-video object-cover" />
                    </div>
                    <p v-else-if="form.remove_featured_image" class="text-xs text-[#9B1C1C]">
                        Gambar sampul akan dihapus saat perubahan disimpan.
                    </p>

                    <input
                        id="featured_image"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-full file:border-0 file:bg-[#E7EFE9] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-emerald-brand hover:file:bg-[#d8e6dc] cursor-pointer"
                        @change="onFileChange"
                    />
                    <p v-if="clientImageError" class="text-xs text-[#9B1C1C]">{{ clientImageError }}</p>
                    <p v-if="form.errors.featured_image" class="text-xs text-[#9B1C1C]">{{ form.errors.featured_image }}</p>

                    <div>
                        <label for="featured_image_alt" class="block text-xs font-semibold text-ink-primary mb-1">Alt Text Gambar Sampul</label>
                        <input
                            id="featured_image_alt"
                            v-model="form.featured_image_alt"
                            type="text"
                            maxlength="180"
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.featured_image_alt" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.featured_image_alt }}</p>
                    </div>
                </div>

                <!-- Relasi Kategori, Tag, Sumber -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <fieldset class="rounded-xl border border-black/10 p-4 space-y-2 max-h-56 overflow-y-auto">
                        <legend class="px-1 text-xs font-semibold text-ink-primary">Kategori</legend>
                        <p v-if="categories.length === 0" class="text-xs text-ink-muted">Belum ada kategori.</p>
                        <label
                            v-for="cat in categories"
                            :key="cat.id"
                            class="flex items-center gap-2 text-sm text-ink-primary cursor-pointer"
                        >
                            <input v-model="form.category_ids" type="checkbox" :value="cat.id" class="rounded border-black/25 text-emerald-brand" />
                            <span class="truncate">{{ cat.name }}</span>
                        </label>
                    </fieldset>

                    <fieldset class="rounded-xl border border-black/10 p-4 space-y-2 max-h-56 overflow-y-auto">
                        <legend class="px-1 text-xs font-semibold text-ink-primary">Tag</legend>
                        <p v-if="tags.length === 0" class="text-xs text-ink-muted">Belum ada tag.</p>
                        <label
                            v-for="tag in tags"
                            :key="tag.id"
                            class="flex items-center gap-2 text-sm text-ink-primary cursor-pointer"
                        >
                            <input v-model="form.tag_ids" type="checkbox" :value="tag.id" class="rounded border-black/25 text-emerald-brand" />
                            <span class="truncate">{{ tag.name }}</span>
                        </label>
                    </fieldset>
                </div>

                <fieldset class="rounded-xl border border-black/10 p-4 space-y-2 max-h-60 overflow-y-auto">
                    <legend class="px-1 text-xs font-semibold text-ink-primary">Sumber Referensi</legend>
                    <p v-if="sources.length === 0" class="text-xs text-ink-muted">Belum ada sumber referensi.</p>
                    <label
                        v-for="src in sources"
                        :key="src.id"
                        class="flex items-center justify-between gap-2 text-sm text-ink-primary cursor-pointer"
                    >
                        <span class="flex items-center gap-2 min-w-0">
                            <input v-model="form.source_ids" type="checkbox" :value="src.id" class="rounded border-black/25 text-emerald-brand shrink-0" />
                            <span class="truncate">{{ src.title }}</span>
                        </span>
                        <StatusBadge :status="src.verification_status" type="verification" />
                    </label>
                </fieldset>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="status" class="block text-xs font-semibold text-ink-primary mb-1.5">Status Publikasi *</label>
                        <select
                            id="status"
                            v-model="form.status"
                            required
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="draft">Draf</option>
                            <option value="published">Tayang</option>
                            <option value="archived">Arsip</option>
                        </select>
                        <p v-if="form.errors.status" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.status }}</p>
                    </div>

                    <div>
                        <label for="published_at" class="block text-xs font-semibold text-ink-primary mb-1.5">Waktu Terbit (Opsional)</label>
                        <input
                            id="published_at"
                            v-model="form.published_at"
                            type="datetime-local"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.published_at" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.published_at }}</p>
                    </div>
                </div>

                <div>
                    <label for="review_note" class="block text-xs font-semibold text-ink-primary mb-1.5">Catatan Review Internal (Tidak Tampil Publik)</label>
                    <textarea
                        id="review_note"
                        v-model="form.review_note"
                        rows="2"
                        maxlength="1000"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.review_note" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.review_note }}</p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanArticles"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Konten') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
