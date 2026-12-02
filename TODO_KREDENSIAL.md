# TODO List: Perbaikan Kredensial Awal Pegawai

- [ ] 1a. Tambahkan `TEMPORARY_PASSWORD_TTL_HOURS` di `EmployeeAccountCredential`.
- [ ] 1b. Update `CreateEmployee` untuk mengisi `temporary_password_expires_at`.
- [ ] 1c. Update `RotateTemporaryPassword` untuk menggunakan konstanta TTL.
- [ ] 2. Update `RevealTemporaryPassword` (tolak expired, kirim hanya password).
- [ ] 3. Tulis ulang JS `temporary-password-copy.js`.
- [ ] 4. Ganti kartu di `edit.blade.php`.
- [ ] 5. Persingkat pesan flash di `AdminEmployeeController`.
- [ ] 6a. Perbaiki grid ringkasan akun di mobile.
- [ ] 6b. Perbaiki tombol × pada date-picker `joined_at` di `edit.blade.php`.
- [ ] 7a. Perbarui test lama.
- [ ] 7b. Tambahkan test baru (1-7).
- [ ] 8. Verifikasi: Pint, PHPStan, npm run build, tes manual.
- [ ] 9. Commit & Push.
