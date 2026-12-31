<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate } from '@/utils/format';

interface SurveyResponseItem {
    id: number;
    respondent_name: string | null;
    service_aspect: string | null;
    rating: number;
    comment: string | null;
    created_at: string;
}

interface SurveyItem {
    id: number;
    title: string;
    description: string | null;
    is_active: boolean;
    responses_count: number;
    responses_avg_rating: number | string | null;
    responses: SurveyResponseItem[];
}

defineProps<{
    surveys: SurveyItem[];
}>();

const createOpen = ref(false);
const deleteTarget = ref<SurveyItem | null>(null);

const form = useForm({
    title: '',
    description: '',
    is_active: true,
});

function formatAvg(avg: number | string | null): string {
    if (avg === null || avg === undefined) return '-';
    return `${Number(avg).toFixed(2)} / 5`;
}

function submit() {
    form.post('/admin/surveys', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

function toggleActive(survey: SurveyItem) {
    router.patch(`/admin/surveys/${survey.id}/toggle`, {}, { preserveScroll: true });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/surveys/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Survei Kepuasan"
        subtitle="Kelola kuesioner evaluasi pelayanan publik dan pantau rata-rata penilaian warga"
    >
        <div class="space-y-6">
            <div class="flex justify-end">
                <button
                    type="button"
                    class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5"
                    @click="createOpen = true"
                >
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    Buat Survei
                </button>
            </div>

            <div v-if="surveys.length > 0" class="space-y-5">
                <section
                    v-for="survey in surveys"
                    :key="survey.id"
                    class="bg-white border border-[#E2E8F0] rounded-xl p-5 space-y-4"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <StatusBadge
                                    :label="survey.is_active ? 'Aktif' : 'Nonaktif'"
                                    :tone="survey.is_active ? 'success' : 'neutral'"
                                />
                                <span class="text-xs text-[#475569]">
                                    {{ survey.responses_count }} responden
                                </span>
                                <span v-if="survey.responses_count > 0" class="text-xs font-semibold text-[#173B70]">
                                    Rata-rata {{ formatAvg(survey.responses_avg_rating) }}
                                </span>
                            </div>
                            <h2 class="text-lg font-semibold text-[#0F172A]">{{ survey.title }}</h2>
                            <p v-if="survey.description" class="text-sm text-[#475569] mt-0.5">{{ survey.description }}</p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                class="min-h-[38px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium text-[#0F172A] hover:bg-[#F8FAFC]"
                                @click="toggleActive(survey)"
                            >
                                {{ survey.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button
                                type="button"
                                class="min-w-[38px] min-h-[38px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]"
                                :aria-label="`Hapus survei ${survey.title}`"
                                @click="deleteTarget = survey"
                            >
                                <Trash2 class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    <div v-if="survey.responses.length > 0" class="pt-3 border-t border-[#E2E8F0]">
                        <p class="text-xs font-semibold text-[#475569] mb-2">Tanggapan terbaru</p>
                        <ul class="divide-y divide-[#E2E8F0] text-sm">
                            <li v-for="resp in survey.responses" :key="resp.id" class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                <div>
                                    <p class="text-[#0F172A]">
                                        <span class="font-semibold text-[#173B70]">Skor {{ resp.rating }}/5</span>
                                        <span class="text-[#64748B]"> · {{ resp.respondent_name || 'Anonim' }}</span>
                                        <span v-if="resp.service_aspect" class="text-[#64748B]"> · {{ resp.service_aspect }}</span>
                                    </p>
                                    <p v-if="resp.comment" class="text-xs text-[#475569] mt-0.5">{{ resp.comment }}</p>
                                </div>
                                <span class="text-xs text-[#64748B] shrink-0">{{ formatDate(resp.created_at) }}</span>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="text-xs text-[#64748B] pt-3 border-t border-[#E2E8F0]">
                        Belum ada responden yang mengisi survei ini.
                    </p>
                </section>
            </div>

            <EmptyState
                v-else
                title="Belum ada survei kepuasan"
                description="Buat survei untuk mengumpulkan umpan balik warga terhadap layanan pemerintah desa."
            />
        </div>

        <ModalDialog :open="createOpen" title="Buat Survei Kepuasan Baru" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="sv-title" class="block text-sm font-medium mb-1">Judul Survei</label>
                    <input id="sv-title" v-model="form.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="form.errors.title" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.title }}</p>
                </div>
                <div>
                    <label for="sv-desc" class="block text-sm font-medium mb-1">Deskripsi (opsional)</label>
                    <textarea id="sv-desc" v-model="form.description" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1]" />
                    Aktifkan agar dapat diisi warga
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="createOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Survei' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus survei?"
            :message="`Survei '${deleteTarget?.title ?? ''}' beserta seluruh tanggapannya akan dihapus permanen.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
