const MAX_PHOTO_DIMENSION = 1280;
const MAX_PHOTO_BYTES = 190 * 1024;
const JPEG_QUALITIES = [0.82, 0.72, 0.62, 0.52, 0.42, 0.34];

let watermarkLogoPromise;

/**
 * Logo sementara SanMal berbentuk SVG transparan agar tetap tajam pada berbagai ukuran foto.
 */
export function loadAttendanceWatermarkLogo() {
    if (!watermarkLogoPromise) {
        watermarkLogoPromise = new Promise((resolve) => {
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = () => resolve(null);
            image.src = '/images/logo-sanmal.png';
        });
    }

    return watermarkLogoPromise;
}

/**
 * Membuat foto absensi dari seluruh frame kamera.
 * Modul ini menangani gambar saja; alur kamera dan upload tetap di attendance-camera.js.
 */
export async function createAttendancePhoto({ video, facingMode, watermarkSnapshot }) {
    const dimensions = getProportionalDimensions(video.videoWidth, video.videoHeight, MAX_PHOTO_DIMENSION);
    const canvas = document.createElement('canvas');
    canvas.width = dimensions.width;
    canvas.height = dimensions.height;

    const context = canvas.getContext('2d');
    if (!context) throw new Error('canvas-context-unavailable');

    if (facingMode === 'user') {
        context.translate(canvas.width, 0);
        context.scale(-1, 1);
    }
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    context.setTransform(1, 0, 0, 1, 0, 0);

    // Gunakan snapshot yang sama persis dengan preview watermark saat shutter ditekan.
    const details = {
        ...watermarkSnapshot,
        timestamp: formatCaptureTimestamp(watermarkSnapshot.timestamp, watermarkSnapshot.timezone),
    };

    drawAttendanceWatermark(context, canvas.width, canvas.height, details, await loadAttendanceWatermarkLogo());

    const blob = await compressJpeg(canvas);
    return { blob, capturedAt: watermarkSnapshot.timestamp.toISOString() };
}

/** Resize hanya berdasarkan sisi terpanjang agar rasio sumber tidak berubah. */
function getProportionalDimensions(sourceWidth, sourceHeight, maxDimension) {
    if (!sourceWidth || !sourceHeight) throw new Error('photo-source-dimensions-invalid');

    const scale = Math.min(1, maxDimension / Math.max(sourceWidth, sourceHeight));
    return {
        width: Math.max(1, Math.round(sourceWidth * scale)),
        height: Math.max(1, Math.round(sourceHeight * scale)),
    };
}

function formatCaptureTimestamp(date, timezone = 'Asia/Makassar') {
    return {
        time: new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
            timeZone: timezone,
        }).format(date),
        date: new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: timezone,
        }).format(date),
        weekday: new Intl.DateTimeFormat('id-ID', { weekday: 'long', timeZone: timezone }).format(date),
    };
}

/**
 * Watermark transparan, compact, dan menempel di kiri bawah.
 * Preview dan foto final memakai fungsi renderer yang sama.
 */
/**
 * WATERMARK LAYOUT GUIDE
 *
 * Renderer ini dipakai bersama oleh preview kamera dan foto hasil capture.
 * Semua ukuran dihitung relatif terhadap lebar/tinggi foto agar layout mengikuti orientasi.
 *
 * Pengaturan yang paling sering perlu disesuaikan:
 * - marginX / bottom: jarak watermark dari tepi kiri dan bawah.
 * - watermarkWidth: batas lebar keseluruhan area watermark.
 * - timeSize: ukuran jam utama (font DIN Condensed jika tersedia).
 * - dateSize: ukuran tanggal dan hari.
 * - rowGap: jarak blok jam/tanggal/hari ke nama pegawai.
 * - getDateTimeBlockLayout(): jam + tanggal + hari adalah SATU blok. Tinggi blok dan posisi
 *   tiap kolom di dalamnya dihitung di fungsi itu (lineGap = jarak tanggal ke hari).
 * - separatorGap: jarak nama dan event dari titik separator (kedua sisi sama).
 * - addressWidth: lebar maksimum alamat; teks akan wrap ke baris berikutnya.
 * - addressFooterGap: jarak alamat ke footer logo/nama perusahaan.
 * Ubah faktor proporsi di deklarasi variabel terkait, bukan koordinat gambar satu per satu.
 */
