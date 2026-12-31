<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FilePicker from '@/Components/FilePicker.vue';

interface LetterTypePublic {
    id: number;
    name: string;
    slug: string;
    category: string;
    description: string | null;
    requirements: string | null;
    estimated_days: number;
    requires_kades_approval: boolean;
}

const props = defineProps<{
    letterTypes: LetterTypePublic[];
}>();

const selectedId = ref<number | string>(props.letterTypes[0]?.id ?? '');
const selectedType = computed(() => props.letterTypes.find((t) => String(t.id) === String(selectedId.value)) ?? null);

const form = useForm({
    letter_type_id: props.letterTypes[0]?.id ?? ('' as number | string),
    applicant_name: '',
    applicant_nik: '',
    applicant_phone: '',
    applicant_birth_place: '',
    applicant_birth_date: '',
    applicant_gender: 'L',
    applicant_occupation: '',
    applicant_address: '',
    purpose: '',
    additional_notes: '',
    attachments: [] as File[],
});

function selectType(id: number) {
    selectedId.value = id;
    form.letter_type_id = id;
}

function setFiles(files: File[]) {
    form.attachments = files.slice(0, 3);
}

function submit() {
    form.post('/layanan-surat', {
        forceFormData: true,
    });
}
</script>

<template>
    <PublicLayout title="Layanan Surat Online">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-8 border-b-2 border-[#0F172A] flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-[#0F172A]">Layanan Surat Online</h1>
                    <p class="mt-2 text-base text-[#475569]">
                        Ajukan permohonan surat keterangan atau pengantar dari rumah dan pantau statusnya menggunakan nomor tiket.
                    </p>
                </div>
                <Link href="/layanan-surat/lacak" class="min-h-[42px] px-4 inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white text-sm font-semibold text-[#173B70] hover:bg-[#F8FAFC] whitespace-nowrap">
                    Lacak Nomor Tiket
                </Link>
            </header>

            <div v-if="letterTypes.length > 0" class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-10">
                <aside class="lg:col-span-4 space-y-2">
                    <h2 class="text-sm font-bold text-[#0F172A] mb-3">Pilih Jenis Surat</h2>
                    <button
                        v-for="t in letterTypes"
                        :key="t.id"
                        type="button"
                        class="w-full text-left p-4 rounded-xl border transition-colors"
                        :class="
                            String(selectedId) === String(t.id)
                                ? 'bg-[#EFF6FF] border-[#2563EB] text-[#0F172A]'
                                : 'bg-white border-[#E2E8F0] hover:border-[#94A3B8]'
                        "
                        @click="selectType(t.id)"
                    >
                        <p class="text-sm font-bold text-[#0F172A]">{{ t.name }}</p>
                        <p class="text-xs text-[#475569] mt-1">Estimasi {{ t.estimated_days }} hari kerja</p>
                    </button>
                </aside>

                <section class="lg:col-span-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8">
                    <div v-if="selectedType" class="pb-5 mb-6 border-b border-[#E2E8F0]">
                        <h2 class="text-xl font-bold text-[#0F172A]">{{ selectedType.name }}</h2>
                        <p v-if="selectedType.description" class="mt-1.5 text-sm text-[#475569]">{{ selectedType.description }}</p>
                        <div v-if="selectedType.requirements" class="mt-4">
                            <p class="text-xs font-semibold text-[#0F172A]">Persyaratan:</p>
                            <ul class="mt-1 list-disc list-inside text-sm text-[#475569] space-y-0.5">
                                <li v-for="(req, idx) in selectedType.requirements.split('\n').filter(Boolean)" :key="idx">
                                    {{ req }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="ls-name" class="block text-sm font-medium mb-1">Nama Lengkap (sesuai KTP)</label>
                                <input id="ls-name" v-model="form.applicant_name" type="text" required class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                                <p v-if="form.errors.applicant_name" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.applicant_name }}</p>
                            </div>
                            <div>
                                <label for="ls-nik" class="block text-sm font-medium mb-1">NIK (16 digit)</label>
                                <input id="ls-nik" v-model="form.applicant_nik" type="text" maxlength="16" required inputmode="numeric" class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                                <p v-if="form.errors.applicant_nik" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.applicant_nik }}</p>
                            </div>
                            <div>
                                <label for="ls-phone" class="block text-sm font-medium mb-1">Nomor Telepon / WhatsApp</label>
                                <input id="ls-phone" v-model="form.applicant_phone" type="tel" required class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                                <p v-if="form.errors.applicant_phone" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.applicant_phone }}</p>
                            </div>
                            <div>
                                <label for="ls-occ" class="block text-sm font-medium mb-1">Pekerjaan</label>
                                <input id="ls-occ" v-model="form.applicant_occupation" type="text" class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                            </div>
                            <div>
                                <label for="ls-bp" class="block text-sm font-medium mb-1">Tempat Lahir</label>
                                <input id="ls-bp" v-model="form.applicant_birth_place" type="text" class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                            </div>
                            <div>
                                <label for="ls-bd" class="block text-sm font-medium mb-1">Tanggal Lahir</label>
                                <input id="ls-bd" v-model="form.applicant_birth_date" type="date" class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ls-addr" class="block text-sm font-medium mb-1">Alamat Lengkap (RT/RW, Dusun)</label>
                                <textarea id="ls-addr" v-model="form.applicant_address" rows="2" required class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                                <p v-if="form.errors.applicant_address" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.applicant_address }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ls-purp" class="block text-sm font-medium mb-1">Keperluan Surat</label>
                                <input id="ls-purp" v-model="form.purpose" type="text" required placeholder="Contoh: Persyaratan pendaftaran sekolah / administrasi bank" class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm" />
                                <p v-if="form.errors.purpose" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.purpose }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ls-files" class="block text-sm font-medium mb-1.5">Unggah Lampiran Persyaratan (PDF/JPG/PNG, maks 3 berkas, 3MB/berkas)</label>
                                <FilePicker
                                    id="ls-files"
                                    accept=".pdf,image/jpeg,image/png"
                                    multiple
                                    :max-files="3"
                                    button-label="Pilih Berkas Lampiran"
                                    hint="Berkas disimpan di penyimpanan privat dan hanya dapat dibuka oleh petugas berwenang."
                                    @change="setFiles"
                                />
                            </div>
                        </div>

                        <div class="pt-3">
                            <button type="submit" :disabled="form.processing" class="min-h-[46px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] disabled:opacity-60">
                                {{ form.processing ? 'Mengirim permohonan...' : 'Kirim Permohonan Surat' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <EmptyState v-else title="Layanan surat belum tersedia" description="Pemerintah desa belum mengaktifkan daftar layanan surat online saat ini." class="mt-8" />
        </div>
    </PublicLayout>
</template>
