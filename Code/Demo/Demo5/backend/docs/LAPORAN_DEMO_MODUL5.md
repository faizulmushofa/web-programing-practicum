# LAPORAN DEMO MODUL 5 — FlipPlay API

**Autentikasi JWT, Middleware, RBAC & File Upload (Creator Studio)**
Lanjutan API FlipPlay dari Demo Modul 4.

Dokumen ini berisi: (1) ringkasan yang dikerjakan, (2) peta requirement → file → cara membuktikan,
(3) alur pengujian (Postman + otomatis), (4) asumsi/penyimpangan, (5) bank pertanyaan asisten + jawaban.

---

## 1. Ringkasan

Demo Modul 5 dibangun **di atas project FlipPlay Demo Modul 4** (tidak membuat project/tabel baru untuk konten).
Fitur Modul 4 (CRUD `media`, `users`, koleksi `user-media`) **tetap berjalan**, ditambah:

- **Autentikasi JWT** (`php-open-source-saver/jwt-auth`): register, login, me, logout. Token logout masuk blacklist.
- **Public vs Protected route** dipisah tegas dengan route group + `auth:api`.
- **RBAC** tiga role: `user` (default), `creator`, dan `admin`. Role **tidak** bisa diisi dari register; akun creator/admin dibuat lewat **seeder**.
- **Creator Studio**: CRUD konten (`/api/creator/contents`) yang bisa diakses role `creator` (hanya kontennya sendiri) dan `admin` (semua konten).
- **File upload**: thumbnail konten, divalidasi tipe (`image`, `mimes:jpg,jpeg,png,webp`) & ukuran (`max:10240` = 10 MB), disimpan di disk **public**, URL publik dikembalikan (`thumbnail_url`).

### Keputusan desain (sesuai dokumen `docs/MODUL_5_PEMWEB_DEMO_FLIPPLAY.md`)

- Resource konten = **`Media`** (katalog FlipPlay Modul 4). **Tidak** membuat tabel `contents` baru (aturan dokumen: jangan buat tabel duplikat). Ditambah kolom `user_id` (pemilik) dan `thumbnail_path` (file) lewat migration baru.
- Field upload = **`thumbnail`**, URL di response = **`thumbnail_url`**.
- Middleware role = **`CheckRole`**, alias **`role`**, urutan **`auth:api` → `role:creator,admin`**. `CheckRole` meloloskan `admin` ke semua route (superuser); `CreatorContentController::ensureOwner()` membuat admin boleh semua konten, creator hanya miliknya.

---

## 2. Peta requirement → file → bukti

| # | Requirement | File yang mengimplementasikan | Bukti (Postman / test) |
|---|---|---|---|
| 1 | JWT sebagai mekanisme autentikasi | `config/auth.php` (guard `api` driver `jwt`), `config/jwt.php`, `.env` (`JWT_SECRET`) | Login mengembalikan `token` |
| 2 | Endpoint `/api/auth/register`, `/login`, `/logout`, `/me` | `routes/api.php`, `app/Http/Controllers/Api/AuthController.php` | `route:list` menampilkan 4 route; A1–A11 |
| 3 | Login kembalikan token; token logout tak bisa dipakai | `AuthController@logout` (`auth('api')->logout()`), `JWT_BLACKLIST_ENABLED=true`, cache persisten | Me setelah logout → 401 (A11) |
| 4 | `auth:api` pada protected; public/protected terpisah (route group); tanpa token ditolak | `routes/api.php` | GET `/api/media` tanpa token 200 (public); GET `/api/auth/me` tanpa token 401 |
| 5 | Minimal 2 role `user` & `creator`, default `user` | migration `add_role_to_users_table` (`default('user')`) | Register → role `user`; seeder → `creator` |
| 6 | Role tidak dari request register; creator via seeder | `RegisterRequest` (tanpa aturan `role`), `User` (`role` **tidak** di `$fillable`), `database/seeders/CreatorSeeder.php` | Register `{"role":"creator"}` → tetap `user` (A3) |
| 7 | Middleware role; role tak berhak ditolak | `app/Http/Middleware/CheckRole.php`, alias di `bootstrap/app.php` | User → Creator Studio = **403** (R3) |
| 8 | Creator Studio CRUD konten | `app/Http/Controllers/Api/CreatorContentController.php`, route `creator.contents.*` | C1, C6–C11 |
| 9 | Creator Studio hanya `creator` & `admin`; user ditolak | Route group `middleware(['auth:api','role:creator,admin'])` + `ensureOwner` | User → 403; creator → hanya miliknya; admin → semua |
| 10 | File upload pada satu resource (thumbnail) | `StoreMediaRequest`/`UpdateMediaRequest` (rule `thumbnail`), `CreatorContentController@store/update` | C1: 201 + `thumbnail_path` & `thumbnail_url` |
| 11 | Validasi tipe & ukuran; disk public; URL publik di response | rule `image`/`mimes`/`max:10240`; `store('thumbnails','public')`; `MediaResource` (`Storage::disk('public')->url`) | `.pdf` → 422 (C4); >10MB → 422 (C5); buka `thumbnail_url` → 200 |
| 12 | Uji Postman skenario sukses & gagal | `postman/FlipPlay_Modul5.postman_collection.json` | 32 request di 6 folder |

### File baru / diubah

**Baru:**
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/CreatorContentController.php`
- `app/Http/Middleware/CheckRole.php`
- `app/Http/Requests/RegisterRequest.php`, `LoginRequest.php`
- `database/migrations/2026_12_09_121621_add_role_to_users_table.php`
- `database/migrations/2026_12_09_121622_add_creator_and_thumbnail_to_media_table.php`
- `database/seeders/CreatorSeeder.php`
- `database/seeders/Userseeders.php`
- `database/seeders/UserMediaSeeder.php` (bookmark `media_user`)
- `app/Http/Controllers/Api/UserMediaController.php`
- `tests/Feature/Module5DemoTest.php` (25 test)
- `postman/…` (collection + fixtures + README)

**Diubah:**
- `config/auth.php` — tambah guard `api` (`jwt`)
- `app/Models/User.php` — `implements JWTSubject` + `getJWTIdentifier()`/`getJWTCustomClaims()`, relasi `contents()`, `role` tetap bukan `$fillable`
- `app/Models/Media.php` — `user_id`, `thumbnail_path` di `$fillable`, relasi `user()`
- `app/Http/Requests/StoreMediaRequest.php`, `UpdateMediaRequest.php` — tambah rule `thumbnail`
- `app/Http/Resources/MediaResource.php` — tambah `thumbnail_path`, `thumbnail_url`, `user_id`
- `routes/api.php` — public/protected group + Creator Studio
- `bootstrap/app.php` — alias `role`, handler `HttpException` agar 403/405 tetap JSON
- `database/seeders/DatabaseSeeder.php` — daftarkan `MediaSeeder`, `Userseeders`, `CreatorSeeder`, `UserMediaSeeder`
- `composer.json` — `php-open-source-saver/jwt-auth`

---

## 3. Alur pengujian

### 3.1 Persiapan

```bash
cd Code/Demo/Demo5
composer install                 # bila belum
php artisan migrate:fresh --seed # 5 akun + konten 2 creator otomatis dibuat
php artisan storage:link
php artisan serve                # http://127.0.0.1:8000
```

Cek `.env`:
- `APP_URL=http://localhost:8000` (agar `thumbnail_url` benar)
- `CACHE_STORE=database` atau `file` — **jangan `array`**, kalau `array` token logout masih bisa dipakai.
- `JWT_SECRET=...` sudah ada (dibuat `php artisan jwt:secret`).

Akun uji (semua password `password123`):

| Email | Role | Keterangan |
|---|---|---|
| `admin@gmail.com` | admin | superuser, akses **semua** konten creator |
| `user1@gmail.com` | user | user biasa (ditolak 403 di Creator Studio) |
| `user2@gmail.com` | user | user biasa |
| `creator1@gmail.com` | creator | punya 2 konten: Petualangan Langit, Misteri Kota Tua |
| `creator2@gmail.com` | creator | punya 2 konten: Samurai Nusantara, Akademi Sihir |

### 3.1b Matriks akses 3 role

| Aksi | user | creator (miliknya) | creator (milik lain) | admin |
|---|---|---|---|---|
| `GET /api/creator/contents` | 403 | 200 (2 item) | — | 200 (semua) |
| `GET /api/creator/contents/{id}` | 403 | 200 | **403** | 200 |
| `PATCH /api/creator/contents/{id}` | 403 | 200 | **403** | 200 |
| `DELETE /api/creator/contents/{id}` | 403 | 200 | **403** | 200 |

Logika: middleware `role:creator,admin` meloloskan creator & admin; `CheckRole` juga meloloskan `admin` ke semua route. Lalu `CreatorContentController::ensureOwner()` mengizinkan admin atas semua konten, sedangkan creator hanya konten `user_id`-nya sendiri.

### 3.2 Pengujian otomatis (cepat & pasti)

```bash
php artisan test --filter=Module5DemoTest
# atau seluruhnya:
php artisan test
```

Hasil: **25 test Demo Modul 5 lolos** (27 total dengan test bawaan), mencakup:
auth (register/login/me/logout/blacklist), RBAC (401/403/200), CRUD Creator Studio,
upload (valid, tipe salah, ukuran besar, ganti & hapus file), kepemilikan konten, dan
public vs protected untuk resource Modul 4.

### 3.3 Pengujian manual di Postman

Import `postman/FlipPlay_Modul5.postman_collection.json`. Urutkan:

**A. Autentikasi**
1. `Register` valid → **201**, cek tabel `users` bertambah, `role=user`.
2. `Register` dengan `"role":"creator"` → **201**, tapi saat login/me role tetap **user**.
3. `Register` email sama → **422**.
4. `Login Creator` → **200** + `token` (otomatis masuk variabel `token_creator`).
5. `Login User` → **200** + token (`token_user`).
6. `Login` password salah → **401**.
7. `Me` tanpa token → **401**; token ngawur → **401**; dengan Bearer creator → **200**.
8. `Logout` → **200**, lalu `Me` pakai token yang sama → **401** (blacklist bekerja).

**B. Public vs Protected**
9. `GET /api/media` tanpa token → **200** (katalog publik).
10. `POST /api/media` tanpa token → **401**.

**C. Creator Studio sebagai CREATOR** (folder Bearer `{{token_creator}}`)
11. `List contents` → **200**.
12. `Create content + thumbnail` (form-data, `thumbnail`=File) → **201**, ada `thumbnail_path` & `thumbnail_url`.
13. Buka `thumbnail_url` di browser → gambar tampil (file di `storage/app/public/thumbnails`).
14. `Create` tanpa `title` → **422**.
15. `Create` thumbnail `.pdf` → **422** (validasi tipe).
16. `Show` detail → **200**; `Show` id tak ada → **404**.
17. `Update` via **POST + `_method=PATCH`** + thumbnail baru → **200**, file lama terhapus.
18. `Update` PATCH raw JSON tanpa file → **200**.
19. `Delete` → **200**, data & file thumbnail terhapus.

**D. Creator Studio sebagai USER** (folder Bearer `{{token_user}}`)
20. `List contents` → **403**.
21. `Create content` → **403**.
22. `List` tanpa token → **401**.

> Simpan response tiap request di Postman (**Save Response**) sebagai bukti saat demo.

---

## 4. Asumsi & penyimpangan (akui jika ditanya)

1. **Creator Studio memakai resource `Media`, bukan tabel `Content` baru.** Alasan: dokumen demo menyuruh memakai resource konten FlipPlay yang sudah ada, jangan buat tabel duplikat. Ditambah kolom `user_id` + `thumbnail_path` lewat migration baru.
2. **Role ada 3: `user` (default), `creator`, `admin`.** Akun `admin@gmail.com` (role `admin`) dibuat di `Userseeders`; `creator1@gmail.com` & `creator2@gmail.com` (role `creator`) beserta kontennya dibuat di `CreatorSeeder`. Semua password `password123`. Role tetap tidak bisa diisi lewat register.
3. **Katalog media tetap public (baca), operasi tulis media/users protected.** Ini menerapkan tiga pertanyaan penentu public/protected (bisa dilihat semua? mengubah data? atas nama user?).
4. **Validasi thumbnail 10 MB** mengikuti dokumen Demo (`max:10240`). Jika ada gambar >2 MB gagal di level PHP sebelum validasi, naikkan `upload_max_filesize` & `post_max_size` di `php.ini`.
5. **Password tidak di-`Hash::make()` manual** — model `User` punya cast `'hashed'` yang meng-hash otomatis. `role` juga tidak di `$fillable`, diisi via `forceFill()` di seeder.

---

## 5. Bank pertanyaan asisten + jawaban singkat

1. **Beda autentikasi & otorisasi?** Autentikasi = siapa kamu (login). Otorisasi = apa yang boleh kamu lakukan (role).
2. **Kenapa JWT, bukan session?** Client API (Postman/mobile/React) tidak menyimpan cookie. JWT dikirim via header `Authorization`, divalidasi lewat signature tanpa cek sesi di DB.
3. **Apa isi JWT?** Header (algoritma, mis. HS256), Payload (klaim: `sub`, `iat`, `exp`), Signature (jaminan token tidak diubah, pakai `JWT_SECRET`).
4. **Apa itu guard?** Penentu cara Laravel mengenali user per request: `driver` + `provider`. Guard `web`=session, guard `api`=jwt.
5. **Apa yang dicek `auth:api`?** Signature valid, belum kedaluwarsa, tidak ada di blacklist. Gagal → **401**.
6. **Bagaimana logout di JWT?** `auth('api')->logout()` memasukkan token ke blacklist (cache). Token yang sama tak bisa dipakai lagi.
7. **Kenapa blacklist butuh cache persisten?** Blacklist disimpan di cache; kalau `CACHE_STORE=array`, data hilang tiap request sehingga token logout tetap valid. Pakai `database`/`file`.
8. **401 vs 403?** 401 = belum login/token tidak valid (ditolak `auth:api`). 403 = sudah login tapi role tidak berhak (ditolak middleware `role`).
9. **Kenapa urutan `auth:api` sebelum `role`?** Middleware berjalan berurutan; user harus dikenali dulu sebelum role-nya diperiksa. Kalau terbalik, `auth('api')->user()` kosong → error.
10. **Kenapa `role` tidak di `$fillable` dan tidak dibaca dari register?** Mencegah privilege escalation — orang tak boleh mendaftar langsung sebagai `creator`/`admin`.
11. **Kenapa akun creator dibuat via seeder?** Karena register selalu menghasilkan role default `user`; akun istimewa tidak boleh dibuat publik.
12. **Kenapa password tidak di-`Hash::make()`?** Cast `'hashed'` di model `User` sudah meng-hash otomatis saat disimpan.
13. **Apa itu middleware?** Lapisan pemeriksa request sebelum controller; bisa memutus request dan mengembalikan error.
14. **Public vs protected, cara menentukan?** Tiga pertanyaan: (1) boleh dilihat semua orang? (2) mengubah data? (3) atas nama user tertentu? (1) ya & tak mengubah → public; selebihnya protected.
15. **Gunanya route group?** Berbagi middleware/prefix sekali tulis; batas public/protected terlihat dari struktur kode, mengurangi risiko lupa pasang middleware.
16. **Kenapa DB hanya simpan path file?** File biner di filesystem; DB cukup simpan lokasinya (`thumbnail_path`).
17. **Beda disk `local` & `public`?** `local`→`storage/app/private` (tidak ada URL publik). `public`→`storage/app/public` (bisa diakses via symlink). Default `local`, jadi `public` harus disebut eksplisit di `store()`.
18. **Apa fungsi `storage:link`?** Membuat symlink `public/storage → storage/app/public` agar file bisa diakses lewat URL; file tidak dipindahkan.
19. **Kenapa validasi tipe & ukuran file wajib?** Mencegah upload file apa pun (termasuk skrip berbahaya) ke folder yang bisa diakses publik.
20. **Kenapa update file pakai POST + `_method=PATCH`?** PHP tidak mem-parsing body `multipart/form-data` pada PATCH/PUT. Solusi: kirim POST + field `_method=PATCH` (method spoofing); Laravel memperlakukannya sebagai PATCH.
21. **Kenapa Creator Studio memakai `Media`, bukan tabel baru?** Agar tidak menduplikasi resource konten FlipPlay Modul 4; cukup tambah kolom lewat migration.
22. **Apa itu CORS?** Mekanisme keamanan browser untuk request lintas origin (scheme+host+port). `allowed_origins` diisi alamat frontend. Untuk JWT `supports_credentials` cukup `false`.
23. **Beda `routes/web.php` & `routes/api.php`?** Web: HTML untuk browser, session/CSRF. API: JSON stateless untuk client apa pun, pakai `auth:api` + token.
24. **Kenapa error harus JSON semua?** Agar client API (Postman/React) menerima format konsisten. Diatur `shouldRenderJsonWhen` + handler `HttpException` di `bootstrap/app.php`.
25. **Kenapa creator hanya bisa ubah kontennya sendiri?** `ensureOwner()` di controller mengecek `user_id` = id user login; konten creator lain → **403**. (Otorisasi tingkat resource.)

---

## 6. Checklist Definition of Done

- [x] `php-open-source-saver/jwt-auth` terpasang, `config/jwt.php` ada, `JWT_SECRET` terisi
- [x] Guard `api` driver `jwt`; `User implements JWTSubject`
- [x] 4 endpoint auth berfungsi; token logout tidak bisa dipakai (blacklist)
- [x] Public & protected route terpisah dengan route group
- [x] Kolom `role` default `user`; `role` bukan `$fillable`; register tidak membaca role
- [x] `CreatorSeeder` membuat akun creator; seeder sudah dijalankan
- [x] `CheckRole` terdaftar alias `role`; urutan `auth:api` → `role:creator`
- [x] CRUD Creator Studio lengkap di bawah `role:creator`
- [x] Upload thumbnail: `image`, `mimes`, `max`; disk `public`; `thumbnail_url` di response
- [x] `storage:link` dijalankan; URL gambar bisa dibuka (200)
- [x] Error 401/403/404/422 JSON
- [x] Collection Postman (32 request, 6 folder) + 34 automated test
- [x] Fitur Modul 4 masih berjalan
