bro 
# Panduan Pengerjaan Modul 5 Pemrograman Web

**Autentikasi JWT, Middleware & File Storage di Laravel**
Laboratorium Informatika, Universitas Muhammadiyah Malang (Versi 2.0, September 2026)

Dokumen ini merangkum seluruh isi modul menjadi urutan kerja yang bisa langsung diikuti: perintah terminal, kode lengkap dari semua link Pastebin, kode yang di modul hanya berupa screenshot, panduan tes Postman, dan bagian tambahan untuk **tugas demo (API FlipPlay)** yang di modul belum dijelaskan langkahnya.

> **Catatan keterbukaan.** Kode di Bagian A dan B berasal dari modul dan link Pastebin-nya. Kode yang di modul berupa screenshot kuketik ulang dari gambar. Kode di **Bagian C (Demo)** adalah **template buatanku sendiri**, bukan dari modul. Sesuaikan dengan struktur API FlipPlay dari Modul 4 milikmu, karena aku tidak punya file itu.

---

## 0. Ringkasan & checklist

### Apa yang dikerjakan

| Tahap | Tugas | Bobot nilai |
|---|---|---|
| **Codelab** | Ikuti semua langkah modul: JWT, middleware (public/protected route), file upload, lalu tes di Postman dan tunjukkan ke asisten | 10% |
| **Demo** | Lanjutkan API FlipPlay (Modul 4): JWT, 4 endpoint wajib, role-based auth, middleware, Creator Studio, file upload, Postman | 80% |
| **Pemahaman** | Menjawab pertanyaan asisten | 10% |

Rincian nilai demo: JWT 15, role-based auth 15, Creator Studio 15, 4 endpoint wajib 10, middleware 10, public/protected route 5, file upload 5, Postman 5.

### Checklist besar

- [ ] A1. Install `tymon/jwt-auth`, publish config, generate secret
- [ ] A2. Tambah guard `api` di `config/auth.php`
- [ ] A3. Ubah model `User` menjadi `JWTSubject`
- [ ] A4. Buat `AuthController`, `RegisterRequest`, `LoginRequest`
- [ ] A5. Atur `routes/api.php` (public vs protected)
- [ ] A6. Tes auth di Postman (register, login, me, logout)
- [ ] A7. File upload: `storage:link`, migration `file_path`, model, request, resource, controller
- [ ] A8. Tes upload di Postman, termasuk update (PATCH)
- [ ] B. CORS, Blade, dan contoh React (bagian pengenalan)
- [ ] C. Demo FlipPlay: role, middleware role, Creator Studio, upload dengan validasi, CORS
- [ ] Siap demo: lihat checklist pengujian di Bagian 5

---

## 1. Prasyarat

Modul ini **melanjutkan project Laravel dari modul sebelumnya** (sistem perpustakaan: tabel `books` dan `members`, `BookController`, `MemberController`). Pastikan:

1. PHP dan Composer terpasang, project Laravel sudah jalan (`php artisan serve`).
2. Database sudah termigrasi (`php artisan migrate`).
3. Tabel `books` sudah punya kolom `member_id` (dipakai migration `file_path` di langkah A7).
4. Postman sudah terpasang.
5. Laravel versi 11 atau lebih baru. Tandanya: perintah `php artisan config:publish cors` tersedia, dan middleware didaftarkan di `bootstrap/app.php`, bukan `Kernel.php`.

Jika `routes/api.php` belum ada, jalankan `php artisan install:api`. Daftar paket di screenshot modul menunjukkan `laravel/sanctum` sudah terpasang, jadi kemungkinan file itu sudah ada.

---

## 2. Bagian A: Codelab

### A1. Instalasi dan konfigurasi JWT

**1. Install paket**

```bash
composer require tymon/jwt-auth
```

**2. Publish file konfigurasi**

```bash
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

> Di PDF modul, tanda kutip pada perintah ini berupa kutip miring dan penutupnya hilang. Gunakan tanda kutip lurus (`"`) seperti di atas.

Hasilnya satu file baru: `config/jwt.php` (bisa diubah untuk masa berlaku token, algoritma, dll).

**3. Generate secret key**

```bash
php artisan jwt:secret
```

Di file `.env` akan muncul `JWT_SECRET=...` (string acak panjang). Jangan commit file `.env` ke Git.

Opsional di `.env`: `JWT_TTL=60` mengatur masa berlaku token dalam menit.

### A2. Konfigurasi guard API

Buka `config/auth.php`, cari bagian `guards`, lalu tambahkan guard `api`:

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

### A3. Model User

Link "Kode lengkap model User" di modul adalah hyperlink dengan alamat yang tidak terbaca dari PDF, jadi klik langsung dari PDF-nya. Perubahan yang diminta modul hanya tiga hal, yaitu `use`, `implements JWTSubject`, dan dua method.

Buka **`app/Models/User.php`** (di modul tertulis `app/model/user.php`, yang benar `Models` dengan huruf besar). Contoh versi lengkap untuk Laravel 11 atau lebih baru:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;   // <-- 1) tambahkan

class User extends Authenticatable implements JWTSubject   // <-- 2) implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // 3) tambahkan dua method berikut
    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
