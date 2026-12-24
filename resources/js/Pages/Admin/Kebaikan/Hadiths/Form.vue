<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    hadith: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
});

const isEdit = computed(() => props.hadith !== null);

const form = useForm({
    title: props.hadith?.title ?? '',
    arabic_text: props.hadith?.arabic_text ?? '',
    translation: props.hadith?.translation ?? '',
    transliteration: props.hadith?.transliteration ?? '',
    narrator: props.hadith?.narrator ?? '',
    collection_name: props.hadith?.collection_name ?? '',
    reference_number: props.hadith?.reference_number ?? '',
    grading: props.hadith?.grading ?? '',
    verification_status: props.hadith?.verification_status ?? 'unreviewed',
    editor_note: props.hadith?.editor_note ?? '',
    is_featured: Boolean(props.hadith?.is_featured ?? false),
    status: props.hadith?.status ?? 'draft',
    published_at: props.hadith?.published_at ?? '',
    category_ids: [...(props.hadith?.category_ids ?? [])],
    source_ids: [...(props.hadith?.source_ids ?? [])],
});

const hasReviewedSourceSelected = computed(() =>
    props.sources.some((s) => s.verification_status === 'reviewed' && form.source_ids.includes(s.id))
);

const submit = () => {
    if (isEdit.value) {
        form.put(`${ROUTES.adminKebaikanHadiths}/${props.hadith.id}`, { preserveScroll: true });
    } else {
        form.post(ROUTES.adminKebaikanHadiths, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Hadis — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-4xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanHadiths"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar hadis"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                        {{ isEdit ? 'Ubah Hadis' : 'Tambah Hadis' }}
                    </h1>
                    <p class="text-sm text-ink-muted">Teks Arab disimpan verbatim UTF-8 tanpa normalisasi otomatis.</p>
                </div>
            </div>

            <div class="rounded-xl bg-[#FDF3DC] text-[#7A5812] px-4 py-3 text-xs leading-relaxed">
                <strong>Aturan Publikasi:</strong> Status <strong>Tayang</strong> hanya diterima jika Status Verifikasi bernilai <strong>Ditinjau</strong> dan minimal satu sumber referensi berstatus <strong>Ditinjau</strong> dicentang.
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-5"
                @submit.prevent="submit"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="title" class="block text-xs font-semibold text-ink-primary mb-1.5">Judul Ringkas (Opsional)</label>
                        <input
                            id="title"
                            v-model="form.title"
                            type="text"
                            maxlength="200"
                            placeholder="Contoh: Niat sebagai penentu amal"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.title" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label for="collection_name" class="block text-xs font-semibold text-ink-primary mb-1.5">Nama Kitab / Koleksi *</label>
                        <input
                            id="collection_name"
                            v-model="form.collection_name"
                            type="text"
                            required
                            maxlength="180"
                            placeholder="Contoh: Shahih al-Bukhari"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.collection_name" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.collection_name }}</p>
                    </div>
                </div>

                <div>
                    <label for="arabic_text" class="block text-xs font-semibold text-ink-primary mb-1.5">Teks Arab (Matan) *</label>
                    <textarea
                        id="arabic_text"
                        v-model="form.arabic_text"
                        dir="rtl"
                        lang="ar"
                        rows="4"
                        required
                        class="w-full rounded-xl border border-black/15 px-4 py-3 text-xl leading-[2.2] font-arabic focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.arabic_text" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.arabic_text }}</p>
                </div>

                <div>
                    <label for="translation" class="block text-xs font-semibold text-ink-primary mb-1.5">Terjemahan</label>
                    <textarea
                        id="translation"
                        v-model="form.translation"
                        rows="3"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm leading-relaxed focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.translation" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.translation }}</p>
                </div>

                <div>
                    <label for="transliteration" class="block text-xs font-semibold text-ink-primary mb-1.5">Transliterasi (Opsional)</label>
                    <textarea
                        id="transliteration"
                        v-model="form.transliteration"
                        rows="2"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.transliteration" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.transliteration }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="narrator" class="block text-xs font-semibold text-ink-primary mb-1.5">Perawi</label>
                        <input
                            id="narrator"
                            v-model="form.narrator"
                            type="text"
                            maxlength="180"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="reference_number" class="block text-xs font-semibold text-ink-primary mb-1.5">Nomor Hadis</label>
                        <input
                            id="reference_number"
                            v-model="form.reference_number"
                            type="text"
                            maxlength="80"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="grading" class="block text-xs font-semibold text-ink-primary mb-1.5">Derajat (Opsional)</label>
                        <input
                            id="grading"
                            v-model="form.grading"
                            type="text"
                            maxlength="100"
                            placeholder="Sesuai rujukan ulama"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Kategori & Sumber -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <fieldset class="rounded-xl border border-black/10 p-4 space-y-2 max-h-60 overflow-y-auto">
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

                    <fieldset class="rounded-xl border border-black/10 p-4 space-y-2 max-h-60 overflow-y-auto">
                        <legend class="px-1 text-xs font-semibold text-ink-primary">
                            Sumber Referensi
                            <span v-if="!hasReviewedSourceSelected" class="text-[#9B1C1C] font-normal">(belum ada yg ditinjau)</span>
                        </legend>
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
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="verification_status" class="block text-xs font-semibold text-ink-primary mb-1.5">Status Verifikasi *</label>
                        <select
                            id="verification_status"
                            v-model="form.verification_status"
                            required
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="unreviewed">Belum Ditinjau</option>
                            <option value="reviewed">Ditinjau</option>
                            <option value="needs_correction">Perlu Koreksi</option>
                        </select>
                        <p v-if="form.errors.verification_status" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.verification_status }}</p>
                    </div>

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
                    </div>
                </div>

                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-ink-primary cursor-pointer">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-black/25 text-emerald-brand" />
                        <span>Tandai sebagai Hadis Pilihan</span>
                    </label>
                </div>

                <div>
                    <label for="editor_note" class="block text-xs font-semibold text-ink-primary mb-1.5">Catatan Editor Internal (Tidak Tampil Publik)</label>
                    <textarea
                        id="editor_note"
                        v-model="form.editor_note"
                        rows="2"
                        maxlength="2000"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanHadiths"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Hadis') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
