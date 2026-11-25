# Direction Contract — admin.pengajuan (index)

## Mode
Operate — visitor datang untuk menyelesaikan tugas: meninjau dan mengambil keputusan atas pengajuan dalam satu halaman.

## THESIS
Satu halaman administrasi berstruktur SanMal Operational Workbench yang menampilkan semua jenis pengajuan (permohonan cuti/izin/sakit, lembur, koreksi absensi, reset password) dengan navigasi tab underline reaktif di atas, summary strip 1-panel, serta toolbar filter yang menyatu langsung dengan tabel sortable.

## OWN-WORLD
Dunia SanMal: biru (`#0e3b6b`) sebagai aksi utama dan indikator tab/filter aktif, kuning aksen sempit untuk perhatian antrean pending, font Plus Jakarta Sans, angka tabular (`IBM Plex Sans` / `sanmal-numeric`), tone dan border untuk struktur. Tanpa pill pada tab maupun filter status; header tabel sentence-case tanpa all-caps atau separator titik tengah (`·`).

## STORY
Pengguna (admin/superadmin) membuka halaman, memilih tab jenis pengajuan dengan indikator jumlah pending, melihat strip ringkasan metrik, menyaring lewat toolbar pencarian + tanggal + status + jenis cuti (khusus permohonan) tepat di atas tabel, lalu membuka detail pengajuan untuk keputusan.

## FIRST VIEWPORT
Header halaman "Daftar Pengajuan" + tombol Ekspor. Tepat di bawahnya tab list 4 entri (underline style). Di bawahnya 1 strip ringkasan 4 kolom (Menunggu, Ditampilkan, Disetujui, Ditolak). Di bawahnya kartu daftar data dengan toolbar filter terintegrasi dan tabel sortable dengan padding tepi lega (`first:!ps-5 last:!pe-5`).

## FORM
Komponen web standar (tab underline Livewire reaktif, input pencarian, date-picker rentang, select, filter status netral, tabel sortable). Livewire dengan properti `#[Url]` menyimpan state tab/filter/search/sort di query string.

## FINISH
Unreviewed and undocumented is unfinished; verified by automated feature tests for Livewire state, query accuracy, sorting, metrics, and export parity.