export function drawAttendanceWatermark(context, width, height, details, logo = null) {
    const marginX = Math.round(width * 0.03);
    const watermarkWidth = Math.round(width * 0.72);
    const bottom = Math.max(8, Math.round(height * 0.025));
    // Logo ditempatkan pada footer agar tidak bersaing dengan informasi waktu.
    const footerLogoWidth = Math.max(32, Math.round(Math.min(width, height) * 0.16));
    const footerLogoHeight = logo ? footerLogoWidth * (logo.height / logo.width) : footerLogoWidth * 0.40;
    const footerFontSize = Math.max(8, Math.round(Math.max(width, height) * 0.014));
    const footerGap = Math.max(4, Math.round(width * 0.008));
    const gap = Math.max(5, Math.round(width * 0.012));

    // TUNING WATERMARK — ukuran tipografi:
    // - timeSize mengatur ukuran jam utama. Naikkan/turunkan faktor 0.064 untuk mengubahnya.
    // - dateSize, nameSize, addressSize, dan footerFontSize mengatur teks pendamping.
    // - Jam memakai DIN Condensed jika font tersedia pada perangkat; fallback dipakai jika tidak.
    const timeSize = Math.max(19, Math.round(width * 0.064));
    const dateSize = Math.max(13, Math.round(width * 0.021));
    // Gunakan sisi terpanjang agar ukuran teks alamat konsisten pada foto portrait dan landscape.
    const addressSize = Math.max(11, Math.round(Math.max(width, height) * 0.018));
    // Nama dan event selalu sedikit lebih besar dari alamat di semua orientasi.
    const nameSize = Math.max(12, Math.round(addressSize * 1.15));
    const lineHeight = Math.ceil(addressSize * 1.18);
    const rightEdge = Math.min(width - marginX, marginX + watermarkWidth);
    const textWidth = rightEdge - marginX;
    const addressWidth = Math.min(Math.round(width * 0.60), width - marginX * 2);
    const textX = marginX;
    const shadow = 'rgba(0, 0, 0, 0.82)';

    const timestamp = details.timestamp instanceof Date
        ? formatCaptureTimestamp(details.timestamp, details.timezone)
        : details.timestamp;
    const time = typeof timestamp === 'string'
        ? timestamp.match(/\d{1,2}:\d{2}/)?.[0] || ''
        : timestamp?.time || '';
    const capturedDate = new Date();
    const dateParts = typeof timestamp === 'object' && timestamp?.date
        ? timestamp.date
        : new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: details.timezone || 'Asia/Makassar',
        }).format(capturedDate);
    const weekday = typeof timestamp === 'object' && timestamp?.weekday
        ? timestamp.weekday
        : new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            timeZone: details.timezone || 'Asia/Makassar',
        }).format(capturedDate);
    const timezoneLabel = {
        'Asia/Jakarta': 'WIB',
        'Asia/Makassar': 'WITA',
        'Asia/Jayapura': 'WIT',
    }[details.timezone] || '';

    context.save();
    context.textBaseline = 'alphabetic';
    context.lineJoin = 'round';
    context.shadowColor = shadow;
    context.shadowBlur = Math.max(2, width * 0.0025);
    context.shadowOffsetX = 1;
    context.shadowOffsetY = 1;

    // Hitung baris alamat lebih dahulu, lalu susun seluruh watermark dari batas bawah ke atas.
    context.font = '500 ' + addressSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    const address = String(details.address || 'Alamat belum tersedia');
    const addressLines = wrapText(context, address, addressWidth).slice(0, 3);
    if (addressLines.length === 3) {
        addressLines[2] = addressLines[2].replace(/[.,;:]?$/, '…');
    }

    const footerRowHeight = Math.max(footerLogoHeight, footerFontSize);
    const footerTop = height - bottom - footerRowHeight;
    const footerBaseline = footerTop + (footerRowHeight - footerFontSize) / 1.2 + footerFontSize * 0.8;
    const addressFooterGap = Math.max(4, Math.round(addressSize * 0.45));
    const addressFirstBaseline = footerTop - addressFooterGap - (addressLines.length - 1) * lineHeight;
    const addressTopBaselineGap = Math.max(4, Math.round(addressSize * 0.4));
    const nameBaseline = addressFirstBaseline - addressTopBaselineGap - addressSize;

    // TUNING WATERMARK:
    // - rowGap mengatur jarak vertikal antara blok jam/tanggal/hari dan nama pegawai.
    //   Naikkan nilainya jika blok waktu masih terlalu dekat dengan nama.
    const rowGap = Math.max(9, Math.round(nameSize * 0.75));

    // Jam + tanggal + hari diperlakukan sebagai SATU blok. Tinggi blok dihitung sekali,
    // lalu seluruh isinya digambar relatif terhadap sisi atas blok. Dengan begitu,
    // perubahan ukuran font atau jarak internal tidak menggeser blok terhadap elemen lain.
    const dateTimeLayout = getDateTimeBlockLayout({ timeSize, dateSize });
    const dateTimeTop = nameBaseline - nameSize - rowGap - dateTimeLayout.height;

    const brandYellow = getComputedStyle(document.documentElement)
        .getPropertyValue('--color-sanmal-brand-yellow')
        .trim();

    if (!brandYellow) throw new Error('attendance-watermark-brand-color-unavailable');

    drawDateTimeBlock(context, {
        x: textX,
        top: dateTimeTop,
        maxRight: rightEdge,
        layout: dateTimeLayout,
        width,
        gap,
        time,
        timezoneLabel,
        date: dateParts,
        weekday,
        timeSize,
        dateSize,
        brandYellow,
    });

    context.font = '600 ' + nameSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    context.fillStyle = '#ffffff';

    const name = String(details.name || 'Pegawai SanMal');
    const event = String(details.eventLabel || 'Absensi');

    const nameMaxWidth = Math.min(textWidth * 0.62, textWidth);
    context.fillText(name, marginX, nameBaseline, nameMaxWidth);
    const nameWidth = Math.min(context.measureText(name).width, nameMaxWidth);

    // Atur jarak nama dan event dari separator di sini.
    const separatorGap = gap * 0.85;
    const separatorX = marginX + nameWidth + separatorGap;

    context.beginPath();
    context.arc(
        separatorX,
        nameBaseline - nameSize * 0.32,
        Math.max(1.8, nameSize * 0.09),
        0,
        Math.PI * 2
    );
    context.fill();

    context.fillText(
        event,
        separatorX + separatorGap,
        nameBaseline,
        Math.max(0, rightEdge - separatorX - separatorGap)
    );

    // Gambar alamat di antara identitas pegawai dan footer agar watermark dan foto final sama.
    context.font = '500 ' + addressSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    context.fillStyle = '#ffffff';
    addressLines.forEach((line, index) => {
        context.fillText(line, textX, addressFirstBaseline + index * lineHeight, addressWidth);
    });

    // Footer rapat di bawah alamat: logo kecil sebagai penanda, diikuti nama perusahaan.
    if (logo) {
        const logoY = footerTop + (footerRowHeight - footerLogoHeight) / 2;
        context.save();
        context.globalAlpha = 0.82;
        context.shadowBlur = 0;
        context.drawImage(logo, marginX, logoY, footerLogoWidth, footerLogoHeight);
        context.restore();
    }

    context.save();
    context.shadowBlur = 0;
    context.globalAlpha = 0.88;
    context.fillStyle = '#ffffff';
    context.font = '550 ' + footerFontSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    const footerTextX = marginX + (logo ? footerLogoWidth + footerGap : 0);
    context.fillText('PT SanMal Calibration', footerTextX, footerBaseline, Math.max(0, rightEdge - footerTextX));
    context.restore();

    context.restore();
}

