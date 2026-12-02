# Instruksi untuk Hermes: Koreksi Absensi Pegawai

- **Bagian 1**: tombol "Ajukan koreksi absensi" di modal detail Riwayat Absensi (form terisi otomatis).
- **Bagian 2** (di bagian akhir dokumen): perbaikan abort 422, validasi urutan sesi, batas lampiran, notifikasi, catatan penolakan, teks modal.

Kerjakan Bagian 1 sampai selesai dan hijau, baru Bagian 2.

Repo: `muammarr12/pt-sanmal` (Laravel + Blade + Alpine.js + Flux + komponen `x-ui.*`).
Bahasa teks UI: Indonesia, selalu dibungkus `__()`.

---

## 0. Aturan kerja (WAJIB dibaca dulu)

1. **Kamu tidak bisa melihat UI dengan baik. Jangan buka browser, jangan ambil screenshot, jangan menebak tampilan.** Semua verifikasi dilakukan lewat perintah di bagian "Verifikasi" tiap tahap.
2. Kerjakan **berurutan, tahap 1 sampai 6**. Setelah tiap tahap jalankan perintah verifikasinya. Jika gagal, perbaiki maksimal 2 kali. Jika masih gagal, **BERHENTI dan laporkan** pesan error lengkap + file + baris. Jangan improvisasi.
3. Ubah **hanya** file yang tercantum di bagian 2. Jangan refactor, jangan rapikan kode lain, jangan ganti nama apa pun.
4. **Jangan ubah (untuk Bagian 1)**: `AttendanceCorrectionController::store()`, `::cancel()`, `routes/web.php`, model, enum, controller/view admin, migrasi. (Bagian 2 secara eksplisit mengubah `store()`, `cancel()`, dan beberapa file lain; ikuti daftar di Bagian 2 saat sampai di sana.)
5. Pakai **hanya** komponen dan class yang sudah ada di file yang disentuh (daftar di bagian 3). Jangan menambah library JS/CSS atau class Tailwind baru yang tidak ada di daftar.
6. Saat memakai "CARI teks → GANTI", teks CARI harus cocok persis dan hanya muncul sekali di file. Jika tidak cocok persis, berhenti dan laporkan.
7. Setelah semua selesai, jalankan `vendor/bin/pint --dirty` agar gaya kode rapi.

---

## 1. Tujuan dan perilaku

Di halaman **Riwayat Absensi** (`/riwayat-absensi`), klik "Lihat detail" pada sebuah event membuka modal. Tambahkan **footer di dasar modal** berisi tombol **"Ajukan koreksi absensi"**. Klik tombol itu membuka halaman `koreksi-absensi.create` dengan **event sudah terpilih**:

- Jenis event (Masuk/Pulang) dan event-nya diambil dari item riwayat. Pegawai **tidak** memilih dropdown lagi.
- Kolom "Waktu yang benar" **sudah terisi** dengan waktu efektif event itu (pegawai tinggal mengubahnya).
- Pegawai mengisi alasan dan lampiran seperti biasa. `store()` tidak berubah.

Aturan tampil tombol:

| Kondisi event | Tampilan footer modal |
|---|---|
| Jenis `clock_in` / `clock_out`, tidak ada pengajuan `pending` | Tombol **"Ajukan koreksi absensi"** |
| Jenis `clock_in` / `clock_out`, ada pengajuan `pending` untuk event itu | Teks info "Sudah ada pengajuan koreksi ... menunggu keputusan admin", **tanpa tombol** |
| Jenis `overtime_start` | Footer **tidak tampil sama sekali** |
| Event `clock_in` yang merupakan sesi terbuka (belum Clock Out) dan tidak ada pengajuan "lupa pulang" pending | Tombol tambahan **"Lupa absen pulang"** (membuka form mode lupa Clock Out) |

Keputusan desain (sudah final, jangan diubah):
- Tautan tidak valid (event milik orang lain, jenis `overtime_start`, sesi bukan sesi terbuka) → **404**.
- Akses langsung ke `/koreksi-absensi/buat` tanpa parameter → form lama tetap tampil **tanpa perubahan** (kompatibilitas).

---

## 2. File yang diubah

| # | File | Perubahan |
|---|---|---|
| 1 | `app/Http/Controllers/AttendanceHistoryController.php` | Kirim 3 variabel tambahan ke view |
| 2 | `resources/views/pages/employee/riwayat-absensi/index.blade.php` | Tambah key payload + footer modal |
| 3 | `app/Http/Controllers/AttendanceCorrectionController.php` | Ganti method `create()` saja |
| 4 | `resources/views/pages/employee/koreksi-absensi/create.blade.php` | Ganti seluruh isi file |
| 5 | `tests/Feature/AttendanceCorrectionPrefillTest.php` | File baru |

---

## 3. Referensi UI yang boleh dipakai

Komponen (sudah dipakai di file terkait): `x-layouts::app`, `x-ui.page`, `x-ui.page-header`, `x-ui.card`, `x-ui.button` (props: `href`, `variant` = `primary` | `outline` | `ghost`, `icon`, `size`, `type`), `x-ui.input`, `x-ui.select`, `x-ui.textarea`, `flux:callout`, `flux:text`, `flux:select.option`.

Class warna/ukuran yang sudah ada di Blade proyek: `bg-sanmal-surface-secondary`, `bg-sanmal-info-surface`, `text-[var(--sanmal-info-text)]`, `text-sanmal-text-primary`, `text-sanmal-text-secondary`, `text-sanmal-text-muted`, `border-sanmal-border`, `rounded-[var(--sanmal-dialect-radius)]`, `sanmal-numeric`, serta utilitas Tailwind standar (`flex`, `gap-2`, `px-4`, `py-3`, `sm:flex-row`, `w-full`, `sm:w-auto`, `justify-center`, dll).

Pola yang sudah ada dan **harus ditiru**: tombol Alpine dengan href dinamis di modal foto:
`<x-ui.button href="#" x-show="..." x-bind:href="..." variant="primary" icon="arrow-down-tray">`.

---

## Tahap 1: Backend riwayat, `AttendanceHistoryController.php`

**1a. Tambah 3 `use` di bagian atas file** (urutan alfabet tidak masalah, Pint akan merapikan):

```php
use App\Enums\AttendanceCorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Queries\Attendance\AttendanceSessionQuery;
```

**1b. Di method `index()`**, CARI baris persis ini:

```php
        return view('pages::employee.riwayat-absensi.index', [
```

Tepat **SEBELUM** baris itu, sisipkan:

```php
        $pendingCorrections = AttendanceCorrection::query()
            ->where('employee_id', $employee->id)
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->get(['attendance_record_id', 'session_anchor_id']);

        // Event yang sudah punya pengajuan koreksi menunggu (koreksi waktu event).
        $pendingRecordIds = $pendingCorrections
            ->pluck('attendance_record_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        // Sesi yang sudah punya pengajuan "lupa Clock Out" menunggu.
        $pendingForgotSessionIds = $pendingCorrections
            ->whereNull('attendance_record_id')
            ->pluck('session_anchor_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $openSessionId = app(AttendanceSessionQuery::class)->openSession($employee)?->id;
```

**1c.** Di array view, CARI baris persis:

```php
            'summary' => $summary,
```

Tepat **SETELAH** baris itu tambahkan:

```php
            'pendingRecordIds' => $pendingRecordIds,
            'pendingForgotSessionIds' => $pendingForgotSessionIds,
            'openSessionId' => $openSessionId,
```

**Verifikasi tahap 1:** `php -l app/Http/Controllers/AttendanceHistoryController.php` harus "No syntax errors".

---

## Tahap 2: Modal riwayat, `riwayat-absensi/index.blade.php`

**2a. Hitung `$canRequestCorrection`.** CARI baris persis (muncul sekali, di dalam `@php` per event):

```php
                                        $eventPayload = [
```

Tepat **SEBELUM** baris itu sisipkan:

```php
                                        $canRequestCorrection = in_array($record->type, [\App\Enums\AttendanceType::ClockIn, \App\Enums\AttendanceType::ClockOut], true);
```

**2b. Tambah key payload.** CARI baris persis:

```php
                                            'hasCorrection' => $record->approvedCorrection !== null,
```

Tepat **SETELAH** baris itu sisipkan:

```php
                                            'correctionUrl' => $canRequestCorrection ? route('koreksi-absensi.create', ['record' => $record->id]) : null,
                                            'hasPendingCorrection' => in_array($record->id, $pendingRecordIds, true),
                                            'forgotClockOutUrl' => ($record->type === \App\Enums\AttendanceType::ClockIn
                                                && $record->id === $openSessionId
                                                && ! in_array($record->id, $pendingForgotSessionIds, true))
                                                ? route('koreksi-absensi.create', ['session' => $record->id])
                                                : null,
```

**2c. Footer modal.** CARI blok persis ini (ujung bagian "Catatan" di modal detail):

```blade
                        <p class="whitespace-pre-line break-words text-sm text-sanmal-text-secondary" x-text="selectedEvent?.notes"></p>
                    </section>
                </div>
```

GANTI dengan (tiga baris di atas tetap, lalu footer baru ditambahkan **setelah** `</div>` penutup area scroll):

```blade
                        <p class="whitespace-pre-line break-words text-sm text-sanmal-text-secondary" x-text="selectedEvent?.notes"></p>
                    </section>
                </div>

                <footer
                    x-show="selectedEvent?.correctionUrl"
                    x-cloak
                    data-testid="event-correction-footer"
                    class="shrink-0 border-t border-sanmal-border px-4 py-3 sm:px-5"
                >
                    <p
                        x-show="selectedEvent?.hasPendingCorrection"
                        class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-info-surface px-3 py-2 text-sm text-[var(--sanmal-info-text)]"
                    >
                        {{ __('Sudah ada pengajuan koreksi untuk event ini yang menunggu keputusan admin. Pantau statusnya di menu Permohonan.') }}
                    </p>
                    <div
                        x-show="!selectedEvent?.hasPendingCorrection"
                        class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                    >
                        <x-ui.button
                            href="#"
                            x-show="selectedEvent?.forgotClockOutUrl"
                            x-bind:href="selectedEvent?.forgotClockOutUrl"
                            variant="outline"
                            class="w-full justify-center sm:w-auto"
                        >
                            {{ __('Lupa absen pulang') }}
                        </x-ui.button>
                        <x-ui.button
                            href="#"
                            x-bind:href="selectedEvent?.correctionUrl"
                            variant="primary"
                            icon="pencil-square"
                            class="w-full justify-center sm:w-auto"
                        >
                            {{ __('Ajukan koreksi absensi') }}
                        </x-ui.button>
                    </div>
                </footer>
```

Struktur modal setelah perubahan (header dan area scroll **tidak diubah**):

```
┌ Detail absensi ──────────────── ✕ ┐  <header> (lama)
│ [Waktu] [Lokasi] [Bukti] [Klien]   │  <div overflow-y-auto> (lama, scroll)
├────────────────────────────────────┤
│        [Lupa absen pulang] [Ajukan koreksi absensi] │  <footer> BARU, menempel di dasar
└────────────────────────────────────┘
```

Footer berada di dalam `<section class="flex ... flex-col ...">` yang sama, setelah area scroll, sehingga selalu terlihat. Di layar kecil tombol bertumpuk penuh lebar (tombol utama di bawah); di `sm` ke atas sejajar rata kanan.

**Verifikasi tahap 2:**
```
php artisan view:clear && php artisan view:cache
```
Harus selesai tanpa error. Jika error Blade, periksa tanda kurung/`@php` pada 2a dan 2b.

---

## Tahap 3: Controller form, `AttendanceCorrectionController.php`

Ganti **seluruh method `create()`** (hanya method itu) dengan:

```php
    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $records = $employee->attendanceRecords()
            ->whereIn('type', [AttendanceType::ClockIn, AttendanceType::ClockOut])
            ->latest('recorded_at')
            ->limit(30)
            ->get();

        $openSession = app(AttendanceSessionQuery::class)->openSession($employee);

        $selectedRecord = null;
        $forgotSession = null;

        if ($request->filled('record')) {
            // Mode koreksi waktu event: event harus milik pegawai ini dan berjenis Clock In/Out.
            $selectedRecord = $employee->attendanceRecords()
                ->whereKey((int) $request->query('record'))
                ->whereIn('type', [AttendanceType::ClockIn, AttendanceType::ClockOut])
                ->firstOrFail();
        } elseif ($request->filled('session')) {
            // Mode lupa Clock Out: hanya untuk sesi yang saat ini masih terbuka.
            abort_unless($openSession !== null && $openSession->id === (int) $request->query('session'), 404);
            $forgotSession = $openSession;
        }

        return view('pages::employee.koreksi-absensi.create', compact('records', 'openSession', 'selectedRecord', 'forgotSession'));
    }
```

Tidak perlu menambah `use` baru (semua sudah diimpor di file itu).

**Verifikasi tahap 3:** `php -l app/Http/Controllers/AttendanceCorrectionController.php`.

---

## Tahap 4: View form, ganti seluruh `koreksi-absensi/create.blade.php`

Timpa **seluruh isi** file dengan:

```blade
<x-layouts::app :title="__('Ajukan Koreksi Absensi')">
    @php
        $isRecordMode = $selectedRecord !== null;
        $isForgotMode = ! $isRecordMode && $forgotSession !== null;
        $isContextual = $isRecordMode || $isForgotMode;
        $backUrl = $isContextual ? route('riwayat-absensi.index') : route('permohonan.index');
        $prefillLocal = $selectedRecord?->effectiveRecordedAtLocal()->format('Y-m-d\TH:i');
    @endphp

    <x-ui.page max-width="2xl" gap="5">
        <x-ui.page-header
            :title="__('Ajukan Koreksi Absensi')"
            :description="$isContextual
                ? __('Periksa event di bawah, lalu isi waktu yang benar dan alasan koreksi.')
                : __('Pilih event yang ingin dikoreksi. Untuk Clock Out yang terlupa, pilih sesi Clock In yang masih terbuka.')"
        >
            <x-ui.button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" size="sm">{{ $isContextual ? __('Kembali ke riwayat') : __('Kembali') }}</x-ui.button>
        </x-ui.page-header>

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('Permohonan belum dapat dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
            </flux:callout>
        @endif

        <x-ui.card padding="p-4 sm:p-6">
            <form method="POST" action="{{ route('koreksi-absensi.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                @if ($isRecordMode)
                    {{-- MODE 1: koreksi waktu event dari Riwayat Absensi. --}}
                    <input type="hidden" name="requested_type" value="{{ $selectedRecord->type->value }}">
                    <input type="hidden" name="attendance_record_id" value="{{ $selectedRecord->id }}">

                    <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                        <p class="text-xs text-sanmal-text-muted">{{ __('Event yang dikoreksi') }}</p>
                        <p class="mt-1 font-medium text-sanmal-text-primary">
                            {{ $selectedRecord->type->label() }} · {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('d M Y') }}
                        </p>
                        <p class="mt-1 sanmal-numeric text-sanmal-text-secondary">
                            {{ __('Waktu saat ini') }}: {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('H:i') }}
                        </p>
                        @if ($selectedRecord->approvedCorrection)
                            <p class="mt-1 text-xs text-sanmal-text-muted">
                                {{ __('Waktu awal tercatat') }}: {{ $selectedRecord->recordedAtLocal()->translatedFormat('H:i') }}
                            </p>
                        @endif
                    </div>
                @elseif ($isForgotMode)
                    {{-- MODE 2: lupa Clock Out untuk sesi yang masih terbuka. --}}
                    <input type="hidden" name="requested_type" value="clock_out">
                    <input type="hidden" name="session_anchor_id" value="{{ $forgotSession->id }}">

                    <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                        <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen pulang (Clock Out)') }}</p>
                        <p class="mt-1 font-medium text-sanmal-text-primary">
                            {{ __('Sesi masuk') }}: {{ $forgotSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                        </p>
                        <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam pulang yang sebenarnya di bawah.') }}</p>
                    </div>
                @else
                    {{-- MODE LAMA (akses langsung tanpa parameter): tidak diubah. --}}
                    <x-ui.select name="requested_type" :label="__('Jenis event')" required>
                        <flux:select.option value="clock_in" :selected="old('requested_type') === 'clock_in'">Clock In</flux:select.option>
                        <flux:select.option value="clock_out" :selected="old('requested_type', 'clock_out') === 'clock_out'">Clock Out</flux:select.option>
                    </x-ui.select>

                    <x-ui.select
                        name="attendance_record_id"
                        :label="__('Event absensi yang sudah tercatat (opsional)')"
                    >
                        <flux:select.option value="">{{ __('Kosongkan untuk Clock Out yang terlupa') }}</flux:select.option>
                        @foreach ($records as $record)
                            <flux:select.option value="{{ $record->id }}" :selected="(string) old('attendance_record_id') === (string) $record->id">
                                #{{ $record->id }} · {{ $record->type->value === 'clock_in' ? 'Clock In' : 'Clock Out' }} · {{ $record->recordedAtLocal()->format('d/m/Y H:i') }}
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>

                    @if ($openSession)
                        <input type="hidden" name="session_anchor_id" value="{{ $openSession->id }}">
                        <flux:callout variant="info">
                            {{ __('Sesi terbuka: Clock In #') }}{{ $openSession->id }} · {{ $openSession->recordedAtLocal()->format('d/m/Y H:i') }}. {{ __('Untuk lupa Clock Out, kosongkan event di atas dan pilih Clock Out.') }}
                        </flux:callout>
                    @else
                        <flux:text class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Tidak ada sesi terbuka untuk pengajuan Clock Out yang terlupa.') }}</flux:text>
                    @endif
                @endif

                <x-ui.input
                    name="requested_recorded_at_local"
                    :label="$isForgotMode ? __('Waktu pulang yang benar (waktu lokal sesi)') : __('Waktu yang benar (waktu lokal sesi)')"
                    type="datetime-local"
                    :value="old('requested_recorded_at_local', $prefillLocal)"
                    required
                />

                <x-ui.textarea
                    name="reason"
                    :label="__('Alasan')"
                    rows="4"
                    required
                    maxlength="2000"
                >{{ old('reason') }}</x-ui.textarea>

                <x-ui.input
                    name="attachment"
                    :label="__('Lampiran (opsional)')"
                    :description="__('JPG, PNG, atau PDF maksimal 1 MB.')"
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                />

                <div class="flex justify-end gap-2 border-t border-sanmal-border pt-4">
                    <x-ui.button href="{{ $backUrl }}" variant="ghost">{{ __('Batal') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary">{{ __('Kirim koreksi') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
```

Susunan form di Mode 1 dan 2 (dari atas ke bawah): header halaman → (callout error jika ada) → kartu abu-abu ringkasan event → input waktu → alasan → lampiran → tombol Batal/Kirim koreksi. **Tidak ada dropdown** di mode 1 dan 2.

Catatan teknis (jangan diubah):
- Input `requested_recorded_at_local` memakai format `Y-m-d\TH:i` (huruf `T` literal). Pastikan backslash tetap ada.
- Mode 1 sengaja **tidak** mengirim `session_anchor_id` (server menurunkannya dari event).
- Mode 2 sengaja **tidak** mengirim `attendance_record_id` (server menganggap kosong = lupa Clock Out).

**Verifikasi tahap 4:** `php artisan view:clear && php artisan view:cache` harus bersih.

---

## Tahap 5: Test, file baru `tests/Feature/AttendanceCorrectionPrefillTest.php`

1. **Baca dulu** `tests/Feature/AttendanceCorrectionWorkflowTest.php`. Tiru **persis** gaya (Pest atau PHPUnit), cara membuat user/pegawai, factory, dan cara membuat Clock In / Clock Out / sesi terbuka. Jangan mengarang factory baru.
2. Buat test (semua login sebagai pegawai aktif):

| # | Skenario | Ekspektasi |
|---|---|---|
| T1 | GET `route('koreksi-absensi.create', ['record' => <id Clock In milik sendiri>])` | 200; `assertSee('name="attendance_record_id" value="<id>"', false)`; `assertSee('name="requested_type" value="clock_in"', false)`; `assertSee('data-testid="correction-target"', false)`; `assertDontSee('Kosongkan untuk Clock Out yang terlupa')` |
| T2 | GET dengan `record` = event milik **pegawai lain** | 404 |
| T3 | GET dengan `record` = event berjenis `overtime_start` milik sendiri | 404 |
| T4 | GET `route('koreksi-absensi.create')` tanpa parameter | 200; `assertSee('Kosongkan untuk Clock Out yang terlupa')` (form lama utuh) |
| T5 | GET dengan `session` = id sesi terbuka milik sendiri | 200; `assertSee('name="requested_type" value="clock_out"', false)`; `assertSee('name="session_anchor_id" value="<id>"', false)`; `assertDontSee('name="attendance_record_id"', false)` |
| T6 | GET dengan `session` = id sesi yang sudah punya Clock Out | 404 |
| T7 | GET `route('riwayat-absensi.index')` setelah ada event Clock In: ambil semua `data-event="..."` dengan regex, base64-decode, `json_decode`; cek event Clock In: `correctionUrl` = `route('koreksi-absensi.create', ['record' => id])` dan `hasPendingCorrection` = false | lulus |
| T8 | Sama T7, tetapi buat dulu `AttendanceCorrection` berstatus `pending` untuk event itu | `hasPendingCorrection` = true |
| T9 | Sama T7 untuk event `overtime_start` | `correctionUrl` = null |
| T10 | GET riwayat | `assertSee('data-testid="event-correction-footer"', false)` |

Helper untuk T7 sampai T9 (sesuaikan ke gaya test; boleh closure atau private method):

```php
$decodePayloads = function (string $html): array {
    preg_match_all('/data-event="([^"]+)"/', $html, $matches);

    return array_map(
        fn (string $encoded): array => json_decode(base64_decode(html_entity_decode($encoded)), true),
        $matches[1],
    );
};
```

Catatan: tanggal event harus masuk rentang default riwayat (bulan berjalan). Buat event dengan waktu di bulan ini, sesuai tanggal sekarang di test.

**Verifikasi tahap 5:** `php artisan test --filter=AttendanceCorrectionPrefillTest` harus hijau.

