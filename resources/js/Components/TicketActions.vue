<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Check, Copy, Download } from 'lucide-vue-next';
import QRCode from 'qrcode';
import type { SharedProps } from '@/types';

const props = withDefaults(
    defineProps<{
        ticketNumber: string;
        serviceLabel: string;
        title?: string | null;
        statusLabel?: string | null;
        submittedAt?: string | null;
        trackPath?: string;
        compact?: boolean;
    }>(),
    {
        title: null,
        statusLabel: null,
        submittedAt: null,
        trackPath: '/lacak',
        compact: false,
    },
);

const page = usePage<SharedProps>();
const copied = ref(false);
const downloading = ref(false);
const feedback = ref('');
const feedbackTone = ref<'success' | 'error'>('success');
let resetTimer: number | null = null;

const villageName = computed(() => page.props.tenant?.name || 'Desa Ciwuni');
const villageArea = computed(() => {
    const t = page.props.tenant;
    if (!t) return 'Kec. Kesugihan Kidul, Kabupaten Cilacap';
    const parts = [t.district ? `Kec. ${t.district}` : '', t.regency || ''].filter(Boolean);
    return parts.join(', ');
});

function showFeedback(message: string, tone: 'success' | 'error' = 'success') {
    feedback.value = message;
    feedbackTone.value = tone;
    if (resetTimer !== null) window.clearTimeout(resetTimer);
    resetTimer = window.setTimeout(() => {
        copied.value = false;
        feedback.value = '';
        resetTimer = null;
    }, 2600);
}

onBeforeUnmount(() => {
    if (resetTimer !== null) window.clearTimeout(resetTimer);
});

function fallbackCopyText(text: string): boolean {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-9999px';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    area.setSelectionRange(0, text.length);
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    } finally {
        document.body.removeChild(area);
    }
    return ok;
}

async function copyTicket() {
    const text = props.ticketNumber.trim();
    if (!text) return;

    let success = false;
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            success = true;
        } catch {
            success = fallbackCopyText(text);
        }
    } else {
        success = fallbackCopyText(text);
    }

    if (success) {
        copied.value = true;
        showFeedback(`Nomor tiket ${text} berhasil disalin.`, 'success');
    } else {
        copied.value = false;
        showFeedback('Gagal menyalin otomatis. Silakan blok lalu salin nomor tiket secara manual.', 'error');
    }
}

function drawRoundedRect(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    w: number,
    h: number,
    r: number,
) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
}

function wrapText(ctx: CanvasRenderingContext2D, text: string, maxWidth: number, maxLines: number): string[] {
    const words = text.trim().split(/\s+/);
    const lines: string[] = [];
    let current = '';

    for (const word of words) {
        const candidate = current ? `${current} ${word}` : word;
        if (ctx.measureText(candidate).width <= maxWidth) {
            current = candidate;
        } else {
            if (current) lines.push(current);
            current = word;
            if (lines.length === maxLines - 1) break;
        }
    }
    if (current && lines.length < maxLines) {
        lines.push(current);
    }

    const usedWords = lines.join(' ').split(/\s+/).length;
    if (lines.length === maxLines && usedWords < words.length) {
        let last = lines[maxLines - 1];
        while (last.length > 1 && ctx.measureText(`${last}...`).width > maxWidth) {
            last = last.slice(0, -1).trimEnd();
        }
        lines[maxLines - 1] = `${last}...`;
    }

    return lines;
}