/**
 * Layout blok waktu: [ jam | tanggal ]
 *                         [ hari    ]
 *
 * Mengembalikan tinggi total blok dan offset vertikal tiap kolom (relatif ke sisi atas blok).
 * Kolom yang lebih pendek di-center di dalam blok, jadi jam dan kolom tanggal/hari
 * selalu sejajar walau ukuran font atau lineGap diubah.
 */
function getDateTimeBlockLayout({ timeSize, dateSize }) {
    // Jarak antara baris tanggal dan baris hari.
    const lineGap = Math.max(10, Math.round(dateSize * 1.6));
    const dateColumnHeight = dateSize * 2 + lineGap;
    const height = Math.max(timeSize, dateColumnHeight);
    const dateLift = Math.max(2, Math.round(dateSize * 0.25));

    return {
        lineGap,
        height,
        timeTop: (height - timeSize) / 2,
        dateTop: (height - dateColumnHeight) / 2 - dateLift,
    };
}

/**
 * Menggambar blok waktu dengan sisi atas di `top`. Tidak mengubah state canvas pemanggil.
 * Divider kuning setinggi blok penuh, sehingga ikut menyesuaikan otomatis.
 */
function drawDateTimeBlock(context, {
    x,
    top,
    maxRight,
    layout,
    width,
    gap,
    time,
    timezoneLabel,
    date,
    weekday,
    timeSize,
    dateSize,
    brandYellow,
}) {
    const shadowBlur = Math.max(2, width * 0.0025);

    context.save();

    // Jam. DIN Condensed memberi angka yang lebih tinggi dan ramping untuk penanda waktu.
    // Agar konsisten di semua perangkat, sediakan font DIN berlisensi sebagai webfont bila diperlukan.
    context.fillStyle = '#ffffff';
    context.shadowBlur = shadowBlur;
    context.font = '800 ' + timeSize + 'px "DIN Condensed", DIN, "Bahnschrift", "Roboto Condensed", "Arial Narrow", sans-serif';
    const timeBaseline = top + layout.timeTop + timeSize;
    context.fillText(time, x, timeBaseline);
    const timeWidth = context.measureText(time).width;
    let clockGroupWidth = timeWidth;

    if (timezoneLabel) {
        const timezoneSize = Math.max(10, Math.round(timeSize * 0.27));
        const timezoneGap = Math.max(4, Math.round(timeSize * 0.14));
        const timezoneX = x + timeWidth + timezoneGap;

        context.font = '600 ' + timezoneSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
        context.globalAlpha = 0.9;
        context.fillText(timezoneLabel, timezoneX, timeBaseline);
        context.globalAlpha = 1;
        clockGroupWidth = timezoneX - x + context.measureText(timezoneLabel).width;
    }

    // Divider kuning setinggi seluruh blok.
    const dividerX = x + clockGroupWidth + gap * 0.7;
    context.shadowBlur = 0;
    context.fillStyle = brandYellow;
    context.fillRect(dividerX, top, Math.max(2, width * 0.003), layout.height);

    // Kolom tanggal (baris atas) dan hari (baris bawah).
    const dateX = dividerX + gap * 0.9;
    const dateMaxWidth = Math.max(0, maxRight - dateX);
    const dateBaseline = top + layout.dateTop + dateSize;

    context.shadowBlur = shadowBlur;
    context.fillStyle = '#ffffff';
    context.font = '600 ' + dateSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    context.fillText(date, dateX, dateBaseline, dateMaxWidth);
    context.font = '400 ' + dateSize + 'px "Roboto Condensed", "Arial Narrow", Roboto, sans-serif';
    context.fillText(weekday, dateX, dateBaseline + dateSize + layout.lineGap, dateMaxWidth);

    context.restore();
}

