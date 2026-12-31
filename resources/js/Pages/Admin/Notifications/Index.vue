<script setup lang="ts">
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

interface TemplateItem {
    id: number;
    event_key: string;
    name: string;
    channel: string;
    subject: string | null;
    body: string;
    is_active: boolean;
}

defineProps<{
    notifications: Paginated<{
        id: number;
        category: string;
        title: string;
        message: string;
        link_url: string | null;
        is_read: boolean;
        created_at: string;
    }>;
    unreadCount: number;
    templates: TemplateItem[];
}>();

const tab = ref<'inbox' | 'templates'>('inbox');
const activeTemplate = ref<TemplateItem | null>(null);

const form = useForm({
    subject: '',
    body: '',
    is_active: true,
});

function markRead(id: number) {
    router.patch(`/admin/notifications/${id}/read`, {}, { preserveScroll: true });
}

function markAllRead() {
    router.patch('/admin/notifications/read-all', {}, { preserveScroll: true });
}

function openTemplate(tpl: TemplateItem) {
    activeTemplate.value = tpl;
    form.subject = tpl.subject ?? '';
    form.body = tpl.body;
    form.is_active = tpl.is_active;
}

function submitTemplate() {
    if (!activeTemplate.value) return;
    form.put(`/admin/notifications/templates/${activeTemplate.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            activeTemplate.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Notifikasi & Template Pesan" subtitle="Kotak masuk notifikasi internal dashboard dan template pesan email/WhatsApp">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab notifikasi">
                    <button type="button" role="tab" :aria-selected="tab === 'inbox'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'inbox' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'inbox'">
                        Kotak Masuk ({{ unreadCount }} belum dibaca)
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'templates'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'templates' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'templates'">
                        Template Pesan ({{ templates.length }})
                    </button>
                </div>

                <button v-if="tab === 'inbox' && unreadCount > 0" type="button" class="min-h-[40px] px-4 rounded-lg border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]" @click="markAllRead">
                    Tandai Semua Dibaca
                </button>
            </div>

            <section v-if="tab === 'inbox'" class="space-y-4">
                <div v-if="notifications.data.length > 0" class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-xl bg-white">
                    <article v-for="n in notifications.data" :key="n.id" class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3" :class="n.is_read ? '' : 'bg-[#EFF6FF]/40'">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :label="n.category" :tone="n.is_read ? 'neutral' : 'info'" />
                                <span class="text-xs text-[#64748B]">{{ formatDate(n.created_at, true) }}</span>
                            </div>
                            <h2 class="text-sm font-bold text-[#0F172A]">{{ n.title }}</h2>
                            <p class="text-sm text-[#475569]">{{ n.message }}</p>
                            <Link v-if="n.link_url" :href="n.link_url" class="inline-block text-xs font-semibold text-[#1D4ED8] hover:underline">Buka halaman terkait</Link>
                        </div>
                        <button v-if="!n.is_read" type="button" class="min-h-[34px] px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs font-medium shrink-0" @click="markRead(n.id)">
                            Tandai Dibaca
                        </button>
                    </article>
                </div>
                <EmptyState v-else title="Belum ada notifikasi" description="Pemberitahuan aktivitas baru seperti reservasi wisata akan masuk ke sini." />
                <Pagination :links="notifications.links" :from="notifications.from" :to="notifications.to" :total="notifications.total" />
            </section>

            <section v-else class="space-y-4">
                <p class="text-xs text-[#64748B]">
                    Template ini siap digunakan untuk integrasi provider WhatsApp Business API atau SMTP resmi. Pengiriman otomatis ke WhatsApp eksternal memerlukan konfigurasi kredensial provider resmi oleh pengelola sistem.
                </p>
                <div class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-xl bg-white">
                    <div v-for="t in templates" :key="t.id" class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="space-y-1 max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :label="t.channel.toUpperCase()" tone="info" />
                                <StatusBadge :label="t.is_active ? 'Aktif' : 'Nonaktif'" :tone="t.is_active ? 'success' : 'neutral'" />
                            </div>
                            <p class="text-sm font-bold text-[#0F172A]">{{ t.name }}</p>
                            <p class="text-xs text-[#475569] whitespace-pre-line">{{ t.body }}</p>
                        </div>
                        <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium shrink-0 hover:bg-[#F8FAFC]" @click="openTemplate(t)">
                            Edit Template
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <ModalDialog :open="Boolean(activeTemplate)" :title="`Edit Template: ${activeTemplate?.name ?? ''}`" max-width="lg" @close="activeTemplate = null">
            <form class="space-y-4" @submit.prevent="submitTemplate">
                <div v-if="activeTemplate?.channel === 'email'">
                    <label for="nt-sub" class="block text-sm font-medium mb-1">Subjek Email</label>
                    <input id="nt-sub" v-model="form.subject" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="nt-body" class="block text-sm font-medium mb-1">Isi Pesan (placeholder: <code>{ticket}</code>, <code>{village}</code>)</label>
                    <textarea id="nt-body" v-model="form.body" rows="4" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Template aktif
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="activeTemplate = null">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Template</button>
                </div>
            </form>
        </ModalDialog>
    </AdminLayout>
</template>
