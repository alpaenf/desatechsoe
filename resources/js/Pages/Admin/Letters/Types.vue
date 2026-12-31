<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import LetterWordEditor from '@/Components/LetterWordEditor.vue';
import { hasPermission } from '@/utils/format';
import type { SharedProps } from '@/types';

interface LetterTypeRow {
    id: number;
    name: string;
    category: string;
    code: string;
    number_format: string;
    description: string | null;
    requirements: string | null;
    template_body: string;
    signer_title: string | null;
    signer_name: string | null;
    signature_url: string | null;
    is_html: boolean;
    estimated_days: number;
    requires_kades_approval: boolean;
    is_active: boolean;
    sort_order: number;
    requests_count?: number;
}

const props = defineProps<{
    letterTypes: LetterTypeRow[];
    village: {
        name: string;
        district: string;
        regency: string;
        province: string;
        address: string | null;
        postal_code: string | null;
        phone: string | null;
        email: string | null;
        village_head_name: string | null;
        logo_url: string | null;
    } | null;
}>();

const page = usePage<SharedProps>();
const canManage = computed(() => hasPermission(page.props.auth.user, 'letters.manage_types'));

const modalOpen = ref(false);
const editing = ref<LetterTypeRow | null>(null);
const deleteTarget = ref<LetterTypeRow | null>(null);
const localSigPreview = ref<string | null>(null);

const form = useForm({
    name: '',
    category: 'keterangan',
    code: '470',
    number_format: '{code}/{seq}/{month_roman}/{year}',
    description: '',
    requirements: '',
    template_body: '',
    signer_title: '',
    signer_name: '',
    signature_image: null as File | null,
    remove_signature: false,
    is_html: true,
    estimated_days: 2,
    requires_kades_approval: true,
    is_active: true,
    sort_order: 0,
});

const defaultHtmlBody = computed(() => {
    const vName = props.village?.name ?? 'Desa Ciwuni';
    return `<p style="text-align: justify;">Yang bertanda tangan di bawah ini, Pemerintah ${vName}, Kecamatan ${props.village?.district ?? ''}, ${props.village?.regency ?? ''}, menerangkan bahwa:</p>
<table style="width:100%;border-collapse:collapse;margin:10px 0;">
<tbody>
<tr><td style="width:32%;padding:3px 6px;">Nama Lengkap</td><td style="width:3%;padding:3px 0;">:</td><td style="padding:3px 6px;"><b>{{nama}}</b></td></tr>
<tr><td style="padding:3px 6px;">NIK</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{nik}}</td></tr>
<tr><td style="padding:3px 6px;">Tempat / Tanggal Lahir</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{tempat_tanggal_lahir}}</td></tr>
<tr><td style="padding:3px 6px;">Jenis Kelamin</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{jenis_kelamin}}</td></tr>
<tr><td style="padding:3px 6px;">Pekerjaan</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{pekerjaan}}</td></tr>
<tr><td style="padding:3px 6px;">Alamat</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{alamat}}</td></tr>
</tbody>
</table>
<p style="text-align: justify;">Demikian surat keterangan ini dibuat untuk keperluan <b>{{keperluan}}</b> agar dapat dipergunakan sebagaimana mestinya.</p>`;
});

const activeSigPreview = computed(() => {
    if (localSigPreview.value) return localSigPreview.value;
    if (form.remove_signature) return null;
    return editing.value?.signature_url ?? null;
});

function clearLocalPreview() {
    if (localSigPreview.value) {
        URL.revokeObjectURL(localSigPreview.value);
        localSigPreview.value = null;
    }
}

onUnmounted(clearLocalPreview);

function plainTextToHtml(text: string): string {
    return text
        .split(/\n{2,}/)
        .map((p) => `<p>${p.replace(/\n/g, '<br>')}</p>`)
        .join('');
}