```

Jika `User.php` milikmu sudah berbeda dari default, jangan ditimpa. Cukup tambahkan tiga hal bertanda angka di atas.

### A4. Controller dan request validation

**1. Generate file**

```bash
php artisan make:controller AuthController
php artisan make:request RegisterRequest
php artisan make:request LoginRequest
```

**2. `app/Http/Requests/RegisterRequest.php`** (sumber: <https://pastebin.com/p4ArQEjs>)

```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required',
            'email.required' => 'Email is required',
            'email.email' => 'Email must be a valid email address',
            'email.unique' => 'Email already exists',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
        ];
    }
}
```

**3. `app/Http/Requests/LoginRequest.php`** (sumber: <https://pastebin.com/VVKQe7A5>)

```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email is required',
            'email.email' => 'Email must be a valid email address',
            'password.required' => 'Password is required',
        ];
    }
}
```

**4. `app/Http/Controllers/AuthController.php`** (sumber: <https://pastebin.com/Z5W3kVdD>)

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // register method
    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user
        ], 201);
    }

    // login method
    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (!$token) {
            return response()->json([
                'message' => 'Invalid email or password'
            ], 401);
        };

        return response()->json([
            'message' => 'Login successfully',
            'user' => auth('api')->user(),
            'token' => $token
        ]);
    }

    public function me()
    {
        return response()->json([
            'user' => auth('api')->user()
        ], 200);
    }

    public function logout()
    {
        auth('api')->logout();

        return response()->json(["message" => 'Successfully logged out']);
    }
}
```

Cara kerja singkat:

| Method | Fungsi | Respons |
|---|---|---|
| `register` | Validasi, hash password, simpan user | 201 + data user |
| `login` | `auth('api')->attempt()`; gagal berarti 401, berhasil mengembalikan token JWT | 200 + user + token |
| `me` | Mengambil user dari token | 200 + user |
| `logout` | `auth('api')->logout()` mem-blacklist token | 200 + pesan |

### A5. Route dan middleware

Buka `routes/api.php` dan sesuaikan seperti Gambar 3.5 di modul:

```php
<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::apiResource('books', BookController::class);
Route::apiResource('members', MemberController::class);

// authentication middleware to protect specific routes
Route::post('members/{id}/borrow-book', [MemberController::class, 'borrowBook'])
    ->middleware('auth:api');
Route::patch('members/{id}/return-book/{book_id}', [MemberController::class, 'returnBook'])
    ->middleware('auth:api');

// example group middleware (authentication middleware)
Route::group(['middleware' => 'api', 'prefix' => 'auth'], function ($router) {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api');
});
```

Daftar endpoint hasilnya:

| Endpoint | Jenis | Keterangan |
|---|---|---|
| `GET /api/books`, `GET /api/books/{book}` | **Public** | Katalog bisa dilihat siapa saja |
| `POST /api/auth/register`, `POST /api/auth/login` | **Public** | Belum punya token |
| `GET /api/auth/me`, `POST /api/auth/logout` | **Protected** | Butuh `Authorization: Bearer <token>` |
| `POST /api/members/{id}/borrow-book` | **Protected** | Harus login |
| `PATCH /api/members/{id}/return-book/{book_id}` | **Protected** | Harus login |

> **Penting:** karena ada `prefix => 'auth'`, alamat lengkapnya adalah `/api/auth/me`, bukan `/api/me`. Tugas demo menyebut `/api/me`, jadi lihat Bagian C untuk cara menyediakan keduanya.

### A6. Pengujian auth di Postman

Jalankan server dulu: `php artisan serve` (default `http://127.0.0.1:8000`).

1. **Buat collection** baru di Postman, beri nama bebas (contoh: `WEB MODUL`). Pindahkan request modul sebelumnya ke dalamnya dengan drag and drop.
2. **Register**: `POST http://127.0.0.1:8000/api/auth/register`, tab Body, pilih `raw` dan `JSON`:

   ```json
   {
     "name": "Nama Kamu",
     "email": "kamu@example.com",
     "password": "password123"
   }
   ```

   Hasil yang diharapkan: status **201**. Cek juga tabel `users` di database sudah bertambah satu baris (password ter-hash).
3. **Tes protected route tanpa token**: `GET http://127.0.0.1:8000/api/auth/me`. Hasil yang diharapkan: **401** `Unauthenticated.` Ini membuktikan middleware bekerja. Coba juga `borrow-book` dan `return-book` tanpa token.
4. **Login**: `POST http://127.0.0.1:8000/api/auth/login` dengan email dan password tadi. Hasil: **200**, ada field `token`. Salin token itu.
5. **Pakai token**: di request `me`, buka tab **Authorization**, ubah Auth Type ke **Bearer Token**, tempel token. Kirim ulang. Hasil: **200** dan data user.
6. **Tips Postman (inherit auth from parent)**: klik collection, tab Authorization, pilih Bearer Token, tempel token di sana. Di tiap request protected, set Auth Type ke *Inherit auth from parent*. Token cukup diganti di satu tempat.
7. **Logout**: `POST /api/auth/logout` dengan token. Setelah itu panggil `me` lagi dengan token yang sama. Hasil yang diharapkan: **401**, karena token sudah di-blacklist.

> **Tips agar 401 selalu berbentuk JSON:** tambahkan header `Accept: application/json` di Postman. Tanpa header ini, Laravel bisa mencoba redirect ke route `login` yang tidak ada dan menghasilkan error 500 `Route [login] not defined`. Perbaikan permanen ada di Bagian 6 (Troubleshooting).

### A7. File storage dan file upload

**Konsep singkat:** file disimpan di filesystem, database hanya menyimpan path-nya (misal `books/abc123.jpg`). Disk `local` bersifat internal (tidak punya URL publik), disk `public` bisa diakses lewat URL. Disk `public` menyimpan file di `storage/app/public`, dan symlink `public/storage` membuatnya bisa diakses dari web.

**1. Buat symlink**

```bash
php artisan storage:link
```

**2. Migration kolom `file_path`**

```bash
php artisan make:migration add_file_path_to_books_table --table=books
```

Isi file migration (di `database/migrations/..._add_file_path_to_books_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('member_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('file_path');
        });
    }
};
```

Lalu jalankan:

```bash
php artisan migrate
```

Pastikan kolom `file_path` muncul di tabel `books`.

**3. Model `app/Models/Book.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = ['title', 'author', 'is_available', 'member_id', 'file_path'];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
```

**4. `app/Http/Requests/StoreBookRequest.php`** (sumber: <https://pastebin.com/EEAWvBT5>)

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Form Request ini sudah LENGKAP - tidak perlu diubah.
// Gunakan sebagai referensi format penulisan Form Request Validation
// yang membedakan aturan untuk POST (required) dan PATCH (sometimes).
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');

        return [
            'title'  => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',
            'author' => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',
            'file_path' => $isPatch
                ? 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:10240'
                : 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'  => 'Judul buku wajib diisi',
            'author.required' => 'Nama penulis wajib diisi',
            'file_path.image' => 'File sampul harus berupa gambar',
            'file_path.mimes' => 'Format sampul harus JPG, JPEG, PNG, atau WEBP',
            'file_path.max' => 'Ukuran sampul maksimal 10 MB',
        ];
    }
}
```

**5. `app/Http/Resources/BookResource.php`** (sumber: <https://pastebin.com/bctGwyga>)

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Resource ini sudah LENGKAP - tidak perlu diubah.
// Gunakan sebagai referensi format penulisan API Resource.
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'is_available' => $this->is_available,
            'file_path' => $this->file_path,
            'file_url' => $this->file_path
                ? asset('storage/' . $this->file_path)
                : null,
            'member' => $this->whenLoaded('member', function () {
                return [
                    'id' => $this->member->id,
                    'name' => $this->member->name,
                ];
            }),
        ];
    }
}
```

