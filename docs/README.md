# Dokumen Proyek SanMal

Kumpulan referensi untuk agent (dan manusia) yang bekerja di repo ini. **Kode
adalah sumber kebenaran**; dokumen diperbarui terakhir pada commit `e5a840f`.

| Dokumen | Isi |
|---|---|
| [`ARCHITECTURE.md`](ARCHITECTURE.md) | Orientasi: stack, struktur, siklus request, alur auth, konvensi UI, timezone, testing, checklist menambah fitur, build/release |
| [`ROUTES.md`](ROUTES.md) | Semua endpoint HTTP (104 route), middleware, role, action, halaman Livewire, command terjadwal |
| [`CONTROLLERS.md`](CONTROLLERS.md) | Controller HTTP + komponen Livewire: method, dependency, catatan (redirect, dead code) |
| [`SERVICES.md`](SERVICES.md) | Service, Action, Enum, Support/Data, Export, Notification, aturan zona waktu |
| [`EMPLOYEE_FLOWCHART.md`](EMPLOYEE_FLOWCHART.md) | Flowchart penggunaan web dari login sampai aktivitas utama role employee |
| [`GLOSSARY.md`](../GLOSSARY.md) | Glossary: istilah domain, konvensi penamaan, aturan enum, zona waktu, arsitektur |

## Aturan umum

- Indonesian URI & copy UI; token warna `sanmal-*`; komponen `x-ui.*`.
- DB UTC, pelaporan `config('sanmal.reporting_timezone')` (default `Asia/Makassar`).
- Jangan hardcode `Asia/Makassar`; jangan membuat controller untuk halaman yang
  sudah Livewire; jangan menambah `FormRequest` (validasi inline).

## Regenerasi

```bash
php artisan route:list --except-vendor --json   # route aplikasi
php artisan route:list --json                   # termasuk paket
```

Bila route/controller/enum berubah, perbarui dokumen terkait di batch yang sama.