function triggerDownload(url: string, filename: string) {
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

async function downloadTicketImage() {
    if (downloading.value) return;
    downloading.value = true;

    try {
        const width = 960;
        const height = 580;
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            showFeedback('Browser tidak mendukung pembuatan gambar bukti tiket.', 'error');
            return;
        }

        const fontSans = '"Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif';

        // Outer background
        ctx.fillStyle = '#F1F5F9';
        ctx.fillRect(0, 0, width, height);

        // Card container
        const cardX = 36;
        const cardY = 32;
        const cardW = width - cardX * 2;
        const cardH = height - cardY * 2;
        ctx.save();
        drawRoundedRect(ctx, cardX, cardY, cardW, cardH, 20);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = '#CBD5E1';
        ctx.stroke();
        ctx.clip();

        // Top navy header
        const headerH = 112;
        ctx.fillStyle = '#173B70';
        ctx.fillRect(cardX, cardY, cardW, headerH);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = `700 28px ${fontSans}`;
        ctx.fillText(villageName.value, cardX + 40, cardY + 52);

        ctx.fillStyle = '#DBEAFE';
        ctx.font = `500 17px ${fontSans}`;
        ctx.fillText(villageArea.value, cardX + 40, cardY + 82);

        // Header right badge
        const badgeText = 'BUKTI NOMOR TIKET';
        ctx.font = `700 14px ${fontSans}`;
        const badgeW = ctx.measureText(badgeText).width + 32;
        drawRoundedRect(ctx, cardX + cardW - 40 - badgeW, cardY + 38, badgeW, 36, 18);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
        ctx.fill();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.32)';
        ctx.lineWidth = 1.5;
        ctx.stroke();
        ctx.fillStyle = '#FFFFFF';
        ctx.fillText(badgeText, cardX + cardW - 40 - badgeW + 16, cardY + 61);

        // Ticket number highlight box
        const boxX = cardX + 40;
        const boxY = cardY + headerH + 34;
        const boxW = cardW - 80;
        const boxH = 132;
        drawRoundedRect(ctx, boxX, boxY, boxW, boxH, 14);
        ctx.fillStyle = '#F8FAFC';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = '#CBD5E1';
        ctx.stroke();

        ctx.fillStyle = '#475569';
        ctx.font = `600 16px ${fontSans}`;
        ctx.fillText(props.serviceLabel, boxX + 28, boxY + 42);

        ctx.fillStyle = '#0F172A';
        ctx.font = `800 44px ${fontSans}`;
        ctx.fillText(props.ticketNumber, boxX + 28, boxY + 98);

        // Metadata columns
        let cursorY = boxY + boxH + 42;
        const colLeftX = boxX;
        const colRightX = boxX + 460;

        if (props.title) {
            ctx.fillStyle = '#64748B';
            ctx.font = `600 14px ${fontSans}`;
            ctx.fillText('KETERANGAN LAYANAN', colLeftX, cursorY);

            ctx.fillStyle = '#0F172A';
            ctx.font = `700 20px ${fontSans}`;
            const titleLines = wrapText(ctx, props.title, 420, 2);
            titleLines.forEach((line, idx) => {
                ctx.fillText(line, colLeftX, cursorY + 30 + idx * 26);
            });
        }

        if (props.statusLabel) {
            ctx.fillStyle = '#64748B';
            ctx.font = `600 14px ${fontSans}`;
            ctx.fillText('STATUS TERAKHIR', colRightX, cursorY);

            ctx.fillStyle = '#173B70';
            ctx.font = `700 20px ${fontSans}`;
            ctx.fillText(props.statusLabel, colRightX, cursorY + 30);
        }

        if (props.submittedAt) {
            const dateY = cursorY + (props.statusLabel ? 72 : 0);
            ctx.fillStyle = '#64748B';
            ctx.font = `600 14px ${fontSans}`;
            ctx.fillText('TANGGAL PENGAJUAN', colRightX, dateY);

            ctx.fillStyle = '#0F172A';
            ctx.font = `600 18px ${fontSans}`;
            ctx.fillText(props.submittedAt, colRightX, dateY + 28);
        }

        // Bottom instruction strip + QR code
        const footerY = cardY + cardH - 128;
        ctx.beginPath();
        ctx.moveTo(boxX, footerY);
        ctx.lineTo(boxX + boxW, footerY);
        ctx.strokeStyle = '#E2E8F0';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        const origin = typeof window !== 'undefined' ? window.location.origin : '';
        const cleanPath = props.trackPath.startsWith('/') ? props.trackPath : `/${props.trackPath}`;
        const trackUrl = `${origin}${cleanPath}?tiket=${encodeURIComponent(props.ticketNumber)}`;

        const qrSize = 98;
        const qrX = boxX + boxW - qrSize;
        const qrY = footerY + 14;
        const textMaxW = boxW - qrSize - 24;

        try {
            const qrCanvas = document.createElement('canvas');
            await QRCode.toCanvas(qrCanvas, trackUrl, {
                width: qrSize,
                margin: 1,
                errorCorrectionLevel: 'M',
                color: { dark: '#0F172A', light: '#FFFFFF' },
            });
            ctx.drawImage(qrCanvas, qrX, qrY, qrSize, qrSize);
            ctx.strokeStyle = '#CBD5E1';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(qrX, qrY, qrSize, qrSize);
        } catch {
            // Skip QR drawing if canvas rendering fails
        }

        ctx.fillStyle = '#334155';
        ctx.font = `600 15px ${fontSans}`;
        ctx.fillText('Simpan gambar ini atau tunjukkan ke petugas kantor desa.', boxX, footerY + 34);

        ctx.fillStyle = '#1D4ED8';
        ctx.font = `600 14px ${fontSans}`;
        const urlLines = wrapText(ctx, `Pantau: ${trackUrl}`, textMaxW, 1);
        ctx.fillText(urlLines[0] || '', boxX, footerY + 62);

        ctx.fillStyle = '#64748B';
        ctx.font = `500 13px ${fontSans}`;
        ctx.fillText('Pindai kode QR di kanan untuk membuka pelacakan tiket.', boxX, footerY + 86);
        ctx.fillText('Catatan: bukti pencatatan nomor tiket, bukan surat resmi desa.', boxX, footerY + 106);

        ctx.restore();

        const safeFileCode = props.ticketNumber.replace(/[^A-Za-z0-9_-]/g, '');
        const filename = `bukti-tiket-${safeFileCode || 'desa'}.png`;

        if (canvas.toBlob) {
            await new Promise<void>((resolve) => {
                canvas.toBlob((blob) => {
                    if (!blob) {
                        const dataUrl = canvas.toDataURL('image/png');
                        triggerDownload(dataUrl, filename);
                    } else {
                        const blobUrl = URL.createObjectURL(blob);
                        triggerDownload(blobUrl, filename);
                        window.setTimeout(() => URL.revokeObjectURL(blobUrl), 1500);
                    }
                    resolve();
                }, 'image/png');
            });
        } else {
            triggerDownload(canvas.toDataURL('image/png'), filename);
        }

        showFeedback(`Gambar bukti ${filename} berhasil diunduh.`, 'success');
    } catch {
        showFeedback('Gagal membuat gambar bukti tiket. Silakan coba kembali.', 'error');
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <div class="space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                class="min-h-[44px] inline-flex items-center justify-center gap-2 rounded-lg border font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]"
                :class="[
                    compact ? 'px-3 text-xs' : 'px-4 text-sm',
                    copied
                        ? 'border-[#86EFAC] bg-[#F0FDF4] text-[#15803D]'
                        : 'border-[#CBD5E1] bg-white text-[#0F172A] hover:bg-[#F8FAFC]',
                ]"
                :aria-label="`Salin nomor tiket ${ticketNumber}`"
                @click="copyTicket"
            >
                <Check v-if="copied" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <Copy v-else class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ copied ? 'Tersalin' : 'Salin Tiket' }}</span>
            </button>

            <button
                type="button"
                :disabled="downloading"
                class="min-h-[44px] inline-flex items-center justify-center gap-2 rounded-lg bg-[#173B70] text-white font-semibold hover:bg-[#0F2A52] disabled:opacity-60 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1D4ED8]"
                :class="compact ? 'px-3 text-xs' : 'px-4 text-sm'"
                :aria-label="`Unduh bukti nomor tiket ${ticketNumber} dalam format gambar PNG`"
                @click="downloadTicketImage"
            >
                <Download class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ downloading ? 'Menyiapkan...' : 'Unduh Bukti (PNG)' }}</span>
            </button>
        </div>

        <p
            v-if="feedback"
            role="status"
            aria-live="polite"
            class="text-xs font-medium"
            :class="feedbackTone === 'error' ? 'text-[#B91C1C]' : 'text-[#15803D]'"
        >
            {{ feedback }}
        </p>
    </div>
</template>
