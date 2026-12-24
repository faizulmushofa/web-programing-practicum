# Test Upload File — Codelab 5

Folder ini berisi file contoh untuk menguji endpoint upload sampul buku.

## File

| File | Tipe | Ukuran | Harapan server |
|------|------|--------|----------------|
| `test-upload.png` | PNG valid 400x560 | 2.5 KB | **201** diterima |
| `test-update.png` | PNG valid 400x560 | 2.3 KB | **200** saat update |
| `test-document.pdf` | PDF valid 1 halaman | 453 B | **422** ditolak |
| `test-invalid.txt` | teks biasa | 74 B | **422** ditolak |
| `test-fake-image.png` | teks berekstensi .png | 22 B | **422** ditolak |

## Kenapa ada file yang sengaja ditolak?

Aturan validasi di `StoreBookRequest.php`:

```php
'file_path' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240'
```

Jadi server harus menolak:
- PDF (bukan gambar)
- TXT (bukan gambar)
- File berisi teks tapi berekstensi `.png` → rule `image` memeriksa **isi file**, bukan nama

File `test-fake-image.png` menguji celah keamanan: banyak orang mengira cukup mengganti
ekstensi untuk lolos. Laravel menolaknya karena memvalidasi MIME type asli.

## Cara pakai

### A. Lewat Postman Runner (otomatis)

1. Import `Codelab_5_Upload_Test.postman_collection.json`
2. Klik kanan collection → **Run collection** → **Run**
3. Semua 12 request jalan otomatis, termasuk upload file

Postman membaca path relatif `postman/fixtures/...`. Kalau file tidak ditemukan,
ubah variable `fixtures_path` jadi path absolut:

```
/Users/faizulmushofa/Documents/.../codelab_5/postman/fixtures
```

### B. Lewat Postman manual

1. Buka request 4.1 di collection utama
2. Tab **Body** → **form-data**
3. Klik field `file_path` → ubah tipe dari **Text** ke **File**
4. Klik **Select Files** → pilih `postman/fixtures/test-upload.png`
5. **Send**

### C. Lewat curl

```bash
# sukses (201)
curl -X POST http://localhost:8000/api/books \
  -H "Accept: application/json" \
  -F "title=Buku Uji" \
  -F "author=Penguji" \
  -F "file_path=@postman/fixtures/test-upload.png"

# ditolak (422)
curl -X POST http://localhost:8000/api/books \
  -H "Accept: application/json" \
  -F "title=Buku PDF" \
  -F "author=Penguji" \
  -F "file_path=@postman/fixtures/test-document.pdf"

# update dengan file (200) — POST + _method=PATCH
curl -X POST http://localhost:8000/api/books/1 \
  -H "Accept: application/json" \
  -F "_method=PATCH" \
  -F "title=Judul Baru" \
  -F "file_path=@postman/fixtures/test-update.png"

# hapus (200)
curl -X DELETE http://localhost:8000/api/books/1 \
  -H "Accept: application/json"
```

## Regenerate file

Kalau file terhapus, buat ulang dengan PHP GD:

```bash
php -r '
$im = imagecreatetruecolor(400,560);
$bg = imagecolorallocate($im, 41,98,155);
imagefilledrectangle($im,0,0,400,560,$bg);
imagepng($im, "postman/fixtures/test-upload.png");
'
```

Untuk PDF dan TXT, cukup buat file teks dengan isi apa pun — yang penting
ekstensinya sesuai dan isinya bukan gambar.
