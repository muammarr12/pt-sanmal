---
name: SanMal
description: Sistem desain untuk portal internal absensi dan administrasi pegawai SanMal.
colors:
  brand-blue: "#0e3b6b"
  brand-yellow: "#e7a007"
  success: "#258640"
  warning: "#a35c08"
  danger: "#bd1f1f"
  danger-action: "#b91c1c"
  info: "#145985"
  page-light: "#FAFBFC"
  employee-page-light: "#F2F7FB"
  page-dark: "#080d1a"
  sidebar-light: "#0a2a4e"
  sidebar-dark: "#0b1120"
  control-light: "#f8fcff"
  card-light: "#ffffff"
  card-dark: "#0f172a"
  surface-secondary-light: "#eaf0f6"
  surface-inset-light: "#e3ebf3"
  surface-secondary-dark: "#162234"
  surface-elevated-dark: "#1c2b42"
  border-light: "#DFE6EC"
  employee-border-light: "#E2EBF2"
  border-dark: "#1e2e44"
typography:
  headline:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.333
    letterSpacing: "-0.025em"
  body:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 500
    lineHeight: 1.25
  metadata:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 400
    lineHeight: 1.5
  numeric:
    fontFamily: "IBM Plex Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    fontFeature: "tnum"
rounded:
  sm: "4px"
  md: "6px"
  lg: "8px"
  card: "12px"
  employee: "14px"
  employee-lg: "16px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "20px"
  2xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.brand-blue}"
    textColor: "#ffffff"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    height: "44px"
    padding: "8px 12px"
  button-secondary:
    backgroundColor: "{colors.control-light}"
    textColor: "{colors.brand-blue}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    height: "44px"
    padding: "8px 12px"
  button-danger:
    backgroundColor: "{colors.danger-action}"
    textColor: "#ffffff"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    height: "44px"
    padding: "8px 12px"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "#526579"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    height: "44px"
  card:
    backgroundColor: "{colors.card-light}"
    textColor: "#172033"
    rounded: "{rounded.card}"
    padding: "16px 20px"
  input:
    backgroundColor: "{colors.control-light}"
    textColor: "#172033"
    rounded: "{rounded.md}"
    height: "38px"
  status-badge:
    backgroundColor: "transparent"
    textColor: "{colors.success}"
    rounded: "{rounded.sm}"
    padding: "4px 8px"
  navigation-item:
    backgroundColor: "transparent"
    textColor: "#526579"
    typography: "{typography.label}"
    rounded: "{rounded.lg}"
    height: "40px"
    padding: "8px 12px"

---

# Design System: SanMal

## Overview

**Creative North Star: "Panel Operasional SanMal"**

SanMal hadir sebagai panel kerja profesional, hangat, dan bersih untuk pekerjaan absensi sehari-hari. Informasi disusun supaya pegawai cepat menemukan tindakan pribadinya, sementara admin dapat memantau catatan dan pekerjaan lintas pegawai. Warna biru brand memberi jangkar tindakan; permukaan berlapis menjaga navigasi dan konten tetap mudah dibedakan.

Gunakan karakter yang sudah tumbuh di aplikasi: tipografi sans yang ramah, struktur operasional yang ringkas, dan aksen kuning yang terbatas. Tema terang dan gelap adalah bagian dari sistem yang sama. Hindari pola visual generik yang terasa seperti template; setiap penekanan harus membantu membaca status atau menyelesaikan pekerjaan.

**Key Characteristics:**
- Profesional, hangat, dan bersih.
- Panel operasional dengan hierarki yang jelas.
- Biru SanMal untuk aksi utama; kuning sebagai penanda aksen.
- Tema terang dan gelap berbagi struktur serta perilaku.

## Colors

Palet menggabungkan biru SanMal yang tegas, navy engineering, putih soft, dan kuning penanda SanMal. Warna semantic menyampaikan status dan tidak menggantikan warna aksi utama.

### Primary
- **Biru SanMal yang tegas** (`brand-blue`): warna aksi utama, tautan penting, dan status navigasi terpilih.

### Secondary
- **Kuning penanda SanMal** (`brand-yellow`): aksen kecil untuk penanda, badge perhatian, atau detail brand; bukan isian tombol utama.

