<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import { formatDate } from '@/utils/format';
import type { AuditLogItem, Paginated } from '@/types';

const props = defineProps<{
    logs: Paginated<AuditLogItem>;
    actions: string[];
    filters: { q: string; action: string };
}>();

const search = ref(props.filters.q);
const action = ref(props.filters.action);
const selectedLog = ref<AuditLogItem | null>(null);

function applyFilter() {
    router.get(
        '/admin/audit-logs',
        { q: search.value || undefined, action: action.value || undefined },
        { preserveState: true, replace: true }
    );
}
</script>

<template>
    <AdminLayout title="Audit Log" subtitle="Riwayat masuk, keluar, perubahan data, penghapusan, dan pembaruan pengaturan.">
        <form class="mb-5 flex flex-col sm:flex-row gap-3" @submit.prevent="applyFilter">
            <label for="al-search" class="sr-only">Cari aktivitas</label>
            <input
                id="al-search"
                v-model="search"
                type="search"
                placeholder="Cari deskripsi aktivitas..."
                class="flex-1 max-w-sm min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm"
            />
            <label for="al-action" class="sr-only">Filter jenis aksi</label>
            <select id="al-action" v-model="action" class="min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" @change="applyFilter">
                <option value="">Semua Aksi</option>
                <option v-for="act in actions" :key="act" :value="act">{{ act }}</option>
            </select>
            <button type="submit" class="min-h-[42px] px-4 rounded-lg bg-[#173B70] text-white text-sm font-medium">Filter</button>
        </form>

        <div v-if="logs.data.length > 0" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-3 px-4 font-semibold">Waktu</th>
                            <th class="py-3 px-4 font-semibold">Aksi</th>
                            <th class="py-3 px-4 font-semibold">Aktivitas</th>
                            <th class="py-3 px-4 font-semibold">Pengguna</th>
                            <th class="py-3 px-4 font-semibold text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(log.created_at, true) }}</td>
                            <td class="py-3 px-4"><StatusBadge :label="log.action" tone="info" /></td>
                            <td class="py-3 px-4 text-[#0F172A]">{{ log.description }}</td>
                            <td class="py-3 px-4 text-xs text-[#475569]">{{ log.user?.name || 'Sistem' }}</td>
                            <td class="py-3 px-4 text-right">
                                <button
                                    v-if="log.old_values || log.new_values"
                                    type="button"
                                    class="text-xs font-semibold text-[#1D4ED8] hover:underline"
                                    @click="selectedLog = log"
                                >
                                    Lihat Data
                                </button>
                                <span v-else class="text-xs text-[#64748B]">-</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada riwayat audit" description="Aktivitas penting pada sistem akan tercatat otomatis di halaman ini." />
        <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />

        <ModalDialog :open="Boolean(selectedLog)" :title="`Detail Audit: ${selectedLog?.action ?? ''}`" max-width="lg" @close="selectedLog = null">
            <div v-if="selectedLog" class="space-y-4 text-sm">
                <p class="text-[#0F172A]">{{ selectedLog.description }}</p>
                <p class="text-xs text-[#64748B]">IP: {{ selectedLog.ip_address || '-' }} · {{ formatDate(selectedLog.created_at, true) }}</p>
                <div v-if="selectedLog.old_values">
                    <p class="text-xs font-semibold text-[#475569] mb-1">Data Sebelum</p>
                    <pre class="rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] p-3 text-xs overflow-x-auto">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
                </div>
                <div v-if="selectedLog.new_values">
                    <p class="text-xs font-semibold text-[#475569] mb-1">Data Sesudah</p>
                    <pre class="rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] p-3 text-xs overflow-x-auto">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
                </div>
            </div>
        </ModalDialog>
    </AdminLayout>
</template>
