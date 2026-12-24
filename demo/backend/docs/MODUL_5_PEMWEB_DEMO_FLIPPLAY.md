# MODUL 5 PEMROGRAMAN WEB — Autentikasi, Middleware & File Storage
**Lab Informatika UMM · Versi 2.0 · September 2026**
Dokumen ini berisi: (A) instruksi untuk AI, (B) ringkasan materi, (C) langkah Codelab 1–4 beserta kode, (D) spesifikasi **Demo FlipPlay / Creator Studio**, (E) skenario uji Postman, (F) checklist dan bank pertanyaan pemahaman.

> Catatan: kode di modul asli hanya berupa link (tidak ikut ter-export di PDF). Kode di bawah ini **ditulis ulang berdasarkan deskripsi modul** dan praktik standar Laravel 11+. Sesuaikan dengan struktur project sebenarnya.

---

## A. INSTRUKSI UNTUK AI AGENT (baca dulu)

### Peran dan tujuan
Kamu mengerjakan **Demo Modul 5** dengan **melanjutkan project Laravel API FlipPlay dari Demo Modul 4**. Jangan membuat project baru dan jangan menulis ulang fitur Modul 4 yang sudah ada.

### Aturan kerja
1. **Inspeksi project dulu sebelum menulis kode.** Jalankan `php artisan --version`, `php artisan route:list`, lihat `app/Models`, `database/migrations`, `routes/api.php`, `bootstrap/app.php`, `config/auth.php`. Laporkan ringkas: versi Laravel, resource apa saja yang sudah ada di FlipPlay, dan resource mana yang dipakai sebagai "konten".
2. Resource "konten" di spesifikasi ini memakai nama generik `Content`. **Jika FlipPlay sudah punya resource konten dengan nama lain** (mis. video, film, playlist), pakai resource itu dan tambahkan kolom yang kurang lewat migration baru. Jangan buat tabel duplikat.
3. Kerjakan **berurutan** sesuai bagian D (langkah 1 → 9). Setelah tiap langkah, jalankan perintah verifikasi yang tertulis.
4. Semua response API harus **JSON**, termasuk error (401, 403, 404, 422).
5. Pakai **FormRequest** terpisah untuk validasi (konsisten dengan Modul 4).
6. **Role tidak boleh bisa diisi dari request.** Role tidak masuk `$fillable`, dan `register()` tidak membaca role.
7. Password **tidak** di-`Hash::make()` manual karena model `User` memakai cast `'hashed'`.
8. Jangan menambah fitur di luar spesifikasi (tidak perlu refresh token, email verification, dsb.).
9. Di akhir, buat **laporan**: tabel requirement → file yang mengimplementasikan → cara membuktikannya di Postman, lalu daftar asumsi yang kamu buat.

### Lingkungan
- PHP ≥ 8.3, Composer, Laravel 11 atau lebih baru, MySQL/MariaDB (XAMPP), Postman.
- Package JWT: `php-open-source-saver/jwt-auth`.
- Jika `routes/api.php` belum ada: `php artisan install:api`.

---

## B. RINGKASAN MATERI

### 1. Autentikasi vs Otorisasi
| Konsep | Pertanyaan | Contoh |
|---|---|---|
| Autentikasi | Siapa pengguna ini? | Login dengan email dan password |
| Otorisasi | Apa yang boleh dilakukan? | Boleh menghapus data tertentu |

### 2. Session vs Token-based
- **Session**: server menyimpan data sesi, browser mengirim Session ID lewat cookie di tiap request.
- **Token-based**: server memberi token setelah login; client menyimpan dan mengirimnya lewat header `Authorization`. Server memvalidasi token **tanpa cek data sesi di database**.

### 3. JWT (JSON Web Token)
Tiga bagian: **Header** (algoritma, mis. `HS256`, `typ: JWT`), **Payload** (klaim: `sub`, `iat`, dsb.), **Signature** (memastikan token tidak berubah setelah dibuat, memakai `JWT_SECRET`).

### 4. Guard di Laravel
Guard menentukan bagaimana Laravel mengenali pengguna di tiap request. Terdiri dari:
- **driver**: cara pengguna dikenali (`session` atau `jwt`).
- **provider**: sumber data pengguna (`users`).

