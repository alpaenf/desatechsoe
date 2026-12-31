<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import { hasPermission } from '@/utils/format';
import type { Post, PostCategory, SharedProps } from '@/types';

const props = defineProps<{
    post: Post | null;
    categories: PostCategory[];
}>();

const page = usePage<SharedProps>();
const canPublish = computed(() => hasPermission(page.props.auth.user, 'posts.publish'));

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    post_category_id: props.post?.post_category_id ?? ('' as string | number),
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? (canPublish.value ? 'published' : 'draft'),
    is_featured: props.post?.is_featured ?? false,
    published_at: props.post?.published_at ? props.post.published_at.slice(0, 16) : '',
    meta_title: props.post?.meta_title ?? '',
    meta_description: props.post?.meta_description ?? '',
    thumbnail: null as File | null,
});

function setThumbnail(files: File[]) {
    form.thumbnail = files[0] ?? null;
}

function submit() {
    if (props.post) {
        form.post(`/admin/posts/${props.post.id}`, { forceFormData: true });
    } else {
        form.post('/admin/posts', { forceFormData: true });
    }
}
</script>

<template>
    <AdminLayout :title="post ? 'Edit Berita' : 'Tambah Berita Baru'">
        <template #actions>
            <Link href="/admin/posts" class="min-h-[42px] px-4 inline-flex items-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                Kembali ke Daftar
            </Link>
        </template>

        <form class="grid grid-cols-1 lg:grid-cols-12 gap-6" @submit.prevent="submit">
            <div class="lg:col-span-8 bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                <div>
                    <label for="post-title" class="block text-sm font-medium mb-1">Judul Berita</label>
                    <input id="post-title" v-model="form.title" type="text" required class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                    <p v-if="form.errors.title" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="post-slug" class="block text-sm font-medium mb-1">Slug URL (opsional, otomatis dari judul)</label>
                    <input id="post-slug" v-model="form.slug" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                </div>

                <div>
                    <label for="post-excerpt" class="block text-sm font-medium mb-1">Ringkasan Singkat</label>
                    <textarea id="post-excerpt" v-model="form.excerpt" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>

                <div>
                    <label for="post-content" class="block text-sm font-medium mb-1">Isi Berita</label>
                    <textarea id="post-content" v-model="form.content" rows="12" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    <p v-if="form.errors.content" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.content }}</p>
                </div>
            </div>

            <aside class="lg:col-span-4 space-y-5">
                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#0F172A]">Pengaturan Publikasi</h2>

                    <div>
                        <label for="post-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <select id="post-cat" v-model="form.post_category_id" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="">Tanpa kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="post-status" class="block text-sm font-medium mb-1">Status</label>
                        <select id="post-status" v-model="form.status" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="draft">Draft</option>
                            <option v-if="canPublish" value="published">Terbit</option>
                            <option v-if="canPublish" value="scheduled">Terjadwal</option>
                        </select>
                    </div>

                    <div>
                        <label for="post-date" class="block text-sm font-medium mb-1">Jadwal Terbit (opsional)</label>
                        <input id="post-date" v-model="form.published_at" type="datetime-local" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-[#0F172A]">
                        <input v-model="form.is_featured" type="checkbox" class="w-4 h-4 accent-[#2563EB]" />
                        <span>Tandai sebagai berita unggulan</span>
                    </label>

                    <div>
                        <label for="post-thumb" class="block text-sm font-medium mb-1">Foto Sampul (maks 3MB)</label>
                        <FilePicker id="post-thumb" accept="image/png,image/jpeg,image/webp" button-label="Pilih Foto Sampul" @change="setThumbnail" />
                        <p v-if="form.errors.thumbnail" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.thumbnail }}</p>
                    </div>

                    <button type="submit" :disabled="form.processing" class="w-full min-h-[44px] rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : post ? 'Simpan Perubahan' : 'Simpan Berita' }}
                    </button>
                </div>

                <div class="bg-white border border-[#E2E8F0] rounded-xl p-5 space-y-3">
                    <h2 class="text-sm font-bold text-[#0F172A]">Metadata SEO</h2>
                    <div>
                        <label for="post-mtitle" class="block text-xs font-medium mb-1">Meta Title</label>
                        <input id="post-mtitle" v-model="form.meta_title" type="text" class="w-full min-h-[40px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="post-mdesc" class="block text-xs font-medium mb-1">Meta Description</label>
                        <textarea id="post-mdesc" v-model="form.meta_description" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-2.5 text-sm" />
                    </div>
                </div>
            </aside>
        </form>
    </AdminLayout>
</template>