function openCreate() {
    clearLocalPreview();
    editing.value = null;
    form.reset();
    form.category = 'keterangan';
    form.code = '470';
    form.number_format = '{code}/{seq}/{month_roman}/{year}';
    form.template_body = defaultHtmlBody.value;
    form.signer_title = `Kepala ${props.village?.name ?? 'Desa'}`;
    form.signer_name = props.village?.village_head_name ?? '';
    form.is_html = true;
    form.remove_signature = false;
    form.estimated_days = 2;
    form.requires_kades_approval = true;
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(row: LetterTypeRow) {
    clearLocalPreview();
    editing.value = row;
    form.name = row.name;
    form.category = row.category;
    form.code = row.code;
    form.number_format = row.number_format;
    form.description = row.description ?? '';
    form.requirements = row.requirements ?? '';
    form.template_body = row.is_html ? row.template_body : plainTextToHtml(row.template_body);
    form.signer_title = row.signer_title ?? `Kepala ${props.village?.name ?? 'Desa'}`;
    form.signer_name = row.signer_name ?? props.village?.village_head_name ?? '';
    form.signature_image = null;
    form.remove_signature = false;
    form.is_html = true;
    form.estimated_days = row.estimated_days;
    form.requires_kades_approval = row.requires_kades_approval;
    form.is_active = row.is_active;
    form.sort_order = row.sort_order;
    modalOpen.value = true;
}

function onSignatureChange(files: File[]) {
    const file = files[0] ?? null;
    clearLocalPreview();
    form.signature_image = file;
    form.remove_signature = false;
    if (file) {
        localSigPreview.value = URL.createObjectURL(file);
    }
}

function removeSignature() {
    clearLocalPreview();
    form.signature_image = null;
    form.remove_signature = true;
}

function submit() {
    if (editing.value) {
        form.post(`/admin/letter-types/${editing.value.id}`, {
            forceFormData: true,
            onSuccess: () => {
                clearLocalPreview();
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/letter-types', {
            forceFormData: true,
            onSuccess: () => {
                clearLocalPreview();
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/letter-types/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout
        title="Jenis & Template Surat"
        subtitle="Susun format surat seperti dokumen Word lengkap dengan tanda tangan dan pengisian nama pemohon otomatis."
    >
        <template v-if="canManage" #actions>
            <button type="button" class="min-h-[40px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreate">
                Tambah Jenis Surat
            </button>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <article v-for="t in letterTypes" :key="t.id" class="bg-white border border-[#E2E8F0] rounded-xl p-5 flex flex-col">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">{{ t.name }}</h2>
                        <p class="text-xs text-[#475569] mt-0.5">Format: <code>{{ t.number_format }}</code></p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <StatusBadge v-if="t.signature_url" label="Ada TTD" tone="info" />
                        <StatusBadge :label="t.is_active ? 'Aktif' : 'Nonaktif'" :tone="t.is_active ? 'success' : 'neutral'" />
                    </div>
                </div>
                <p v-if="t.description" class="mt-2.5 text-sm text-[#475569]">{{ t.description }}</p>
                <p class="mt-3 text-xs text-[#64748B]">
                    Estimasi {{ t.estimated_days }} hari kerja · {{ t.requests_count ?? 0 }} permohonan
                    <template v-if="t.requires_kades_approval"> · Perlu persetujuan Kades</template>
                </p>
                <div v-if="canManage" class="mt-4 pt-3 border-t border-[#E2E8F0] flex gap-2">
                    <button type="button" class="min-h-[36px] px-3.5 rounded-lg border border-[#CBD5E1] text-xs font-semibold text-[#173B70] hover:bg-[#EFF6FF]" @click="openEdit(t)">
                        Edit Template Surat
                    </button>
                    <button type="button" class="min-h-[36px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C] hover:bg-[#FEF2F2]" @click="deleteTarget = t">
                        Hapus
                    </button>
                </div>
            </article>
        </div>

        <ModalDialog :open="modalOpen" :title="editing ? 'Edit Template Surat' : 'Buat Template Surat Baru'" max-width="4xl" @close="modalOpen = false">
            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="lt-name" class="block text-sm font-medium mb-1">Nama Surat</label>
                        <input id="lt-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="lt-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <select id="lt-cat" v-model="form.category" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm bg-white">
                            <option value="keterangan">Surat Keterangan</option>
                            <option value="pengantar">Surat Pengantar</option>
                            <option value="administrasi">Surat Administrasi</option>
                        </select>
                    </div>
                    <div>
                        <label for="lt-days" class="block text-sm font-medium mb-1">Estimasi (hari kerja)</label>
                        <input id="lt-days" v-model="form.estimated_days" type="number" min="1" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="lt-code" class="block text-sm font-medium mb-1">Kode Klasifikasi</label>
                        <input id="lt-code" v-model="form.code" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="lt-fmt" class="block text-sm font-medium mb-1">Format Nomor Otomatis</label>
                        <input id="lt-fmt" v-model="form.number_format" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>

                <div>
                    <label for="lt-req" class="block text-sm font-medium mb-1">Persyaratan Warga (pisahkan per baris)</label>
                    <textarea id="lt-req" v-model="form.requirements" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>

                <div>
                    <p class="block text-sm font-semibold text-[#0F172A] mb-1.5">Format Dokumen Surat (Model Word)</p>
                    <LetterWordEditor
                        v-model="form.template_body"
                        :letter-title="form.name"
                        :village="village"
                        :signer-title="form.signer_title"
                        :signer-name="form.signer_name"
                        :signature-preview-url="activeSigPreview"
                    />
                    <p v-if="form.errors.template_body" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.template_body }}</p>
                </div>

                <div class="rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-4 space-y-4">
                    <h3 class="text-sm font-bold text-[#0F172A]">Pengaturan Tanda Tangan (TTD) Template</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="lt-stitle" class="block text-xs font-semibold text-[#475569] mb-1">Jabatan Penandatangan</label>
                            <input id="lt-stitle" v-model="form.signer_title" type="text" placeholder="Kepala Desa" class="w-full min-h-[40px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                        </div>
                        <div>
                            <label for="lt-sname" class="block text-xs font-semibold text-[#475569] mb-1">Nama Penandatangan</label>
                            <input id="lt-sname" v-model="form.signer_name" type="text" placeholder="Kosongkan untuk pakai nama Kades" class="w-full min-h-[40px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label for="lt-sig" class="block text-xs font-semibold text-[#475569]">Unggah Gambar Scan TTD / Stempel (PNG transparan disarankan, disimpan privat)</label>
                        <FilePicker id="lt-sig" accept="image/png,image/jpeg,image/webp" button-label="Pilih Scan Tanda Tangan" @change="onSignatureChange" />
                        <p v-if="form.errors.signature_image" class="text-xs text-[#B91C1C]">{{ form.errors.signature_image }}</p>
                        <button v-if="activeSigPreview" type="button" class="text-xs font-semibold text-[#B91C1C] hover:underline" @click="removeSignature">
                            Hapus gambar tanda tangan
                        </button>
                    </div>
                    <p class="text-[11px] text-[#64748B]">
                        Gambar scan tanda tangan disimpan privat untuk kemudahan cetak internal pemerintah desa dan bukan pengganti Tanda Tangan Elektronik (TTE) tersertifikasi.
                    </p>
                </div>

                <div class="flex flex-wrap gap-5 text-sm">
                    <label class="flex items-center gap-2"><input v-model="form.requires_kades_approval" type="checkbox" class="w-4 h-4 accent-[#2563EB]" /> <span>Perlu persetujuan Kepala Desa</span></label>
                    <label class="flex items-center gap-2"><input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#2563EB]" /> <span>Layanan aktif</span></label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[#E2E8F0]">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = false">Batal</button>
                    <button type="submit" :disabled="form.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Template Surat' }}
                    </button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteTarget)" title="Hapus Jenis Surat" :message="`Hapus jenis surat '${deleteTarget?.name ?? ''}'?`" confirm-label="Ya, Hapus" danger @confirm="confirmDelete" @cancel="deleteTarget = null" />
    </AdminLayout>
</template>