Default Laravel hanya punya guard `web` (session), yang tidak cocok untuk REST API karena client API tidak menyimpan cookie. Maka ditambah guard `api` dengan driver `jwt`.

### 5. Middleware
Pemeriksa request sebelum sampai ke controller (analogi: satpam di gerbang). Cakupan: **Global**, **Route**, **Group**. Jika satu route punya beberapa middleware, dijalankan **berurutan**; jika satu menolak, sisanya tidak dijalankan.

`auth:api` memeriksa tiga hal:
1. Signature valid (token tidak diubah).
2. Token belum kedaluwarsa (diatur di `config/jwt.php`).
3. Token tidak ada di **blacklist** (mis. token yang sudah dipakai logout).

Jika gagal → **401 Unauthorized**.

### 6. Public vs Protected route
Tiga pertanyaan penentu:
1. Apakah data ini boleh dilihat semua orang?
2. Apakah endpoint ini mengubah data (tambah/ubah/hapus)?
3. Apakah aksi ini dilakukan atas nama pengguna tertentu?

Jawaban "ya" untuk (1) dan tidak mengubah data → **public**. Mengubah data atau butuh identitas pengguna → **protected**.

Alamat akhir route = `/api` + prefix group + alamat route. Group boleh bersarang dan mewarisi pengaturan group luar.

### 7. Bearer Token
Format header: `Authorization: Bearer <JWT>`.

### 8. RBAC (Role Based Access Control)
Hak akses ditentukan role pengguna. `auth:api` = satpam gerbang, middleware role = kunci pintu ruangan.

| Status | Artinya | Ditolak oleh |
|---|---|---|
| 401 Unauthorized | Belum login (token tidak ada/tidak valid) | `auth:api` |
| 403 Forbidden | Sudah login, tapi role tidak berhak | middleware role |

Urutan middleware **wajib** `auth:api` dulu baru `role:...`. Jika terbalik, `auth('api')->user()` bernilai kosong dan aplikasi error.

### 9. File storage
- Database menyimpan **path**, file disimpan di filesystem.
- Disk `local` → `storage/app/private` (tidak bisa diakses via URL). Disk `public` → `storage/app/public`.
- **Default disk adalah `local`**. Untuk file yang harus tampil ke pengguna, sebut disk `public` secara eksplisit.
- `php artisan storage:link` membuat symlink `public/storage → storage/app/public`. File **tidak dipindah**, hanya bisa diakses lewat URL `http://127.0.0.1:8000/storage/...` (tanpa kata `public`).
- File sensitif jangan ditaruh di storage public tanpa perlindungan tambahan.
- Validasi tipe dan ukuran **wajib** (mencegah upload skrip berbahaya).

### 10. CORS
Mekanisme keamanan **browser** untuk request ke **origin berbeda**. Origin = scheme + host + port (mis. `http://localhost:8000`). React di `http://localhost:5173` memanggil Laravel di `:8000` → cross-origin → perlu CORS.
- Publish config: `php artisan config:publish cors` → `config/cors.php`.
- `allowed_origins` berisi alamat **frontend**, bukan alamat API, ditulis lengkap dengan scheme tanpa `/` di akhir (mis. `http://localhost:5173`).
- `['*']` praktis untuk development, hindari di production.
- `supports_credentials` cukup `false` untuk JWT (token dikirim eksplisit lewat header). Jangan aktifkan bersama `allowed_origins => ['*']`.
- Blade (satu origin) tidak butuh CORS.

### 11. Route web vs API
- `routes/web.php`: melayani browser, hasil HTML (Blade), ada session/cookie/CSRF.
- `routes/api.php`: melayani client apa pun (Postman, React, mobile), hasil JSON, stateless, `auth:api` + token JWT.

---

## C. CODELAB 1–4 (referensi implementasi)

### Codelab 1 — Instalasi dan endpoint autentikasi JWT

```bash
composer require php-open-source-saver/jwt-auth
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```
Hasil: `config/jwt.php` dan `JWT_SECRET=...` di `.env`.

**`config/auth.php`** — tambahkan guard `api` di bawah `web`:
```php
'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
    ],

    'api' => [
        'driver' => 'jwt',
        'provider' => 'users',
    ],
],
```