---

## Tahap 6: Verifikasi akhir

Jalankan berurutan, semua harus lulus:

```
vendor/bin/pint --dirty
php artisan view:clear && php artisan view:cache
php artisan route:list --name=koreksi-absensi
php artisan test --filter=AttendanceCorrection
php artisan test
```

`route:list` harus tetap menampilkan `koreksi-absensi.create`, `.store`, `.cancel` (tidak boleh berubah). Test lama (`AttendanceCorrectionWorkflowTest`) harus tetap hijau tanpa diubah.

**Laporan akhir yang diminta dari Hermes** (singkat):
1. Daftar file yang diubah.
2. Hasil tiap perintah tahap 6 (lulus/gagal).
3. Hal yang tidak bisa diverifikasi tanpa melihat UI: sebutkan saja, jangan ditebak.

Pemeriksaan visual oleh manusia setelahnya (bukan tugas Hermes): buka `/riwayat-absensi` → klik "Lihat detail" pada event Masuk → footer tampil di dasar modal → klik "Ajukan koreksi absensi" → form menampilkan kartu event dan waktu terisi.

---

## Di luar cakupan Bagian 1 (jangan dikerjakan di Bagian 1)

- Semua perbaikan alur koreksi: dikerjakan di **Bagian 2**.
- Pintu masuk dari halaman Permohonan.


---
---

# BAGIAN 2: Perbaikan alur koreksi absensi

Enam perbaikan: (1) `abort(422)` diganti pesan di form, (2) validasi urutan sesi saat pengajuan, (3) batas lampiran dan kompresi foto, (4) notifikasi keputusan yang benar, (5) catatan penolakan wajib dan sampai ke pegawai, (6) teks modal riwayat yang salah.

## 2.0 Prasyarat dan aturan tambahan

1. **Bagian 1 harus sudah selesai** dan `php artisan test` hijau sebelum memulai. Kerjakan Bagian 2 sebagai perubahan terpisah (commit terpisah) agar mudah ditinjau.
2. Semua aturan di bagian 0 tetap berlaku, **kecuali aturan nomor 4**: di Bagian 2 kamu **boleh** mengubah `store()` dan `cancel()` di `AttendanceCorrectionController`, serta file lain yang tercantum di tabel 2.2. Tetap dilarang menyentuh `routes/web.php`, model, enum, migrasi.
3. Ini **perubahan perilaku yang disengaja**: kegagalan aturan bisnis sebelumnya menghasilkan HTTP 422 (halaman error). Sekarang menghasilkan redirect kembali ke form dengan pesan error (HTTP 302 + session errors). Karena itu **empat test lama harus diubah**, dan hanya empat itu (daftar di tahap 2.6). Test lain yang gagal berarti ada kesalahan, laporkan.
4. Teks UI baru ada di tabel 2.1. **Salin persis**, jangan ubah kata-katanya.

## 2.1 Keputusan final dan teks UI

| Topik | Keputusan |
|---|---|
| Kegagalan aturan bisnis | Kembali ke form dengan pesan di callout merah (callout sudah ada di form), input tetap terisi |
| Urutan sesi saat submit | Pakai kelas yang sama dengan admin: `AttendanceSessionTimeline` + cek tanggal lokal bentrok |
| Batas lampiran | **2 MB** (konstanta tunggal `ATTACHMENT_MAX_KB = 2048`), foto dikompres otomatis di browser |
| Catatan penolakan | **Wajib**, minimal 5 karakter, hanya saat menolak. Saat menyetujui tetap opsional |
| Notifikasi | Judul dan isi berbeda untuk: disetujui, ditolak, koreksi langsung admin, koreksi status harian |
| Koreksi langsung admin (`correctTimestamp`) | Teks notifikasi lama dipertahankan, `abort(422)` di sana **tidak diubah** |

Teks yang harus dipakai persis:

| Lokasi | Teks |
|---|---|
| Form pegawai, deskripsi lampiran | `JPG, PNG, atau PDF maksimal 2 MB. Foto besar dikompres otomatis.` |
| Form pegawai, setelah foto dikompres | `Foto dikompres otomatis agar sesuai batas ukuran.` |
| Form pegawai, file masih terlalu besar | `Ukuran file masih melebihi batas. Pilih file yang lebih kecil sebelum mengirim.` |
| Error ukuran lampiran dari server | `Ukuran lampiran maksimal 2 MB.` |
| Error unggah gagal dari server | `Lampiran gagal diunggah. Pastikan ukuran file tidak melebihi 2 MB.` |
| Form admin, label catatan | `Catatan (wajib jika menolak)` |
| Form admin, deskripsi catatan | `Catatan dikirim ke pegawai. Wajib diisi (minimal 5 karakter) saat menolak.` |
| Error catatan kosong saat menolak | `Catatan wajib diisi saat menolak koreksi absensi agar pegawai mengetahui alasannya.` |
| Error catatan terlalu pendek | `Catatan penolakan minimal 5 karakter.` |
| Modal riwayat (menggantikan teks lama) | `Waktu ini sudah disesuaikan melalui koreksi absensi yang disetujui. Waktu awal tetap tersimpan sebagai bukti.` |
| Pembatalan gagal (status sudah berubah) | `Hanya koreksi yang masih menunggu yang dapat dibatalkan. Muat ulang halaman untuk melihat status terbaru.` |

Isi notifikasi baru (pegawai):

| Kejadian | Judul | Isi |
|---|---|---|
| Admin menyetujui pengajuan | `Pengajuan koreksi absensi Anda disetujui` | `Pengajuan koreksi absensi Anda untuk 2026-12-02 (Masuk) disetujui. Waktu Masuk menjadi 07:55. Catatan admin: <catatan jika ada>` |
| Admin menolak pengajuan | `Pengajuan koreksi absensi Anda ditolak` | `Pengajuan koreksi absensi Anda untuk 2026-12-02 (Masuk) ditolak. Catatan admin: <catatan>` |
| Admin koreksi langsung / koreksi status harian | `Absensi Anda dikoreksi administrator` | **Sama seperti sekarang, tidak berubah** |

## 2.2 File yang diubah atau dibuat

| # | File | Perubahan |
|---|---|---|
| 1 | `app/Support/Attendance/ValidationFromAbort.php` | **File baru**, helper kecil |
| 2 | `app/Http/Controllers/AttendanceCorrectionController.php` | Ganti `store()`, `cancel()`, ubah `create()`, tambah konstanta |
| 3 | `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php` | Ganti `decide()` |
| 4 | `app/Notifications/AttendanceCorrectedNotification.php` | Ganti seluruh isi file |
| 5 | `app/Http/Controllers/AdminDailyAttendanceController.php` | **Satu baris** (flag `direct`) |
| 6 | `resources/views/pages/employee/koreksi-absensi/create.blade.php` | Dua edit kecil (kompresi + deskripsi lampiran) |
| 7 | `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php` | Satu edit (label catatan) |
| 8 | `resources/views/pages/employee/riwayat-absensi/index.blade.php` | Satu edit (teks modal) |
| 9 | `tests/Feature/AttendanceCorrectionWorkflowTest.php` | Ubah 4 test lama + tambah test baru (di file ini, bukan file baru, agar helper `correction*()` terpakai) |

---

## Tahap 2.A: Helper `ValidationFromAbort` (file baru)

Buat `app/Support/Attendance/ValidationFromAbort.php`:

```php
<?php

namespace App\Support\Attendance;

use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Mengubah abort(422, ...) dari aturan domain menjadi ValidationException
 * agar pengguna kembali ke form dengan pesan yang jelas, bukan halaman error.
 * Status selain 422 (403, 404, dst.) dilempar ulang tanpa perubahan.
 */
final class ValidationFromAbort
{
    public static function run(callable $callback, string $field): mixed
    {
        try {
            return $callback();
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 422) {
                throw $exception;
            }

            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }
    }
}
```

**Verifikasi:** `php -l app/Support/Attendance/ValidationFromAbort.php`.

---

## Tahap 2.B: `AttendanceCorrectionController.php`

**B1. Tambah dua `use`:**

```php
use App\Support\Attendance\AttendanceSessionTimeline;
use App\Support\Attendance\ValidationFromAbort;
```

**B2. Tambah konstanta** tepat setelah baris `class AttendanceCorrectionController extends Controller` dan tanda `{`:

```php
    public const ATTACHMENT_MAX_KB = 2048;

```

**B3. Di method `create()`**, CARI baris persis:

```php
        return view('pages::employee.koreksi-absensi.create', compact('records', 'openSession', 'selectedRecord', 'forgotSession'));
```

GANTI dengan:

```php
        return view('pages::employee.koreksi-absensi.create', [
            'records' => $records,
            'openSession' => $openSession,
            'selectedRecord' => $selectedRecord,
            'forgotSession' => $forgotSession,
            'attachmentMaxKb' => self::ATTACHMENT_MAX_KB,
        ]);
```

**B4. Ganti SELURUH method `store()`** dengan kode berikut. Perbedaan dari versi lama: semua `abort_if/abort_unless(... 422 ...)` menjadi `$this->fail(...)`; ada validasi urutan sesi; batas lampiran memakai konstanta. Bagian lain (kunci transaksi, pembuatan record, audit log, penghapusan lampiran saat gagal) **sama**.

```php
    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $maxMb = self::ATTACHMENT_MAX_KB / 1024;

        $data = $request->validate([
            'requested_type' => ['required', Rule::in([AttendanceType::ClockIn->value, AttendanceType::ClockOut->value])],
            'attendance_record_id' => ['nullable', 'integer', 'exists:attendance_records,id'],
            'session_anchor_id' => ['nullable', 'integer', 'exists:attendance_records,id'],
            'requested_recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.self::ATTACHMENT_MAX_KB],
        ], [
            'attachment.max' => 'Ukuran lampiran maksimal '.$maxMb.' MB.',
            'attachment.uploaded' => 'Lampiran gagal diunggah. Pastikan ukuran file tidak melebihi '.$maxMb.' MB.',
        ]);

        if (empty($data['attendance_record_id']) && ($data['requested_type'] !== AttendanceType::ClockOut->value || empty($data['session_anchor_id']))) {
            throw ValidationException::withMessages([
                'attendance_record_id' => 'Pilih event absensi yang ingin dikoreksi atau sesi Clock In yang lupa Clock Out.',
            ]);
        }

        $attachmentPath = $request->file('attachment')?->store('attendance-corrections', 'local');

        try {
            DB::transaction(function () use ($request, $employee, $data, $attachmentPath): void {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $record = null;
                if (! empty($data['attendance_record_id'])) {
                    $record = AttendanceRecord::query()
                        ->whereKey($data['attendance_record_id'])
                        ->where('employee_id', $employee->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($record->type->value !== $data['requested_type']) {
                        $this->fail('requested_type', 'Jenis event tidak sesuai dengan permohonan koreksi.');
                    }

                    $anchorId = $record->session_anchor_id ?? ($record->type === AttendanceType::ClockIn ? $record->id : null);
                    if ($anchorId === null) {
                        $this->fail('attendance_record_id', 'Event belum memiliki relasi sesi yang dapat diverifikasi.');
                    }
                } else {
                    $anchorId = (int) $data['session_anchor_id'];
                }

                $anchor = AttendanceRecord::query()
                    ->whereKey($anchorId)
                    ->where('employee_id', $employee->id)
                    ->where('type', AttendanceType::ClockIn)
                    ->whereColumn('session_anchor_id', 'id')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($record === null) {
                    if ($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists()) {
                        $this->fail('session_anchor_id', 'Sesi ini sudah memiliki Clock Out.');
                    }

                    if (app(AttendanceSessionQuery::class)->openSession($employee)?->id !== $anchor->id) {
                        $this->fail('session_anchor_id', 'Sesi ini tidak lagi menjadi sesi absensi yang terbuka.');
                    }
                }

                $requestedAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['requested_recorded_at_local'], $anchor->timezone);

                if ($requestedAt->isFuture()) {
                    $this->fail('requested_recorded_at_local', 'Waktu koreksi tidak boleh berada di masa depan.');
                }

                $this->assertTimelineIsValid($anchor, $data['requested_type'], $requestedAt);

                $pendingQuery = AttendanceCorrection::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', AttendanceCorrectionStatus::Pending);
                if ($record) {
                    $pendingQuery->where('attendance_record_id', $record->id);
                } else {
                    $pendingQuery->where('session_anchor_id', $anchor->id)->whereNull('attendance_record_id');
                }
                if ($pendingQuery->exists()) {
                    $this->fail('attendance_record_id', 'Masih ada permohonan koreksi yang menunggu untuk event atau sesi ini.');
                }

                $correction = AttendanceCorrection::create([
                    'employee_id' => $employee->id,
                    'attendance_record_id' => $record?->id,
                    'session_anchor_id' => $anchor->id,
                    'requested_type' => AttendanceType::from($data['requested_type']),
                    'requested_recorded_at' => $requestedAt->copy()->utc(),
                    'attendance_date' => $requestedAt->toDateString(),
                    'reason' => $data['reason'],
                    'attachment_path' => $attachmentPath,
                    'status' => AttendanceCorrectionStatus::Pending,
                ]);

                AuditLog::record(
                    auditable: $correction,
                    action: 'attendance_correction.submitted',
                    oldValues: [],
                    newValues: [
                        'requested_type' => $correction->requested_type,
                        'attendance_record_id' => $correction->attendance_record_id,
                        'session_anchor_id' => $correction->session_anchor_id,
                        'requested_recorded_at' => $correction->requested_recorded_at->toISOString(),
                        'status' => $correction->status,
                    ],
                    userId: $request->user()->id,
                );
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $exception;
        }

        return redirect()->route('permohonan.index')
            ->with('status', 'Permohonan koreksi absensi berhasil dikirim dan menunggu admin.');
    }
```

**B5. Tambahkan dua private method** di bagian paling bawah class (sebelum `}` penutup class):

```php
    /**
     * Melempar error validasi (kembali ke form) alih-alih halaman error 422.
     */
    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * Aturan urutan yang SAMA dengan saat admin menyetujui, dijalankan saat pengajuan
     * agar admin tidak menerima pengajuan yang pasti gagal disetujui.
     */
    private function assertTimelineIsValid(AttendanceRecord $anchor, string $requestedType, Carbon $requestedAt): void
    {
        $timeline = new AttendanceSessionTimeline;

        ValidationFromAbort::run(function () use ($timeline, $anchor, $requestedType, $requestedAt): void {
            if ($requestedType === AttendanceType::ClockIn->value) {
                $timeline->assertClockIn($anchor, $requestedAt);
            } else {
                $timeline->assertClockOut($anchor, $requestedAt);
            }
        }, 'requested_recorded_at_local');

        if ($requestedType === AttendanceType::ClockIn->value) {
            $conflict = AttendanceRecord::query()
                ->where('employee_id', $anchor->employee_id)
                ->where('type', AttendanceType::ClockIn)
                ->where('id', '!=', $anchor->id)
                ->with('approvedCorrection')
                ->get()
                ->contains(fn (AttendanceRecord $other): bool => $other->effectiveAttendanceDate() === $requestedAt->toDateString());

            if ($conflict) {
                $this->fail('requested_recorded_at_local', 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');
            }
        }
    }
```

