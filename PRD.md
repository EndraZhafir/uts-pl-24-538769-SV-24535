# PRD: Catatan Progres Baca (Reading Notes)

## Masalah
Aplikasi MyBook Catalog saat ini hanya mencatat status baca buku secara umum (`unread`, `reading`, `completed`) pada tabel `books`. Pengguna belum memiliki cara untuk menyimpan penanda bab atau nomor halaman terakhir beserta ringkasan singkat dari buku yang sedang atau telah dibaca, sehingga sulit melacak progres bacaan ketika membuka katalog kembali.

## Penggunanya Siapa
Pengguna terautentikasi (akun yang masuk menggunakan Laravel Sanctum token pada aplikasi MyBook Catalog) yang ingin mencatat, melihat, dan menghapus penanda progres baca untuk buku pada katalog.

## Out of Scope
- Fitur berbagi catatan antar-pengguna atau komentar publik.
- Pengubahan isi (`PUT`/`PATCH`) catatan yang sudah disimpan (jika perlu koreksi, pengguna menghapus lalu membuat ulang).
- Unggahan lampiran gambar, kutipan file PDF, atau pengingat jadwal baca otomatis.

## Acceptance Criteria
1. **AC-1 (Aturan Bisnis Non-Tebak — Buku `unread` Ditolak 422):** Permintaan `POST /api/books/{book}/notes` pada buku yang memiliki `books.status = 'unread'` wajib ditolak dengan HTTP status `422` dan pesan `"Catatan baca hanya dapat ditambahkan untuk buku berstatus reading atau completed."`, tanpa menyimpan baris baru ke `reading_notes`.
2. **AC-2 (Aturan Bisnis Non-Tebak — Batas Maksimal 3 Catatan per Buku per Pengguna):** Setiap pengguna hanya boleh menyimpan maksimal 3 catatan baca aktif pada satu buku yang sama. Permintaan ke-4 (`POST /api/books/{book}/notes`) dari pengguna yang sama pada buku tersebut wajib ditolak dengan HTTP status `422` dan pesan `"Maksimal 3 catatan baca per buku telah tercapai."`.
3. **AC-3 (Keunikan Halaman & Validasi Input Ditolak 422):** Permintaan `POST /api/books/{book}/notes` dengan `page_number` yang sudah pernah dicatat pengguna yang sama pada buku yang sama, atau payload tidak valid (`chapter_label` kosong / lebih dari 50 karakter, `page_number < 1`), wajib ditolak dengan HTTP status `422`.
4. **AC-4 (Tambah & Daftar Catatan Berjalan Normal):** Pengguna terautentikasi dapat menambahkan catatan baca pada buku berstatus `reading` atau `completed` (dengan kolom `note` opsional/nullable) dan memperoleh respons HTTP `201`, serta melihat daftar catatannya terurut menaik berdasarkan `page_number` lewat `GET /api/books/{book}/notes` (HTTP `200`).
5. **AC-5 (Hapus Catatan Membuka Kuota, Isolasi Kepemilikan, & Auth):** Menghapus catatan milik sendiri lewat `DELETE /api/books/{book}/notes/{note}` mengembalikan HTTP `200` dan mengosongkan slot kuota agar pengguna dapat menambah catatan baru lagi. Request tanpa token ditolak `401`, resource buku/catatan yang tidak ada ditolak `404`, dan upaya menghapus catatan milik pengguna lain ditolak `403`.