function wrapText(context, text, maxWidth) {
    const words = String(text || '').split(/\s+/);
    const lines = [];
    let line = '';

    for (const word of words) {
        const candidate = line ? line + ' ' + word : word;
        if (line && context.measureText(candidate).width > maxWidth) {
            lines.push(line);
            line = word;
        } else {
            line = candidate;
        }
    }

    if (line) lines.push(line);
    return lines.length ? lines : [''];
}

/** Encode sekali per ukuran; turunkan resolusi sebelum mencoba kualitas berulang. */
async function compressJpeg(sourceCanvas) {
    let canvas = sourceCanvas;

    for (let attempt = 0; attempt < 4; attempt += 1) {
        const quality = attempt === 0 ? 0.68 : attempt === 1 ? 0.58 : attempt === 2 ? 0.48 : 0.38;
        const blob = await canvasToJpeg(canvas, quality);

        if (!blob) throw new Error('photo-encode-failed');
        if (blob.size <= MAX_PHOTO_BYTES) return blob;

        if (attempt === 3) break;

        const scale = Math.min(0.82, Math.sqrt(MAX_PHOTO_BYTES / blob.size) * 0.92);
        const targetMaxDimension = Math.max(
            320,
            Math.round(Math.max(canvas.width, canvas.height) * scale),
        );
        const dimensions = getProportionalDimensions(
            canvas.width,
            canvas.height,
            targetMaxDimension,
        );
        if (dimensions.width >= canvas.width && dimensions.height >= canvas.height) break;

        const smallerCanvas = document.createElement('canvas');
        smallerCanvas.width = dimensions.width;
        smallerCanvas.height = dimensions.height;

        const context = smallerCanvas.getContext('2d');
        if (!context) throw new Error('canvas-context-unavailable');
        context.drawImage(canvas, 0, 0, dimensions.width, dimensions.height);
        canvas = smallerCanvas;
    }

    const finalBlob = await canvasToJpeg(canvas, 0.3);
    if (!finalBlob) throw new Error('photo-encode-failed');
    if (finalBlob.size > MAX_PHOTO_BYTES) throw new Error('photo-size-limit-exceeded');

    return finalBlob;
}

function canvasToJpeg(canvas, quality) {
    return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
}
