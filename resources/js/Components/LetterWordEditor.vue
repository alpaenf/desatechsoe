<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import {
    Bold,
    Italic,
    Underline,
    AlignLeft,
    AlignCenter,
    AlignRight,
    AlignJustify,
    List,
    ListOrdered,
    Table,
    Eye,
    PencilLine,
} from 'lucide-vue-next';

const props = defineProps<{
    modelValue: string;
    letterTitle: string;
    village: {
        name: string;
        district: string;
        regency: string;
        province: string;
        address: string | null;
        postal_code: string | null;
        phone: string | null;
        village_head_name: string | null;
        logo_url: string | null;
    } | null;
    signerTitle: string;
    signerName: string;
    signaturePreviewUrl: string | null;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const mode = ref<'edit' | 'preview'>('edit');
const editorRef = ref<HTMLDivElement | null>(null);

const variables = [
    { token: '{{nama}}', label: 'Nama Pemohon' },
    { token: '{{nik}}', label: 'NIK' },
    { token: '{{tempat_tanggal_lahir}}', label: 'Tempat/Tgl Lahir' },
    { token: '{{jenis_kelamin}}', label: 'Jenis Kelamin' },
    { token: '{{pekerjaan}}', label: 'Pekerjaan' },
    { token: '{{alamat}}', label: 'Alamat' },
    { token: '{{keperluan}}', label: 'Keperluan' },
    { token: '{{nomor_surat}}', label: 'No. Surat' },
    { token: '{{tanggal_surat}}', label: 'Tanggal Surat' },
    { token: '{{nama_desa}}', label: 'Nama Desa' },
    { token: '{{kecamatan}}', label: 'Kecamatan' },
    { token: '{{kabupaten}}', label: 'Kabupaten' },
];

const previewHtml = computed(() => {
    const vName = props.village?.name ?? 'Desa Ciwuni';
    const vDist = props.village?.district ?? 'Kesugihan Kidul';
    const vReg = props.village?.regency ?? 'Kabupaten Cilacap';

    const samples: Record<string, string> = {
        '{{nama}}': '[Nama Pemohon Otomatis]',
        '{{nik}}': '[NIK Otomatis]',
        '{{tempat_tanggal_lahir}}': '[Tempat, Tanggal Lahir]',
        '{{jenis_kelamin}}': '[Laki-laki / Perempuan]',
        '{{pekerjaan}}': '[Pekerjaan Otomatis]',
        '{{alamat}}': '[Alamat Lengkap Pemohon]',
        '{{keperluan}}': '[Keperluan Surat Otomatis]',
        '{{nomor_surat}}': '470/001/XII/2026',
        '{{tanggal_surat}}': new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()),
        '{{nama_desa}}': vName,
        '{{kecamatan}}': vDist,
        '{{kabupaten}}': vReg,
    };

    let output = props.modelValue || '';
    for (const [key, val] of Object.entries(samples)) {
        output = output.replaceAll(
            key,
            `<span style="background:#EFF6FF;color:#173B70;padding:0 4px;border-radius:3px;font-weight:600">${val}</span>`
        );
    }
    return output;
});

function syncFromProp() {
    if (editorRef.value && editorRef.value.innerHTML !== props.modelValue) {
        editorRef.value.innerHTML = props.modelValue || '';
    }
}

onMounted(syncFromProp);
watch(() => props.modelValue, () => {
    if (mode.value === 'edit') {
        syncFromProp();
    }
});
watch(mode, (next) => {
    if (next === 'edit') {
        requestAnimationFrame(syncFromProp);
    }
});

function onInput() {
    if (!editorRef.value) return;
    emit('update:modelValue', editorRef.value.innerHTML);
}

function exec(command: string, value?: string) {
    editorRef.value?.focus();
    document.execCommand(command, false, value);
    onInput();
}

function insertToken(token: string) {
    if (mode.value !== 'edit') {
        mode.value = 'edit';
        requestAnimationFrame(() => {
            exec('insertText', token);
        });
        return;
    }
    exec('insertText', token);
}

