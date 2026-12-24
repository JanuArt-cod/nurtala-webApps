<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    source: { type: Object, default: null },
});

const isEdit = computed(() => props.source !== null);

const form = useForm({
    title: props.source?.title ?? '',
    publisher: props.source?.publisher ?? '',
    author: props.source?.author ?? '',
    source_type: props.source?.source_type ?? 'book',
    url: props.source?.url ?? '',
    identifier: props.source?.identifier ?? '',
    accessed_at: props.source?.accessed_at ?? '',
    license_note: props.source?.license_note ?? '',
    attribution_text: props.source?.attribution_text ?? '',
    verification_status: props.source?.verification_status ?? 'unreviewed',
});

const submit = () => {
    if (isEdit.value) {
        form.put(`${ROUTES.adminKebaikanSources}/${props.source.id}`, { preserveScroll: true });
    } else {
        form.post(ROUTES.adminKebaikanSources, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Sumber Referensi — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-3xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanSources"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar sumber referensi"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                    {{ isEdit ? 'Ubah Sumber Referensi' : 'Tambah Sumber Referensi' }}
                </h1>
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-4"
                @submit.prevent="submit"
            >
                <div>
                    <label for="title" class="block text-xs font-semibold text-ink-primary mb-1.5">Judul Sumber / Kitab *</label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.title" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.title }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="author" class="block text-xs font-semibold text-ink-primary mb-1.5">Penulis / Penyusun</label>
                        <input
                            id="author"
                            v-model="form.author"
                            type="text"
                            maxlength="180"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.author" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.author }}</p>
                    </div>

                    <div>
                        <label for="publisher" class="block text-xs font-semibold text-ink-primary mb-1.5">Penerbit / Institusi</label>
                        <input
                            id="publisher"
                            v-model="form.publisher"
                            type="text"
                            maxlength="180"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.publisher" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.publisher }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="source_type" class="block text-xs font-semibold text-ink-primary mb-1.5">Jenis Sumber *</label>
                        <select
                            id="source_type"
                            v-model="form.source_type"
                            required
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="book">Kitab / Buku</option>
                            <option value="official_website">Situs Resmi</option>
                            <option value="journal">Jurnal</option>
                            <option value="api">API</option>
                            <option value="audio">Audio</option>
                            <option value="other">Lainnya</option>
                        </select>
                        <p v-if="form.errors.source_type" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.source_type }}</p>
                    </div>

                    <div>
                        <label for="identifier" class="block text-xs font-semibold text-ink-primary mb-1.5">Identifier / ISBN</label>
                        <input
                            id="identifier"
                            v-model="form.identifier"
                            type="text"
                            maxlength="120"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                    </div>

                    <div>
                        <label for="accessed_at" class="block text-xs font-semibold text-ink-primary mb-1.5">Tanggal Akses</label>
                        <input
                            id="accessed_at"
                            v-model="form.accessed_at"
                            type="date"
                            class="w-full rounded-xl border border-black/15 px-3 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label for="url" class="block text-xs font-semibold text-ink-primary mb-1.5">URL Rujukan (Opsional, HTTPS)</label>
                    <input
                        id="url"
                        v-model="form.url"
                        type="url"
                        maxlength="500"
                        placeholder="https://..."
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.url" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.url }}</p>
                </div>

                <div>
                    <label for="attribution_text" class="block text-xs font-semibold text-ink-primary mb-1.5">Teks Atribusi Publik</label>
                    <input
                        id="attribution_text"
                        v-model="form.attribution_text"
                        type="text"
                        maxlength="500"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                </div>

                <div>
                    <label for="license_note" class="block text-xs font-semibold text-ink-primary mb-1.5">Catatan Lisensi / Izin</label>
                    <textarea
                        id="license_note"
                        v-model="form.license_note"
                        rows="2"
                        maxlength="2000"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                </div>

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

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanSources"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Sumber') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
