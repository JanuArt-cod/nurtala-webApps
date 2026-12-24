<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    category: { type: Object, default: null },
    parentOptions: { type: Array, default: () => [] },
});

const isEdit = computed(() => props.category !== null);

const form = useForm({
    name: props.category?.name ?? '',
    description: props.category?.description ?? '',
    parent_id: props.category?.parent_id ?? '',
    is_active: Boolean(props.category?.is_active ?? true),
    sort_order: props.category?.sort_order ?? 0,
});

const submit = () => {
    const transformFn = (data) => ({
        ...data,
        parent_id: data.parent_id === '' || data.parent_id === null ? null : Number(data.parent_id),
        sort_order: data.sort_order === '' || data.sort_order === null ? 0 : Number(data.sort_order),
    });

    if (isEdit.value) {
        form.transform(transformFn).put(`${ROUTES.adminKebaikanCategories}/${props.category.id}`, { preserveScroll: true });
    } else {
        form.transform(transformFn).post(ROUTES.adminKebaikanCategories, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} Kategori — Admin NURTALA`" />

    <AdminLayout>
        <div class="max-w-2xl space-y-5">
            <div class="flex items-center gap-3">
                <Link
                    :href="ROUTES.adminKebaikanCategories"
                    class="p-2 rounded-xl border border-black/10 bg-white hover:bg-black/5 text-ink-primary shrink-0"
                    aria-label="Kembali ke daftar kategori"
                >
                    <AppIcon name="arrow-left" :size="18" />
                </Link>
                <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                    {{ isEdit ? 'Ubah Kategori' : 'Tambah Kategori' }}
                </h1>
            </div>

            <form
                class="bg-white rounded-[var(--radius-lg)] border border-black/5 shadow-[var(--shadow-card)] p-5 sm:p-6 space-y-4"
                @submit.prevent="submit"
            >
                <div>
                    <label for="name" class="block text-xs font-semibold text-ink-primary mb-1.5">Nama Kategori *</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="100"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.name" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-ink-primary mb-1.5">Deskripsi (Opsional)</label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        maxlength="1000"
                        class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.description" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.description }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="parent_id" class="block text-xs font-semibold text-ink-primary mb-1.5">Kategori Induk</label>
                        <select
                            id="parent_id"
                            v-model="form.parent_id"
                            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-brand focus:outline-none"
                        >
                            <option value="">Tidak ada (Kategori Utama)</option>
                            <option v-for="opt in parentOptions" :key="opt.id" :value="opt.id">
                                {{ opt.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.parent_id" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.parent_id }}</p>
                    </div>

                    <div>
                        <label for="sort_order" class="block text-xs font-semibold text-ink-primary mb-1.5">Urutan</label>
                        <input
                            id="sort_order"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            max="65535"
                            class="w-full rounded-xl border border-black/15 px-3.5 py-2.5 text-sm tabular-nums focus:border-emerald-brand focus:outline-none"
                        />
                        <p v-if="form.errors.sort_order" class="text-xs text-[#9B1C1C] mt-1">{{ form.errors.sort_order }}</p>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-ink-primary cursor-pointer">
                    <input v-model="form.is_active" type="checkbox" class="rounded border-black/25 text-emerald-brand" />
                    <span>Aktif ditampilkan pada filter publik</span>
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-3 border-t border-black/5">
                    <Link
                        :href="ROUTES.adminKebaikanCategories"
                        class="px-5 py-2.5 rounded-full border border-black/15 text-sm font-semibold text-center text-ink-primary hover:bg-black/5"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2.5 rounded-full bg-emerald-brand hover:bg-emerald-brand/90 text-warm-white text-sm font-semibold disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan Kategori') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