function insertBiodataTable() {
    const html = `<table style="width:100%;border-collapse:collapse;margin:10px 0;">
<tbody>
<tr><td style="width:32%;padding:3px 6px;">Nama Lengkap</td><td style="width:3%;padding:3px 0;">:</td><td style="padding:3px 6px;"><b>{{nama}}</b></td></tr>
<tr><td style="padding:3px 6px;">NIK</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{nik}}</td></tr>
<tr><td style="padding:3px 6px;">Tempat / Tanggal Lahir</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{tempat_tanggal_lahir}}</td></tr>
<tr><td style="padding:3px 6px;">Jenis Kelamin</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{jenis_kelamin}}</td></tr>
<tr><td style="padding:3px 6px;">Pekerjaan</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{pekerjaan}}</td></tr>
<tr><td style="padding:3px 6px;">Alamat</td><td style="padding:3px 0;">:</td><td style="padding:3px 6px;">{{alamat}}</td></tr>
</tbody>
</table><p><br></p>`;
    exec('insertHTML', html);
}
</script>

<template>
    <div class="rounded-xl border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-[#F8FAFC] border-b border-[#E2E8F0]">
            <div class="flex flex-wrap items-center gap-1" role="toolbar" aria-label="Format dokumen surat">
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Tebal (Bold)" aria-label="Tebal" @click="exec('bold')">
                    <Bold class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Miring (Italic)" aria-label="Miring" @click="exec('italic')">
                    <Italic class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Garis Bawah (Underline)" aria-label="Garis bawah" @click="exec('underline')">
                    <Underline class="w-4 h-4" aria-hidden="true" />
                </button>

                <span class="w-px h-5 bg-[#CBD5E1] mx-1" aria-hidden="true" />

                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Rata Kiri" aria-label="Rata kiri" @click="exec('justifyLeft')">
                    <AlignLeft class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Rata Tengah" aria-label="Rata tengah" @click="exec('justifyCenter')">
                    <AlignCenter class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Rata Kanan" aria-label="Rata kanan" @click="exec('justifyRight')">
                    <AlignRight class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Rata Kiri-Kanan" aria-label="Rata kiri kanan" @click="exec('justifyFull')">
                    <AlignJustify class="w-4 h-4" aria-hidden="true" />
                </button>

                <span class="w-px h-5 bg-[#CBD5E1] mx-1" aria-hidden="true" />

                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Daftar Poin" aria-label="Daftar poin" @click="exec('insertUnorderedList')">
                    <List class="w-4 h-4" aria-hidden="true" />
                </button>
                <button type="button" class="w-8 h-8 inline-flex items-center justify-center rounded hover:bg-[#E2E8F0]" title="Daftar Nomor" aria-label="Daftar nomor" @click="exec('insertOrderedList')">
                    <ListOrdered class="w-4 h-4" aria-hidden="true" />
                </button>

                <span class="w-px h-5 bg-[#CBD5E1] mx-1" aria-hidden="true" />

                <button type="button" class="h-8 px-2.5 inline-flex items-center gap-1 rounded border border-[#CBD5E1] bg-white hover:bg-[#EFF6FF] text-xs font-semibold text-[#173B70]" @click="insertBiodataTable">
                    <Table class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Tabel Biodata</span>
                </button>
            </div>

            <div class="inline-flex rounded-lg border border-[#CBD5E1] bg-white p-0.5 text-xs">
                <button
                    type="button"
                    class="h-7 px-2.5 rounded-md font-semibold inline-flex items-center gap-1"
                    :class="mode === 'edit' ? 'bg-[#173B70] text-white' : 'text-[#475569]'"
                    @click="mode = 'edit'"
                >
                    <PencilLine class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Edit</span>
                </button>
                <button
                    type="button"
                    class="h-7 px-2.5 rounded-md font-semibold inline-flex items-center gap-1"
                    :class="mode === 'preview' ? 'bg-[#173B70] text-white' : 'text-[#475569]'"
                    @click="mode = 'preview'"
                >
                    <Eye class="w-3.5 h-3.5" aria-hidden="true" />
                    <span>Pratinjau A4</span>
                </button>
            </div>
        </div>

        <div v-if="mode === 'edit'" class="px-3 py-2 bg-[#EFF6FF]/60 border-b border-[#E2E8F0]">
            <p class="text-[11px] font-semibold text-[#173B70] mb-1.5">
                Klik tombol di bawah untuk menyisipkan data otomatis dari formulir pengajuan warga:
            </p>
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="v in variables"
                    :key="v.token"
                    type="button"
                    class="h-7 px-2.5 rounded-md border border-[#BFDBFE] bg-white text-[11px] font-semibold text-[#173B70] hover:bg-[#173B70] hover:text-white transition-colors"
                    @click="insertToken(v.token)"
                >
                    + {{ v.label }}
                </button>
            </div>
        </div>

        <div class="bg-[#E2E8F0]/60 p-4 sm:p-6">
            <article class="bg-white border border-[#CBD5E1] shadow-sm rounded-sm max-w-[720px] mx-auto px-6 sm:px-10 py-8 font-serif text-[#000000]">
                <header v-if="village" class="text-center border-b-4 border-double border-black pb-3 mb-6 flex items-center gap-3">
                    <img v-if="village.logo_url" :src="village.logo_url" :alt="village.name" width="52" height="52" class="w-12 h-12 object-contain shrink-0" />
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wide">Pemerintah {{ village.regency }}</p>
                        <p class="text-xs font-bold uppercase">Kecamatan {{ village.district }}</p>
                        <p class="text-base font-bold uppercase">{{ village.name }}</p>
                        <p v-if="village.address" class="text-[10px] font-sans text-[#334155] mt-0.5">{{ village.address }}</p>
                    </div>
                </header>

                <div class="text-center mb-5">
                    <p class="text-sm font-bold underline uppercase">{{ letterTitle || 'JUDUL SURAT' }}</p>
                    <p class="text-xs mt-0.5">Nomor: 470/001/XII/2026</p>
                </div>

                <div
                    v-if="mode === 'edit'"
                    ref="editorRef"
                    contenteditable="true"
                    role="textbox"
                    aria-multiline="true"
                    aria-label="Editor isi template surat"
                    class="min-h-[240px] text-sm leading-relaxed outline-none rounded border border-dashed border-[#94A3B8] focus:border-[#2563EB] p-3 prose prose-sm max-w-none"
                    @input="onInput"
                />

                <div
                    v-else
                    class="min-h-[240px] text-sm leading-relaxed p-1"
                    v-html="previewHtml"
                />

                <div class="flex justify-end mt-10">
                    <div class="w-56 text-center text-xs">
                        <p>{{ village?.name ?? 'Desa Ciwuni' }}, {{ new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()) }}</p>
                        <p class="mt-0.5">{{ signerTitle || `Kepala ${village?.name ?? 'Desa'}` }}</p>
                        <div class="h-20 flex items-center justify-center my-1">
                            <img
                                v-if="signaturePreviewUrl"
                                :src="signaturePreviewUrl"
                                alt="Pratinjau tanda tangan"
                                class="max-h-20 max-w-full object-contain"
                            />
                            <span v-else class="text-[10px] font-sans text-[#94A3B8]">(Ruang Tanda Tangan)</span>
                        </div>
                        <p class="font-bold underline">{{ signerName || village?.village_head_name || 'Nama Penandatangan' }}</p>
                    </div>
                </div>
            </article>

            <p v-if="mode === 'preview'" class="mt-3 text-center text-[11px] font-sans text-[#475569]">
                Pratinjau simulasi: teks berlatar biru otomatis berganti sesuai data pengajuan setiap warga.
            </p>
        </div>
    </div>
</template>
