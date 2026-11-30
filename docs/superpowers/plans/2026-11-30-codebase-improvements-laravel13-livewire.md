# Rencana Perbaikan Codebase — Laravel 13 + Livewire 4

## Target
Branch: `feature/codebase-improvements-laravel13-livewire`
Hosting: cPanel ZIP (no SSH/GitHub), `sanmal.leonsmith.online`

## Tugas (urutan eksekusi)

| ID | Prioritas | Tugas | Status |
|----|-----------|-------|--------|
| p1-1 | High | Pindahkan View Composer (AppSidebarComposer) dari AppServiceProvider ke service provider terpisah | Selesai |
| p1-2 | High | Pecah komponen Livewire AdminPengajuan (~542 baris) ke PengajuanListingService + PengajuanFilterForm | Pending |
| p1-3 | High | Ganti inline closure redirect di routes/web.php dengan controller static | Pending |
| p1-4 | Medium | Tambah withExceptions() di bootstrap/app.php untuk custom exception handling production | Pending |
| p2-1 | Medium | Migrasi Livewire\Component → Livewire\LivewireComponent di 4 komponen | Selesai |
| p2-2 | Low | Adopsi Livewire\Form untuk form-state dan validasi di komponen terkait | Pending |

## Verifikasi Global
- `php -l` semua file PHP yang diubah: no syntax errors
- `npm run build`: exit 0
- `bash -n scripts/build-release.sh`: exit 0
