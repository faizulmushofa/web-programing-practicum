# FlipPlay — Fullstack Laravel API + Vite Frontend (Modul 5 & 6)

Aplikasi katalog hiburan **FlipPlay** yang menghubungkan REST API **Laravel** (JWT Authentication, Role-Based Access Control, File Upload, dan CORS) dengan **Vite + Tailwind CSS v4 + Vanilla JS** multi-page frontend.

---

## Struktur Folder

```text
demo/
├── backend/                 # Laravel REST API
│   ├── .env.example
│   ├── Dockerfile
│   └── postman/             # Postman Collection untuk uji API
├── frontend/                # Vite + Tailwind v4 + Vanilla HTML/JS
│   ├── .env.example
│   ├── Dockerfile
│   ├── index.html           # Home
│   ├── discover.html        # Katalog & Detail Media + Bookmark
│   ├── contact.html         # Contact Us
│   ├── login.html           # Sign in
│   ├── register.html        # Register (pilih role user / creator)
│   ├── bookmarks.html       # Daftar Bookmark user login
│   ├── studio.html          # Creator Studio (upload cover / link)
│   └── admin.html           # Admin Management (Users, Roles, Public Catalog)
├── .env.example             # Konfigurasi Docker Compose
└── docker-compose.yml
```

---

## Cara Menjalankan

### Opsi 1: Docker Compose (Disarankan)

```bash
cd demo
cp .env.example .env
docker compose up -d --build
```

- Frontend: `http://localhost:5173`
- Backend API: `http://localhost:8000/api`

### Opsi 2: Lokal Tanpa Docker

**Backend (`demo/backend`):**
```bash
cd demo/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
touch database/database.sqlite
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

**Frontend (`demo/frontend`):**
```bash
cd demo/frontend
npm install
cp .env.example .env
npm run dev
```

---

## Akun Seeder Default

| Role | Email | Password |
| :--- | :--- | :--- |
| `admin` | `admin@gmail.com` | `password123` |
| `creator` | `creator1@gmail.com` | `password123` |
| `creator` | `creator2@gmail.com` | `password123` |
| `user` | `user1@gmail.com` | `password123` |
| `user` | `user2@gmail.com` | `password123` |

---

## Dokumentasi Endpoint API

Base URL default: `http://localhost:8000/api`

### Auth
| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Publik | - | Registrasi akun baru (`role`: `user` atau `creator`, default `user`) |
| `POST` | `/api/auth/login` | Publik | - | Login dan mendapatkan JWT token |
| `GET` | `/api/auth/me` | Bearer JWT | Semua | Mengambil profil user yang sedang login |
| `POST` | `/api/auth/logout` | Bearer JWT | Semua | Logout dan memasukkan token ke blacklist |

### Katalog Media Publik
| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/media` | Publik | - | Daftar seluruh media (katalog publik + konten creator) |
| `GET` | `/api/media/{media}` | Publik | - | Detail media berdasarkan ID |
| `POST` | `/api/media` | Bearer JWT | `admin` | Tambah media katalog publik (mendukung `url_image` atau upload `thumbnail`) |
| `PUT/PATCH` | `/api/media/{media}` | Bearer JWT | `admin` | Perbarui media katalog publik |
| `DELETE` | `/api/media/{media}` | Bearer JWT | `admin` | Hapus media katalog publik beserta file thumbnail lokalnya |

### Bookmark (`media_user`)
| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/users/{user}/media` | Bearer JWT | Pemilik / `admin` | Daftar media yang di-bookmark oleh user |
| `POST` | `/api/users/{user}/media/{media}` | Bearer JWT | Pemilik / `admin` | Tambah media ke bookmark user (`409` jika duplikat) |
| `DELETE` | `/api/users/{user}/media/{media}` | Bearer JWT | Pemilik / `admin` | Hapus media dari bookmark user |

### Creator Studio
| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/creator/contents` | Bearer JWT | `creator`, `admin` | Daftar konten milik creator (atau semua konten creator untuk `admin`) |
| `POST` | `/api/creator/contents` | Bearer JWT | `creator`, `admin` | Upload konten baru (`FormData` dengan file `thumbnail` atau `url_image`) |
| `GET` | `/api/creator/contents/{content}` | Bearer JWT | Pemilik / `admin` | Detail konten creator (`403` jika bukan pemilik) |
| `PUT/PATCH` | `/api/creator/contents/{content}` | Bearer JWT | Pemilik / `admin` | Update konten (mendukung ganti file `thumbnail` via `_method=PATCH`) |
| `DELETE` | `/api/creator/contents/{content}` | Bearer JWT | Pemilik / `admin` | Hapus konten beserta file thumbnail lokalnya |

### Manajemen User & Role
| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/users` | Bearer JWT | `admin` | Daftar seluruh user |
| `POST` | `/api/users` | Bearer JWT | `admin` | Buat user baru (termasuk set `role_id`) |
| `GET` | `/api/users/{user}` | Bearer JWT | `admin` | Detail user |
| `PUT/PATCH` | `/api/users/{user}` | Bearer JWT | `admin` | Perbarui data dan `role_id` user |
| `DELETE` | `/api/users/{user}` | Bearer JWT | `admin` | Hapus user |
| `GET` | `/api/roles` | Bearer JWT | `admin` | Daftar role (`user`, `creator`, `admin`) |
| `GET` | `/api/roles/{role}` | Bearer JWT | `admin` | Detail role |

---

## Postman Collection

File pengujian API tersedia di [`backend/postman/FlipPlay_Modul5.postman_collection.json`](backend/postman/FlipPlay_Modul5.postman_collection.json) (beserta panduan lengkap di [`backend/postman/README.md`](backend/postman/README.md) dan fixture upload di `backend/postman/fixtures/`).

### Cara Pakai Postman
1. **Import** file `backend/postman/FlipPlay_Modul5.postman_collection.json` ke Postman.
2. Atur variable **`base_url`**:
   - Lokal / Docker: `http://localhost:8000`
   - Production (Fly.io): `https://flip-play.fly.dev`
3. Jalankan request di folder **Auth** (`Login Admin`, `Login Creator1`, `Login User1`) lalu salin `token` ke header `Authorization: Bearer <token>` pada folder masing-masing.
4. Uji folder **Media Katalog**, **Creator Studio** (lampirkan file dari `backend/postman/fixtures/` untuk upload `thumbnail`), **Bookmark**, dan **Admin - Users & Roles**.
5. Jalankan **Auth → Logout** paling akhir untuk menguji token blacklist (`401` jika dipakai ulang).