**6. `app/Http/Controllers/BookController.php`** (sumber: <https://pastebin.com/CtLstGM0>)

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Http\Requests\StoreBookRequest;
use App\Http\Resources\BookResource;
use Illuminate\Support\Facades\Storage;
use Throwable;

// Controller ini sudah LENGKAP - tidak perlu diubah.
// Gunakan sebagai referensi format penulisan Controller CRUD standar.
class BookController extends Controller
{
    public function index()
    {
        $books = Book::with('member')->paginate(10);

        return BookResource::collection($books);
    }

    // Route Model Binding: Laravel otomatis mencari Book berdasarkan ID di URL
    public function show(Book $book)
    {
        return new BookResource($book->load('member'));
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->safe()->except('file_path');
        $storedPath = null;

        if ($request->hasFile('file_path')) {
            $storedPath = $request->file('file_path')->store('books', 'public');
            $data['file_path'] = $storedPath;
        }

        try {
            $book = Book::create($data);
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }
            throw $exception;
        }

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $data = $request->safe()->except('file_path');
        $oldPath = $book->file_path;
        $newPath = null;

        if ($request->hasFile('file_path')) {
            $newPath = $request->file('file_path')->store('books', 'public');
            $data['file_path'] = $newPath;
        }

        try {
            $book->update($data);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return new BookResource($book);
    }

    public function destroy(Book $book)
    {
        $filePath = $book->file_path;
        $book->delete();

        if ($filePath) {
            Storage::disk('public')->delete($filePath);
        }

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }
}
```

Hal yang sebaiknya kamu pahami untuk sesi tanya jawab: `store('books', 'public')` menyimpan ke `storage/app/public/books/` dan mengembalikan path relatif. `asset('storage/' . $path)` membentuk URL publik lewat symlink. Jika insert database gagal, file yang sudah terlanjur tersimpan dihapus lagi. Saat update, file lama dihapus hanya setelah update berhasil.

### A8. Pengujian file upload di Postman

**Tambah buku dengan file**

1. `POST http://127.0.0.1:8000/api/books`
2. Tab **Body**, pilih **form-data**:

   | Key | Type | Value |
   |---|---|---|
   | `title` | Text | judul buku |
   | `author` | Text | nama penulis |
   | `file_path` | **File** | pilih gambar (jpg/jpeg/png/webp) |

3. Kirim. Hasil yang diharapkan: **201** dengan `file_path` dan `file_url`.
4. Buka `file_url` di browser, gambar harus tampil.
5. Cek folder `storage/app/public/books/`, file harus ada.

**Update (PATCH)**: modul meminta fitur update tetap berfungsi. Ada jebakan di sini: PHP tidak mem-parsing body `multipart/form-data` pada method PATCH atau PUT. Jika kamu kirim PATCH langsung dengan form-data, field dan file akan kosong. Solusi yang umum dipakai: kirim sebagai **POST** dan tambahkan field `_method` bernilai `PATCH`.

| Key | Type | Value |
|---|---|---|
| `_method` | Text | `PATCH` |
| `title` | Text | judul baru (opsional) |
| `file_path` | File | gambar baru (opsional) |

Kirim ke `POST http://127.0.0.1:8000/api/books/{id}`. Untuk update tanpa file, PATCH dengan body `raw` JSON biasa tetap berjalan normal.

> Laravel membaca field `_method` (method spoofing) sebelum mencocokkan route, sehingga request ini diperlakukan sebagai PATCH. Karena itu route `PATCH /api/books/{book}` dari `apiResource` yang terpanggil, dan `$this->isMethod('PATCH')` di `StoreBookRequest` bernilai benar. Teknik ini lazim dipakai untuk upload file saat update.

**Skenario error yang sebaiknya diuji:**

| Kasus | Hasil yang diharapkan |
|---|---|
| Upload file `.pdf` atau `.txt` | **422**, pesan "Format sampul harus JPG, JPEG, PNG, atau WEBP" |
| Upload gambar lebih dari 10 MB | **422** (lihat catatan `php.ini` di Troubleshooting) |
| Tanpa `title` | **422**, "Judul buku wajib diisi" |
| Tanpa file | **201**, `file_path` dan `file_url` bernilai `null` |

---

## 3. Bagian B: CORS dan integrasi ke frontend (pengenalan)

### B1. Konsep CORS

Origin ditentukan oleh tiga hal: **scheme + host + port**. Contoh `http://localhost:8000` berarti scheme `http`, host `localhost`, port `8000`.

- Blade (HTML dirender Laravel) dan API berjalan di origin yang sama, jadi **tidak perlu** konfigurasi CORS.
- React/Vue biasanya jalan di `http://localhost:5173` sedangkan Laravel di `http://localhost:8000`. Itu **origin berbeda**, dan browser akan memblokir respons kecuali backend mengizinkan origin frontend.
- `localhost` dan `127.0.0.1` dianggap origin yang berbeda.

### B2. Konfigurasi CORS di Laravel

```bash
php artisan config:publish cors
```

File `config/cors.php` akan muncul. Screenshot di modul (Gambar 5.2) berisi nilai yang **keliru**: `allowed_methods` diisi `['http//localhost:300']` dan kombinasi `allowed_origins => ['*']` dengan `supports_credentials => true` ditolak browser. Gunakan konfigurasi berikut untuk pengembangan:

```php
<?php

return [
    'paths' => ['api/*', 'storage/*'],

    'allowed_methods' => ['*'],

    // Isi dengan origin frontend. Harus persis sama (scheme, host, port).
    'allowed_origins' => ['http://localhost:5173'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // JWT dikirim lewat header Authorization (bukan cookie), jadi false sudah cukup.
    'supports_credentials' => false,
];
```

Keterangan opsi: `allowed_origins` menentukan origin mana yang boleh mengakses, dan `supports_credentials` mengizinkan browser mengirim kredensial otomatis (cookie, HTTP auth). Jika frontend memakai header `Authorization: Bearer`, opsi ini tidak diperlukan. Setelah mengubah config, jalankan `php artisan config:clear`.

### B3. Contoh Blade

**1. Controller**

```bash
php artisan make:controller BookWebController
```

`app/Http/Controllers/BookWebController.php` (dari Gambar 5.4):

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BookWebController extends Controller
{
    public function index(Request $request)
    {
        // 1. Make an internal request to API endpoint
        $apiRequest = Request::create('/api/books', 'GET', [
            'page' => $request->get('page', 1)
        ]);

        // 2. Make an internal request using `app()->handle()`.
        $apiResponse = app()->handle($apiRequest);

        // 3. Retrieve the JSON data from the API Controller response.
        $data = json_decode($apiResponse->getContent(), true);

        // 4. Extract the data
        $books = $data['data'] ?? [];
        $meta  = $data['meta'] ?? null;
        $links = $data['links'] ?? null;

        return view('books.index', compact('books', 'meta', 'links'));
    }
}
```

**2. Route** di `routes/web.php` (dari Gambar 5.5):

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookWebController;

Route::get('/', function () {
    return view('welcome');
});

// Routes the browser URL (/books) to the BookWebController index method
Route::get('/books', [BookWebController::class, 'index'])->name('books.index');
```

**3. View**: buat folder `resources/views/books/` lalu file `index.blade.php` (sumber: <https://pastebin.com/rMrX82pS>). View ini memakai Tailwind lewat CDN, jadi butuh koneksi internet saat dibuka.

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Buku</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <div class="max-w-5xl mx-auto bg-white p-6 rounded-lg shadow-md">
        <h1 class="text-2xl font-bold mb-6 text-gray-800">Daftar Buku</h1>

        <div class="overflow-x-auto">
            <table class="min-w-full bg-white border border-gray-200">
                <thead>
                    <tr class="bg-gray-50 border-b text-gray-700 text-left text-sm uppercase font-semibold">
                        <th class="py-3 px-4 border-r">ID</th>
                        <th class="py-3 px-4 border-r">Judul Buku</th>
                        <th class="py-3 px-4 border-r">Penulis</th>
                        <th class="py-3 px-4 border-r">Status</th>
                        <th class="py-3 px-4 border-r">Peminjam</th>
                        <th class="py-3 px-4 text-center">File</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 text-sm">
                    @forelse($books as $book)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="py-3 px-4 border-r">{{ $book['id'] }}</td>
                            <td class="py-3 px-4 border-r font-medium text-gray-900">{{ $book['title'] }}</td>
                            <td class="py-3 px-4 border-r">{{ $book['author'] }}</td>

                            <!-- Status Ketersediaan -->
                            <td class="py-3 px-4 border-r">
                                @if($book['is_available'])
                                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-semibold">Tersedia</span>
                                @else
                                    <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs font-semibold">Dipinjam</span>
                                @endif
                            </td>

                            <!-- Data Member (jika ada) -->
                            <td class="py-3 px-4 border-r">
                                {{ $book['member']['name'] ?? '-' }}
                            </td>

                            <!-- Langsung pakai file_url dari API -->
                            <td class="py-3 px-4 text-center">
                                @if(!empty($book['file_url']))
                                    <a href="{{ $book['file_url'] }}" target="_blank" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs font-medium">
                                        Buka File
                                    </a>
                                @else
                                    <span class="text-gray-400 italic">Tidak ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-gray-500">
                                Tidak ada data buku.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        @if(isset($meta) && $meta['last_page'] > 1)
            <div class="flex justify-between items-center mt-6">
                <div>
                    @if($links['prev'])
                        <a href="?page={{ $meta['current_page'] - 1 }}" class="px-4 py-2 bg-gray-800 text-white text-sm rounded hover:bg-gray-700">
                            &laquo; Prev
                        </a>
                    @endif
                </div>

                <span class="text-sm text-gray-600">
                    Halaman <strong>{{ $meta['current_page'] }}</strong> dari <strong>{{ $meta['last_page'] }}</strong> (Total: {{ $meta['total'] }} buku)
                </span>

                <div>
                    @if($links['next'])
                        <a href="?page={{ $meta['current_page'] + 1 }}" class="px-4 py-2 bg-gray-800 text-white text-sm rounded hover:bg-gray-700">
                            Next &raquo;
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

</body>
</html>
```

Buka `http://127.0.0.1:8000/books` untuk melihat hasilnya.

### B4. Contoh React (sekilas)

Di React, Laravel hanya jadi backend API. Komponen berjalan di browser dan mengambil data lewat `fetch()` atau Axios (dari Gambar 5.7):

```jsx
import React, { useState, useEffect } from 'react';

function BookList() {
    // 1. State to store book data from the Laravel API.
    const [books, setBooks] = useState([]);
    const [loading, setLoading] = useState(true);

    // 2. useEffect runs automatically when the React component first loads.
    useEffect(() => {
        // Call API
        fetch('http://127.0.0.1:8000/api/books')
            .then(response => response.json())
            .then(result => {
                setBooks(result.data); // Store the 'data' array from the Book Resource in the state.
                setLoading(false);
            })
            .catch(error => console.error('Error fetching API:', error));
    }, []);

    if (loading) return <p>Loading data buku...</p>;

    // 3. Dynamically render HTML based on the 'books' state.
    return (
        <div style={{ padding: '20px' }}>
            <h2>Daftar Buku (React Frontend)</h2>
            <ul>
                {books.map(book => (
                    <li key={book.id}>
                        <strong>{book.title}</strong> - {book.author}
                        {book.is_available ? ' (Tersedia)' : ' (Dipinjam)'}
                    </li>
                ))}
            </ul>
        </div>
    );
}

export default BookList;
```

Jika dipanggil dari React di `http://localhost:5173`, pastikan origin itu ada di `allowed_origins` (B2). Untuk endpoint protected, tambahkan header:

```js
fetch('http://127.0.0.1:8000/api/auth/me', {
  headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
});
```

---

## 4. Bagian C: Demo API FlipPlay (template buatan sendiri)

> **Baca dulu.** Bagian ini **tidak ada di modul**. Modul hanya memberi syarat demo (halaman 38) tanpa langkah. Di bawah ini adalah template yang kususun dari syarat tersebut. Aku tidak punya struktur FlipPlay dari Modul 4 milikmu, jadi resource konten kuberi nama generik `Content` (tabel `contents`). Jika FlipPlay sudah punya resource konten sendiri (video, film, playlist, dll), pakai itu dan cukup tambahkan kolom `creator_id` dan `file_path`.

### Syarat demo dan pemetaannya

| Syarat (halaman 38) | Di mana dikerjakan |
|---|---|
| Lanjutkan API FlipPlay Modul 4 | Pakai project yang sama |
| JWT; endpoint register, login, logout, `/api/me` | A1 sampai A5, plus alias `/api/me` (C5) |
| Middleware authentication dan authorization | `auth:api` (A5) dan `role:creator` (C3) |
| Public route dan protected route | C5 |
| Minimal 2 role (user, creator) | C1, C2 |
| Creator Studio khusus role sesuai, CRUD konten | C4, C5 |
| File upload di salah satu resource, validasi tipe dan ukuran | C4 (`ContentRequest`) |
| File dapat diakses via URL publik | `storage:link` + `ContentResource` |
| Tes Postman dengan Bearer Token | Bagian 5 |
| CORS bila origin berbeda | B2 |

### C1. Kolom `role` di tabel users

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
```

### C2. Ubah User, RegisterRequest, dan AuthController

**`User.php`**: tambahkan `role` ke `$fillable` dan masukkan role ke klaim JWT:

```php
protected $fillable = ['name', 'email', 'password', 'role'];

public function getJWTCustomClaims()
{
    return ['role' => $this->role];
}
```

**`RegisterRequest.php`**: tambahkan aturan role di dalam `rules()`:

```php
'role' => 'sometimes|in:user,creator',
```

**`AuthController@register`**: simpan role (default `user`):

```php
$user = User::create([
    'name' => $request->name,
    'email' => $request->email,
    'password' => Hash::make($request->password),
    'role' => $request->input('role', 'user'),
]);
```

> Mengizinkan klien memilih `creator` saat register cukup untuk keperluan praktikum. Di aplikasi sungguhan, peran istimewa diberikan admin, bukan dipilih sendiri oleh pengguna.

### C3. Middleware role (authorization)

```bash
php artisan make:middleware RoleMiddleware
```

`app/Http/Middleware/RoleMiddleware.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Pemakaian di route: ->middleware('role:creator') atau 'role:creator,admin'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden. Anda tidak memiliki akses ke fitur ini.'
            ], 403);
        }

        return $next($request);
    }
}
```

Daftarkan alias di `bootstrap/app.php` (Laravel 11 atau lebih baru). Tambahkan hanya bagian `withMiddleware` dan `withExceptions` ke file yang sudah ada:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Semua error di /api/* selalu dijawab JSON (401 JSON, bukan redirect ke login)
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
```