### Neutral
- **Putih soft dan permukaan terang** (`page-light`, `employee-page-light`, `control-light`, `card-light`): latar halaman, kontrol, dan kartu pada tema terang.
- **Navy engineering** (`page-dark`, `sidebar-dark`, `card-dark`, `surface-secondary-dark`, `surface-elevated-dark`): lapisan halaman, navigasi, dan permukaan konten pada tema gelap.
- **Calibration Rail** (`sidebar-light`, `sidebar-dark`): sidebar memakai gradien navy telemetri yang sama dengan pita hero admin dan panel autentikasi (`#0a2a4e` ke `#0e3b6b` pada terang, `#0b1120` ke `#102038` pada gelap), sehingga navigasi, hero, dan halaman masuk terbaca sebagai satu sistem.
- **Garis pemisah** (`border-light`, `border-dark`): batas panel dan kontrol, dengan kontras lebih kuat pada batas kontrol.

### Semantic status
- **Success**, **warning**, **danger**, dan **info** memiliki token tersendiri untuk badge, ikon, dan umpan balik. Gunakan pasangan teks/surface bertema yang sudah ada untuk status yang memerlukan teks kecil.
- Tombol destruktif memakai warna aksi danger tersendiri.

### Named Rules
**The Blue Action Rule.** Biru SanMal memegang aksi utama; kuning tetap aksen sempit dan bukan pengganti biru untuk tombol utama.

## Typography

**Display Font:** Plus Jakarta Sans (dengan ui-sans-serif dan system-ui sebagai fallback)
**Body Font:** Plus Jakarta Sans (dengan ui-sans-serif dan system-ui sebagai fallback)
**Label/Mono Font:** Plus Jakarta Sans untuk label; IBM Plex Sans untuk angka dengan lebar digit stabil.

**Character:** Plus Jakarta Sans menjaga antarmuka terasa dekat dan mudah dibaca. Data waktu, durasi, dan angka memakai digit tabular agar kolom tetap stabil saat nilainya berubah.

### Hierarchy
- **Headline:** gunakan token headline untuk judul utama halaman.
- **Title:** bobot semibold untuk judul kartu dan bagian.
- **Body:** gunakan token body untuk isi umum dan instruksi.
- **Label:** gunakan token label untuk field dan kontrol.
- **Metadata:** gunakan token metadata 12px untuk timestamp, keterangan ringkas, dan teks pendamping. Hindari teks antarmuka di bawah 12px.
- **Numeric:** gunakan font numerik bertabular untuk metrik, waktu, durasi, dan identifier.

### Named Rules
**The Stable Digits Rule.** Pakai angka tabular untuk waktu, durasi, metrik, dan identifier yang dibandingkan secara visual.

## Layout

Shell aplikasi memakai navigasi samping pada desktop dan area konten yang fleksibel dengan lebar maksimal setara `7xl`. Halaman memakai ritme jarak bertingkat; padding kartu bertambah pada layar yang lebih lebar. Admin menggunakan tata letak operasional yang lebih rapat; area pegawai memakai permukaan dan sudut yang lebih lunak.

Pada layar kecil, header dan navigasi menyesuaikan konteks; area pegawai menyediakan navigasi bawah, sedangkan menu samping tetap menjadi pola desktop. Jangan mengunci tinggi konten halaman—biarkan dokumen bergulir. Sidebar desktop memiliki ruang gulirnya sendiri bila daftar menu tidak muat.

## Elevation & Depth

Kedalaman terutama dibentuk secara struktural: permukaan halaman, kartu, inset, dan navigasi memiliki tone serta border yang berbeda. Bayangan digunakan untuk menegaskan lapisan yang benar-benar mengambang seperti menu, kalender, atau permukaan interaktif yang terangkat; bayangan kartu biasa bersifat opsional. Hindari memakai bayangan sebagai hiasan permanen pada semua panel.

### Shadow Vocabulary
- **Card** (`0 2px 14px -3px rgba(14, 59, 107, 0.07), 0 1px 3px rgba(0, 0, 0, 0.04)`): elevasi ringan yang opsional.
- **Hover** (`0 10px 28px -4px rgba(14, 59, 107, 0.12), 0 2px 8px rgba(0, 0, 0, 0.06)`): respons untuk kartu yang dapat dibuka.
- **Dock** (`0 12px 36px -6px rgba(14, 59, 107, 0.18), 0 4px 12px rgba(0, 0, 0, 0.08)`): lapisan navigasi atau aksi yang menempel di atas konten.

### Named Rules
**The Structural Elevation Rule.** Naikkan elemen hanya saat hierarki interaksi memerlukannya; panel biasa dibedakan dengan tone dan border.

## Shapes

Kontrol admin memakai token radius kompak dengan varian lembut; kartu umum memakai token radius card. Navigasi samping mengikuti radius lembut. Dialek area pegawai memakai radius yang lebih bulat. Field menggunakan garis tegas yang dapat dibedakan dari permukaan, bukan outline dekoratif.

## Components

### Buttons
- **Shape:** kontrol kompak dengan radius token admin dan tinggi target minimal 44px, termasuk aksi ikon.
- **Primary:** isian biru SanMal dengan teks putih; warna tetap sama di tema terang dan gelap.
- **Secondary:** outline/netral; pada tema gelap menjadi transparan dengan border kontrol.
- **Ghost:** tanpa isian saat diam, lalu memakai permukaan sekunder saat hover.
- **Danger:** isian merah untuk aksi destruktif.
- **Hover / Focus:** transisi singkat pada respons permukaan; fokus keyboard memakai outline 2px dengan offset 2px. Tombol nonaktif meredup dan memakai cursor terlarang.

### Chips
- **Style:** badge status admin berupa label ringkas dengan border semantic; warna teks mengikuti token status.
- **State:** warna success, warning, danger, info, dan neutral menyatakan status, bukan dekorasi.

### Cards / Containers
- **Corner Style:** token radius card untuk kartu umum; radius area pegawai mengikuti dialeknya bila komponen menggunakannya.
- **Background:** permukaan kartu tematik yang berbeda dari latar halaman.
- **Shadow Strategy:** tanpa bayangan secara default. Elevasi hover hanya untuk permukaan yang benar-benar dapat dibuka.
- **Border:** garis tipis token SanMal, disesuaikan dengan tema.
- **Internal Padding:** mengikuti token komponen dan bertambah pada breakpoint lebih lebar.

### Inputs / Fields
- **Style:** latar kontrol tematik, teks primer, dan border kontrol yang kontras.
- **Focus:** ring 2px dengan offset 2px memakai token fokus aktif.
- **Error / Disabled:** pesan error memakai warna danger; kontrol nonaktif menunjukkan cursor terlarang. Checkbox memperlihatkan centang dan state indeterminate dengan warna brand.

### Navigation
- **Desktop:** sidebar "Calibration Rail" berlatar navy dengan grid datum 32px, garis datum kuning 4px di tepi atas, dan busur kalibrasi di pojok kanan atas (dimatikan saat collapse). Logo tampil di plakat terang seperti panel auth; plat jam WITA memakai motif chip hero. Ikon konsisten 20px, label berbahasa Indonesia. Item idle berwarna biru kalibrasi dan menjadi putih saat hover; item aktif berupa plat putih translusen dengan cincin hairline, label putih, dan ikon kuning (tanpa garis aksen kiri). Judul grup diikuti hairline dan berubah menjadi separator ringkas saat sidebar collapse; rail sempit menampilkan tanda logo. Penghitung memakai pil kuning dengan angka navy.
- **Mobile:** header responsif; area pegawai menyediakan navigasi bawah dengan aksi absensi sebagai aksi utama.
- **Focus:** navigasi mempertahankan fokus keyboard yang terlihat.

## Do's and Don'ts

### Do:
- **Do** pertahankan biru SanMal sebagai warna aksi utama dan gunakan kuning hanya sebagai aksen/penanda (garis datum, ikon aktif, penghitung).
- **Do** dukung tema terang dan gelap melalui token tematik, bukan warna statis per halaman.
- **Do** gunakan warna semantic sesuai status dan konteks, termasuk pasangan teks dengan kontras yang sesuai.
- **Do** pertahankan kontras minimal 3:1 pada tepi kontrol agar batas komponen dapat dikenali.
- **Do** pertahankan tipografi Plus Jakarta Sans dan angka tabular untuk data operasional.
- **Do** gunakan tone dan border untuk struktur; simpan bayangan untuk elevasi yang bermakna.

### Don't:
- **Don't** mengganti karakter aplikasi dengan pola generik yang terasa seperti template AI.
- **Don't** menambahkan aksen dekoratif yang tidak membantu membaca status atau menyelesaikan tugas.
- **Don't** memakai kuning sebagai isian tombol utama dengan teks putih.
- **Don't** memberi bayangan permanen pada semua kartu dan panel.
