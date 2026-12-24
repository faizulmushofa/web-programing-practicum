# Panduan Pengujian Postman — FlipPlay API

Collection [`FlipPlay_Modul5.postman_collection.json`](FlipPlay_Modul5.postman_collection.json) mencakup seluruh endpoint pada `routes/api.php`:
- **Auth**: `register` (`user` / `creator`, `admin` ditolak `422`), `login`, `me`, `logout`
- **Media Katalog**: `GET /api/media`, `GET /api/media/{media}`, dan `POST/PATCH/DELETE /api/media` khusus `admin`
- **Creator Studio**: `GET/POST/PATCH/DELETE /api/creator/contents` (`creator` milik sendiri, `admin` semua konten creator, `user` ditolak `403`)
- **Bookmark**: `GET/POST/DELETE /api/users/{user}/media` (pemilik atau `admin`; user lain ditolak `403`)
- **Admin - Users & Roles**: `GET /api/roles`, `GET /api/roles/{role}`, serta `GET/POST/PATCH/DELETE /api/users`

## Langkah Pengujian
1. Import `FlipPlay_Modul5.postman_collection.json` ke Postman.
2. Isi variable `base_url`:
   - Lokal / Docker: `http://localhost:8000`
   - Production: `https://flip-play.fly.dev`
3. Jalankan **Login Admin**, **Login Creator1**, dan **Login User1** di folder **Auth**, lalu salin `token` masing-masing ke header `Authorization: Bearer <token>` di folder terkait.
4. Pada request upload di **Creator Studio** atau **Media Katalog**, pilih file dari `fixtures/`:
   - `thumbnail-valid.png` / `thumbnail-update.png` untuk upload valid (`201` / `200`).
   - `invalid-document.pdf` untuk uji validasi gagal (`422`).
5. Jalankan **Auth → Logout** paling akhir.
