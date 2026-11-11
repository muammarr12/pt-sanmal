# Historical design record — SanMal UI Redesign (2026-11-08)

> **Status:** Historical / superseded for current execution. This document preserves the original 8 November design decisions. Its Light-only decision and original F0–F6 execution sequence are not current instructions. Current authority: `AGENTS.md`, `DESIGN.md`, `docs/ui/UX-CONTRACT.md`, `docs/superpowers/specs/2026-11-11-application-wide-ui-standardization-design.md`, and `docs/superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md`.
> **Supersedes:** mode kerja "finalisasi kecil" pada UI V1 (aturan `AGENTS.md` §2 dan `docs/ui/DEVELOPMENT-HANDOFF.md`) *sepanjang lingkup redesain ini*; dokumen V1 tetap menjadi arsip acuan untuk pekerjaan di luar scope redesain.
> **Prinsip dokumen:** statement di sini adalah keputusan owner (ditandai "owner merancang"), faktanya hasil riset source (ditandai fakta), atau call saya (perancang, ditandai CM — tolong pengecekan saat membaca).

## 1. Intent dan why

Halaman SanMal terasa **jelek, bug, dan tidak konsisten** (penilaian owner saat memakai, light theme). Program finalisasi UI V1 yang sedang berjalan (`feature/ui-production-readiness`) hanya bekerja level source: hampir semua QA browser/perangkat di `docs/ui/progress/VISUAL-QA-LOG.md` masih "Not run". Owner memutuskan tidak melanjutkan jalur perbaikan kecil, tetapi **redesain penuh UI/UX**: design pattern, layout, komponen, responsibility, navbar, ikon, animasi, dan tema — dengan tetap memakai stack yang ada.

## 2. Approaches yang dipertimbangkan

| Pendekatan | Ringkasan | Keputusan |
|---|---|---|
| **A. Redesain penuh di atas stack yang sama** (Laravel + Livewire 4 + Flux UI + Tailwind + Alpine) | Bahasa visual baru dari nol; shell & komponen di-skin ulang; semua halaman layout-nya dibangun ulang per family; kontrak domain dikunci | ✅ **Dipilih owner** |
| B. Redesain penuh + ganti sistem komponen (drop Flux) | Kebebasan visual maksimum; biaya besar, memutus test dan kontrak; tidak menyelesaikan "jelek" lebih baik dari A | ❌ ditolak |
| C. Polish inkremental di atas V1 | Cepat, tapi mempertahankan inkonsistensi yang justru jadi keluhan | ❌ ditolak owner |

**Arah visual** (dari mockup side-by-side yang direaksi owner, 8 Nov 2026):

- **Admin → A "Instrumen Presisi"**: terang teknis, garis tipis, sudut kecil, angka monospace seperti alat ukur lab, kuning hanya aksen garis. Terasa presisi, teliti, padat data — selaras bisnis kalibrasi & pelatihan.
- **Employee → C "Hangat Operasional"**: terang ramah, kartu putih bersih beradius besar, avatar, badge pill, nyaman disentuh — cocok untuk seluruh pegawai non-teknis.
- **Dark theme (keputusan owner, 2-a):** terang-only dalam redesain ini. **Dukungan dark eksisting dihapus dari kode** (token dark, menu tampilan Light/Dark/System, varian `dark:`, assertion dark) pada F1 — bukan sekadar dibekukan; pengguna yang tersimpan preferensi gelap beralih ke tema terang. Dark mode fase kedua nanti ditambahkan kembali sebagai token swap warna tanpa perbedaan bentuk desain.

## 3. Goals, non-goals, anti-goals

