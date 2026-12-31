<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import type { SharedProps } from '@/types';

const props = defineProps<{
    survey: { id: number; title: string; description: string | null } | null;
    stats: { total: number; average: number; satisfaction_pct: number } | null;
}>();

const page = usePage<SharedProps>();

const form = useForm({
    respondent_name: '',
    rating: 5,
    service_aspect: 'Pelayanan Administrasi',
    comment: '',
});

function submit() {
    if (!props.survey) return;
    form.post(`/survei/${props.survey.id}`, {
        onSuccess: () => form.reset('respondent_name', 'comment'),
    });
}
</script>

<template>
    <PublicLayout title="Survei Kepuasan Masyarakat">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Survei Kepuasan Masyarakat</h1>
                <p class="mt-2 text-base text-[#475569]">Sampaikan penilaian Anda untuk membantu peningkatan mutu pelayanan desa.</p>
            </header>

            <p v-if="page.props.flash.success" class="mt-6 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>

            <div v-if="survey" class="mt-8 space-y-6">
                <section v-if="stats && stats.total > 0" class="grid grid-cols-3 gap-4 bg-white border border-[#E2E8F0] rounded-xl p-5 text-center">
                    <div>
                        <p class="text-xs text-[#475569]">Total Responden</p>
                        <p class="mt-1 text-2xl font-bold text-[#0F172A]">{{ stats.total }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#475569]">Rata-rata Skor</p>
                        <p class="mt-1 text-2xl font-bold text-[#173B70]">{{ stats.average }} / 5</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#475569]">Puas (Skor 4-5)</p>
                        <p class="mt-1 text-2xl font-bold text-[#15803D]">{{ stats.satisfaction_pct }}%</p>
                    </div>
                </section>

                <form class="bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 space-y-5" @submit.prevent="submit">
                    <div>
                        <h2 class="text-xl font-bold text-[#0F172A]">{{ survey.title }}</h2>
                        <p v-if="survey.description" class="mt-1 text-sm text-[#475569]">{{ survey.description }}</p>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-semibold text-[#0F172A] mb-2">Tingkat Kepuasan</legend>
                        <div class="grid grid-cols-5 gap-2">
                            <button
                                v-for="score in [1, 2, 3, 4, 5]"
                                :key="score"
                                type="button"
                                class="min-h-[44px] rounded-lg border text-sm font-bold transition-colors"
                                :class="form.rating === score ? 'bg-[#173B70] text-white border-[#173B70]' : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-[#F8FAFC]'"
                                @click="form.rating = score"
                            >
                                {{ score }}
                            </button>
                        </div>
                        <div class="flex justify-between text-xs text-[#64748B] mt-1">
                            <span>Sangat Tidak Puas</span>
                            <span>Sangat Puas</span>
                        </div>
                    </fieldset>

                    <div>
                        <label for="sv-aspect" class="block text-sm font-medium mb-1">Aspek Layanan</label>
                        <select id="sv-aspect" v-model="form.service_aspect" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="Pelayanan Administrasi">Pelayanan Administrasi</option>
                            <option value="Kecepatan Proses">Kecepatan Proses</option>
                            <option value="Keterbukaan Informasi">Keterbukaan Informasi</option>
                            <option value="Keramahan Petugas">Keramahan Petugas</option>
                        </select>
                    </div>

                    <div>
                        <label for="sv-name" class="block text-sm font-medium mb-1">Nama (opsional)</label>
                        <input id="sv-name" v-model="form.respondent_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>

                    <div>
                        <label for="sv-comment" class="block text-sm font-medium mb-1">Saran atau Komentar (opsional)</label>
                        <textarea id="sv-comment" v-model="form.comment" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>

                    <button type="submit" :disabled="form.processing" class="min-h-[44px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]">
                        Kirim Penilaian
                    </button>
                </form>
            </div>

            <EmptyState v-else class="mt-8" title="Belum ada survei aktif" description="Survei kepuasan masyarakat akan ditampilkan di halaman ini saat dibuka oleh pemerintah desa." />
        </div>
    </PublicLayout>
</template>