**`app/Models/User.php`**
```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use Notifiable;

    // 'role' SENGAJA tidak ada di fillable
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',   // otomatis di-hash saat disimpan
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}
```
> Jika project memakai `HasFactory`, pertahankan trait yang sudah ada.

```bash
php artisan make:controller AuthController
php artisan make:request RegisterRequest
php artisan make:request LoginRequest
```

**`app/Http/Requests/RegisterRequest.php`**
```php
public function authorize(): bool { return true; }

public function rules(): array
{
    return [
        'name'     => ['required', 'string', 'max:255'],
        'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8'],
    ];
}
```

**`app/Http/Requests/LoginRequest.php`**
```php
public function authorize(): bool { return true; }

public function rules(): array
{
    return [
        'email'    => ['required', 'email'],
        'password' => ['required', 'string'],
    ];
}
```

**`app/Http/Controllers/AuthController.php`**
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        // password dikirim apa adanya: cast 'hashed' di model yang meng-hash
        // role TIDAK dibaca dari request; default 'user' diatur oleh database
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password,
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => $user,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (!$token) {
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        return response()->json([
            'message' => 'Login successfully',
            'user'    => auth('api')->user(),
            'token'   => $token,
        ]);
    }

    public function me()
    {
        return response()->json(['user' => auth('api')->user()], 200);
    }

    public function logout()
    {
        auth('api')->logout();   // token masuk blacklist

        return response()->json(['message' => 'Successfully logged out']);
    }
}
```

### Codelab 2 — Middleware dan proteksi route

**`bootstrap/app.php`** — paksa error API selalu JSON:
```php
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;

->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
        return $request->is('api/*') || $request->expectsJson();
    });
})
```

**Pola `routes/api.php`** (contoh modul: perpustakaan):
```php
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);   // public
    Route::post('login',    [AuthController::class, 'login']);      // public

    Route::middleware('auth:api')->group(function () {
        Route::get('me',      [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// public: hanya baca
Route::apiResource('books', BookController::class)->only(['index', 'show']);

// protected
Route::middleware('auth:api')->group(function () {
    Route::apiResource('books', BookController::class)->except(['index', 'show']);
    // members, borrow-book, return-book ...
});
```

Jalankan server: `php artisan serve`. Uji di Postman: endpoint protected tanpa token → `401 {"message":"Unauthenticated."}`; setelah login, set Authorization → Bearer Token → `200`.

### Codelab 3 — RBAC

```bash
php artisan make:migration add_role_to_users_table --table=users
```
```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('role')->default('user')->after('password');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn('role');
    });
}
```
```bash
php artisan migrate
php artisan make:seeder AdminSeeder
php artisan db:seed --class=AdminSeeder
php artisan make:middleware CheckRole
```

**Seeder** — karena `role` tidak fillable, **jangan** pakai `User::create([... 'role' => ...])` (role akan diabaikan diam-diam). Pakai `forceFill`:
```php
public function run(): void
{
    $user = User::firstOrNew(['email' => 'admin@gmail.com']);
    $user->forceFill([
        'name'     => 'Admin',
        'password' => '11223344',   // di-hash otomatis oleh cast 'hashed'
        'role'     => 'admin',
    ])->save();
}
```

**`app/Http/Middleware/CheckRole.php`**
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (!$user || !in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
```
`role:admin` = hanya admin; `role:admin,user` = salah satu dari keduanya.

**Alias di `bootstrap/app.php`:**
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,
    ]);
})
```

**Pemasangan di route (urutan wajib):**
```php
Route::middleware('auth:api')->group(function () {
    // semua user yang login (user dan admin)

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('books', BookController::class)->except(['index', 'show']);
        // route lain yang hanya admin
    });
});
```
Tugas analisis modul: tentukan sendiri apakah `members`, `borrow-book`, `return-book` boleh diakses user biasa. Jika tidak → masuk group `role:admin`; jika boleh → cukup di group `auth:api`. `me` dan `logout` tidak berubah.

Pengujian: user biasa memanggil `POST /api/books` → **403 Forbidden** (dokumen asli salah menulis "401 Forbidden"; yang benar 403).

### Codelab 4 — File upload

```bash
php artisan storage:link
php artisan make:migration add_file_path_to_books_table --table=books
php artisan migrate
```
Aturan validasi file (di `StoreBookRequest`):
```php
'file_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
```
| Aturan | Fungsi |
|---|---|
| `nullable` | File opsional |
| `image` | Harus gambar |
| `mimes:jpg,jpeg,png,webp` | Batasi format (dicek dari isi file, bukan ekstensi) |
| `max:10240` | Maks 10240 KB = 10 MB |

Penyimpanan di controller (sebut disk `public` secara eksplisit):
```php
$path = $request->file('file_path')->store('books', 'public');
```
`BookResource` mengembalikan `file_path` dan `file_url`. Uji di Postman: **Body → form-data** (key bertipe File untuk upload), pakai token admin. Cek: URL di response bisa dibuka di browser dan file ada di `storage/app/public/books`. Implementasikan juga untuk PATCH (update).

### Bagian 5 (pelengkap, bukan syarat demo): CORS dan Blade
- `php artisan config:publish cors` lalu atur `allowed_origins` ke origin frontend.
- Contoh Blade: `BookWebController` + route di `routes/web.php` + view `resources/views/books/index.blade.php`, memakai `BookResource` yang sama dengan API.
- Contoh React: `fetch('http://127.0.0.1:8000/api/books')` di `useEffect`, data ada di `result.data`.

---

## D. SPESIFIKASI DEMO — API FlipPlay + Creator Studio

### D.1 Ringkasan
Kembangkan API FlipPlay (dari Demo Modul 4) dengan **autentikasi JWT, RBAC, dan unggah file**, digabung dalam fitur **Creator Studio**: area pengelolaan konten yang **hanya** bisa diakses role `creator`. Seluruh endpoint diuji dengan Postman.

### D.2 Requirement (sesuai soal)

| # | Requirement | Bukti |
|---|---|---|
| 1 | JWT sebagai mekanisme autentikasi | Guard `api` driver `jwt` |
| 2 | Endpoint `/api/auth/register`, `/login`, `/logout`, `/me` | 4 route ada dan berfungsi |
| 3 | Login mengembalikan token; token yang sudah logout tidak bisa dipakai | `me` dengan token lama → 401 |
| 4 | `auth:api` pada protected route; public dan protected terpisah jelas (route group); tanpa token ditolak | `route:list` + uji tanpa token → 401 |
| 5 | Minimal 2 role: `user` dan `creator`, default `user` | Kolom `role` default `user` |
| 6 | Role tidak ditentukan dari request register; creator dibuat lewat **seeder** | Register dengan `"role":"creator"` tetap jadi `user`; `CreatorSeeder` |
| 7 | Middleware role; role tidak berhak ditolak | `CheckRole`, alias `role`, 403 |
| 8 | Creator Studio: CRUD konten | 5 endpoint CRUD |
| 9 | Semua endpoint Creator Studio hanya role `creator`; `user` ditolak | `role:creator`; user → 403 |
| 10 | File upload pada satu resource (gambar/thumbnail konten) | Field `thumbnail` |
| 11 | File divalidasi tipe dan ukuran, disimpan di disk **public**, URL publik ada di response | `mimes`, `max`, `store(..., 'public')`, `thumbnail_url` |
| 12 | Uji Postman semua endpoint, skenario sukses dan gagal | Collection Postman (bagian E) |

### D.3 Desain endpoint

Prefix otomatis `/api`.

| Method | Endpoint | Jenis | Akses | Keterangan |
|---|---|---|---|---|
| POST | `/api/auth/register` | Public | Siapa saja | Selalu menghasilkan role `user` |
| POST | `/api/auth/login` | Public | Siapa saja | Return `token` |
| GET | `/api/auth/me` | Protected | `auth:api` | Profil user |
| POST | `/api/auth/logout` | Protected | `auth:api` | Token masuk blacklist |
| GET | `/api/creator/contents` | Protected | `creator` | List konten |
| POST | `/api/creator/contents` | Protected | `creator` | Buat konten (+ upload thumbnail) |
| GET | `/api/creator/contents/{content}` | Protected | `creator` | Detail |
| PUT/PATCH | `/api/creator/contents/{content}` | Protected | `creator` | Ubah (+ ganti thumbnail) |
| DELETE | `/api/creator/contents/{content}` | Protected | `creator` | Hapus (+ hapus file) |

Endpoint FlipPlay bawaan Modul 4 (jika ada, mis. katalog yang dibaca penonton): **pertahankan**. Klasifikasikan dengan 3 pertanyaan di bagian B.6: endpoint baca-saja boleh tetap public, endpoint yang mengubah data harus protected. Jangan memindahkan atau mengubah perilaku fitur Modul 4 tanpa perlu.

### D.4 Matriks akses

| Endpoint | Tanpa token | `user` | `creator` |
|---|---|---|---|
| register, login | ✔ | ✔ | ✔ |
| me, logout | ✖ 401 | ✔ | ✔ |
| Seluruh `/api/creator/contents*` | ✖ 401 | ✖ 403 | ✔ |

### D.5 Langkah implementasi (kerjakan berurutan)

**Langkah 0 — Inspeksi project** (lihat aturan di bagian A).

**Langkah 1 — JWT dan Auth.** Ikuti **Codelab 1** (install package, publish config, `jwt:secret`, guard `api`, `User implements JWTSubject`, `AuthController`, `RegisterRequest`, `LoginRequest`).
Verifikasi: `php artisan route:list --path=auth` belum menampilkan route, itu normal; route dibuat di langkah 3.

**Langkah 2 — Respons error JSON.** Atur `withExceptions` di `bootstrap/app.php` (Codelab 2).

**Langkah 3 — Route auth** (di `routes/api.php`):
```php
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // PUBLIC
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);

    // PROTECTED
    Route::middleware('auth:api')->group(function () {
        Route::get('me',      [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});
```
Verifikasi: `php artisan route:list --path=api/auth` menampilkan 4 route; `me` tanpa token → 401.

**Langkah 4 — Role di database + seeder creator.**
```bash
php artisan make:migration add_role_to_users_table --table=users
php artisan make:seeder CreatorSeeder
```
Isi migration seperti Codelab 3. Seeder:
```php
public function run(): void
{
    $user = User::firstOrNew(['email' => 'creator@gmail.com']);
    $user->forceFill([
        'name'     => 'Creator',
        'password' => '11223344',
        'role'     => 'creator',
    ])->save();
}
```
```bash
php artisan migrate
php artisan db:seed --class=CreatorSeeder
```
Verifikasi: tabel `users` punya kolom `role`; akun `creator@gmail.com` role `creator`; akun hasil register role `user`.

**Langkah 5 — Middleware role.** `php artisan make:middleware CheckRole`, isi seperti Codelab 3, daftarkan alias `role` di `bootstrap/app.php`.

**Langkah 6 — Model, migration, resource Content** (jika belum ada resource konten di FlipPlay):
```bash
php artisan make:model Content -m
php artisan make:request StoreContentRequest
php artisan make:request UpdateContentRequest
php artisan make:resource ContentResource
php artisan make:controller CreatorContentController --api
```

Migration:
```php
Schema::create('contents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('thumbnail_path')->nullable();
    $table->timestamps();
});
```
> Jika tabel konten FlipPlay sudah ada, buat migration `add_thumbnail_path_to_<tabel>_table` (dan `user_id` bila belum ada) saja. **Sesuaikan nama field** (`title`, `description`) dengan field yang sudah ada di FlipPlay.

Model `app/Models/Content.php`:
```php
class Content extends Model
{
    protected $fillable = ['user_id', 'title', 'description', 'thumbnail_path'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

`StoreContentRequest`:
```php
public function authorize(): bool { return true; }

public function rules(): array
{
    return [
        'title'       => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
        'thumbnail'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
    ];
}
```
`UpdateContentRequest`: sama, tetapi `title` memakai `['sometimes', 'required', 'string', 'max:255']`.

`ContentResource`:
```php
use Illuminate\Support\Facades\Storage;

public function toArray(Request $request): array
{
    return [
        'id'             => $this->id,
        'title'          => $this->title,
        'description'    => $this->description,
        'thumbnail_path' => $this->thumbnail_path,
        'thumbnail_url'  => $this->thumbnail_path
            ? Storage::disk('public')->url($this->thumbnail_path)
            : null,
        'created_at'     => $this->created_at,
        'updated_at'     => $this->updated_at,
    ];
}
```
Pastikan `APP_URL=http://127.0.0.1:8000` di `.env` agar `thumbnail_url` benar.

**Langkah 7 — Controller Creator Studio** (`CreatorContentController`):
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContentRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class CreatorContentController extends Controller
{
    public function index()
    {
        return ContentResource::collection(Content::latest()->get());
    }

    public function store(StoreContentRequest $request)
    {
        $data = Arr::except($request->validated(), ['thumbnail']);
        $data['user_id'] = auth('api')->id();

        if ($request->hasFile('thumbnail')) {
            // disk 'public' disebut eksplisit
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $content = Content::create($data);

        return (new ContentResource($content))->response()->setStatusCode(201);
    }

    public function show(Content $content)
    {
        return new ContentResource($content);
    }

    public function update(UpdateContentRequest $request, Content $content)
    {
        $data = Arr::except($request->validated(), ['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            if ($content->thumbnail_path) {
                Storage::disk('public')->delete($content->thumbnail_path);
            }
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $content->update($data);

        return new ContentResource($content);
    }

    public function destroy(Content $content)
    {
        if ($content->thumbnail_path) {
            Storage::disk('public')->delete($content->thumbnail_path);
        }

        $content->delete();

        return response()->json(['message' => 'Content deleted successfully']);
    }
}
```

**Langkah 8 — Route Creator Studio** (tambahkan di `routes/api.php`). **Urutan middleware wajib `auth:api` lalu `role:creator`.**
```php
use App\Http\Controllers\CreatorContentController;

Route::middleware(['auth:api', 'role:creator'])
    ->prefix('creator')
    ->name('creator.')
    ->group(function () {
        Route::apiResource('contents', CreatorContentController::class);
    });
```

**Langkah 9 — Storage dan verifikasi akhir.**
```bash
php artisan storage:link
php artisan route:list --path=api
php artisan serve
```
Pastikan `.env` memakai cache driver yang **persisten** (`CACHE_STORE=database` atau `file`), **bukan `array`**. Blacklist JWT disimpan di cache; jika cache `array`, token yang sudah logout masih bisa dipakai pada request berikutnya.

### D.6 Jebakan umum (sering bikin demo gagal)
1. **Role tidak tersimpan dari seeder**: karena `role` tidak fillable, `User::create(['role'=>...])` mengabaikannya. Pakai `forceFill()`.
2. **Update dengan file lewat PUT/PATCH + form-data tidak terbaca** oleh PHP/Laravel. Di Postman gunakan **POST** dengan field tambahan `_method` = `PATCH` (atau `PUT`) pada form-data. Update tanpa file boleh memakai PATCH + raw JSON.
3. **Token logout masih bisa dipakai**: cek cache driver (lihat langkah 9) dan `JWT_BLACKLIST_ENABLED` tidak dimatikan di `.env`.
4. **Urutan middleware terbalik** (`role` sebelum `auth:api`) → error karena user kosong.
5. **File tidak bisa dibuka lewat URL**: lupa `storage:link`, lupa `'public'` di `store()`, atau `APP_URL` salah.
6. **Error HTML, bukan JSON**: pastikan `shouldRenderJsonWhen` terpasang dan Postman mengirim header `Accept: application/json`.
7. **Register bisa jadi admin/creator**: pastikan `role` tidak di `$fillable` dan `register()` tidak membaca `$request->role`.
8. **`Hash::make()` dobel**: jangan hash manual di register/seeder karena cast `'hashed'` sudah meng-hash.
9. `routes/api.php` tidak ada: jalankan `php artisan install:api`.
10. Mengubah endpoint/response Modul 4 tanpa sengaja saat menambah auth. Cek ulang dengan `route:list`.

---

## E. SKENARIO PENGUJIAN POSTMAN

### E.1 Struktur collection
```
FlipPlay Modul 5
├── Auth
│   ├── Register
│   ├── Login User
│   ├── Login Creator
│   ├── Me
│   └── Logout
├── Creator Studio - sebagai CREATOR
│   ├── List / Create / Show / Update / Delete
│   └── Create dengan thumbnail
└── Creator Studio - sebagai USER (harus ditolak)
```
Set header `Accept: application/json`. Simpan token otomatis lewat tab **Scripts → Post-response** pada request login:
```js
// Login User
pm.collectionVariables.set("token_user", pm.response.json().token);

// Login Creator
pm.collectionVariables.set("token_creator", pm.response.json().token);
```
Lalu pada folder: **Authorization → Bearer Token** dengan `{{token_creator}}` (folder creator) atau `{{token_user}}` (folder user).

### E.2 Skenario Auth

| ID | Request | Auth | Hasil yang diharapkan |
|---|---|---|---|
| A1 | POST register data valid | - | **201** |
| A2 | POST register email sudah terdaftar / field kosong | - | **422** |
| A3 | POST register dengan `"role":"creator"` di body, lalu login/me | - | Akun dibuat, tetapi role di login/me = `user` |
| A4 | POST login benar | - | **200** + `token` |
| A5 | POST login password salah | - | **401** |
| A6 | POST login body kosong | - | **422** |
| A7 | GET me | Bearer token valid | **200** |
| A8 | GET me | tanpa token | **401** |
| A9 | GET me | token ngawur (`Bearer abc`) | **401** |
| A10 | POST logout | Bearer token valid | **200** |
| A11 | GET me | token yang barusan di-logout | **401** |

### E.3 Skenario RBAC

| ID | Request | Auth | Hasil |
|---|---|---|---|
| R1 | Login `creator@gmail.com` | - | 200, role = `creator` |
| R2 | GET `/api/creator/contents` | tanpa token | **401** |
| R3 | GET/POST/GET detail/PATCH/DELETE `/api/creator/contents...` | token **user** | semuanya **403** |
| R4 | Semua endpoint CRUD yang sama | token **creator** | sukses (200/201) |

### E.4 Skenario CRUD dan upload (token creator)

| ID | Request | Hasil |
|---|---|---|
| C1 | POST contents, form-data: `title` (text), `description` (text), `thumbnail` (File jpg/png/webp) | **201**, response berisi `thumbnail_path` dan `thumbnail_url` |
| C2 | Buka `thumbnail_url` di browser | Gambar tampil; file ada di `storage/app/public/thumbnails` |
| C3 | POST contents tanpa `title` | **422** |
| C4 | POST contents dengan `thumbnail` berupa `.pdf`/`.txt` | **422** |
| C5 | POST contents dengan gambar lebih dari 10 MB | **422** (pastikan batas upload PHP tidak lebih kecil dari uji ini) |
| C6 | GET contents | **200**, daftar |
| C7 | GET contents/{id} | **200** |
| C8 | GET contents/{id tidak ada} | **404** |
| C9 | POST contents/{id} + `_method=PATCH` + `thumbnail` baru (form-data) | **200**, thumbnail berubah, file lama terhapus |
| C10 | PATCH contents/{id} raw JSON `{"title":"baru"}` | **200** |
| C11 | DELETE contents/{id} | **200**, data dan file thumbnail terhapus |

> Simpan setiap request beserta contoh response di Postman (Save Response) untuk bukti saat demo.

---

## F. CHECKLIST AKHIR DAN PEMAHAMAN

### F.1 Definition of Done
- [ ] `composer require php-open-source-saver/jwt-auth`, `config/jwt.php` ada, `JWT_SECRET` terisi
- [ ] Guard `api` driver `jwt`; `User implements JWTSubject`
- [ ] 4 endpoint auth berfungsi; token logout tidak bisa dipakai lagi
- [ ] Public dan protected route terpisah dengan route group
- [ ] Kolom `role` default `user`; `role` tidak di `$fillable`; register tidak membaca role
- [ ] `CreatorSeeder` membuat akun creator; seeder sudah dijalankan
- [ ] `CheckRole` terdaftar dengan alias `role`; urutan `auth:api` → `role:creator`
- [ ] CRUD Creator Studio lengkap, semua di bawah `role:creator`
- [ ] Upload thumbnail: validasi `image`, `mimes`, `max`; disk `public`; `thumbnail_url` di response
- [ ] `storage:link` sudah dijalankan; URL gambar bisa dibuka
- [ ] Error 401/403/404/422 semuanya JSON
- [ ] Collection Postman mencakup semua skenario sukses dan gagal (bagian E)
- [ ] Fitur Modul 4 masih berjalan

### F.2 Rubrik penilaian
| Aspek | Bobot |
|---|---|
| Codelab 1–4 | 20% |
| Demo — Autentikasi JWT | 10% |
| Demo — Middleware dan proteksi route | 10% |
| Demo — RBAC | 10% |
| Demo — Creator Studio | 10% |
| Demo — File upload | 5% |
| Demo — Pengujian Postman | 5% |
| Pemahaman (ketepatan menjawab pertanyaan) | **30%** |

### F.3 Bank pertanyaan pemahaman (kemungkinan ditanyakan asisten)

1. **Apa beda autentikasi dan otorisasi?** Autentikasi memverifikasi identitas (siapa kamu), otorisasi menentukan hak akses (apa yang boleh kamu lakukan).
2. **Kenapa JWT, bukan session?** API client (Postman, mobile, React) tidak menyimpan cookie session. JWT dikirim lewat header dan divalidasi lewat signature tanpa cek sesi di database.
3. **Apa isi JWT?** Header (algoritma), payload (klaim seperti `sub`, `iat`), signature (menjamin token tidak diubah).
4. **Apa itu guard?** Penentu cara Laravel mengenali user per request: driver + provider. Guard `web` memakai session, guard `api` memakai jwt.
5. **Apa yang dicek `auth:api`?** Signature valid, belum kedaluwarsa, tidak ada di blacklist. Gagal → 401.
6. **Bagaimana logout bekerja di JWT?** `auth('api')->logout()` memasukkan token ke blacklist sehingga tidak bisa dipakai lagi.
7. **401 vs 403?** 401: belum login/token tidak valid (ditolak `auth:api`). 403: sudah login tapi role tidak berhak (ditolak middleware role).
8. **Kenapa urutan `auth:api` harus sebelum `role`?** Middleware berjalan berurutan; user harus dikenali dulu sebelum role-nya dicek. Jika terbalik, user kosong dan error.
9. **Kenapa `role` tidak di `$fillable` dan tidak dibaca dari request?** Agar tidak bisa mendaftar dengan `"role":"creator"` dan langsung jadi creator (mass assignment / privilege escalation).
10. **Kenapa password tidak di-`Hash::make()`?** Model User punya cast `'hashed'` yang meng-hash otomatis saat disimpan.
11. **Kenapa akun creator dibuat lewat seeder?** Karena register selalu menghasilkan role default `user`; akun berhak istimewa tidak boleh dibuat oleh publik.
12. **Apa itu middleware?** Lapisan pemeriksa request sebelum controller; bisa menghentikan request dan mengembalikan error.
13. **Public vs protected route, dan cara menentukannya?** Tiga pertanyaan: bisa dilihat semua orang? mengubah data? atas nama user tertentu?
14. **Apa gunanya route group?** Berbagi pengaturan (middleware/prefix) sekali tulis, mengurangi risiko lupa memasang middleware, dan batas public/protected terlihat dari struktur kode.
15. **Kenapa database hanya menyimpan path file?** File biner disimpan di filesystem; database cukup menyimpan lokasinya.
16. **Beda disk `local` dan `public`?** `local` → `storage/app/private`, tidak bisa diakses URL. `public` → `storage/app/public`, bisa diakses lewat symlink. Default adalah `local`, jadi `public` harus disebut eksplisit.
17. **Apa fungsi `storage:link`?** Membuat symlink `public/storage → storage/app/public` agar file bisa diakses URL; file tidak dipindahkan.
18. **Kenapa validasi tipe dan ukuran file wajib?** Mencegah upload file apa pun (termasuk skrip berbahaya) ke folder yang bisa diakses lewat URL.
19. **Apa itu CORS?** Mekanisme keamanan browser untuk request lintas origin (scheme + host + port). `allowed_origins` diisi alamat frontend, bukan alamat API.
20. **Kenapa `supports_credentials` cukup `false` pada JWT?** Token dikirim eksplisit lewat header Authorization, bukan cookie otomatis. Jangan aktifkan bersama `allowed_origins => ['*']`.
21. **Beda `routes/web.php` dan `routes/api.php`?** Web: HTML untuk browser dengan session/CSRF. API: JSON stateless untuk client apa pun, memakai `auth:api` + token.
22. **Kenapa update file lewat PATCH form-data bermasalah, dan solusinya?** PHP tidak mem-parse multipart pada PUT/PATCH; kirim POST dengan `_method=PATCH` (method spoofing).
