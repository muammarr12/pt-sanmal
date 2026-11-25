# Direction Contract — admin.pengajuan (index)

## Mode
Operate — visitor datang untuk menyelesaikan tugas: meninjau dan mengambil keputusan atas pengajuan dalam satu halaman.

## THESIS
Satu halaman administrasi yang menampilkan semua jenis pengajuan (permohonan cuti/izin/sakit, lembur, koreksi absensi, reset password) dengan filter interaktif, tabel sortable, dan aksi detail yang jelas. Menolak tampilan statis yang memuat ulang halaman pada setiap perubahan filter, dan menolak style pill pada tombol status/tab.

## OWN-WORLD
Dunia SanMal yang sudah berlaku di project: biru (`#2563eb`) sebagai aksi utama, kuning aksen sempit, font Plus Jakarta Sans, angka tabular, tone dan border untuk struktur. Tidak ada rounded-full/pill pada tab maupun tombol status. Radius md/lg, border untuk pemisah struktur.

## STORY
Pengguna (admin/superadmin) membuka halaman, melihat 4 kartu metrik ringkasan, memilih tab jenis pengajuan, menyaring dengan rentang tanggal + status + jenis cuti (hanya tab permohonan), menurutkan tabel, lalu membuka detail suatu pengajuan untuk keputusan.

## FIRST VIEWPORT
Header halaman dengan judul "Daftar Pengajuan" dan tombol Ekspor di kanan. Di bawahnya 4 kartu metrik (Total, Menunggu, Disetujui, Ditolak). Panel filter collapsible (rentang tanggal, status cepat, jenis cuti). Tab list 4 entri non-pill. Tabel sortable desktop (Pegawai, Jenis/Detail, Periode, Diajukan, Status, Aksi) atau kartu mobile per item. Tombol "Buka detail" pada setiap baris/kartu.

## FORM
Komponen web standar (tombol, tab, input tanggal, select, tabel sortable, kartu). Tidak ada kontrol mahal atau kostum dunia. Livewire dengan properti `#[Url]` menyimpan state filter/sort di query string.

## FINISH
unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance.