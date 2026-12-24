# PANDUAN DEMO MODUL 5 — FlipPlay API (JWT, RBAC, Creator Studio, Upload)

> Dokumen ini dibuat agar **cukup dengan membaca saja** kamu bisa mendemokan seluruh teknis Modul 5
> baris per baris di depan aslab. Setiap bagian: **apa yang dikerjakan → perintah yang diketik →
> kode yang ditunjukkan → kalimat yang diucapkan → pertanyaan yang mungkin muncul + jawaban.**

Stack: Laravel 13, PHP 8.5, SQLite, `php-open-source-saver/jwt-auth`, cache `database`.

---

## 0. Peta besar demo (buka dengan ini)

Ada **3 pilar** Modul 5 yang digabung jadi satu fitur **Creator Studio**:

| Pilar | Pertanyaan yang dijawab | Teknis |
|---|---|---|
| **Autentikasi (JWT)** | "Siapa kamu?" | register, login, me, logout → token JWT |
| **Middleware + RBAC** | "Apa yang boleh kamu lakukan?" | `auth:api`, `role:creator,admin`, 401 vs 403 |
| **File Storage** | "Bagaimana menyimpan file?" | validasi, disk `public`, `thumbnail_url` |

**Role di project ini ada 3:** `user` (default), `creator`, `admin`.

**Akun demo (semua password `password123`):**

| Email | Role | Untuk apa |
|---|---|---|
| `admin@gmail.com` | admin | membuktikan akses ke **semua** konten |
| `creator1@gmail.com` | creator | punya 2 konten (Petualangan Langit, Misteri Kota Tua) |
| `creator2@gmail.com` | creator | punya 2 konten (Samurai Nusantara, Akademi Sihir) |
| `user1@gmail.com` | user | membuktikan **403** di Creator Studio |
| `user2@gmail.com` | user | user biasa |

**Urutan demo yang disarankan (30–40 menit):**
1. Persiapan & bukti DB (5 menit) — Bagian 1
2. Autentikasi JWT (10 menit) — Bagian 2
3. Middleware & public/protected (5 menit) — Bagian 3
4. RBAC 3 role (8 menit) — Bagian 4
5. File upload (8 menit) — Bagian 5
6. Uji otomatis + tanya jawab (5 menit) — Bagian 6–7

---

## 1. Persiapan (dilakukan sekali sebelum demo)

### 1.1 Perintah

```bash
cd Code/Demo/Demo5
composer install                 # hanya bila vendor belum ada
php artisan migrate:fresh --seed  # reset DB + isi 5 akun + konten creator
php artisan storage:link          # buat symlink public/storage -> storage/app/public
php artisan serve                 # server di http://127.0.0.1:8000
```

### 1.2 Cek `.env` (penting, sering jadi penyebab bug)

```bash
grep -E "^(APP_URL|CACHE_STORE|JWT_|FILESYSTEM_DISK)" .env
```

Yang harus benar:
- `APP_URL=http://localhost:8000` → agar `thumbnail_url` menunjuk ke alamat yang benar.
- `CACHE_STORE=database` (atau `file`) → **JANGAN `array`**, karena blacklist token logout disimpan di cache.
- `JWT_SECRET=...` sudah ada (dibuat `php artisan jwt:secret`).

> **Kalimat saat demo:** "Cache harus persisten karena JWT blacklist disimpan di cache.
> Kalau pakai `array`, token yang sudah logout masih bisa dipakai."

### 1.3 Bukti data awal (tunjukkan ke aslab)

```bash
php artisan tinker --execute="foreach(App\Models\User::all(['id','email','role']) as \$u){echo \$u->id.' | '.\$u->email.' | '.\$u->role.PHP_EOL;}"
```

Hasil yang diharapkan:

```
1 | admin@gmail.com    | admin
2 | user1@gmail.com    | user
3 | user2@gmail.com    | user
4 | creator1@gmail.com | creator
5 | creator2@gmail.com | creator
```

Cek konten creator:

```bash
php artisan tinker --execute="foreach(App\Models\Media::whereNotNull('user_id')->get(['id','user_id','title']) as \$m){echo \$m->id.' | user_id='.\$m->user_id.' | '.\$m->title.PHP_EOL;}"
```

```
7  | user_id=4 | Petualangan Langit
8  | user_id=4 | Misteri Kota Tua
9  | user_id=5 | Samurai Nusantara
10 | user_id=5 | Akademi Sihir
```

> **Poin penting yang harus kamu ucapkan:** tabel `media` dipakai untuk DUA hal —
> **katalog publik** (`user_id = NULL`, dari seeder) dan **konten Creator Studio**
> (`user_id` = id creator). Kita **tidak** membuat tabel `contents` baru karena aturan
> dokumen melarang menduplikasi resource konten. Ini alasan konten Creator Studio
> dipisahkan dengan filter `user_id`.

### 1.4 Bukti isi database lengkap (3 tabel)

```bash
php artisan tinker --execute="
foreach(['users','media','media_user'] as \$t){ echo str_pad(\$t,12).' = '.DB::table(\$t)->count().' baris'.PHP_EOL; }
foreach(App\Models\User::with('media')->orderBy('id')->get() as \$u){
    echo '  '.\$u->email.' ('.\$u->role.') bookmark: '.(\$u->media->isEmpty()?'(kosong)':\$u->media->pluck('title')->implode(', ')).PHP_EOL;
}"
```

Hasil yang diharapkan:

```
users        = 5 baris
media        = 10 baris
media_user   = 15 baris
  admin@gmail.com (admin) bookmark: One Piece, Demon Slayer, Akademi Sihir
  user1@gmail.com (user) bookmark: One Piece, Attack on Titan, Jujutsu Kaisen, Petualangan Langit
  user2@gmail.com (user) bookmark: Frieren: Beyond Journey's End, Spirited Away, Demon Slayer, Samurai Nusantara
  creator1@gmail.com (creator) bookmark: Attack on Titan, Samurai Nusantara
  creator2@gmail.com (creator) bookmark: One Piece, Petualangan Langit
```

**Seeder yang dijalankan** (`DatabaseSeeder`, urut):

| # | Seeder | Mengisi |
|---|---|---|
| 1 | `MediaSeeder` | 6 media katalog publik (`user_id` NULL) |
| 2 | `Userseeders` | 1 admin + 2 user (`forceFill` untuk role) |
| 3 | `CreatorSeeder` | 2 creator + 4 konten + file thumbnail PNG di disk `public` |
| 4 | `UserMediaSeeder` | 15 baris bookmark di tabel pivot `media_user` |

> **Ucapkan:** "Semua seeder **idempoten** — pakai `firstOrCreate` / `syncWithoutDetaching`
> dan cek file thumbnail sebelum membuat, jadi boleh dijalankan berkali-kali tanpa data
> atau file ganda. Ini penting karena `db:seed` sering dijalankan ulang saat demo."

> **Kalimat kunci soal bookmark (sering ditanya aslab):** "`media.user_id` itu
> **pemilik** konten, sedangkan tabel `media_user` itu **bookmark**. Dua konsep berbeda.
> User yang mem-bookmark konten creator **tidak** menjadi pemilik konten itu."

---

## 2. Autentikasi JWT

### 2.1 Apa yang dibuka dulu

| File | Baris penting | Kenapa |
|---|---|---|
| `config/auth.php` | guard `api` driver `jwt` | menyalakan guard JWT |
| `app/Models/User.php` | `implements JWTSubject` + 2 method | agar model bisa jadi subjek JWT |
| `app/Http/Controllers/Api/AuthController.php` | 4 method | endpoint auth |
| `app/Http/Requests/RegisterRequest.php`, `LoginRequest.php` | aturan validasi | validasi input |

**Tunjukkan `config/auth.php`:**

```php
'api' => [
    'driver' => 'jwt',       // guard 'api' memakai driver JWT
    'provider' => 'users',   // sumber user = model User
],
```

> **Ucapkan:** "Guard adalah cara Laravel mengenali user per request. `web` pakai session,
> `api` pakai JWT. Semua route API kita pakai `auth:api` yang menunjuk ke guard ini."

**Tunjukkan `app/Models/User.php` (baris 30, 69–82):**

```php
class User extends Authenticatable implements JWTSubject
{
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();          // id user disimpan di klaim 'sub' token
    }

    public function getJWTCustomClaims(): array
    {
        return [];                        // tidak ada klaim tambahan
    }
}
```

> **Ucapkan:** "Interface `JWTSubject` mewajibkan dua method. `getJWTIdentifier` menentukan
> nilai `sub` di dalam token — yaitu id user. Jadi token terikat ke akun yang login."

**Tunjukkan juga cast `hashed` (baris 40–46):**

```php
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',   // password otomatis di-hash saat disimpan
    ];
}
```

> **Ucapkan:** "Karena cast `hashed`, kita **tidak** memanggil `Hash::make()` manual.
> Password dikirim apa adanya, model yang meng-hash."

### 2.2 Demo: Register

**Postman:** `POST {{base_url}}/api/auth/register`  (variable `base_url` = `http://localhost:8000`)
**Body (raw JSON):**

```json
{
  "name": "Tester Baru",
  "email": "tester@example.com",
  "password": "password123"
}
```

Hasil: **201**

```json
{
  "message": "User registered successfully",
  "user": { "name": "Tester Baru", "email": "tester@example.com", "id": 6, ... }
}
```

**Kode yang ditunjukkan (`AuthController@register`, baris 19–31):**

```php
public function register(RegisterRequest $request): JsonResponse
{
    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => $request->password,   // tanpa Hash::make(), cast 'hashed' meng-handle
    ]);

    return response()->json([
        'message' => 'User registered successfully',
        'user' => $user,
    ], 201);
}
```

> **Ucapkan:** "Perhatikan: **tidak ada** `'role'` di sini. Jadi walaupun request mengirim
> `role`, itu diabaikan. Role default `user` dari database."

**Tunjukkan `RegisterRequest` (baris 25–32):**

```php
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8'],
        // TIDAK ada aturan 'role' -> role tidak bisa diisi dari request
    ];
}
```

### 2.3 Demo: bukti tidak bisa daftar sebagai creator (privilese escalation)

**Postman:** `POST /api/auth/register` dengan body berisi `"role": "creator"`:

```json
{
  "name": "Sneaky",
  "email": "sneaky@example.com",
  "password": "password123",
  "role": "creator"
}
```

Lalu login sebagai `sneaky@example.com` dan buka `/api/auth/me` → `role` tetap **`user`**.

**Kode pendukung (`User.php` baris 28):**

```php
#[Fillable(['name', 'email', 'password'])]   // 'role' TIDAK ada di sini
```

> **Ucapkan:** "Dua lapis pengaman: (1) `RegisterRequest` tidak punya aturan `role`,
> (2) `role` tidak ada di `$fillable`, jadi `User::create([... 'role' => ...])` pun akan
> diabaikan mass-assignment. Akun creator/admin hanya bisa dibuat lewat seeder."

### 2.4 Demo: Login

**Postman:** `POST /api/auth/login`

```json
{ "email": "creator1@gmail.com", "password": "password123" }
```

Hasil: **200** + `token`.

**Kode (`AuthController@login`, baris 36–53):**

```php
public function login(LoginRequest $request): JsonResponse
{
    $credentials = $request->only('email', 'password');

    $token = auth('api')->attempt($credentials);   // cocokkan ke DB, buat token

    if (! $token) {
        return response()->json(['message' => 'Invalid email or password'], 401);
    }

    return response()->json([
        'message' => 'Login successfully',
        'user' => auth('api')->user(),
        'token' => $token,
    ]);
}
```

> **Ucapkan:** "`auth('api')->attempt()` mencocokkan email+password ke tabel users.
> Kalau cocok, ia membuat token JWT yang ditandatangani dengan `JWT_SECRET`."

**Demo negatif:** password salah → **401** `Invalid email or password`.

### 2.5 Demo: Me (butuh token)

**Postman:** `GET /api/auth/me` dengan header:

```
Authorization: Bearer <token hasil login>
```

Hasil **200** berisi user yang login.

**Tanpa token** → **401** `Unauthenticated.` (dari middleware `auth:api`).

**Kode (`AuthController@me`):**

```php
public function me(): JsonResponse
{
    return response()->json(['user' => auth('api')->user()], 200);
}
```

### 2.6 Demo: Logout + bukti blacklist

1. Login → simpan token T.
2. `GET /api/auth/me` dengan T → **200**.
3. `POST /api/auth/logout` dengan T → **200**.
4. `GET /api/auth/me` dengan T **yang sama** → **401**.

**Kode (`AuthController@logout`):**

```php
public function logout(): JsonResponse
{
    auth('api')->logout();   // masukkan token ke blacklist (cache)
    return response()->json(['message' => 'Successfully logged out']);
}
```

> **Ucapkan:** "JWT tidak punya sesi di server, jadi logout dilakukan dengan
> **blacklist**: token yang sudah logout dicatat di cache. Karena itu `CACHE_STORE`
> harus persisten (database/file), bukan `array`."

---

## 3. Middleware & Public vs Protected

### 3.1 Buka `routes/api.php` — inilah pusat pembagian akses

```php
// 1) PUBLIC — tanpa login
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});
Route::get('media', [MediaController::class, 'index']);          // katalog publik
Route::get('media/{media}', [MediaController::class, 'show']);

// 2) PROTECTED — butuh token (role apa saja)
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
    Route::get('me', [AuthController::class, 'me']);

    Route::post('media', [MediaController::class, 'store']);       // tulis katalog
    Route::put('media/{media}', [MediaController::class, 'update']);
    Route::patch('media/{media}', [MediaController::class, 'update']);
    Route::delete('media/{media}', [MediaController::class, 'destroy']);

    Route::apiResource('users', UserController::class);
    Route::get('users/{user}/media', [UserMediaController::class, 'index']);
    Route::post('users/{user}/media/{media}', [UserMediaController::class, 'attach']);
    Route::delete('users/{user}/media/{media}', [UserMediaController::class, 'detach']);
});

// 3) CREATOR STUDIO — token + role creator/admin
Route::middleware(['auth:api', 'role:creator,admin'])
    ->prefix('creator')
    ->group(function () {
        Route::apiResource('contents', CreatorContentController::class);
    });
```

> **Ucapkan:** "Kita pisahkan tiga kelompok. Route group membuat middleware ditulis sekali
> dan berlaku untuk semua route di dalamnya. Batas public/protected terlihat dari struktur kode."

### 3.2 Demo public vs protected

| Request | Header | Hasil | Alasan |
|---|---|---|---|
| `GET /api/media` | tanpa token | **200** | public (katalog boleh dilihat siapa saja) |
| `POST /api/media` | tanpa token | **401** | protected (`auth:api` menolak) |

**Kode middleware yang dipakai `auth:api`** adalah bawaan JWT; intinya membaca header
`Authorization: Bearer ...`, memverifikasi tanda tangan & masa berlaku, lalu mengambil user.

> **Ucapkan:** "401 berarti belum login / token tidak valid. Ini beda dengan 403 yang
> akan kita lihat di RBAC — 403 artinya sudah login tapi tidak berhak."

### 3.3 Cara menentukan public vs protected (tiga pertanyaan)

> **Ucapkan (hafalkan):** "Tiga pertanyaan penentu: (1) boleh dilihat semua orang?
> (2) mengubah data? (3) atas nama user tertentu? Kalau (1) ya dan tidak mengubah data →
> public. Selain itu → protected. Karena itu **baca** katalog public, **tulis** katalog protected."

---

## 4. RBAC (Role-Based Access Control) — 3 role

### 4.1 Buka migration role

`database/migrations/*_add_role_to_users_table.php`:

```php
$table->string('role')->default('user')->after('password');
```

> **Ucapkan:** "Role default `user`. Jadi setiap akun baru otomatis user biasa."

### 4.2 Buka `app/Http/Middleware/CheckRole.php`

```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = auth('api')->user();

    if (! $user) {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }

    // Admin = superuser: selalu lolos
    if ($user->role === 'admin') {
        return $next($request);
    }

    if (! in_array($user->role, $roles, true)) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    return $next($request);
}
```

> **Ucapkan:** "Middleware ini menerima daftar role lewat parameter, misalnya
> `role:creator,admin`. Kalau role user tidak ada di daftar → **403**. Kalau user adalah
> `admin` → langsung lolos ke semua route."

**Daftarkan alias di `bootstrap/app.php` (baris 30–32):**

```php
$middleware->alias([
    'role' => CheckRole::class,
]);
```

> **Ucapkan:** "Alias `role` supaya bisa ditulis singkat di route. Tanpa alias, harus tulis
> nama kelas lengkap."

### 4.3 Urutan middleware WAJIB

```php
Route::middleware(['auth:api', 'role:creator,admin'])
```

> **Ucapkan:** "Urutan penting: `auth:api` **dulu**, baru `role`. Karena middleware role
> membaca `auth('api')->user()`. Kalau dibalik, user belum dikenali saat cek role."

### 4.4 Kenapa akun creator/admin dibuat lewat seeder

**Buka `database/seeders/CreatorSeeder.php`:**

```php
$creator = User::firstOrNew(['email' => $creatorData['email']]);
$creator->forceFill([
    'name' => $creatorData['name'],
    'password' => 'password123',
    'role' => 'creator',              // role diisi via forceFill karena tidak di $fillable
])->save();
```

> **Ucapkan:** "Karena `role` tidak di `$fillable`, kita pakai `forceFill()` untuk menulis
> role secara paksa di seeder. Ini satu-satunya jalan membuat creator/admin. Password
> tetap otomatis di-hash oleh cast `hashed`."

**Buka `database/seeders/Userseeders.php`** — sama, tapi role `admin`/`user`:

```php
['name' => 'Admin FlipPlay', 'email' => 'admin@gmail.com', 'password' => 'password123', 'role' => 'admin'],
['name' => 'Budi Santoso',   'email' => 'user1@gmail.com', 'password' => 'password123', 'role' => 'user'],
['name' => 'Siti Aminah',    'email' => 'user2@gmail.com', 'password' => 'password123', 'role' => 'user'],
```

### 4.5 Buka `CreatorContentController` — logika akses konten

**`index()` (baris 25–35):**

```php
public function index(): AnonymousResourceCollection
{
    $query = Media::query()->whereNotNull('user_id');   // hanya konten creator, bukan katalog

    if (! $this->isAdmin()) {
        $query->where('user_id', auth('api')->id());     // creator: hanya miliknya
    }

    return MediaResource::collection($query->latest()->paginate(10));
}
```

> **Ucapkan:** "Admin melihat semua konten creator. Creator hanya melihat konten yang
> `user_id`-nya sama dengan id dia. Katalog publik (`user_id = NULL`) tidak termasuk."

**`ensureOwner()` (baris 122–133):**

```php
private function ensureOwner(Media $content): void
{
    if ($this->isAdmin()) {
        return;                                          // admin boleh semua
    }

    abort_if($content->user_id !== auth('api')->id(), 403, 'Forbidden');
}
```

> **Ucapkan:** "Ini lapis otorisasi kedua. Walaupun sama-sama creator, creator1 tidak boleh
> menyentuh konten creator2 → **403**. Admin lolos."

### 4.6 Demo RBAC di Postman (tabel bukti)

Login tiap akun, salin token, isi header `Authorization: Bearer <token>`.

| Request | Akun | Hasil |
|---|---|---|
| `GET /api/creator/contents` | admin | **200**, 4 item (semua) |
| `GET /api/creator/contents` | creator1 | **200**, 2 item (miliknya) |
| `GET /api/creator/contents` | creator2 | **200**, 2 item (miliknya) |
| `GET /api/creator/contents` | user1 | **403** |
| `GET /api/creator/contents/9` | creator1 | **403** (milik creator2) |
| `GET /api/creator/contents/9` | admin | **200** |
| `PATCH /api/creator/contents/9` | admin | **200** |
| `GET /api/creator/contents` | tanpa token | **401** |

> **Ucapkan:** "Ringkasnya: 401 = belum login. 403 = login tapi role/ kepemilikan tidak berhak.
> 200 = berhak. Admin adalah superuser sehingga bisa seluruhnya."

---

## 5. File Storage & Upload

### 5.1 Buka migration kolom thumbnail

`database/migrations/*_add_creator_and_thumbnail_to_media_table.php`:

```php
$table->foreignId('user_id')->nullable()->after('id')
    ->constrained('users')->nullOnDelete();          // pemilik konten
$table->string('thumbnail_path')->nullable()->after('url_image');   // path file
```

> **Ucapkan:** "Database hanya menyimpan **path** file (`thumbnail_path`), bukan isi file.
> File asli ada di filesystem. `user_id` nullable supaya katalog lama tetap valid."

### 5.2 Buka validasi upload (`StoreMediaRequest`)

```php
'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
```

> **Ucapkan:** "`image` memastikan file benar-benar gambar. `mimes` membatasi ekstensi.
> `max:10240` = maksimal 10 MB (dalam kilobyte)."

### 5.3 Buka `CreatorContentController@store` — alur upload

```php
public function store(StoreMediaRequest $request): JsonResponse
{
    $data = Arr::except($request->validated(), ['thumbnail']);   // buang 'thumbnail' dari data DB
    $data['user_id'] = auth('api')->id();                        // pemilik = user login
    $storedPath = null;

    if ($request->hasFile('thumbnail')) {
        // Simpan ke disk 'public' (bukan default 'local'), folder thumbnails
        $storedPath = $request->file('thumbnail')->store('thumbnails', 'public');
        $data['thumbnail_path'] = $storedPath;
    }

    try {
        $content = Media::create($data);
    } catch (Throwable $exception) {
        if ($storedPath) {
            Storage::disk('public')->delete($storedPath);        // rollback file bila DB gagal
        }
        throw $exception;
    }

    return (new MediaResource($content))->response()->setStatusCode(201);
}
```

> **Ucapkan:** "Tiga hal penting: (1) `user_id` diambil dari **token**, bukan dari body —
> jadi creator tidak bisa membuat konten atas nama orang lain. (2) file disimpan ke disk
> **`public`** supaya bisa diakses lewat URL. (3) kalau insert DB gagal, file yang sudah
> terlanjur disimpan dihapus lagi (rollback)."

### 5.4 Buka `MediaResource` — cara membentuk URL publik

```php
'thumbnail_path' => $this->thumbnail_path,
'thumbnail_url' => $this->thumbnail_path
    ? Storage::disk('public')->url($this->thumbnail_path)   // jadi http://localhost:8000/storage/thumbnails/xxx.png
    : null,
```

> **Ucapkan:** "Kita kembalikan dua hal: `thumbnail_path` (lokasi di disk) dan
> `thumbnail_url` (URL siap buka di browser). URL itu berasal dari `APP_URL` + `/storage/...`."

### 5.5 Demo upload di Postman

**Request:** `POST {{base_url}}/api/creator/contents`
**Header:** `Authorization: Bearer <token_creator1>`
**Body: form-data**
- `title` = `Konten Baru Creator1` (text)
- `thumbnail` = file `postman/fixtures/thumbnail-valid.png` (tipe **File**)

Hasil **201**:

```json
{
  "data": {
    "id": 11,
    "user_id": 4,
    "title": "Konten Baru Creator1",
    "thumbnail_path": "thumbnails/xxxx.png",
    "thumbnail_url": "http://localhost:8000/storage/thumbnails/xxxx.png"
  }
}
```

**Bukti file bisa diakses:** buka `thumbnail_url` di browser → gambar tampil (200, image/png).

**Demo validasi gagal:**
- `thumbnail` = `invalid-document.pdf` → **422** (`Format file harus JPG, JPEG, PNG, atau WEBP`).
- tanpa `title` → **422** (`Judul konten wajib diisi`).

### 5.6 Demo ganti thumbnail saat update

**Penting (sering ditanya):** PHP tidak mem-parsing `multipart/form-data` pada PATCH/PUT.
Solusinya kirim **POST** dengan field `_method=PATCH` (method spoofing).

**Request:** `POST /api/creator/contents/7`
**Body form-data:**
- `_method` = `PATCH`
- `title` = `Judul Diperbarui`
- `thumbnail` = `thumbnail-update.png`

Hasil **200**, file lama otomatis terhapus.

**Kode (`update`, baris 75–104):**

```php
$oldPath = $content->thumbnail_path;
if ($request->hasFile('thumbnail')) {
    $newPath = $request->file('thumbnail')->store('thumbnails', 'public');
    $data['thumbnail_path'] = $newPath;
}
$content->update($data);
if ($newPath && $oldPath) {
    Storage::disk('public')->delete($oldPath);   // hapus file lama setelah sukses
}
```

### 5.7 Demo delete

`DELETE /api/creator/contents/7` → **200**, data & file thumbnail terhapus.

```php
$path = $content->thumbnail_path;
$content->delete();
if ($path) {
    Storage::disk('public')->delete($path);   // bersihkan file
}
```

---

## 5b. Bookmark / Koleksi User (tabel pivot `media_user`)

### 5b.1 Buka migration pivot

`database/migrations/*_create_media_user_table.php`:

```php
Schema::create('media_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
    $table->timestamps();
});
```

> **Ucapkan:** "Ini tabel pivot untuk relasi **many-to-many** User ↔ Media. Satu user
> bisa mem-bookmark banyak media, satu media bisa di-bookmark banyak user.
> `cascadeOnDelete()` berarti kalau user atau media dihapus, baris bookmark ikut terhapus
> otomatis — tidak ada data yatim."

### 5b.2 Buka relasi di model

`app/Models/User.php`:

```php
public function media(): BelongsToMany
{
    return $this->belongsToMany(Media::class);
}
```

`app/Models/Media.php`:

```php
public function users(): BelongsToMany
{
    return $this->belongsToMany(User::class);
}
```

> **Ucapkan:** "Konvensi Laravel: nama tabel pivot = nama dua model dalam bentuk
> tunggal dan urutan alfabet → `media_user`. Tidak perlu tulis nama tabel, Laravel
> menebaknya. Tanpa `withTimestamps()`, kolom `created_at` di pivot tidak diisi —
> di sini tidak kita pakai, jadi aman."

### 5b.3 Buka `UserMediaController`

```php
public function index(User $user): AnonymousResourceCollection
{
    return MediaResource::collection($user->media()->with('users')->paginate(10));
}

public function attach(User $user, Media $media): JsonResponse
{
    if ($user->media()->where('media_id', $media->id)->exists()) {
        return response()->json(['message' => 'Media sudah ada di koleksi user'], 409);
    }

    $user->media()->attach($media->id);

    return response()->json(['message' => 'Media berhasil ditambahkan ke koleksi user'], 201);
}

public function detach(User $user, Media $media): JsonResponse
{
    $user->media()->detach($media->id);

    return response()->json(['message' => 'Media berhasil dihapus dari koleksi user'], 200);
}
```

> **Ucapkan:** "Tiga method: `index` membaca bookmark, `attach` menambah, `detach`
> menghapus. `attach()` menulis baris baru di tabel pivot; `detach()` menghapusnya.
> Saya tambahkan cek duplikat → **409 Conflict**, karena `attach()` tanpa cek akan
> membuat baris pivot ganda untuk pasangan user–media yang sama."

### 5b.4 Demo bookmark di Postman

Pakai token `user1@gmail.com` (id user = **2**).

| Langkah | Request | Hasil |
|---|---|---|
| 1 | `GET {{base_url}}/api/users/2/media` | **200**, 4 bookmark: One Piece, Attack on Titan, Jujutsu Kaisen, Petualangan Langit |
| 2 | `POST {{base_url}}/api/users/2/media/10` | **201** — Akademi Sihir masuk bookmark |
| 3 | `POST {{base_url}}/api/users/2/media/10` lagi | **409** — duplikat ditolak |
| 4 | `DELETE {{base_url}}/api/users/2/media/10` | **200** — bookmark dihapus |
| 5 | `GET {{base_url}}/api/users/2/media` | **200**, kembali 4 item |
| 6 | `GET {{base_url}}/api/users/2/media` tanpa token | **401** |

> **Ucapkan sambil menunjuk response langkah 1:** "Perhatikan `user_id` di tiap item —
> ada yang `NULL` (katalog publik) dan ada yang `4` (konten creator1). Artinya
> **bookmark tidak mengubah kepemilikan**. user1 mem-bookmark konten creator1, tapi
> konten itu tetap milik creator1. Ini beda antara `media.user_id` (pemilik) dan
> baris di `media_user` (bookmark)."

### 5b.5 Bukti di database

```bash
php artisan tinker --execute="foreach(DB::table('media_user')->where('user_id',2)->get() as \$p){ echo 'user_id='.\$p->user_id.' media_id='.\$p->media_id.PHP_EOL; }"
```

> **Ucapkan:** "Saya buktikan langsung di tabel pivot, bukan cuma dari response API —
> supaya terlihat datanya benar-benar tersimpan di database."

---

## 6. Uji otomatis (bukti cepat & meyakinkan)

```bash
php artisan test
```

Hasil: **34 test lolos**. Yang diuji antara lain:

- register → role `user`, password ter-hash
- register dengan `role:creator` → tetap `user`
- login salah → 401; me tanpa token → 401
- logout → token tidak bisa dipakai lagi (401)
- creator studio: user → 403, creator → 200, admin → semua
- upload valid 201 + `thumbnail_url`; tipe salah 422; >10MB 422
- ganti thumbnail hapus file lama; delete hapus file
- creator tidak boleh ubah konten creator lain (403)
- katalog media public, tulis media protected
- bookmark: list, attach 201, duplikat 409, detach 200, tanpa token 401

> **Ucapkan:** "Saya sertakan automated test supaya setiap klaim tadi bisa dibuktikan
> tanpa klik manual, dan agar aman saat demo tidak ada yang terlewat."

---

## 7. Bank pertanyaan aslab + jawaban singkat

1. **Beda autentikasi & otorisasi?** Autentikasi = siapa kamu (login/JWT). Otorisasi = apa yang boleh kamu lakukan (role/middleware).
2. **Kenapa JWT, bukan session?** Client API (Postman/mobile/React) tidak pakai cookie. JWT dikirim lewat header `Authorization` dan diverifikasi lewat tanda tangan, tanpa cek sesi di server.
3. **Isi JWT?** Header (algoritma HS256), Payload (klaim: `sub` = id user, `iat`, `exp`), Signature (jaminan tidak diubah, pakai `JWT_SECRET`).
4. **Apa itu guard?** Penentu cara Laravel mengenali user per request: `driver` + `provider`. `web`=session, `api`=jwt.
5. **Apa yang dicek `auth:api`?** Tanda tangan valid, belum kedaluwarsa, tidak ada di blacklist. Gagal → 401.
6. **Bagaimana logout di JWT?** `auth('api')->logout()` memasukkan token ke blacklist di cache. Token yang sama tidak bisa dipakai lagi.
7. **Kenapa blacklist butuh cache persisten?** Kalau `CACHE_STORE=array`, data hilang tiap request, token logout tetap valid. Pakai `database`/`file`.
8. **401 vs 403?** 401 = belum login / token tidak valid (auth:api). 403 = sudah login tapi role/kepemilikan tidak berhak (middleware role / `ensureOwner`).
9. **Kenapa urutan `auth:api` sebelum `role`?** Middleware berjalan berurutan; user harus dikenali dulu sebelum role diperiksa.
10. **Kenapa `role` tidak di `$fillable` dan tidak dibaca register?** Mencegah privilege escalation — orang tidak boleh daftar langsung sebagai creator/admin.
11. **Kenapa akun creator/admin via seeder?** Register selalu menghasilkan `user`; akun istimewa dibuat pakai `forceFill()` di seeder.
12. **Kenapa password tidak `Hash::make()`?** Cast `'hashed'` di model User meng-hash otomatis saat disimpan.
13. **Apa itu middleware?** Lapisan pemeriksa request sebelum controller; bisa memutus request dan mengembalikan error.
14. **Bagaimana menentukan public vs protected?** Tiga pertanyaan: boleh dilihat semua? mengubah data? atas nama user tertentu?
15. **Gunanya route group?** Berbagi middleware/prefix sekali tulis; batas public/protected terlihat dari struktur kode.
16. **Kenapa DB hanya simpan path file?** File biner di filesystem; DB cukup simpan lokasinya (`thumbnail_path`).
17. **Beda disk `local` & `public`?** `local`→`storage/app/private` (tanpa URL publik). `public`→`storage/app/public` (diakses via symlink). Default `local`, jadi `public` disebut eksplisit di `store()`.
18. **Fungsi `storage:link`?** Membuat symlink `public/storage → storage/app/public` agar file bisa dibuka lewat URL.
19. **Kenapa validasi tipe & ukuran wajib?** Mencegah upload file berbahaya ke folder yang bisa diakses publik.
20. **Kenapa update file pakai POST + `_method=PATCH`?** PHP tidak mem-parsing multipart pada PATCH/PUT; method spoofing membuat Laravel memperlakukannya sebagai PATCH.
21. **Kenapa Creator Studio memakai `Media`, bukan tabel baru?** Dokumen melarang menduplikasi resource konten; cukup tambah kolom `user_id` & `thumbnail_path`.
22. **Apa itu CORS?** Mekanisme keamanan browser untuk request lintas origin. Untuk JWT `supports_credentials` cukup `false` karena token lewat header.
23. **Kenapa error harus JSON semua?** Agar client API konsisten. Diatur `shouldRenderJsonWhen` + handler `HttpException` di `bootstrap/app.php`.
24. **Bagaimana admin bisa akses semua konten?** `CheckRole` meloloskan `admin` ke semua route, dan `ensureOwner()` mengembalikan lebih awal untuk admin.
25. **Bagaimana creator dibatasi ke kontennya sendiri?** `index()` memfilter `user_id = auth('api')->id()`, dan `ensureOwner()` menolak (403) bila `user_id` konten ≠ id user login.
26. **Di mana `user_id` konten diambil?** Dari token (`auth('api')->id()`), bukan dari body — jadi tidak bisa membuat konten atas nama orang lain.
27. **Kalau mau tambah role baru (misal moderator)?** Tambah nilai role lewat seeder `forceFill()`, lalu ubah route jadi `role:creator,moderator`. Middleware sudah mendukung banyak role.
28. **Apa beda `media.user_id` dan tabel `media_user`?** `media.user_id` = **pemilik** konten (creator pembuat, diisi Creator Studio). `media_user` = **bookmark** (user menyimpan media orang lain). User yang mem-bookmark tidak menjadi pemilik konten.
29. **Kenapa butuh tabel pivot?** Relasinya many-to-many: satu user banyak bookmark, satu media banyak pem-bookmark. Relasi banyak-ke-banyak butuh tabel perantara.
30. **Apa itu `attach` / `detach` / `sync`?** `attach` tambah baris pivot, `detach` hapus, `sync` menyamakan isi pivot dengan daftar yang diberikan (hapus yang tidak ada). Seeder memakai `syncWithoutDetaching` agar aman diulang.
31. **Kenapa attach duplikat dibalas 409?** Karena `attach()` tanpa pengecekan akan menyisipkan baris pivot ganda untuk pasangan user–media yang sama. 409 = Conflict, menandakan resource sudah ada.
32. **Apa fungsi `cascadeOnDelete()` di pivot?** Kalau user atau media dihapus, baris bookmark ikut terhapus sehingga tidak ada data yatim (orphan row).
33. **Kenapa seeder harus idempoten?** Agar `php artisan db:seed` boleh dijalankan berulang tanpa data ganda atau file thumbnail menumpuk — `firstOrCreate`/`syncWithoutDetaching` + cek file sebelum membuat.

---

## 8. Cheat sheet perintah & endpoint

```bash
php artisan migrate:fresh --seed     # reset + seed
php artisan storage:link             # symlink storage
php artisan serve                    # jalankan server
php artisan route:list --path=api    # lihat semua endpoint
php artisan test                     # jalankan 34 test
```

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| POST | `/api/auth/register` | public | daftar (role selalu user) |
| POST | `/api/auth/login` | public | dapat token |
| GET | `/api/media` | public | katalog |
| GET | `/api/media/{id}` | public | detail katalog |
| GET | `/api/auth/me` | protected | profil |
| POST | `/api/auth/logout` | protected | blacklist token |
| POST/PUT/DELETE | `/api/media...` | protected | tulis katalog |
| CRUD | `/api/users...` | protected | kelola user |
| GET/POST/DELETE | `/api/users/{id}/media...` | protected | koleksi user |
| CRUD | `/api/creator/contents` | creator/admin | Creator Studio |
| GET | `/api/users/{id}/media` | protected | daftar bookmark user |
| POST | `/api/users/{id}/media/{media}` | protected | tambah bookmark (409 bila duplikat) |
| DELETE | `/api/users/{id}/media/{media}` | protected | hapus bookmark |

> Semua endpoint di atas ditulis lengkap sebagai `{{base_url}}/api/...` di Postman,
> dengan satu variable `base_url = http://localhost:8000`.

---

## 9. Checklist sebelum masuk kelas

- [ ] `php artisan migrate:fresh --seed` sukses (5 akun, 10 media, 15 bookmark)
- [ ] `php artisan storage:link` sudah ada (cek `public/storage`)
- [ ] `.env`: `APP_URL=http://localhost:8000`, `CACHE_STORE=database`
- [ ] `php artisan serve` jalan, `GET /api/media` balas 200
- [ ] `php artisan test` → 34 lolos
- [ ] Postman collection ter-import; tab **Variables** berisi `base_url = http://localhost:8000`
- [ ] Token tiap akun sudah disalin ke header `Authorization` (ganti `<token_admin>` / `<token_creator>` / `<token_user>`)
- [ ] Siapkan 3 tab Postman: admin, creator1, user1
- [ ] Buka file kunci di editor: `routes/api.php`, `CheckRole.php`, `CreatorContentController.php`, `AuthController.php`, `MediaResource.php`
