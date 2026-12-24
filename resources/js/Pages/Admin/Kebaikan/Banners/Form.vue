<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';
import { isSafeMediaUrl } from '@/Services/dakwah/formatters';

const props = defineProps({
    banner: { type: Object, default: null },
});

const isEdit = computed(() => props.banner !== null);
const previewObjectUrl = ref(null);
const clientImageError = ref('');

const form = useForm({
    label: props.banner?.label ?? '',
    title: props.banner?.title ?? '',
    subtitle: props.banner?.subtitle ?? '',
    image: null,
    image_alt: props.banner?.image_alt ?? '',
    youtube_url: props.banner?.youtube_url ?? '',
    sort_order: props.banner?.sort_order ?? 0,
    status: props.banner?.status ?? 'draft',
    starts_at: props.banner?.starts_at ?? '',
    ends_at: props.banner?.ends_at ?? '',
});

const previewSrc = computed(() => {
    if (previewObjectUrl.value) return previewObjectUrl.value;
    return isSafeMediaUrl(props.banner?.image_url) ? props.banner.image_url : null;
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
        form.image = null;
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
    form.image = file;
    previewObjectUrl.value = URL.createObjectURL(file);
};

const submit = () => {
    const url = isEdit.value
        ? `${ROUTES.adminKebaikanBanners}/${props.banner.id}`
        : ROUTES.adminKebaikanBanners;

    form.transform((data) => {
        const payload = { ...data };
        if (!(payload.image instanceof File)) {
            delete payload.image;
        }
        payload.sort_order = data.sort_order === '' || data.sort_order === null ? 0 : Number(data.sort_order);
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
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Banner Kebaikan — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-3xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanBanners"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar banner"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <div class="min-w-0">
                    <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                        {{ isEdit ? 'Ubah Banner Kebaikan' : 'Tambah Banner Kebaikan' }}
                    </h1>
                    <p class="text-sm text-ink-muted">Unggah gambar raster (JPG/PNG/WebP, maks. 2 MB) dan teks alternatif wajib.</p>
                </div>
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-5"
                @submit.prevent="submit"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="label" class="block text-xs font-semibold text-ink-primary mb-1.5">Label Badge (Opsional)</label>
                        <input
                            id="label"
                            v-model="form.label"
                            type="text"
                            maxlength="60"
                            placeholder="Contoh: Ruang Ilmu & Refleksi"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.label" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.label }}</p>
                    </div>

                    <div>
                        <label for="sort_order" class="block text-xs font-semibold text-ink-primary mb-1.5">Urutan Tampil</label>
                        <input
                            id="sort_order"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            max="9999"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm tabular-nums focus:border-emerald-brand focus:outline-none"
                        />
                        <p class="text-[11px] text-ink-muted mt-1">Angka lebih kecil tampil lebih awal.</p>
                        <p v-if="form.errors.sort_order" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.sort_order }}</p>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-semibold text-ink-primary mb-1.5">Judul Banner *</label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        required
                        maxlength="140"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.title" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="subtitle" class="block text-xs font-semibold text-ink-primary mb-1.5">Subjudul (Opsional)</label>
                    <textarea
                        id="subtitle"
                        v-model="form.subtitle"
                        rows="2"
                        maxlength="260"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.subtitle" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.subtitle }}</p>
                </div>

                <!-- Upload gambar -->
                <div class="space-y-2.5">
                    <label for="image" class="block text-xs font-semibold text-ink-primary">
                        Gambar Banner {{ isEdit ? '(Kosongkan jika tidak mengganti)' : '*' }}
                    </label>
                    <div
                        v-if="previewSrc"
                        class="rounded-xl overflow-hidden border border-black/10 bg-[#142E2A]/10 max-w-md"
                    >
                        <img :src="previewSrc" :alt="form.image_alt || 'Pratinjau banner'" class="w-full aspect-[16/7] object-cover" />
                    </div>
                    <input
                        id="image"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        :required="!isEdit"
                        class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-full file:border-0 file:bg-[#E7EFE9] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-emerald-brand hover:file:bg-[#d8e6dc] cursor-pointer"
                        @change="onFileChange"
                    />
                    <p v-if="clientImageError" class="text-xs text-[#9B1C1C]">{{ clientImageError }}</p>
                    <p v-if="form.errors.image" class="text-xs text-[#9B1C1C]">{{ form.errors.image }}</p>
                </div>

                <div>
                    <label for="image_alt" class="block text-xs font-semibold text-ink-primary mb-1.5">Teks Alternatif Gambar (Alt Text) *</label>
                    <input
                        id="image_alt"
                        v-model="form.image_alt"
                        type="text"
                        required
                        maxlength="180"
                        placeholder="Jelaskan isi visual gambar untuk aksesibilitas"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.image_alt" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.image_alt }}</p>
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
                        Jika kosong, banner tampil statis. Hanya domain resmi YouTube (`youtube.com`, `youtu.be`, `youtube-nocookie.com`) via `https://` yang dinormalisasi server.
                    </p>
                    <p v-if="form.errors.youtube_url" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.youtube_url }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="status" class="block text-xs font-semibold text-ink-primary mb-1.5">Status *</label>
                        <select
                            id="status"
                            v-model="form.status"
                            required
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="draft">Draf / Disembunyikan</option>
                            <option value="published">Tayang</option>
                            <option value="archived">Arsip</option>
                        </select>
                        <p v-if="form.errors.status" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.status }}</p>
                    </div>

                    <div>
                        <label for="starts_at" class="block text-xs font-semibold text-ink-primary mb-1.5">Mulai Tayang (Opsional)</label>
                        <input
                            id="starts_at"
                            v-model="form.starts_at"
                            type="datetime-local"
                            class="w-full rounded-xl border border-black/15 px-3 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.starts_at" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.starts_at }}</p>
                    </div>

                    <div>
                        <label for="ends_at" class="block text-xs font-semibold text-ink-primary mb-1.5">Selesai Tayang (Opsional)</label>
                        <input
                            id="ends_at"
                            v-model="form.ends_at"
                            type="datetime-local"
                            class="w-full rounded-xl border border-black/15 px-3 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.ends_at" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.ends_at }}</p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanBanners"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Banner') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