Bedanya dua kode status: **401** berarti belum login atau token tidak valid (authentication), **403** berarti sudah login tetapi role tidak berhak (authorization).

### C4. Resource Content dan Creator Studio

```bash
php artisan make:model Content -m
php artisan make:request ContentRequest
php artisan make:resource ContentResource
php artisan make:controller ContentController
php artisan make:controller CreatorStudioController
```

**Migration** `create_contents_table`:

```php
Schema::create('contents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('file_path')->nullable();
    $table->timestamps();
});
```

Jalankan `php artisan migrate`.

**`app/Models/Content.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $fillable = ['creator_id', 'title', 'description', 'file_path'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
```

**`app/Http/Requests/ContentRequest.php`** (validasi tipe dan ukuran file):

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');

        return [
            'title'       => $isUpdate ? 'sometimes|string|max:255' : 'required|string|max:255',
            'description' => 'nullable|string',
            // validasi tipe (jpg, jpeg, png, webp) dan ukuran (maks 2 MB)
            'file_path'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'  => 'Judul konten wajib diisi',
            'file_path.image' => 'File harus berupa gambar',
            'file_path.mimes' => 'Format file harus JPG, JPEG, PNG, atau WEBP',
            'file_path.max'   => 'Ukuran file maksimal 2 MB',
        ];
    }
}
```

**`app/Http/Resources/ContentResource.php`**

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'file_path'   => $this->file_path,
            'file_url'    => $this->file_path ? asset('storage/' . $this->file_path) : null,
            'creator_id'  => $this->creator_id,
            'created_at'  => $this->created_at,
        ];
    }
}
```