**B6. Ganti SELURUH method `cancel()`** dengan:

```php
    public function cancel(Request $request, AttendanceCorrection $attendanceCorrection): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $attendanceCorrection->employee_id === $employee->id, 404);

        $cancelled = DB::transaction(function () use ($request, $attendanceCorrection): bool {
            $locked = AttendanceCorrection::query()->whereKey($attendanceCorrection->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttendanceCorrectionStatus::Pending) {
                return false;
            }

            $old = ['status' => $locked->status];
            $locked->update(['status' => AttendanceCorrectionStatus::Cancelled]);

            AuditLog::record(
                auditable: $locked,
                action: 'attendance_correction.cancelled',
                oldValues: $old,
                newValues: ['status' => $locked->status],
                userId: $request->user()->id,
            );

            return true;
        });

        if (! $cancelled) {
            return redirect()->route('permohonan.index')
                ->withErrors(['cancel' => 'Hanya koreksi yang masih menunggu yang dapat dibatalkan. Muat ulang halaman untuk melihat status terbaru.']);
        }

        return redirect()->route('permohonan.index')->with('status', 'Permohonan koreksi absensi dibatalkan.');
    }
```

(Halaman Permohonan sudah menampilkan error session lewat `<x-ui.flash-message />`, jadi pesan ini terlihat.)

**Verifikasi tahap 2.B:**
```
php -l app/Http/Controllers/AttendanceCorrectionController.php
grep -n "422" app/Http/Controllers/AttendanceCorrectionController.php
```
`grep` harus **tidak menghasilkan baris apa pun**. Jika masih ada `422`, berarti ada `abort(...422...)` yang terlewat.

---

## Tahap 2.C: Keputusan admin, `AdminAttendanceCorrectionController.php`

**C1. Tambah `use`:**

```php
use App\Support\Attendance\ValidationFromAbort;
```

**C2. Ganti SELURUH method `decide()`** dengan:

```php
    public function decide(Request $request, AttendanceCorrection $attendanceCorrection, ApproveAttendanceCorrection $approveCorrection): RedirectResponse
    {
        $rejecting = $request->input('decision') === 'rejected';

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => $rejecting
                ? ['required', 'string', 'min:5', 'max:2000']
                : ['nullable', 'string', 'max:2000'],
        ], [
            'review_note.required' => 'Catatan wajib diisi saat menolak koreksi absensi agar pegawai mengetahui alasannya.',
            'review_note.min' => 'Catatan penolakan minimal 5 karakter.',
        ]);

        ValidationFromAbort::run(
            fn () => $approveCorrection->handle(
                correction: $attendanceCorrection,
                reviewer: $request->user(),
                decision: $data['decision'],
                reviewNote: $data['review_note'] ?? null,
            ),
            'decision',
        );

        return redirect()->route('admin.koreksi-absensi.show', $attendanceCorrection)
            ->with('status', 'Keputusan koreksi absensi berhasil disimpan.');
    }
```

Catatan: `ApproveAttendanceCorrection` (action) **tidak diubah**. Kegagalan 422 di dalamnya (misal status bukan pending, urutan sesi bentrok) kini tampil sebagai pesan error di halaman detail admin (halaman itu sudah memakai `<x-admin.flash-message />` yang menampilkan error). Kegagalan 403 (memproses koreksi milik sendiri) tetap 403.

**Verifikasi:** `php -l app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php`.

---

## Tahap 2.D: Notifikasi

**D1. Timpa SELURUH isi** `app/Notifications/AttendanceCorrectedNotification.php`:

```php
<?php

namespace App\Notifications;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\DailyStatusCorrection;
use Illuminate\Notifications\Notification;

class AttendanceCorrectedNotification extends Notification
{
    public function __construct(
        public readonly DailyStatusCorrection|AttendanceCorrection|null $correction = null,
        public readonly ?string $reason = null,
        public readonly bool $direct = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isDaily = $this->correction instanceof DailyStatusCorrection;
        $correction = $this->correction ?? new DailyStatusCorrection(['reason' => $this->reason]);
        $decision = $this->decision($correction);

        return [
            'title' => match ($decision) {
                'approved' => 'Pengajuan koreksi absensi Anda disetujui',
                'rejected' => 'Pengajuan koreksi absensi Anda ditolak',
                default => 'Absensi Anda dikoreksi administrator',
            },
            'message' => $this->message($isDaily, $correction, $decision),
            'type' => 'attendance_corrected',
            'correction_type' => $isDaily ? 'status_harian' : 'stempel_absensi',
            'decision' => $decision,
            'corrected_at' => ($correction->reviewed_at ?? $correction->created_at)?->toISOString(),
            'reason' => $correction->reason ?? $this->reason,
            'review_note' => $correction instanceof AttendanceCorrection ? $correction->review_note : null,
            'url' => $decision !== null ? route('permohonan.index') : route('absensi'),
        ];
    }

    /**
     * 'approved' / 'rejected' hanya untuk keputusan admin atas pengajuan pegawai.
     * Koreksi langsung admin dan koreksi status harian mengembalikan null (teks lama).
     */
    private function decision(DailyStatusCorrection|AttendanceCorrection $correction): ?string
    {
        if ($this->direct || ! $correction instanceof AttendanceCorrection) {
            return null;
        }

        return match ($correction->status) {
            AttendanceCorrectionStatus::Approved => 'approved',
            AttendanceCorrectionStatus::Rejected => 'rejected',
            default => null,
        };
    }

    private function message(bool $isDaily, DailyStatusCorrection|AttendanceCorrection $correction, ?string $decision): string
    {
        if ($isDaily) {
            return 'Status kehadiran Anda pada '.$correction->attendance_date->toDateString().' telah diperbarui oleh administrator. '.$correction->reason;
        }

        if ($decision === null) {
            return 'Waktu absensi Anda pada '.$correction->attendance_date->toDateString().' telah dikoreksi oleh administrator. '.$correction->reason;
        }

        $date = $correction->attendance_date->toDateString();
        $type = $correction->requested_type instanceof AttendanceType ? $correction->requested_type->label() : 'absensi';
        $note = filled($correction->review_note) ? ' Catatan admin: '.$correction->review_note : '';

        if ($decision === 'rejected') {
            return 'Pengajuan koreksi absensi Anda untuk '.$date.' ('.$type.') ditolak.'.$note;
        }

        return 'Pengajuan koreksi absensi Anda untuk '.$date.' ('.$type.') disetujui. Waktu '.$type.' menjadi '.$this->requestedTimeLocal($correction).'.'.$note;
    }

    private function requestedTimeLocal(AttendanceCorrection $correction): string
    {
        $correction->loadMissing(['sessionAnchor', 'attendanceRecord']);

        $timezone = $correction->sessionAnchor?->timezone
            ?? $correction->attendanceRecord?->timezone
            ?? config('app.timezone');

        return $correction->requested_recorded_at->copy()->setTimezone($timezone)->format('H:i');
    }
}
```

**D2. Satu baris di `AdminDailyAttendanceController.php`** (method `correctTimestamp`, agar koreksi langsung admin tetap memakai teks lama). CARI baris persis:

```php
            $locked->employee->user?->notify(new AttendanceCorrectedNotification($correction));
```

GANTI dengan:

```php
            $locked->employee->user?->notify(new AttendanceCorrectedNotification($correction, direct: true));
```

(Baris `notify` lain di file itu, di `correctDailyStatus`, **jangan diubah**.)

**Verifikasi:** `php -l` pada kedua file.

---

## Tahap 2.E: Perubahan view

### E1. Form pegawai, `koreksi-absensi/create.blade.php`

**E1a. Kartu form membawa logika kompresi.** CARI baris persis:

```blade
        <x-ui.card padding="p-4 sm:p-6">
```

GANTI dengan (perhatikan: pesan teks lewat atribut `data-*`, **bukan** `{{ }}` di dalam `x-data`; JS tidak boleh mengandung `{{`):

```blade
        <x-ui.card
            padding="p-4 sm:p-6"
            data-max-kb="{{ $attachmentMaxKb }}"
            data-msg-compressed="{{ __('Foto dikompres otomatis agar sesuai batas ukuran.') }}"
            data-msg-too-big="{{ __('Ukuran file masih melebihi batas. Pilih file yang lebih kecil sebelum mengirim.') }}"
            x-data="{
                maxBytes: 0,
                fileMessage: '',
                fileError: false,
                init() {
                    this.maxBytes = Number(this.$el.dataset.maxKb) * 1024;
                },
                async handleFileChange(event) {
                    const input = event.target;
                    const file = input.files && input.files[0];
                    this.fileMessage = '';
                    this.fileError = false;
                    if (!file) { return; }
                    let result = file;
                    if (file.type.startsWith('image/') && file.size > this.maxBytes * 0.6) {
                        try {
                            result = await this.compressImage(file);
                        } catch (error) {
                            result = file;
                        }
                        if (result !== file) {
                            const transfer = new DataTransfer();
                            transfer.items.add(result);
                            input.files = transfer.files;
                        }
                    }
                    if (result.size > this.maxBytes) {
                        this.fileError = true;
                        this.fileMessage = this.$el.dataset.msgTooBig;
                    } else if (result !== file) {
                        this.fileMessage = this.$el.dataset.msgCompressed;
                    }
                },
                compressImage(file) {
                    return new Promise((resolve, reject) => {
                        const url = URL.createObjectURL(file);
                        const img = new Image();
                        img.onload = () => {
                            URL.revokeObjectURL(url);
                            const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
                            const canvas = document.createElement('canvas');
                            canvas.width = Math.round(img.width * scale);
                            canvas.height = Math.round(img.height * scale);
                            const context = canvas.getContext('2d');
                            context.fillStyle = '#ffffff';
                            context.fillRect(0, 0, canvas.width, canvas.height);
                            context.drawImage(img, 0, 0, canvas.width, canvas.height);
                            const attempt = (quality) => {
                                canvas.toBlob((blob) => {
                                    if (!blob) { reject(new Error('blob')); return; }
                                    if (blob.size > this.maxBytes && quality > 0.5) { attempt(quality - 0.15); return; }
                                    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                                    resolve(new File([blob], name, { type: 'image/jpeg' }));
                                }, 'image/jpeg', quality);
                            };
                            attempt(0.8);
                        };
                        img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('load')); };
                        img.src = url;
                    });
                }
            }"
        >
```

**E1b. Input lampiran.** CARI blok persis:

```blade
                <x-ui.input
                    name="attachment"
                    :label="__('Lampiran (opsional)')"
                    :description="__('JPG, PNG, atau PDF maksimal 1 MB.')"
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                />
```

GANTI dengan:

```blade
                <div class="space-y-1.5">
                    <x-ui.input
                        name="attachment"
                        :label="__('Lampiran (opsional)')"
                        :description="__('JPG, PNG, atau PDF maksimal :size MB. Foto besar dikompres otomatis.', ['size' => $attachmentMaxKb / 1024])"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        x-on:change="handleFileChange($event)"
                    />
                    <p
                        x-show="fileMessage"
                        x-cloak
                        x-text="fileMessage"
                        class="text-xs"
                        x-bind:class="fileError ? 'font-medium text-sanmal-danger-text' : 'text-sanmal-text-secondary'"
                    ></p>
                </div>
```

Pola `x-on:change` pada `x-ui.input` dan `data-*` pada `x-ui.card` meniru form cuti (`permohonan/create.blade.php`) yang sudah berjalan. Perilaku yang diharapkan:

```
Lampiran (opsional)
[ Pilih file ]
JPG, PNG, atau PDF maksimal 2 MB. Foto besar dikompres otomatis.
Foto dikompres otomatis agar sesuai batas ukuran.        <- abu-abu, hanya setelah foto besar dikompres
Ukuran file masih melebihi batas. Pilih file ...         <- merah, hanya jika file (mis. PDF) > 2 MB
```

Jika kompresi gagal karena alasan apa pun, file asli tetap terpilih dan server tetap memvalidasi (aman).

### E2. Form keputusan admin, `pengajuan/show/koreksi-absensi.blade.php`

CARI baris persis (hanya sekali di file ini):

```blade
                        :label="__('Catatan (opsional)')"
```

GANTI dengan dua baris:

```blade
                        :label="__('Catatan (wajib jika menolak)')"
                        :description="__('Catatan dikirim ke pegawai. Wajib diisi (minimal 5 karakter) saat menolak.')"
```

### E3. Teks modal riwayat, `riwayat-absensi/index.blade.php`

CARI baris persis:

```blade
{{ __('Waktu ini sudah disesuaikan oleh admin. Waktu awal tetap tersimpan sebagai bukti.') }}
```

GANTI dengan:

```blade
{{ __('Waktu ini sudah disesuaikan melalui koreksi absensi yang disetujui. Waktu awal tetap tersimpan sebagai bukti.') }}
```

Jangan mengubah teks `Penyesuaian oleh admin` pada kartu per hari: itu untuk koreksi status harian yang memang dilakukan admin.

**Verifikasi tahap 2.E:** `php artisan view:clear && php artisan view:cache` harus bersih. Pastikan di blok E1a **tidak ada** `{{` di dalam nilai `x-data`.

---

## Tahap 2.F: Test

Semua perubahan test ada di `tests/Feature/AttendanceCorrectionWorkflowTest.php`. Pastikan baris `use Illuminate\Support\Carbon;` ada di bagian import atas (tambahkan bila belum).

### F1. Ubah EMPAT test lama (jangan ubah test lain)

| Nama test | Ubah |
|---|---|
| `rejects a second pending correction for the same attendance event` | ganti `->assertUnprocessable();` menjadi `->assertSessionHasErrors('attendance_record_id');` |
| `does not allow an employee to cancel a correction that has already been processed` | ganti `->assertUnprocessable();` menjadi `->assertRedirect(route('permohonan.index'))->assertSessionHasErrors('cancel');` |
| `does not allow an administrator to approve a correction after the employee cancelled it` | ganti `->assertUnprocessable();` menjadi `->assertSessionHasErrors('decision');` |
| `accepts a correction attachment up to 1 MB` dan `rejects correction attachments larger than 1 MB` | ubah nama menjadi `... up to 2 MB` dan `... larger than 2 MB`; ukuran `1024` menjadi `2048`, ukuran `1025` menjadi `2049` |

### F2. Tambah test baru (di akhir file yang sama)

Helper `correctionEmployeeUser()`, `correctionAdminUser()`, `correctionClockIn()` sudah ada di file itu. Tambahkan juga helper ini (sekali, di bawah helper yang ada):