**Goals**
- Satu sistem desain dengan **dua dialek peran**: bahasa visual keduanya jelas berbeda karakter, tetapi coin, token, dan komponen dasarnya satu sistem.
- Semua halaman in-scope direbuild layout-nya pada bahasa baru, termasuk memperbaiki bug UI nyata yang tercatat/tertemukan.
- Shell yang sehat: notifikasi terjangkau dari desktop (gap F2 yang masih terbuka), sidebar dark tidak relevan lagi (terang-only), locale Indonesia penuh.
- Pijakan aksesibilitas non-negosiasi: teks ≥ 4,5:1, kontrol ≥ 3:1, focus-visible, target sentuh ≥ 44 px mobile (employee utama 48 px).

**Non-goals**
- Tidak mengubah business logic, query/filter/sorting/pagination, authorization, validasi, persistence.
- Tidak mengubah alur kamera/GPS/watermark/upload/Clock In/Out; diuji ulang di perangkat nyata setelah fase terdampak.
- Tidak migrasi framework/Volt; tidak membuat design system paralel di luar `x-ui.*`.
- Dark mode: dihapus pada fase pertama (keputusan owner 2-a), fase kedua menambah ulang sebagai swap warna.
- Penambahan fitur produk baru.

**Anti-goals**
- Dua bahasa visual yang tidak saling terhubung (mengulang klaim "tidak konsisten").
- Animasi dekoratif (entrance reveal, hover-lift kartu, stagger) — motion hanya menjawab aksi pengguna.
- Menumpuk kartu/dinding panel di setiap konten.

## 4. Constraints

1. **Kontrak terlindungi** (turunan AGENTS.md, tetap berlaku): role/access server-side; form field & validasi; Livewire public property/action/event/lifecycle; query/filter/sort/pagination/export; attendance session, timestamp asli vs efektif, snapshot historis; kamera/GPS lifecycle; overtime approval state vs operational state; audit trail.
2. Stack tetap: Laravel + Blade + Native Livewire 4 SFC + Flux UI (di-skin) + Alpine + Tailwind; Vite.
3. Test tetap jalan setiap fase; assertion yang mengunci markup lama diperbarui *dalam fase yang sama* (bukan dilepas).
4. MariaDB compat; `APP_LOCALE=id`, `APP_DEBUG=false` di target server (P0-2), WITA.
5. Tiap fase harus shippable: aplikasi tetap berfungsi antara fase.
6. Bahasa UI: Indonesia konsisten; menu tampilan Light/Dark/System dihapus because dark mode dihapus (§2).
7. **Jalur migrasi git (keputusan owner, 1-ya):** perubahan working tree saat ini di-commit fokus ke `feature/ui-production-readiness`, lalu PR itu di-merge ke `main`. Redesain dimulai **dari `main`** pada branch baru `feature/ui-redesign` (satu PR). Aturan "jangan buat branch/PR UI selama PR UI sebelumnya terbuka" berlaku untuk program ini setelah transformasi tersebut — aturan itu sendiri di-rewrite di F1.

## 5. Bahasa desain — fondasi bersama

**Brand** tetap SanMal navy `#0E3B6B` + kuning `#E7A007` (dipakai ulang dengan peran baru, lihat dialek). Palette semantic (success/warning/danger/info) dipegang dari foundation V1, dikonversi ulang untuk kontras masing-masing permukaan.

**Fondasi bersama kedua dialek**
- Token global: warna brand & semantic, skala spasi 4/8/12/16/20/24/32/40/48, skala ukuran teks (body ≥ 13px data, konten umum 14–16), kontras, aturan badge/status, aturan radius base.
- Komponen dasar `x-ui.*` di-rebuild sebagai renderer dengan dua preset dialek (`dialect="admin|employee"`); API/contract komponen boleh bertambah tetapi keputusan bisnis tetap di lapisan aplikasi.
- Status tidak pernah hanya warna; badge selalu teks/pembacaan alternatif.
- `<time datetime>` + `tabular-nums` untuk semua waktu/angka; format tanggal `d M Y`, waktu `H:i`, WITA khusus bukti absensi.
- Ikon: **Lucide** (stroke 1.5) — admin 20px di sidebar/rail; employee 24px. Heroicons standar boleh tersisa pada kontrol standalone Flux yang tidak disentuh.