**`app/Http/Controllers/ContentController.php`** (publik, hanya baca):

```php
<?php

namespace App\Http\Controllers;

use App\Http\Resources\ContentResource;
use App\Models\Content;

class ContentController extends Controller
{
    public function index()
    {
        return ContentResource::collection(Content::latest()->paginate(10));
    }

    public function show(Content $content)
    {
        return new ContentResource($content);
    }
}
```

**`app/Http/Controllers/CreatorStudioController.php`** (CRUD khusus creator, hanya untuk konten miliknya sendiri):

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContentRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Support\Facades\Storage;

class CreatorStudioController extends Controller
{
    // Daftar konten milik creator yang sedang login
    public function index()
    {
        $contents = Content::where('creator_id', auth('api')->id())
            ->latest()
            ->paginate(10);

        return ContentResource::collection($contents);
    }

    public function store(ContentRequest $request)
    {
        $data = $request->safe()->except('file_path');
        $data['creator_id'] = auth('api')->id();

        if ($request->hasFile('file_path')) {
            $data['file_path'] = $request->file('file_path')->store('contents', 'public');
        }

        $content = Content::create($data);

        return (new ContentResource($content))->response()->setStatusCode(201);
    }

    public function show(Content $content)
    {
        $this->ensureOwner($content);

        return new ContentResource($content);
    }