```php
function correctionRecord(Employee $employee, AttendanceType $type, Carbon $at, ?int $anchorId = null): AttendanceRecord
{
    return AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $anchorId,
        'type' => $type,
        'work_type' => WorkType::Office,
        'recorded_at' => $at,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $at->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
}

function correctionPending(Employee $employee, AttendanceRecord $record): AttendanceCorrection
{
    $requestedAt = $record->recorded_at->copy()->subMinutes(10);

    return AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $record->id,
        'session_anchor_id' => $record->id,
        'requested_type' => 'clock_in',
        'requested_recorded_at' => $requestedAt,
        'attendance_date' => $requestedAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
        'reason' => 'Waktu masuk perlu disesuaikan.',
        'status' => 'pending',
    ]);
}
```

Test yang harus ditambahkan (tulis dengan gaya Pest seperti test lain):

| # | Skenario | Ekspektasi |
|---|---|---|
| N1 | Pegawai kirim koreksi **Clock Out lupa** dengan waktu **sebelum** Clock In sesi | `assertSessionHasErrors('requested_recorded_at_local')`; jumlah `AttendanceCorrection` = 0 |
| N2 | Pegawai kirim koreksi dengan waktu **di masa depan** (`now('Asia/Makassar')->addHour()`) | `assertSessionHasErrors('requested_recorded_at_local')`; jumlah koreksi = 0 |
| N3 | Sesi A: Clock In `D-10 08:00` + Clock Out `D-10 10:00` (anchor = id Clock In A). Sesi B: Clock In `D-8 08:00`. Koreksi Clock In B ke `D-10 09:00` (D = `now('Asia/Makassar')`, pakai `->subDays(n)->setTime(h, 0)`) | `assertSessionHasErrors('requested_recorded_at_local')` (bentrok dengan Clock Out sesi A); koreksi = 0 |
| N4 | Fixture N3, tetapi koreksi Clock In B ke `D-10 12:00` (tanggal lokal sama dengan sesi A, setelah Clock Out A) | `assertSessionHasErrors('requested_recorded_at_local')` (tanggal sudah punya sesi lain); koreksi = 0 |
| N5 | Pegawai kirim koreksi valid (pola test pertama) lalu cek input tidak hilang saat gagal: kirim reason valid dengan waktu masa depan | `assertSessionHasErrors(...)` dan `assertSessionHasInput('reason', <teks reason>)` |
| N6 | Admin menolak koreksi pending dengan `review_note` kosong | `assertSessionHasErrors('review_note')`; status tetap `Pending` |
| N7 | Admin menolak dengan `review_note` = `'abc'` | `assertSessionHasErrors('review_note')`; status tetap `Pending` |
| N8 | Admin menolak dengan catatan `'Bukti tidak sesuai dengan waktu yang diajukan.'` | `assertRedirect(route('admin.koreksi-absensi.show', $correction))`; status `Rejected`; `review_note` tersimpan |
| N9 | Setelah N8: ambil `$employeeUser->notifications()->first()->data` | `title` = `Pengajuan koreksi absensi Anda ditolak`; `message` memuat catatan tadi; `decision` = `rejected`; `review_note` = catatan tadi |
| N10 | Admin **menyetujui** koreksi Clock In (waktu diminta = `recorded_at - 10 menit`) tanpa catatan | status `Approved`; notifikasi `title` = `Pengajuan koreksi absensi Anda disetujui`; `decision` = `approved`; `message` memuat `disetujui` |
| N11 | Admin koreksi langsung lewat `route('admin.kehadiran.correct-timestamp', $record)` dengan `recorded_at_local` (format `Y-m-d\TH:i`, sebelum waktu asli) dan `reason` | notifikasi pegawai `title` = `Absensi Anda dikoreksi administrator`; `decision` = `null` |
| N12 | Admin menyetujui koreksi berstatus `cancelled` (sudah ada test-nya, sudah diubah di F1) | Tidak perlu test baru |
| N13 | GET `route('riwayat-absensi.index')` sebagai pegawai | `assertSee('Waktu ini sudah disesuaikan melalui koreksi absensi yang disetujui')` dan `assertDontSee('Waktu ini sudah disesuaikan oleh admin')` |
| N14 | GET `route('admin.koreksi-absensi.show', $pendingCorrection)` sebagai admin | `assertSee('Catatan (wajib jika menolak)')` |
| N15 | Pegawai mengirim lampiran PDF 2048 KB | redirect sukses; Pegawai mengirim 2049 KB | `assertSessionHasErrors('attachment')` (ini sudah tercakup oleh dua test lama yang diubah di F1, tidak perlu test baru) |

Catatan fixture N3/N4: buat record dengan helper `correctionRecord()`; Clock Out sesi A memakai `type: AttendanceType::ClockOut` dan `anchorId: $clockInA->id`. Kirim koreksi ke `route('koreksi-absensi.store')` dengan `requested_type=clock_in`, `attendance_record_id=<id Clock In B>`, `requested_recorded_at_local=<waktu>->format('Y-m-d\\TH:i')`, `reason` min 5 karakter.

**Verifikasi tahap 2.F:** `php artisan test --filter=AttendanceCorrection` hijau.

---

## Tahap 2.G: Verifikasi akhir Bagian 2

```
vendor/bin/pint --dirty
php artisan view:clear && php artisan view:cache
grep -n "422" app/Http/Controllers/AttendanceCorrectionController.php
php artisan test --filter=AttendanceCorrection
php artisan test
```

- `grep` tidak boleh menghasilkan baris.
- Jika `php artisan test` menunjukkan **test lain** (di luar empat yang diubah di F1) gagal karena menolak koreksi tanpa catatan, tambahkan `review_note` pada pemanggilan penolakan di test itu dan laporkan nama test-nya. Jika gagal karena alasan lain, **berhenti dan laporkan**.

**Laporan akhir dari Hermes:**
1. Daftar file yang diubah/dibuat.
2. Hasil tiap perintah di 2.G.
3. Test yang diubah selain empat di F1 (jika ada) beserta alasannya.
4. Hal yang tidak bisa diverifikasi tanpa melihat UI (kompresi foto di browser, tampilan pesan error).

**Pemeriksaan manual oleh manusia setelahnya (bukan tugas Hermes):**
1. Form koreksi: pilih foto besar dari ponsel, pesan abu-abu "Foto dikompres..." muncul, kirim berhasil.
2. Form koreksi: kirim waktu di masa depan, kembali ke form dengan callout merah dan isian tidak hilang.
3. Admin: pilih "Tolak" tanpa catatan, muncul pesan error di bagian atas halaman detail.
4. Pegawai: halaman Notifikasi menampilkan "ditolak" lengkap dengan catatan, dan kolom Keputusan di Permohonan menampilkan catatan yang sama.

## Di luar cakupan Bagian 2

- `abort(422)` di jalur koreksi langsung admin (`correctTimestamp`) dan koreksi status harian.
- Batas lampiran 1 MB pada form cuti/izin/sakit.
- Lampiran koreksi belum bisa dilihat pegawai di daftar Permohonan.
- Pintu masuk form koreksi dari halaman Permohonan.
- Pengaturan server: batas `upload_max_filesize` dan `post_max_size` di `php.ini` produksi harus minimal 2 MB (nilai bawaan PHP `upload_max_filesize` adalah 2M). Jika lebih kecil, unggahan ditolak PHP sebelum Laravel, dan pegawai melihat pesan "Lampiran gagal diunggah".
