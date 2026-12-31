<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate, hasPermission, postStatusLabel } from '@/utils/format';
import type { Paginated, Post, PostCategory, SharedProps } from '@/types';

const props = defineProps<{
    posts: Paginated<Post>;
    categories: PostCategory[];
    filters: { q: string; status: string };
}>();

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);

const search = ref(props.filters.q);
const catOpen = ref(false);
const deleteTarget = ref<Post | null>(null);

const catForm = useForm({
    name: '',
    description: '',
});

function applyFilter(status = props.filters.status) {
    router.get(
        '/admin/posts',
        { q: search.value || undefined, status: status || undefined },
        { preserveState: true, replace: true }
    );
}

function submitCategory() {
    catForm.post('/admin/post-categories', {
        onSuccess: () => catForm.reset(),
    });
}

function deleteCategory(id: number) {
    router.delete(`/admin/post-categories/${id}`);
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/posts/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Berita Desa" subtitle="Kelola artikel berita, kategori, status terbit, dan metadata SEO.">
        <template #actions>
            <button
                v-if="hasPermission(user, 'posts.create')"
                type="button"
                class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                @click="catOpen = true"
            >
                Kelola Kategori
            </button>
            <Link
                v-if="hasPermission(user, 'posts.create')"
                href="/admin/posts/create"
                class="min-h-[42px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]"
            >
                Tambah Berita
            </Link>
        </template>

        <div class="mb-5 flex flex-col md:flex-row gap-3">
            <form class="flex flex-1 gap-2" @submit.prevent="applyFilter()">
                <label for="admin-post-search" class="sr-only">Cari berita</label>
                <div class="relative flex-1 max-w-sm">
                    <Search class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true" />
                    <input
                        id="admin-post-search"
                        v-model="search"
                        type="search"
                        placeholder="Cari judul berita..."
                        class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white pl-9 pr-3 text-sm"
                    />
                </div>
                <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">
                    Cari
                </button>
            </form>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="s in ['', 'published', 'draft', 'scheduled']"
                    :key="s || 'all'"
                    type="button"
                    class="min-h-[40px] px-3 rounded-lg text-sm font-medium border"
                    :class="filters.status === s ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#334155] border-[#CBD5E1]'"
                    @click="applyFilter(s)"
                >
                    {{ s ? postStatusLabel(s) : 'Semua' }}
                </button>
            </div>
        </div>

        <div v-if="posts.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Judul Berita</th>
                            <th class="py-3 px-4 font-semibold">Kategori</th>
                            <th class="py-3 px-4 font-semibold">Status</th>
                            <th class="py-3 px-4 font-semibold">Tanggal</th>
                            <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="post in posts.data" :key="post.id">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ post.title }}</p>
                                <p class="text-xs text-[#64748B]">
                                    {{ post.views_count }} tayangan
                                    <template v-if="post.is_featured"> · Unggulan</template>
                                </p>
                            </td>
                            <td class="py-3.5 px-4 text-[#475569]">{{ post.category?.name ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <StatusBadge
                                    :label="postStatusLabel(post.status)"
                                    :tone="post.status === 'published' ? 'success' : post.status === 'scheduled' ? 'warning' : 'neutral'"
                                />
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#475569] whitespace-nowrap">
                                {{ formatDate(post.published_at || post.created_at) }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <Link
                                    v-if="hasPermission(user, 'posts.update')"
                                    :href="`/admin/posts/${post.id}/edit`"
                                    class="inline-flex min-h-[36px] px-3 items-center rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                                >
                                    Edit
                                </Link>
                                <button
                                    v-if="hasPermission(user, 'posts.delete')"
                                    type="button"
                                    class="inline-flex min-h-[36px] px-3 items-center rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]"
                                    @click="deleteTarget = post"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState
            v-else
            title="Belum ada berita"
            description="Tambahkan berita pertama untuk mulai memublikasikan kabar resmi desa."
        >
            <template v-if="hasPermission(user, 'posts.create')" #action>
                <Link href="/admin/posts/create" class="min-h-[42px] px-4 inline-flex items-center rounded-lg bg-[#2563EB] text-white text-sm font-semibold">
                    Tambah Berita
                </Link>
            </template>
        </EmptyState>

        <Pagination :links="posts.links" :from="posts.from" :to="posts.to" :total="posts.total" />

        <ModalDialog :open="catOpen" title="Kategori Berita" @close="catOpen = false">
            <form class="space-y-3 mb-5 pb-5 border-b border-[#E2E8F0]" @submit.prevent="submitCategory">
                <div>
                    <label for="cat-name" class="block text-sm font-medium mb-1">Nama Kategori Baru</label>
                    <input id="cat-name" v-model="catForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="catForm.errors.name" class="text-xs text-[#B91C1C] mt-1">{{ catForm.errors.name }}</p>
                </div>
                <button type="submit" :disabled="catForm.processing" class="min-h-[40px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">
                    Tambah Kategori
                </button>
            </form>

            <ul v-if="categories.length > 0" class="divide-y divide-[#E2E8F0] text-sm">
                <li v-for="cat in categories" :key="cat.id" class="py-2.5 flex items-center justify-between gap-2">
                    <div>
                        <p class="font-medium text-[#0F172A]">{{ cat.name }}</p>
                        <p class="text-xs text-[#64748B]">{{ cat.posts_count ?? 0 }} berita</p>
                    </div>
                    <button
                        type="button"
                        class="text-xs font-medium text-[#B91C1C] hover:underline"
                        @click="deleteCategory(cat.id)"
                    >
                        Hapus
                    </button>
                </li>
            </ul>
            <p v-else class="text-sm text-[#475569]">Belum ada kategori.</p>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Berita"
            :message="`Hapus berita '${deleteTarget?.title ?? ''}'? Data masih dapat dipulihkan oleh pengelola basis data.`"
            confirm-label="Ya, Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