    public function update(ContentRequest $request, Content $content)
    {
        $this->ensureOwner($content);

        $data = $request->safe()->except('file_path');
        $oldPath = $content->file_path;

        if ($request->hasFile('file_path')) {
            $data['file_path'] = $request->file('file_path')->store('contents', 'public');
        }

        $content->update($data);

        if (isset($data['file_path']) && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return new ContentResource($content);
    }

    public function destroy(Content $content)
    {
        $this->ensureOwner($content);

        $path = $content->file_path;
        $content->delete();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['message' => 'Konten berhasil dihapus']);
    }

    // Creator hanya boleh mengubah konten miliknya sendiri
    private function ensureOwner(Content $content): void
    {
        abort_if($content->creator_id !== auth('api')->id(), 403, 'Anda bukan pemilik konten ini.');
    }
}
```

### C5. Route final untuk demo

`routes/api.php`:

```php
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\CreatorStudioController;
use Illuminate\Support\Facades\Route;

// ===== PUBLIC ROUTE =====
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);
Route::get('contents', [ContentController::class, 'index']);
Route::get('contents/{content}', [ContentController::class, 'show']);

// ===== PROTECTED ROUTE (semua user yang sudah login) =====
Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('me', [AuthController::class, 'me']);          // alias /api/me sesuai syarat demo
    Route::post('auth/logout', [AuthController::class, 'logout']);
});

// ===== CREATOR STUDIO (login + role creator) =====
Route::middleware(['auth:api', 'role:creator'])
    ->prefix('creator')
    ->group(function () {
        Route::apiResource('contents', CreatorStudioController::class)
            ->names('creator.contents');
    });
```

Endpoint yang terbentuk:

| Method dan URL | Akses |
|---|---|
| `POST /api/auth/register`, `POST /api/auth/login` | Public |
| `GET /api/contents`, `GET /api/contents/{id}` | Public |
| `GET /api/me`, `GET /api/auth/me`, `POST /api/auth/logout` | Login (semua role) |
| `GET/POST /api/creator/contents`, `GET/PUT/PATCH/DELETE /api/creator/contents/{id}` | Login + role `creator` |

Karena demo wajib melanjutkan API FlipPlay Modul 4, gabungkan route di atas dengan route FlipPlay milikmu, dan pasang `auth:api` pada route yang menurutmu harus dilindungi.

---

## 5. Checklist pengujian Postman

Pakai satu collection. Semua request ke `http://127.0.0.1:8000`. Tambahkan header `Accept: application/json` di collection.

### Codelab

| # | Request | Hasil yang diharapkan | ✓ |
|---|---|---|---|
| 1 | `POST /api/auth/register` data valid | 201, user baru di database | ☐ |
| 2 | `POST /api/auth/register` email sama | 422, "Email already exists" | ☐ |
| 3 | `POST /api/auth/login` kredensial salah | 401 | ☐ |
| 4 | `POST /api/auth/login` benar | 200 + `token` | ☐ |
| 5 | `GET /api/auth/me` tanpa token | 401 | ☐ |
| 6 | `GET /api/auth/me` dengan Bearer token | 200 + data user | ☐ |
| 7 | `POST /api/members/{id}/borrow-book` tanpa token | 401 | ☐ |
| 8 | `POST /api/members/{id}/borrow-book` dengan token | berhasil | ☐ |
| 9 | `GET /api/books` tanpa token | 200 (public) | ☐ |
| 10 | `POST /api/books` dengan file gambar | 201 + `file_url` | ☐ |
| 11 | Buka `file_url` di browser | gambar tampil | ☐ |
| 12 | Update buku (PATCH) | data berubah | ☐ |
| 13 | `POST /api/auth/logout` lalu `me` pakai token yang sama | 401 | ☐ |

### Demo

| # | Request | Hasil yang diharapkan | ✓ |
|---|---|---|---|
| 14 | Register `role: user` dan `role: creator` | 201 keduanya | ☐ |
| 15 | `GET /api/me` (alias) | 200 | ☐ |
| 16 | `GET /api/creator/contents` tanpa token | 401 | ☐ |
| 17 | `GET /api/creator/contents` token role **user** | 403 | ☐ |
| 18 | `GET /api/creator/contents` token role **creator** | 200 | ☐ |
| 19 | `POST /api/creator/contents` creator + gambar valid | 201 + `file_url` | ☐ |
| 20 | `POST /api/creator/contents` file `.pdf` | 422 (tipe) | ☐ |
| 21 | `POST /api/creator/contents` gambar lebih dari 2 MB | 422 (ukuran) | ☐ |
| 22 | `PATCH` / `DELETE` konten milik creator lain | 403 | ☐ |
| 23 | `GET /api/contents` tanpa token | 200 (public) | ☐ |

---

