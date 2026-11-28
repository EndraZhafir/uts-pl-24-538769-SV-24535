# Rencana Implementasi: Fitur Catatan Progres Baca (Reading Notes)

Setiap langkah di bawah berdiri sendiri dengan indikator selesai/gagal yang jelas dan dikerjakan tepat dalam **satu commit Git** secara berurutan.

## Langkah 1 — Dokumen Spesifikasi, Desain Data, Kontrak API, & Rencana Kerja
- **Cakupan:** Membuat `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md` di root repository.
- **Kriteria Selesai / Gagal:** Selesai apabila keempat berkas tersimpan lengkap, saling konsisten (endpoint, field, status code, dan constraint), dan valid sintaks YAML/Markdown tanpa menulis kode implementasi. Gagal apabila ada salah satu dokumen wajib yang belum lengkap atau aturan bisnis antar-dokumen bertentangan.
- **Target Commit:** `docs: add PRD, ERD, OpenAPI contract, and work plan for reading notes`

## Langkah 2 — Migrasi Database & Model Eloquent
- **Cakupan:** Membuat migrasi `backend/database/migrations/2026_11_28_000001_create_reading_notes_table.php`, model `backend/app/Models/ReadingNote.php`, serta menambahkan relasi `readingNotes()` pada `Book.php` dan `User.php`.
- **Kriteria Selesai / Gagal:** Selesai apabila migrasi berjalan bersih (`php artisan migrate:fresh`), tabel `reading_notes` memiliki foreign key ke `books` dan `users`, indeks unik `(user_id, book_id, page_number)`, kolom `note` nullable, serta seluruh test lama tetap hijau. Gagal apabila migrasi error atau ada constraint database dari `erd.md` yang tidak terpasang.
- **Target Commit:** `feat(db): add reading_notes migration with DB constraints and Eloquent relations`

## Langkah 3 — Penulisan Feature Test Acceptance Criteria (Test-First / Merah)
- **Cakupan:** Membuat `backend/tests/Feature/ReadingNoteTest.php` yang menguji seluruh acceptance criteria (`AC-1` hingga `AC-5`: penolakan buku `unread` 422, penolakan permintaan ke-4 422, penolakan halaman duplikat 422, list/create 200/201, delete 200 membuka kuota, isolasi user 403, dan auth 401).
- **Kriteria Selesai / Gagal:** Selesai apabila test sudah ter-commit sebelum kode controller/route dibuat dan eksekusi `composer test` / `php artisan test` berakhir **gagal (merah)** pada kasus uji `ReadingNoteTest`. Gagal apabila test belum menguji rule yang bisa gagal atau kode endpoint sudah ikut ter-commit.
- **Target Commit:** `test(notes): add failing feature tests for reading notes acceptance criteria`

## Langkah 4 — Implementasi Backend API & Aturan Bisnis (Hijau)
- **Cakupan:** Membuat `backend/app/Http/Controllers/ReadingNoteController.php` dan mendaftarkan route pada `backend/routes/api.php` tanpa menyentuh berkas tes di `backend/tests/`.
- **Kriteria Selesai / Gagal:** Selesai apabila `composer test` / `php artisan test` berubah menjadi **hijau (seluruh test lolos)** dan `git diff` pada folder `backend/tests/` kosong sejak Langkah 3. Gagal apabila masih ada test merah atau file test diubah agar lolos.
- **Target Commit:** `feat(backend): implement ReadingNoteController and API routes`

## Langkah 5 — Integrasi Frontend Vue SPA & Verifikasi Docker Compose
- **Cakupan:** Memperbarui `frontend/src/views/DashboardView.vue` untuk menambahkan tombol `Catatan` dan modal daftar/tambah/hapus catatan baca yang menampilkan error validasi/aturan bisnis `422` dari backend, lalu membangun dan menjalankan stack lewat `docker compose`.
- **Kriteria Selesai / Gagal:** Selesai apabila `npm run build` sukses tanpa error dan fitur tambah/lihat/hapus catatan serta penolakan aturan `422` berfungsi langsung dari frontend di browser pada stack `docker compose`. Gagal apabila build gagal atau frontend tidak terhubung ke endpoint backend di Docker.
- **Target Commit:** `feat(frontend): add reading notes modal UI in DashboardView`