**Motion (per permintaan "animations")**
- Tidak ada animasi entri halaman, stagger, atau hover-lift. Motion hanya pada jawaban aksi: buka/tutup popover/menu/modal (150ms ease-out buka, 100ms penutupan), transisi state tersubmit, loading skeleton yang menjelaskan konten apa yang akan datang.
- Semua `transition` dipasangkan `motion-reduce:transition-none`.

## 6. Dialek Admin — "Instrumen Presisi"

- Permukaan: terang paper (`#FAFBFC`/putih panel), garis penuh 1px `#DFE6EC`; **tanpa shadow statis** — shadow hanya elemen melayang.
- Sudut: panel/tabel radius 4–6px; badge kotak outlined berwarna semantik.
- Tipografi: **IBM Plex Sans** untuk UI; **IBM Plex Mono** untuk jam, koordinat, angka data, dan ID (nuansa alat ukur).
- Kuning (#E7A007) hanya untuk: garis aksen halaman (mis. strip atas halaman monitoring), indikator aktif utilitas kecil; bukan tombol; tombol primer navy dengan putih.
- Statistik: strip angka dalam border-box sebaris (bukan kartu berkontak satu sama lain), tabel hairline untuk data berkolom.
- Density: padat tapi bernapas: cell `py-2 px-3`, section `gap-4`.
- Navigasi: **sidebar bisa lipat (collapsible) memakai skin presisi** — bukan rail 46px literal (Admin punya ±20 halaman bergrup: Dashboard; Aktivitas Saya; Operasional; Persetujuan; Data Master; Sistem). Kondisi collapsed = rail ikon. **Notifikasi di desktop (keputusan owner, 3-a): item di sidebar** ("Notifikasi" dengan jumlah belum dibaca), satu-satunya entry point desktop yang dibangun pada fase ini. (CM: rail penuh layar dengan pencarian global ⌘K pada mock B ditolak bersama B; pencarian semacam ini bisa masuk fase lanjutan bila owner mau — tidak dalam scope dulu.)

## 7. Dialek Employee — "Hangat Operasional"

- Permukaan: latar biru es sangat lembut (`#F2F7FB`), kartu putih radius 14–16px dengan border tipis `#E2EBF2` (tanpa beranak-anak kartu dalam kartu).
- Tipografi: **Plus Jakarta Sans** (400/500/600/700).
- Untuk utama: kartu ringkas + ikon warna lembut, avatar lingkaran, badge pill; aksi sentuh 48px; status always readable.
- Navigasi: ponsel = top header + drawer (pola tetap, skin hangat); desktop/tablet versi employee = sidebar kartu dengan item aktif pill (mock C).
- **Typografi mengikuti dialek halaman, bukan sesi** (CM): Admin/Superadmin membuka "Aktivitas Saya" (halaman bergaya employee) di desktop → halaman itu tetap skin hangat sesuai dialek halaman yang ia layani.
- Konteks absensi: area kamera/GPS tetap komponen khusus; skin hanya menyentuh permukaan di sekitarnya.

## 8. Shell & halaman scope

Halaman in-scope mengikuti `docs/ui/PAGE-INVENTORY.md` (Admin 12 workflow, Employee 6, shared 4) + auth, ditambah halaman yang terlewat dari inventory (mis. password-reset-requests, settings) — semua halaman yang reachable di-rebuild; tidak ada setengah-halaman.

## 9. Phasing (tiap fase shippable, 1 PR baru)

- **F-set — jalur git, dilakukan di awal**: commit fokus perubahan working tree ke `feature/ui-production-readiness` → merge PR ke `main` → branch baru `feature/ui-redesign` dari `main`. Aturan "satu branch satu PR" program redesain dimulai dari sini (dokumen ini men-supersede rule V1 untuk lingkup redesain; AGENTS.md ditulis ulang di F1).
- **F0 — Audit baseline & bug log**: screenshot semua halaman pada 360/768/1280 terang; daftar bug nyata + token menyimpang dari dialek; menjadi baseline; perbaikan kecil tak fatal disalurkan ke fase terkait. Scaffolding Playwright yang sudah dimulai dimanfaatkan di sini. F0 juga menyiapkan template log QA per fase (bukti owner dicatat setelah setiap fase).
- **F1 — Fondasi & shell**: token baru kedua dialek, `app.css` terang-only, rebuild `x-ui.*` primitives (preset dialect), sidebar/header/drawer kedua role + item notifikasi sidebar, hapus dukungan dark, rewrite `AGENTS.md` + handoff dokumen redesain; arsip dokumen V1.
- **F2 — Employee mobile** (dialek C): dashboard, absensi (skin di sekitar kamera), riwayat, permohonan, lembur, profil. Fase lanjut ke F3 dengan status "kode selesai + menunggu verifikasi QA perangkat nyata oleh owner"; QA device bukan penghalang mulai fase berikutnya.
- **F3 — Admin monitoring**: dashboard perusahaan, dashboard pribadi, monitoring/rekap absensi dengan tabel presisi + filter.
- **F4 — Admin manajemen & persetujuan**: client/location/project/pegawai forms + list; antrean leave/overtime/koreksi; audit log.
- **F5 — Shared & auth**: notifikasi (desktop entry!), keamanan akun, login/reset/verify; locale `id` full app shell.
- **F6 — QA menyeluruh + definisi selesai**: viewport 5 checkpoint × halaman light, aksesibilitas (fokus/genggaman/kontras diukur), regression halaman, persetujuan owner.

## 10. Governance — perubahan yang diminta owner

- AGENTS.md diubah: aturan §2 "perubahan sekecil mungkin" diganti mode "program redesain" (perubahan layout/komponen luas diizinkan di dalam scope fase; kontrak terlindungi tetap daftar negatif yang tidak boleh dilanggar).
- Satu branch + satu PR baru (mis. `feature/ui-redesign`) dikerjakan berdasar state yang rapi.
- HANDOFF V1/IMPLEMENTATION-STATUS/VISUAL-QA-LOG diarsipkan `docs/ui/v1-archive/` (tetap dibaca sebagai sejarah), log QA baru dimulai berdasarkan fase redesain.
- **Tercatat:** aturan AGENTS.md §7 saat ini melarang branch/PR UI baru selama `feature/ui-production-readiness` terbuka dan melarang merge sebelum DoD V1. Owner mengesahkan pengecualiannya untuk jalur git di atas (commit→merge→branch baru) sebagai bagian dari persetujuan dokumen ini; konsekuensinya modalnya terekam di sini dan di AGENTS.md baru.

## 11. Keputusan milik owner — sudah dijawab (8 November 2026)

1. **Jalur git:** ✅ commit fokus working tree ke `feature/ui-production-readiness` → merge PR ke `main` → redesain mulai dari `main` pada `feature/ui-redesign` (keputusan owner 1-ya).
2. **Dukungan dark eksisting:** ✅ dihapus dari kode pada F1 (keputusan owner 2-a); fase kedua menambah ulang sebagai swap warna.
3. **Entry point notifikasi desktop Admin:** ✅ item di sidebar dengan jumlah belum dibaca (keputusan owner 3-a).

Sisa detail dituliskan sebagai call builder (CM) di §5–§9.

## 12. Yang tersisa untuk builder

- Nama nilai token final & implementasi `@theme` runtime per dialek.
- Rincian task per halaman per fase (detailed task list, masing-masing dengan regression-affected tests).
- Nilai dark scheme (fase berikutnya, hanya reswap warna).
- Perkembangan exact spacing/label verification menyusul QA browser per fase.
- Detail komponen yang berkas khusus (kamera/GPS) hanya di-skin di design surface, bukan lifecycle.