## 6. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Error 500 `Route [login] not defined` saat akses protected route tanpa token | Request tanpa header JSON, Laravel mencoba redirect ke halaman login | Tambahkan `Accept: application/json` di Postman, atau pasang `shouldRenderJsonWhen` di C3 |
| `JWT_SECRET` tidak terbaca / error "Secret is not set" | Belum generate secret, atau config ter-cache | `php artisan jwt:secret` lalu `php artisan config:clear` |
| Login selalu 401 padahal password benar | Guard `api` belum diset, atau password tersimpan tidak ter-hash | Cek `config/auth.php` (A2), daftarkan ulang user lewat endpoint register |
| `Class "Tymon\JWTAuth\..." not found` | Paket belum terpasang | `composer require tymon/jwt-auth` lalu `composer dump-autoload` |
| `Target class [App\Http\Controllers\...] does not exist` | Salah namespace atau lupa `use` di `routes/api.php` | Cek `use` di atas file route |
| Token ditolak setelah beberapa waktu | Token kedaluwarsa (default 60 menit) | Login ulang, atau atur `JWT_TTL` di `.env` |
| File upload gagal dan field kosong, padahal gambar kecil | Request PATCH/PUT dengan form-data | Pakai POST + `_method=PATCH` (A8) |
| Upload gambar di atas 2 MB gagal sebelum sampai validasi | Batas `upload_max_filesize` PHP default 2 MB | Ubah di `php.ini`: `upload_max_filesize = 12M`, `post_max_size = 16M`. Cari lokasinya dengan `php --ini`, lalu restart `php artisan serve` (dan Apache bila dipakai) |
| `file_url` menghasilkan 404 | Symlink belum dibuat, atau `APP_URL` di `.env` tidak sama dengan alamat server | `php artisan storage:link`; set `APP_URL=http://127.0.0.1:8000` |
| `storage:link` error "link already exists" | Symlink sudah ada | Aman diabaikan, atau hapus `public/storage` lalu jalankan ulang |
| Migration `after('member_id')` error "Unknown column" | Tabel `books` belum punya `member_id` | Hapus `->after('member_id')` atau sesuaikan nama kolom |
| React mendapat error CORS | Origin frontend tidak ada di `allowed_origins`, atau `localhost` vs `127.0.0.1` tertukar | Samakan persis dengan alamat di address bar, lalu `php artisan config:clear` |
| Perubahan config/route tidak berpengaruh | Cache | `php artisan optimize:clear` |
| 403 padahal sudah login sebagai creator | Token lama dibuat sebelum role diubah | Login ulang untuk mendapat token baru |

---

## 7. Daftar link

### Dari modul (kode Pastebin)

| Untuk apa | Link |
|---|---|
| `RegisterRequest` | <https://pastebin.com/p4ArQEjs> |
| `LoginRequest` | <https://pastebin.com/VVKQe7A5> |
| `AuthController` | <https://pastebin.com/Z5W3kVdD> |
| `StoreBookRequest` | <https://pastebin.com/EEAWvBT5> |
| `BookResource` | <https://pastebin.com/bctGwyga> |
| `BookController` | <https://pastebin.com/CtLstGM0> |
| `resources/views/books/index.blade.php` | <https://pastebin.com/rMrX82pS> |

### Hyperlink di modul yang alamatnya tidak terbaca

"Kode lengkap model User" (hal. 9), dokumentasi Laravel (hal. 35 dan 37), dan dokumentasi React (hal. 37). Klik langsung dari PDF modul.

### Referensi tambahan (bukan dari modul)

| Topik | Link |
|---|---|
| Dokumentasi tymon/jwt-auth | <https://jwt-auth.readthedocs.io> |
| Laravel: Middleware | <https://laravel.com/docs/middleware> |
| Laravel: File Storage | <https://laravel.com/docs/filesystem> |
| Laravel: Validation | <https://laravel.com/docs/validation> |
| Laravel: CORS | <https://laravel.com/docs/routing#cors> |
| React | <https://react.dev> |

---

## 8. Catatan koreksi modul

Hal-hal di modul yang perlu diwaspadai saat mengerjakan:

1. **Perintah `vendor:publish`**: tanda kutip di PDF rusak (kutip miring, penutup hilang). Pakai kutip lurus.
2. **Path model User**: tertulis `app/model/user.php`, yang benar `app/Models/User.php`.
3. **Screenshot `config/cors.php` (Gambar 5.2)**: `allowed_methods` berisi nilai yang salah, dan `allowed_origins => ['*']` dengan `supports_credentials => true` tidak valid di browser. Pakai konfigurasi di B2.
4. **`/api/me` vs `/api/auth/me`**: kode modul menghasilkan `/api/auth/me`, sedangkan syarat demo menyebut `/api/me`. Solusi di C5 menyediakan keduanya.
5. **Update dengan file**: modul hanya menyuruh "implementasikan juga pada PATCH" tanpa menyebut batasan multipart. Lihat A8.
6. **Route buku masih terbuka**: `apiResource('books')` membuat `POST`, `PUT`, `PATCH`, dan `DELETE` buku bisa diakses tanpa login. Modul hanya melindungi borrow dan return. Jika asisten menanyakannya, tahu bahwa ini bisa dilindungi dengan `->middleware('auth:api')` pada route tersebut.
7. **Role dan Creator Studio** menyumbang 30% nilai demo tetapi tidak dijelaskan di modul. Bagian C adalah template, bukan jawaban resmi, jadi sesuaikan dengan FlipPlay-mu.
8. **Bagian C belum diuji**: kode di sana kususun tanpa menjalankannya di project Laravel-mu. Jalankan dan tes dengan checklist di Bagian 5, lalu perbaiki bila ada yang berbeda dengan struktur project-mu.
