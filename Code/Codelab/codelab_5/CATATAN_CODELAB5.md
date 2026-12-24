# Catatan Codelab 5 — Autentikasi JWT, Middleware & File Storage

Dokumen ini untuk persiapan tanya jawab dengan asisten. Berisi: apa yang dikerjakan, pastebin mana untuk file apa, dan jawaban siap pakai.

---

## 1. Daftar Pastebin (dari modul) — 7 link, semua masih aktif

| Link | Untuk file | Dipakai di langkah |
|---|---|---|
| <https://pastebin.com/p4ArQEjs> | `app/Http/Requests/RegisterRequest.php` | A4 |
| <https://pastebin.com/VVKQe7A5> | `app/Http/Requests/LoginRequest.php` | A4 |
| <https://pastebin.com/Z5W3kVdD> | `app/Http/Controllers/AuthController.php` | A4 |
| <https://pastebin.com/EEAWvBT5> | `app/Http/Requests/StoreBookRequest.php` | A7 |
| <https://pastebin.com/bctGwyga> | `app/Http/Resources/BookResource.php` | A7 |
| <https://pastebin.com/CtLstGM0> | `app/Http/Controllers/BookController.php` | A7 |
| <https://pastebin.com/rMrX82pS> | `resources/views/books/index.blade.php` | B3 |

**Penting:** pastebin **tidak** berisi route, model `User`, `config/auth.php`, atau `BookWebController`. Itu semua berasal dari **screenshot modul** yang diketik ulang di panduan.

---

## 2. Ringkasan perubahan

### File baru (10)

| File | Sumber |
|---|---|
| `config/jwt.php` | auto-generate `vendor:publish` |
| `config/cors.php` | auto-generate `config:publish cors` |
| `app/Http/Controllers/AuthController.php` | **pastebin Z5W3kVdD** |
| `app/Http/Requests/RegisterRequest.php` | **pastebin p4ArQEjs** |
| `app/Http/Requests/LoginRequest.php` | **pastebin VVKQe7A5** |
| `app/Http/Controllers/BookWebController.php` | screenshot modul Gambar 5.4 |
| `resources/views/books/index.blade.php` | **pastebin rMrX82pS** |
| `database/migrations/..._add_file_path_to_books_table.php` | modul §4.3 |
| `public/storage` (symlink) | `php artisan storage:link` |
| `JWT_SECRET` di `.env` | `php artisan jwt:secret` |

### File diubah (9)

| File | Perubahan |
|---|---|
| `config/auth.php` | tambah guard `api` (`driver => 'jwt'`) |
| `app/Models/User.php` | `implements JWTSubject` + `getJWTIdentifier()` + `getJWTCustomClaims()` |
| `app/Models/Book.php` | `$fillable` + `'file_path'` |
| `routes/api.php` | ditulis ulang (public vs protected) |
| `routes/web.php` | tambah route `/books` |
| `app/Http/Requests/StoreBookRequest.php` | ditimpa **pastebin EEAWvBT5** |
| `app/Http/Resources/BookResource.php` | ditimpa **pastebin bctGwyga** |
| `app/Http/Controllers/BookController.php` | ditimpa **pastebin CtLstGM0** |
| `composer.json` / `composer.lock` / `vendor/` | `tymon/jwt-auth` ^2.3 |

### Tidak diubah
`MemberController.php` — **tidak disentuh sama sekali**, sesuai keputusan (Opsi 2).

---

## 3. Satu penyimpangan dari panduan (dan alasannya)

Panduan §A5 menulis:

```php
Route::post('members/{id}/borrow-book', ...);
Route::patch('members/{id}/return-book/{book_id}', ...);
```

Yang dipakai:

```php
Route::post('members/{member}/borrow-book', ...);
Route::patch('members/{member}/return-book/{book}', ...);
```

**URL yang diakses di Postman tetap identik**: `/api/members/1/borrow-book` dan `/api/members/1/return-book/2`. Yang berubah hanya nama placeholder di file route.

**Alasan:** Route Model Binding Laravel mencocokkan **nama parameter route** dengan **nama variabel di method controller**. `MemberController` memakai `Member $member, Book $book`. Kalau route memakai `{id}`/`{book_id}`, binding tidak jalan — Laravel menyuntik instance model **kosong baru**.

**Sudah dibuktikan lewat tes:** dengan route `{id}`/`{book_id}` persis panduan, `PATCH /return-book` mengembalikan **HTTP 200 "Buku berhasil dikembalikan"** (seolah sukses), tapi di database buku **tetap** `member_id=2, is_available=false` — tidak berubah. Ini "pesan sukses palsu", lebih berbahaya daripada error.

---

## 4. Hasil pengujian (23 tes, semua lolos)

| # | Tes | Hasil |
|---|---|---|
| 1 | `POST /api/auth/register` valid | 201 ✅ |
| 2 | register email duplikat | 422 "Email already exists" ✅ |
| 3 | login password salah | 401 ✅ |
| 4 | login benar | 200 + token ✅ |
| 5 | `GET /api/auth/me` tanpa token | 401 ✅ |
| 6 | `GET /api/auth/me` + Bearer | 200 + data user ✅ |
| 7 | `POST borrow-book` tanpa token | 401 ✅ |
| 8 | `POST borrow-book` + token | 200, DB: `member_id=2, avail=false` ✅ |
| 9 | `PATCH return-book` + token | 200, DB: `member_id=NULL, avail=true` ✅ |
| 10 | return buku milik member lain | 403 ✅ |
| 11 | `GET /api/books` tanpa token (public) | 200 ✅ |
| 12 | `POST /api/books` + gambar | 201 + `file_url` ✅ |
| 13 | buka `file_url` di browser | 200, gambar tampil ✅ |
| 14 | file tersimpan di `storage/app/public/books/` | ada ✅ |
| 15 | upload `.pdf` | 422 ✅ |
| 16 | upload tanpa `title` | 422 ✅ |
| 17 | upload tanpa file | 201, `file_url: null` ✅ |
| 18 | update `POST + _method=PATCH` + file baru | 200, file lama terhapus ✅ |
| 19 | update PATCH raw JSON tanpa file | 200 ✅ |
| 20 | logout | 200 ✅ |
| 21 | `me` pakai token setelah logout | 401 ✅ |
| 22 | Blade `/books` | 200, tabel tampil ✅ |
| 23 | route debug `{id}`/`{book_id}` (pembanding) | 200 tapi DB tidak berubah ❌ |

---

## 5. Jawaban siap pakai untuk pertanyaan asisten

### Kenapa JWT, bukan Sanctum?
Sanctum sudah terpasang di project, tapi modul 5 secara eksplisit meminta `tymon/jwt-auth`. Perbedaannya: Sanctum menyimpan token di database (`personal_access_tokens`), sedangkan JWT bersifat *stateless* — token membawa klaimnya sendiri dan diverifikasi lewat signature, tanpa query ke database.

### Apa itu `JWTSubject`?
Interface dari `tymon/jwt-auth` yang wajib diimplementasikan model `User`. Dua method-nya:
- `getJWTIdentifier()` → nilai yang disimpan di klaim `sub` (biasanya primary key user)
- `getJWTCustomClaims()` → klaim tambahan (di codelab ini kosong `[]`)

### Kenapa guard `api` pakai `driver => 'jwt'`?
Guard menentukan *bagaimana* user diautentikasi. `web` pakai `session`, `api` pakai `jwt`. Tanpa guard ini, `auth('api')` tidak akan tahu cara memverifikasi token.

### Kenapa `auth('api')` bukan `auth()`?
`auth()` tanpa argumen memakai guard default dari `config/auth.php` → `web` (session). Untuk JWT harus eksplisit `auth('api')`.

### Apa itu middleware `auth:api`?
Middleware yang memeriksa token JWT sebelum request masuk ke controller. Tidak ada token / token tidak valid → request diputus dengan 401, controller tidak pernah dijalankan.

### Beda public route dan protected route di project ini?
- **Public:** `GET /api/books`, `GET /api/books/{book}`, `POST /api/auth/register`, `POST /api/auth/login`
- **Protected:** `GET /api/auth/me`, `POST /api/auth/logout`, `POST /api/members/{member}/borrow-book`, `PATCH /api/members/{member}/return-book/{book}`

### Kenapa `POST /api/books` tidak dilindungi?
Modul hanya memasang `auth:api` pada borrow dan return. Ini **kelemahan** dari modul — `apiResource('books')` otomatis membuat POST/PUT/PATCH/DELETE yang terbuka tanpa login. Perbaikannya: `Route::apiResource('books', BookController::class)->except(['index','show'])->middleware('auth:api');`. Kalau ditanya, akui ini dan tunjukkan solusinya.

### Apa itu Bearer Token?
Format pengiriman token lewat header: `Authorization: Bearer <token>`. Kata "Bearer" menandakan token itu kredensial pemegang akses.

### Kenapa `store('books', 'public')`?
- Argumen 1 = folder tujuan (`storage/app/public/books/`)
- Argumen 2 = disk yang dipakai (`public`)
- Return value = path relatif (`books/xxxx.png`) yang disimpan ke database

### Kenapa `storage:link`?
File di `storage/app/public` tidak bisa diakses lewat URL. `storage:link` membuat symlink `public/storage` → `storage/app/public`, sehingga `asset('storage/' . $path)` bisa dibuka browser. File **tidak dipindah**, hanya dibuatkan jalan akses.

### Beda disk `local` dan `public`?
- `local` → `storage/app/private`, **tidak** ada URL publik. Untuk file sensitif.
- `public` → `storage/app/public`, bisa diakses lewat symlink. Untuk cover/gambar.

### Kenapa PATCH upload harus pakai `_method`?
PHP **tidak** mem-parsing body `multipart/form-data` pada method PATCH/PUT — hanya pada POST. Solusinya kirim sebagai POST lalu tambahkan field `_method=PATCH`. Laravel membaca `_method` lebih dulu (method spoofing), sehingga route `PATCH` yang terpanggil dan `$this->isMethod('PATCH')` di `StoreBookRequest` bernilai true.

### Kenapa `file_path` di-`except` dari `safe()`?
Supaya nilai string dari form tidak masuk sebagai path. Path asli didapat dari `$request->file('file_path')->store(...)`. Kalau tidak di-except, `file_path` akan berisi nama file asli upload (misal `cover.png`), bukan path tersimpan.

### Kenapa ada `try/catch` di `store()` dan `update()`?
Kalau insert/update database gagal, file yang sudah terlanjur tersimpan dihapus lagi supaya tidak jadi file yatim (orphan). Saat update, file lama baru dihapus **setelah** update berhasil — supaya kalau update gagal, file lama tidak hilang.

### Beda 401 dan 403?
- **401 Unauthorized** = belum terautentikasi (belum login / token tidak valid)
- **403 Forbidden** = sudah terautentikasi, tapi tidak berhak (contoh: return buku milik member lain)

### Apa itu CORS?
Mekanisme browser yang membatasi request lintas origin. Origin = scheme + host + port. `localhost:5173` (React) vs `localhost:8000` (Laravel) adalah origin berbeda. Blade tidak butuh CORS karena satu origin.

### Kenapa `supports_credentials => false`?
Karena JWT dikirim lewat header `Authorization`, bukan cookie. Kalau `true` digabung `allowed_origins => ['*']`, browser menolaknya (kombinasi tidak valid).

### Kenapa model User tidak perlu `HasApiTokens`?
Itu milik Sanctum. Untuk JWT cukup `implements JWTSubject`.

### Apa isi token JWT?
Tiga bagian dipisah titik: **Header** (algoritma, mis. HS256), **Payload** (klaim: `sub` = user id, `iat`, `exp`, dll), **Signature** (hasil tanda tangan pakai `JWT_SECRET`, untuk memastikan token tidak diubah).

---

## 6. Kalau asisten bertanya soal error/bug

**"Ada yang error waktu dikerjakan?"**

Jawab: ya, dua hal, dan keduanya **bukan dari codelab_4**:

1. **Route `{id}`/`{book_id}` di panduan** tidak cocok dengan `MemberController` (`Member $member, Book $book`). Sudah dibuktikan: respons 200 tapi database tidak berubah. Solusinya menyamakan nama parameter route jadi `{member}`/`{book}` — URL tetap sama.

2. **`is_available` bernilai `null` di respons JSON** setelah `POST /api/books`. Penyebabnya `BookResource` versi pastebin tidak memuat `is_available`, sehingga nilainya jatuh ke default `null`. Data di database tetap benar (`default 1`). Ini bawaan kode pastebin, bukan kesalahan migration atau model.

**"Codelab sebelumnya ada yang salah?"**

Tidak. `MemberController`, `Book`, `User`, dan migration `books` dari codelab_4 sudah benar semua. Method `borrowBook`/`returnBook` lengkap dan logikanya tepat. Yang bentrok murni karena modul mengubah **nama route dan parameter**-nya (`borrow` → `borrow-book`, `POST` → `PATCH`, `{member}` → `{id}`).

---

## 7. Checklist Postman (dari panduan §5)

Pakai header `Accept: application/json` di level collection, dan **Inherit auth from parent** untuk request protected.

| # | Request | Harapan |
|---|---|---|
| 1 | `POST /api/auth/register` | 201 |
| 2 | `POST /api/auth/register` email sama | 422 |
| 3 | `POST /api/auth/login` salah | 401 |
| 4 | `POST /api/auth/login` benar | 200 + token |
| 5 | `GET /api/auth/me` tanpa token | 401 |
| 6 | `GET /api/auth/me` + Bearer | 200 |
| 7 | `POST /api/members/{id}/borrow-book` tanpa token | 401 |
| 8 | `POST /api/members/{id}/borrow-book` + token, body `{"book_id":1}` | 200 |
| 9 | `GET /api/books` tanpa token | 200 |
| 10 | `POST /api/books` form-data + gambar | 201 + `file_url` |
| 11 | Buka `file_url` di browser | gambar tampil |
| 12 | Update buku (`POST` + `_method=PATCH`) | 200 |
| 13 | `POST /api/auth/logout` lalu `me` | 401 |

**Catatan Postman:** untuk `borrow-book`, body pakai JSON `{"book_id": 1}` (bukan form-data). Untuk upload buku, body pakai **form-data** dengan `file_path` bertipe **File**.
