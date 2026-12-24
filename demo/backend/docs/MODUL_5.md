Versi 2.0
September 2026
PEMROGRAMAN WEB
MODUL 5 - AUTENTIKASI, MIDDLEWARE & FILE STORAGE
Disusun oleh:
Christian Sri Kusuma Aditya, S.Kom., M.Kom
Shofwan Alif Alfani
Nisrina Nurhafizhah
LABORATORIUM INFORMATIKA
Universitas Muhammadiyah Malang

DAFTAR ISI
DAFTAR ISI...................................................................................................................................2
PENDAHULUAN........................................................................................................................3
TUJUAN..........................................................................................................................................3
TARGET MODUL.............................................................................................................................3
PERSIAPAN.....................................................................................................................................3
KATA KUNCI...................................................................................................................................3
REFERENSI............................................................................................................................3
MATERI.........................................................................................................................................4
1. Autentikasi...........................................................................................................................4
1.1. Autentikasi dan otorisasi pada aplikasi web...............................................................4
1.2. Session dan token-based authentication....................................................................5
1.3. JSON Web Token (JWT).............................................................................................6
2. Implementasi autentikasi JWT menggunakan Laravel (Codelab1).....................................7
2.1. Instalasi dan konfigurasi JWT.....................................................................................7
2.2. Membuat endpoint autentikasi....................................................................................9
3. Middleware dan proteksi API.............................................................................................13
3.1. Konsep middleware..................................................................................................13
3.2. Public dan protected route........................................................................................15
3.3. Bearer token dan pengujian API...............................................................................18
3.4. Otorisasi berbasis role..............................................................................................25
4. File storage dan file upload................................................................................................32
4.1. Konsep file storage...................................................................................................32
4.2. Public storage dan akses file....................................................................................32
4.3. File upload................................................................................................................33
5. CORS dan pengenalan integrasi API ke frontend.............................................................37
5.1. Cross Origin Resource Sharing (CORS)..................................................................37
5.2. Pengenalan Integrasi API dengan client...................................................................39
5.3. Sekilas frontend framework......................................................................................42
CODELAB...................................................................................................................................44
DEMO..........................................................................................................................................44
RUBRIK PENILAIAN..................................................................................................................45
2

PENDAHULUAN
TUJUAN
1. Memahami konsep autentikasi pada aplikasi web dan REST API
2. Memahami konsep JSON Web Token (JWT) sebagai mekanisme autentikasi
3. Memahami penggunaan middleware untuk mengatur dan membatasi akses ke endpoint API
4. Memahami konsep file storage dan file upload di Laravel
5. Memahami dasar integrasi REST API Laravel dengan client atau frontend
TARGET MODUL
1. Praktikan mampu mengimplementasikan autentikasi berbasis JWT
2. Praktikan mampu menerapkan middleware untuk membedakan public route dan protected
route
3. Praktikan mampu melakukan upload, validasi, dan penyimpanan file pada Laravel
4. Praktikan mampu memahami cara komunikasi antara Laravel REST API (backend) dengan
frontend
PERSIAPAN
1. Bagi mahasiswa Muslim, disunnahkan membaca doa berikut sebelum memulai praktikum
ﺎﻣً ﮭْ ﻓَ ﻲْ ﻧِ ﻗْ زُ رْ اوَ ﺎﻣً ﻠ ْ ﻋِ ﻲْ ﻧِ دْ ز بﱢ رَ .ﻻ ً وْ ﺳُ رَ وَ ﺎﯾّ ً ﺑﻧَ دٍ ﻣﱠ ﺣَ ﻣُ ﺑوَ ﺎﻧً ﯾْ دِ مﻼَ ﺳْ ﻹﺎﺑوَ ﺎﺑّ ً رَ للهِ ﺎﺑ تُ ﯾْ ﺿِ رَ
ِ ِ ِ ِ ِ ِ ِ
2. Laptop pribadi atau komputer
3. PHP minimal versi 8.3 & Composer
4. Laravel framework
5. Motivasi dan komitmen belajar yang kuat
KATA KUNCI
Autentikasi, JWT, Middleware, REST API, Bearer Token, File Storage, File Upload, CORS, Laravel
REFERENSI
Laravel Installation - Laravel JWT Auth
PHP-Open-Source-Saver/jwt-auth: 🔐 JSON Web Token Authentication for Laravel & Lumen
3

MATERI
1. Autentikasi
1.1. Autentikasi dan otorisasi pada aplikasi web
Pada aplikasi web, tidak semua pengguna memiliki hak akses terhadap seluruh
data dan fitur yang tersedia. Beberapa informasi dapat diakses oleh siapa saja,
sedangkan informasi tertentu hanya boleh diakses oleh pengguna yang sudah login.
Inilah yang disebut autentikasi dan otorisasi. Autentikasi adalah proses yang dilakukan
untuk memverifikasi identitas pengguna. Melalui autentikasi, aplikasi dapat mengetahui
apakah pengguna yang melakukan request ke server merupakan pengguna yang telah
terdaftar dan memiliki kredensial yang valid. Setelah identitas pengguna berhasil
diverifikasi, aplikasi perlu menentukan apa saja yang dapat dilakukan oleh pengguna
tersebut. Di sinilah konsep otorisasi digunakan. Otorisasi adalah proses untuk
menentukan apa saja yang boleh dilakukan oleh pengguna tersebut. Jika digambarkan
secara sederhana, prosesnya kurang lebih seperti ini:
Gambar 1.1: Alur proses autentikasi
Jika digambarkan dengan pertanyaan sederhana:
Tabel 1: Gambaran autentikasi dan otorisasi
Konsep Pertanyaan Contoh
Autentikasi Siapa pengguna ini? Login dengan email dan
password
Otorisasi Apa yang boleh dilakukan? Boleh menghapus data
tertentu
4

1.2. Session dan token-based authentication.
Salah satu pendekatan yang umum digunakan untuk autentikasi pada aplikasi
web adalah session-based authentication. Pada pendekatan ini, server membuat dan
menyimpan data session pengguna di memori atau database setelah proses login
berhasil. Selanjutnya, browser akan menyimpan dan mengirimkan identifikasi sesi
tersebut (Session ID) pada setiap request berikutnya, umumnya melalui cookie. Dengan
session ID ini, server dapat mengenali identitas pengguna yang melakukan request. Jika
digambarkan secara sederhana, prosesnya seperti ini:
Gambar 1.2: Alur session-based authentication
Selain session, terdapat pendekatan lain, yaitu token-based authentication. Pada
pendekatan ini, server memberikan token kepada client setelah proses autentikasi
berhasil. Token tersebut kemudian disimpan oleh client dan dilampirkan kembali pada
setiap request berikutnya melalui HTTP Header Authorization. Server kemudian
memvalidasi token tersebut untuk memastikan keabsahan identitas pengguna tanpa
perlu memeriksa data session di database. Jika digambarkan secara sederhana,
prosesnya seperti ini:
5

Gambar 1.3: Alur token-based authentication
1.3. JSON Web Token (JWT)
Salah satu teknologi yang populer digunakan untuk token-based authentication
dan akan diimplementasikan pada modul kali ini adalah JSON Web Token (JWT). JWT
merupakan format token yang dapat membawa informasi tertentu antara client dan
server. Secara umum, struktur JWT terdiri dari tiga bagian, yaitu Header, Payload, dan
Signature yang masing-masing akan dijelaskan berikut:
Header
Header berisi informasi mengenai token, salah satunya adalah algoritma yang
digunakan untuk menghasilkan signature. Contoh:
Gambar 1.4: Header JWT
6

Payload
Payload berisi klaim atau informasi yang dibawa oleh token. Informasi pada payload
inilah yang akan digunakan untuk membantu server mengenali token dan pengguna
yang terkait. Contoh:
Gambar 1.5: Payload JWT
Signature
Signature digunakan untuk membantu memastikan bahwa token tidak berubah setelah
dibuat.
Gambar 1.6: Signature JWT
2. Implementasi autentikasi JWT menggunakan Laravel - (Codelab1)
Setelah mempelajari konsep tentang autentikasi, sekarang saatnya kita bereksperimen.
Kali ini kita akan mencoba konsep JWT. Masih di repository codelab yang sama dengan
modul sebelumnya yang sudah kalian kerjakan, buka terminalnya dan ikuti langkah
berikut:
2.1. Instalasi dan konfigurasi JWT
Secara default, Laravel tidak menyediakan package yang mendukung langsung
implementasi JWT. Maka dari itu, kita membutuhkan package pihak ketiga.
Jalankan command composer require php-open-source-saver/jwt-auth dan
tunggu proses instalasinya sampai selesai.
Gambar 2.1: Instalasi awal JWT di Laravel
7

Setelah berhasil, lanjutkan melakukan publish konfigurasi file. Copy command
berikut dan jalankan:
php artisan vendor:publish
--provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvi
der"
Gambar 2.2: Konfirmasi publish konfigurasi file berhasil
Jika perintah tersebut berhasil dijalankan, akan ada 1 file baru, yaitu config/jwt.php.
Di dalam file ini kita bisa melakukan custom jika memang diperlukan, seperti
mengubah waktu kedaluwarsa token, jenis algoritma, dan lain-lain.
Selanjutnya, jalankan command php artisan jwt:secret untuk membuat secret
key JWT secara otomatis di file .env. Jika berhasil, di dalam file .env akan muncul
variabel baru yaitu:
JWT_SECRET=random_screet_key_jwt
Langkah selanjutnya adalah konfigurasi guard API. Sebelum mengubah
konfigurasinya, kita perlu memahami satu konsep di Laravel, yaitu guard. Guard
menentukan bagaimana Laravel mengenali pengguna pada setiap request. Setiap
guard terdiri dari dua bagian:
Bagian Fungsi Contoh
driver Cara pengguna session (cookie) atau jwt (token pada
dikenali header Authorization)
provider Sumber data users (model User pada database)
pengguna
Secara bawaan, Laravel hanya memiliki guard web yang memakai driver session.
Guard ini cocok jika kita membuat halaman antarmuka menggunakan blade, tetapi
tidak cocok ketika kita menggunakan Laravel murni hanya untuk membuat REST
API karena client API tidak menyimpan cookie session. Oleh karena itu, kita
menambahkan guard baru bernama api yang memakai driver jwt. Buka file
config/auth.php, temukan bagian guards, lalu tambahkan guard api di bawah guard
web menjadi seperti ini:
8

Langkah selanjutnya, kita akan melakukan sedikit modifikasi pada kode di dalam
model User dengan menambahkan beberapa method. Buka file app/model/user.php
dan ubah kodenya menjadi seperti berikut ini:
Kode lengkap model User
2.2. Membuat endpoint autentikasi
Setelah selesai dengan konfigurasi JWT, langkah selanjutnya adalah membuat
endpoint untuk autentikasi yang meliputi register, login, me, dan logout.
Buat controller untuk auth terlebih dahulu. Jalankan command php artisan
make:controller AuthController Jika berhasil, tampilannya akan seperti di
bawah ini:
Gambar 2.3: Membuat controller untuk autentikasi
File AuthController otomatis tergenerate di app/Http/Controllers.
Selanjutnya, agar konsisten dengan pekerjaan di modul sebelumnya, kita harus
membuat request validation terpisah untuk method register dengan menjalankan
command php artisan make:request RegisterRequest
9

Gambar 2.4: Membuat validasi request untuk register
File RegisterRequest otomatis tergenerate di app/Http/Requests. Copy kode
lengkap di bawah ini:
RegisterRequest
Buat request validation lagi untuk login dengan menjalankan command php
artisan make:request LoginRequest.Jika berhasil, file LoginRequest akan
otomatis tergenerate di folder yang sama dengan RegisterRequest. Kode lengkap
bisa diakses pada link berikut:
LoginRequest
Selanjutnya, buka file AuthController dan ubah kodenya dengan menambahkan
beberapa method. Kode lengkap ada di link berikut:
AuthController
Penjelasan masing-masing method di class AuthController:
Method register
Gambar 2.5: Method register
Method register digunakan untuk mendaftarkan pengguna baru ke dalam sistem.
Pertama, data yang masuk divalidasi oleh RegisterRequest yang dipasang pada
10

parameter method register. Jika data tidak sesuai aturan, proses berhenti dan
server langsung mengembalikan respons 422, sebelum kode di dalam method
dijalankan. Setelah data valid, pengguna disimpan ke database melalui
User::create(). Perhatikan bahwa password dikirim apa adanya, tanpa Hash::make().
Hal ini karena model User sudah memiliki cast 'hashed' pada method casts(),
sehingga Laravel otomatis mengubah password menjadi hash sebelum disimpan.
Password asli tidak pernah tersimpan di database. Terakhir, server mengembalikan
respons JSON dengan status 201 Created berisi data pengguna baru.
Method login
Gambar 2.6: Method login
Method login berfungsi untuk memverifikasi identitas pengguna yang ingin masuk
ke dalam sistem dan memberikan token akses jika kredensialnya valid. Cara
kerjanya diawali dengan menerima data email dan password yang telah dipastikan
valid oleh kelas validasi LoginRequest. Sistem kemudian mengambil kedua data
tersebut dan mencoba melakukan autentikasi dengan membandingkannya dengan
basis data. Jika kombinasi email dan kata sandi salah, sistem akan langsung
menghentikan proses dan mengembalikan respons error dengan status HTTP 401
Unauthorized. Namun, jika data cocok, sistem akan secara otomatis memberikan
token akses berbasis JWT. Sebagai penutup, sistem mengirimkan respons JSON
11

yang memberitahukan bahwa proses masuk ke sistem berhasil, lengkap dengan
data detail pengguna beserta token akses yang nantinya dapat digunakan
pengguna untuk mengakses endpoint fitur yang dilindungi.
Method “me”
Gambar 2.7: Method “me”
Method ini berfungsi untuk mengambil dan menampilkan profil pengguna yang
sedang aktif atau sudah terautentikasi. Cara kerjanya sangat ringkas. Sistem akan
memeriksa identitas pengguna berdasarkan token akses yang dikirimkan bersama
permintaan tersebut. Jika token sah, sistem akan langsung mengambil informasi
profil pengguna yang bersangkutan dan mengembalikannya kepada klien dalam
bentuk respons JSON dengan status HTTP 200 OK.
Method logout
Gambar 2.8: Method Logout
Method ini berfungsi untuk mengakhiri sesi pengguna dan membatalkan token
autentikasi JWT yang sedang digunakan. Cara kerjanya cukup singkat: sistem akan
membaca token JWT yang dikirim oleh pengguna pada request tersebut, lalu
mematikan token tersebut melalui perintah auth('api')->logout(). Hal ini
membuat token tersebut tidak dapat digunakan lagi untuk mengakses API. Setelah
token berhasil dimatikan, sistem mengembalikan respons JSON berisi pesan
konfirmasi bahwa proses keluar dari aplikasi telah berhasil.
12

Catatan: Pada tahap ini endpoint belum dapat diakses dan diuji karena route nya
belum dibuat. Route dan pengujian lengkap dilakukan pada bagian 3 dibawah
sekaligus kita mempelajari middleware 😁.
3. Middleware dan proteksi API
3.1. Konsep middleware
Dalam arsitektur aplikasi web, sebuah request tidak selalu langsung diproses
oleh controller. Sebelum mencapai controller, request dapat melewati satu atau
beberapa lapisan pemeriksaan yang disebut middleware. Untuk memudahkan,
bayangkan pada sebuah gedung, middleware adalah satpam yang berjaga di gerbang.
Satpam memeriksa tanda pengenal sebelum pengunjung boleh masuk ke ruangan
(controller). Pengunjung yang tidak memenuhi syarat akan ditolak di gerbang dan tidak
akan pernah bisa sampai ke ruangan. Secara teknis, middleware adalah mekanisme
untuk memeriksa atau memproses request sebelum diteruskan ke bagian aplikasi
berikutnya. Jika request tidak memenuhi ketentuan, middleware dapat menghentikannya
dan langsung mengembalikan respon error. Gambaran sederhananya seperti ini:
Gambar 3 Konsep middleware
middleware sangat berguna untuk menangani proses yang harus dilakukan sebelum
endpoint dijalankan. Tanpa middleware, pemeriksaan yang sama harus dilakukan
13

berulang kali pada setiap controller yang memerlukan perlindungan. Lihat contoh
berikut:
Gambar 3.1 Pengecekan middleware
Laravel memungkinkan middleware diterapkan dengan cakupan yang berbeda:
Cakupan Artinya
Global Berlaku untuk semua request aplikasi
Route Hanya berlaku untuk route yang dipasangi middleware
Group Satu atau beberapa middleware dipasang sekaligus pada
sekumpulan route
Pada modul ini kita fokus pada cakupan route dan group. Perlu diketahui bahwa jika
sebuah route memiliki lebih dari satu middleware, middleware tersebut dijalankan
berurutan sesuai urutan penulisannya. Jika salah satu menolak request, middleware
berikutnya tidak dijalankan. Salah satu middleware yang paling penting adalah
authentication middleware (auth), yang memastikan request berasal dari pengguna
yang sudah terautentikasi. Pada implementasi JWT, client mengirimkan token bersama
request, lalu middleware auth:api memeriksa tiga hal:
● Signature valid, artinya token tidak diubah setelah dibuat
● Token belum kedaluwarsa, sesuai masa berlaku yang diatur pada config/jwt.php
● Token tidak ada di blacklist, misalnya token yang sudah dipakai untuk logout
Jika ketiganya terpenuhi, maka request diteruskan ke controller. Jika token tidak tersedia
atau salah satu pemeriksaan gagal, request dihentikan dan server mengembalikan
respon 401 Unauthorized. Gambaran alur sederhana authentication middleware seperti
ini:
14

Gambar 3.2 Alur auth middleware
Dengan demikian, JWT tidak hanya digunakan saat login. JWT digunakan kembali setiap
kali klien mengakses resource yang memerlukan autentikasi. Pada bagian berikutnya,
kita akan melihat endpoint mana saja yang perlu dilindungi.
3.2. Public dan protected route
Setiap alamat yang bisa diakses client disebut endpoint, misalnya GET
/api/books. Pada penerapannya, Tidak semua endpoint memerlukan autentikasi, dan
kita membaginya menjadi dua jenis:
● Public route yaitu route yang dapat diakses siapa saja tanpa aturan tertentu
● Protected route yaitu route yang hanya dapat diakses oleh pengguna yang sudah
memenuhi syarat tertentu, contohnya harus terautentikasi terlebih dahulu
Nah bagaimana cara menentukannya? Sebagai seorang developer, Anda perlu
menentukan sendiri jenis tiap endpoint. Tiga pertanyaan berikut dapat membantu anda
ketika ingin menentukannya:
● Apakah data ini boleh dilihat oleh semua orang?
● Apakah endpoint ini mengubah data (menambah, mengubah, atau menghapus)?
● Apakah aksi ini dilakukan atas nama pengguna tertentu?
Jika jawaban pertanyaan pertama adalah "ya" dan endpoint tidak mengubah data,
endpoint tersebut cocok menjadi public. Jika endpoint mengubah data atau
membutuhkan identitas pengguna, endpoint tersebut perlu dilindungi. Contoh jika
diterapkan pada sistem perpustakaan:
15

| Endpoint                 | Jenis   | Alasan                |
| ------------------------ | ------- | --------------------- |
| POST /api/auth/register  | Public  | Pengguna belum punya  |
akun
|     | Public  | Token baru didapat setelah  |
| --- | ------- | --------------------------- |
POST /api/auth/login
login, jadi login tidak
mungkin meminta token
| GET /api/books  | Public  | Informasi tentang buku  |
| --------------- | ------- | ----------------------- |
boleh dilihat siapa saja
POST, PUT/PATCH, DELETE /api/books  Protected  Mengubah data
| GET /api/members                    | Protected  | Data pengguna             |
| ----------------------------------- | ---------- | ------------------------- |
| POST                                | Protected  | Aksi yang dilakukan oleh  |
| /api/members/{member}/borrow-book   |            | pengguna                  |
|                                     | Protected  | Aksi yang dilakukan oleh  |
PATCH
| /api/members/{member}/return-book/ |     | pengguna  |
| ---------------------------------- | --- | --------- |
{book}
| GET /api/auth/me  | Protected  | Membutuhkan identitas  |
| ----------------- | ---------- | ---------------------- |
pengguna
| POST /api/auth/logout  | Protected  | Membutuhkan identitas  |
| ---------------------- | ---------- | ---------------------- |
pengguna
Pembagian di atas hanyalah contoh. Aplikasi lain bisa memiliki aturan berbeda sesuai
kebutuhannya.  Setelah  jenis  tiap  endpoint  ditentukan,  langkah  berikutnya  adalah
memasang middleware auth:api pada route endpoint yang membutuhkan proteksi.
Cara paling sederhana adalah memasangnya satu per satu pada setiap route seperti ini:

Gambar 3.3 Protected route
Cara  ini  berulang  dan  mudah  terlewat.  jika  satu  route lupa dipasangi middleware,
endpoint  tersebut  terbuka  untuk  publik  tanpa  ada  pesan  error.  Untuk  itu  Laravel
menyediakan route group, yaitu cara mengelompokkan beberapa route agar berbagi
pengaturan yang sama sehingga pengaturan tersebut cukup ditulis satu kali:

     16

Gambar 3.4 Protected route dengan group
Semua route di dalam function () { ... } otomatis mendapat middleware dari
group tersebut. Selain itu Group juga dapat menambahkan awalan alamat melalui prefix.
Pada route Route::prefix('auth'), route login di dalamnya menjadi /auth/login.
Karena file routes/api.php otomatis menambahkan awalan /api, alamat akhirnya adalah
POST /api/auth/login. Rumusnya: /api + prefix group + alamat route. Group juga
boleh berada di dalam group lain, dan group di dalam mewarisi pengaturan group di
luarnya. Dengan cara ini, batas antara public dan protected terlihat langsung dari
struktur kodenya. Contohnya seperti ini:
Gambar 3.5 Group route di dalam group
Cara membacanya, semua route berawalan /auth, login berada di luar group auth:api
sehingga route endpointnya menjadi public, sedangkan me dan logout berada di dalam
group middleware auth:api sehingga route endpointnya menjadi protected.
17

3.3. Bearer token dan pengujian API
Setelah membahas middleware dan cara melindungi route menggunakan
middleware, Anda mungkin bertanya-tanya bagaimana client memberi tahu server
bahwa pengguna sudah melakukan autentikasi. Pada implementasi JWT, client
mengirimkan token JWT yang diperoleh saat login pada request berikutnya. Token JWT
umumnya dikirimkan melalui Authorization header dengan format Authorization:
Bearer <JWT>. Contohnya: Authorization: Bearer eyJhbGciOiJIUzI1Ni…
Kata Bearer menunjukkan bahwa token tersebut digunakan sebagai kredensial untuk
mengakses sumber daya yang dilindungi. Untuk lebih jelas, kita akan melakukan
simulasi dan pengujian menggunakan Postman. Karena sebelumnya kita sudah
membuat controller (AuthController), sekarang kita harus membuat endpoint nya dan
memasang middleware pada route tertentu. Buka file api.php di folder routes dan
sesuaikan seperti kode berikut:
Codelab2
kode lengkap API route
Perhatikan di kode tersebut, resource books dideklarasikan dua kali. Pertama dibatasi
dengan only(['index', 'show']) untuk endpoint publik, lalu except(['index',
'show']) di dalam group protected untuk sisanya (store, update, destroy). Route di
dalam group otomatis mewarisi prefix /api dan middleware auth:api.
Agar respon error pada API selalu berbentuk JSON (422 untuk validasi gagal dan 401
untuk belum login), buka bootstrap/app.php, lalu ubah bagian kode withExceptions
menjadi seperti ini:
SEBELUM MELAKUKAN PENGUJIAN, PASTIKAN APLIKASI LARAVEL SUDAH
DIJALANKAN. JIKA BELUM, SILAHKAN RUN DENGAN MENGETIKKAN COMMAND:
php artisan serve
18

Selanjutnya, silakan buka Postman. Jika di modul sebelumnya Anda sudah pernah
melakukan pengujian, maka kali ini cukup meneruskannya saja. Agar lebih rapi dan
terorganisir, buat satu collection di Postman (abaikan jika anda sudah membuat
collection sebelumnya).
Jika sudah, maka akan muncul collection baru bernama "new collection".
19

Selanjutnya rename dengan nama bebas, contoh disini di rename menjadi web modul.
Nah di dalam collection inilah nantinya semua pengujian kita lakukan
Jika pengujian di modul sebelumnya belum masuk ke collection, pindahkan pengujian
tersebut ke collection dengan cara drag and drop dari luar collection ke dalam
collection.
Di dalam collection, tambahkan request baru dengan method POST. Kali ini, kita akan
menguji endpoint registrasi terlebih dahulu. Di tab body, pilih raw dan pilih tipe datanya
menjadi JSON, lalu isi data yang diperlukan untuk registrasi. Jika semua data sudah
terisi, klik "Send".
20

Jika berhasil, maka akan ada respons dengan status 201 yang artinya registrasi berhasil
Pastikan juga di database user baru sudah terdaftar:
Nah pengujian tersebut adalah salah satu contoh endpoint public sehingga kita bisa
mengaksesnya tanpa melakukan autentikasi terlebih dahulu. Endpoint public lain yang
sebelumnya sudah kita buat dan bisa kalian coba contohnya:
GET /api/books
GET /api/books/{book} -> ganti {book} dengan id buku
21

Selanjutnya kita akan menguji endpoint yang dilindungi untuk memastikan route nya
sudah benar-benar terlindungi. Contohnya di sini melakukan request ke
GET api/auth/me
Hasilnya, request kita ditolak dengan respon "Unauthenticated". Hal ini menandakan
bahwa route endpoint tersebut sudah berhasil dilindungi menggunakan authentication
middleware, sehingga kita tidak bisa mengakses resources dari endpoint tersebut
sebelum kita terautentikasi. Pastikan juga endpoint lain yang dipasangi middleware juga
tidak bisa diakses jika belum melakukan autentikasi. Endpoint protected lain yang sudah
kita buat dan bisa diuji tanpa autentikasi:
POST /api/members/{member}/borrow-book
PATCH /api/members/{member}/return-book/{book}
Harusnya hasilnya sama, request ditolak dengan respon “Unauthenticated”
22

Selanjutnya, kita melakukan login untuk mendapatkan token JWT. Gunakan email dan
password yang sebelumnya sudah didaftarkan, lalu klik send
Jika berhasil, server akan merespons dengan status 200 dan mengembalikan token.
Token itulah yang nantinya bisa digunakan untuk request selanjutnya ke endpoint yang
sudah dilindungi oleh authentication middleware.
Nah, kali ini kita coba lagi request ke endpoint yang sebelumnya tidak bisa kita akses
karena belum login. Caranya sedikit berbeda, salin token yang didapat dari login tadi lalu
di tab authorization paste token-nya, ubah auth type-nya ke Bearer Token
23

Sekarang request kita sudah berhasil mengakses resource yang sebelumnya tidak bisa
kita akses. Step yang sama bisa kalian lakukan jika ingin mengirimkan request ke
protected route yang lain
Sedikit tips Postman:
Daripada kita menyalin token setiap kali ingin mengirim request ke protected route, kita
bisa memanfaatkan fitur Postman, yaitu inherit auth from parent. Dengan fitur ini, kita
hanya mengubah bearer token yang ada di parent, yaitu collection kita. Caranya:
Ganti tipe endpoint yang memerlukan autentikasi menjadi inherit auth from parent
Nah sekarang, klik collection yang kita miliki. Di sini contohnya collection bernama WEB
MODUL. Klik tab authorization, ganti auth type-nya ke Bearer Token, lalu paste token-nya
di sini. Secara otomatis, endpoint yang tadi memerlukan token akan mengambil token
dari parent tanpa harus melakukan copy-paste manual berulang kali.
24

3.4. Otorisasi berbasis role
Diawal modul ini, kita sudah belajar tentang autentikasi ("siapa pengguna ini?")
dan otorisasi ("apa yang boleh dilakukan?"). Middleware auth:api baru menjawab
pertanyaan pertama (“siapa pengguna ini?”). Sekarang kita menjawab yang kedua
dengan konsep Role Based Access Control (RBAC), yaitu hak akses yang ditentukan
berdasarkan role (peran) yang dimiliki pengguna. Setiap pengguna memiliki satu role,
dan setiap endpoint menentukan role mana yang boleh mengaksesnya. Kembali ke
analogi gedung, auth:api adalah satpam di gerbang, sedangkan pemeriksaan role
adalah kunci pada pintu ruangan tertentu. Karena itu, respons penolakan juga ada dua
jenis:
STATUS ARTINYA DITOLAK OLEH
401 Unauthorized Belum login (token tidak auth:api
ada atau tidak valid)
403 Forbidden Sudah login, tetapi role middleware role
tidak berhak
Sebelum menulis kode, tentukan dulu aturannya dengan tiga pertanyaan: siapa saja
pengguna sistem (role), aksi apa saja yang tersedia (endpoint), dan siapa yang boleh
melakukan tiap aksi. Contoh, Pada sistem perpustakaan kita memakai dua role, yaitu
user (pengguna biasa) dan admin (pengelola perpustakaan). Berikut tabel akses
endpoint nya:
ENDPOINT USER ADMIN
POST /api/auth/register,POST /api/auth/login ✔ ✔
GET /api/books, GET /api/books/{book} ✔ ✔
POST, PUT/PATCH, DELETE /api/books ✖ ✔
GET, POST, PUT/PATCH, DELETE /api/members ? ?
POST /api/members/{member}/borrow-book ? ?
PATCH /api/members/{member}/return-book/{book} ? ?
GET /api/auth/me, POST /api/auth/logout ✔ ✔
25

Codelab3
Nah di tabel tadi adalah contoh bagaimana kita menentukan role mana saja yang bisa
mengakses endpoint. Di tabel itu juga masih ada bagian endpoint yang belum ditentukan
role mana saja yang bisa mengaksesnya. Tugas anda adalah menganalisisnya, untuk
menganalisisnya coba tanyakan pada diri anda sendiri:
● apakah pengguna biasa diperbolehkan mengelola data member perpustakaan?
● Apakah peminjaman dan pengembalian buku boleh dilakukan pengguna biasa,
atau hanya admin saja yang bisa?
Kalau sudah menemukan jawabannya, lanjutkan untuk merancang RBAC nya. Ikuti step
berikut:
Buat migration baru untuk menambahkan kolom role di tabel users. Ketikan command
berikut ke terminal: php artisan make:migration add_role_to_users_table
--table=users. Jika berhasil, maka akan ada file baru di database/migration/. Isi file
baru tersebut dengan kode berikut:
Kode migration lengkap
Perhatikan pada kode tersebut, role memiliki nilai default ‘user’ yang berarti setiap
pengguna yang mendaftar otomatis memiliki role user. Perhatikan juga bahwa role
sengaja tidak ditambahkan ke $fillable pada model User, dan method register()
tidak membaca role dari request. Jika tidak dibuat seperti itu, maka siapa pun bisa
mendaftar dengan "role": "admin" dan langsung menjadi admin.
Jika sudah, selanjutnya kita harus menjalankan migration nya dengan command berikut:
php artisan migrate
Command tersebut akan menjalankan file migration yang sebelumnya sudah kita buat
untuk menambahkan kolom role di tabel users yang ada di database. Jika sudah
berhasil pastikan tabel users yang ada di database sudah muncul kolom role dengan
default value ‘user’:
26

Selanjutnya, karena register memiliki nilai default user, maka akun admin akan kita buat
melalui seeder, Jalankan command php artisan make:seeder AdminSeeder.
Command tersebut akan membuat file seeder baru di database/sedders. Buka file
seeder barunya, lalu salin kode berikut:
AdminSeeder
Selanjutnya Jalankan file seeder nya dengan command php artisan db:seed
--class=AdminSeeder
Jika berhasil, pastikan kembali di tabel user yang ada di database sudah ada data
pengguna baru yang memiliki role admin.
Langkah selanjutnya adalah membuat middleware untuk cek role. Jalankan command
php artisan make:middleware CheckRole. File baru akan tergenerate di
app/Http/Middleware/. Salin kode berikut di file baru:
CheckRole
Di kode tersebut Parameter ...$roles menampung role yang diizinkan, sehingga
role:admin berarti hanya admin, dan role:admin,user berarti salah satu dari
keduanya. Middleware ini membaca role dari database. Agar middlewarenya bisa kita
pakai dengan nama pendek, daftarkan alias di bootstrap/app.php di bagian kode berikut:
27

Nah, terakhir baru kita pasang middleware CheckRole yang sudah kita buat ke route
endpoint kita. Buka routes/api.php lalu pasang role di dalam group auth:api. Contohnya
seperti ini:
Perhatikan urutan middlewarenya. Urutan ini wajib, karena middleware dijalankan secara
berurutan. pengguna harus dikenali dulu sebelum role nya bisa diperiksa. Jika role
dijalankan lebih dulu, maka auth('api')->user() bernilai kosong dan aplikasi error.
Nah sisanya anda harus melengkapi route members, borrow-book, dan return-book
ke bagian yang sesuai dengan hasil analisis anda sebelumnya pada bagian tabel akses
endpoint tadi. Jika menurut analisis anda sebuah endpoint tidak boleh diakses user,
endpoint itu harus berada di dalam group role:admin, sebaliknya jika endpoint itu bisa
diakses oleh user dan admin maka endpoint itu cukup berada di dalam group auth:api
saja. Route me dan logout tidak perlu diubah, karena keduanya sudah berada di group
auth:api pada prefix auth.
Kalau bingung, anda boleh berdiskusi dengan teman sebangku, boleh juga dengan asisten
selama pekan materi 😀
Jika route sudah selesai di konfigurasi middleware nya, selanjutnya kita bisa melakukan
pengujian kembali untuk memastikan apakah middleware role nya sudah benar - benar
berfungsi. Sekarang coba buat folder di dalam collection postman anda, contohnya
disini folder admin dan folder user:
28

Di masing - masing folder silahkan buat request POST ke endpoint /api/auth/login.
Di folder user anda login menggunakan akun user yang terdaftar dan di folder admin
anda login menggunakan akun admin yang tadi dibuat melalui seeder. Sekarang Kita
coba yang admin terlebih dahulu:
Nah respon nya mengembalikan token, salin token tersebut dan buat request baru ke
endpoint POST /api/books, Pergi ke tab authorization, di auth type nya pilih bearer
token dan paste token yang sudah kita salin tadi ke kolom bearer token nya:
29

Sekarang send requestnya dan harusnya request berhasil. Ingat, aturan yang kita buat di
tabel akses endpoint tadi. Route endpoint POST /api/books hanya boleh diakses
oleh admin:
Sekarang kita akan membuktikan bahwa user biasa tidak bisa mengakses endpoint yang
hanya bisa diakses oleh admin. Pindah ke folder User sekarang di dalam folder tersebut
buat request POST /api/auth/login, gunakan akun user yang sudah kalian buat
untuk login:
30

salin tokennya dan buat request baru ke endpoint POST /api/books, yang merupakan
endpoint milik admin. Pergi ke tab authorization, di auth type nya pilih bearer token dan
paste token yang sudah kita salin tadi ke kolom bearer token nya:
Sekarang send requestnya dan harusnya request gagal (401 Forbidden). Ingat lagi,
aturan yang kita buat di tabel akses endpoint, route endpoint POST /api/books hanya
boleh diakses oleh admin. Nah itulah fungsi dari otorisasi yang kita buat sejauh ini:
Selanjutnya kalian bisa melakukan pengujian ke endpoint lain yang sudah kalian analisis
hak aksesnya di tabel akses endpoint.
31

4. File storage dan file upload
4.1. Konsep file storage
File storage adalah mekanisme yang digunakan oleh aplikasi untuk menyimpan
file pada media penyimpanan tertentu. Berbeda dengan data seperti nama, email, atau
harga yang dapat disimpan langsung sebagai nilai pada database, file biasanya
disimpan dalam sistem file, sedangkan database menyimpan informasi yang mengarah
ke file tersebut. Sebagai contoh, sebuah buku di sistem perpustakaan memiliki gambar
cover:
Tabel 4: Contoh tabel data Book dengan file storage
ID TITLE AUTHOR FILE
1 Kungfu Panda He Who Must Not Be Named covers/kungfupanda.jpg
Data seperti id, title, dan author dapat disimpan dalam database. Sementara itu, file
gambar cover disimpan di storage. Database tidak harus menyimpan isi binary dari
gambar tersebut. Database cukup menyimpan path ke lokasi file. Laravel menyediakan
abstraction bernama filesystem untuk mengelola penyimpanan file. Dengan abstraction
tersebut, aplikasi tidak perlu menangani seluruh proses filesystem secara manual.
Laravel juga menyediakan beberapa disk untuk menentukan lokasi penyimpanan file,
yaitu local dan public. Disk local digunakan untuk menyimpan file pada lokasi yang
bersifat internal bagi aplikasi. File yang disimpan di sana tidak dapat diakses secara
otomatis melalui URL publik. Sementara itu, disk public digunakan ketika file memang
perlu diakses oleh pengguna melalui web. Pada Laravel versi 11 keatas, disk local
berlokasi di storage/app/private sedangkan disk public berlokasi di storage/app/public.
Perlu diingat bahwa secara default disk Laravel adalah local. Jika sebuah file disimpan
tanpa menyebut disk, file tersebut masuk ke storage/app/private dan tidak dapat
diakses melalui URL. Untuk file yang perlu ditampilkan kepada pengguna, disk public
harus disebut secara eksplisit. Perbedaan tersebut penting karena tidak semua file
dalam aplikasi seharusnya dapat diakses secara publik. Pemilihan storage juga harus
disesuaikan dengan kebutuhan file. Pendekatan ini akan menjadi dasar ketika aplikasi
mulai menerima file dari pengguna melalui proses unggah.
4.2. Public storage dan akses file
Setelah memahami konsep storage, kita tahu bahwa database hanya menyimpan
path yang mengarah ke lokasi file. Jika menggunakan disk public, file yang disimpan
secara default berada di direktori storage/app/public. Direktori ini bukan direktori publik
yang dapat diakses melalui URL. Pertanyaannya adalah bagaimana file yang disimpan
dapat diakses langsung oleh pengguna? Laravel menyediakan mekanisme symbolic link
atau symlink. Melalui mekanisme ini, Laravel dapat menghubungkan satu lokasi
filesystem dengan lokasi filesystem lainnya. Konsep ini sama seperti shortcut yang
mengarah ke folder lain. Untuk mengimplementasikannya, Laravel menyediakan
32

command php artisan storage:link. Command tersebut akan membuat
hubungan antara public/storage → storage/app/public. Artinya, file yang
berada di storage/app/public/books/kungfupanda.jpg kini bisa diakses
melalui public/storage/books/kungfupanda.jpg.Karena folder public adalah
root yang dilayani web server, pengguna mengaksesnya dengan URL tanpa kata public.
Lebih jelasnya perhatikan tabel berikut:
Tabel 4.1: Symlink untuk public storage
Lokasi Sebenarnya Symlink URL Public
storage/app/public/books/ public/storage/books/kun http://127.0.0.1:8000/stora
kungfupanda.jpg gfupanda.jpg ge/books/kungfupanda.jpg
Dengan demikian, storage:link bukan berarti memindahkan file dari storage ke
public. File tetap berada di storage, sedangkan symbolic link membuat file tersebut
dapat diakses melalui direktori public. Hal ini juga menunjukkan mengapa pemilihan disk
perlu diperhatikan. Jika sebuah file bersifat public, seperti cover atau thumbnail konten,
penggunaan public storage dapat sesuai dengan kebutuhan aplikasi. Namun, file yang
bersifat sensitif atau tidak boleh diakses secara bebas sebaiknya tidak ditempatkan
pada storage public tanpa mekanisme perlindungan tambahan.
4.3. File upload
Setelah memahami bagaimana file disimpan dan diakses, tahap berikutnya
adalah mengimplementasikannya dengan membuat fitur file upload. File upload adalah
proses ketika client mengirimkan file ke server melalui HTTP request. Server kemudian
menerima file tersebut, melakukan validasi, menyimpannya di storage, dan apabila
diperlukan, menyimpan path file ke dalam database. Karena dibagian sebelumnya
operasi write pada books hanya boleh dilakukan oleh admin, maka seluruh pengujian
menggunakan token akun admin. Berikut langkah - langkahnya:
Codelab4
Jalankan command php artisan storage:link
Gambar 4: Inisialisasi storage dengan symlink
33

Selanjutnya, buat migrasi baru untuk menambahkan kolom “file_path” ke tabel books di
database dengan menjalankan command
php artisan make:migration add_file_path_to_books_table --table=books
Gambar 4.1: Migrasi menambahkan kolom file_path
Modifikasi file migration yang baru dibuat seperti kode berikut:
FilePathMigration
Migration tersebut berfungsi untuk menambahkan kolom baru, yaitu “file_path”, pada
tabel books. Setelah itu, jalankan command php artisan migrate untuk
menerapkan perubahan ke database dan pastikan kolom baru bernama file_path sudah
muncul pada tabel books.
Selanjutnya modifikasi kode model Book di app/Models/Book.php seperti kode berikut:
BookModel
Karena sebelumnya kita membuat request validation terpisah untuk method store di
BookController, kita harus mengubah sedikit kode di
app/Http/Requests/StoreBookRequest. Kode lengkap bisa diakses pada link berikut
StoreBookRequest
Di kode tersebut coba perhatikan method rules() untuk “file_path”. Aturan tersebut
merupakan validasi yang detailnya seperti ini:
Tabel 4.2 validasi file upload
Aturan Fungsi
nullable File bersifat opsional
image File harus berupa gambar
mimes:jpg,jpeg,png Membatasi format yang diterima, diperiksa dari isi file dan
,webp bukan sekadar ekstensinya
max:10240 Ukuran maksimal dalam kilobyte, jadi 10240 berarti 10 MB
34

Pembatasan tipe dan ukuran wajib ada. Tanpa itu, pengguna dapat mengunggah file apa
pun, termasuk skrip berbahaya, ke folder yang dapat diakses lewat URL.
Selanjutnya, kita juga harus memodifikasi file BookResource agar mengembalikan URL
dan path file dalam responsnya. Kode lengkap bisa diakses pada link berikut
BookResource
Terakhir barulah kita memodifikasi file BookController. Kode lengkap bisa diakses pada
link berikut
BookController
Jika sudah, langkah selanjutnya adalah melakukan pengujian dengan Postman untuk
memastikan implementasi file upload kita sudah benar-benar berfungsi. Lakukan
request ke endpoint POST /api/books (gunakan token admin untuk authorization).
Gambar 4.2 Pengujian file upload menggunakan Postman
Di tab body, pilih form data dan isi key nya sesuai dengan request yang sudah ditentukan
dalam file StoreBookRequest method rules(). Type value nya kalian bisa sesuaikan.
Apabila string, type nya bisa diisi dengan text, sedangkan file_path adalah bertipe file
yang berarti kalian bisa mengupload sebuah file di situ. Klik Send. Jika berhasil, server
akan merespons dan juga mengembalikan file path serta file url yang bisa kalian akses
langsung dari browser.
35

Contoh ketika file URL diakses langsung dari browser, akan menampilkan file yang tadi
kita upload.
Gambar 4.3: Konfirmasi file dapat diakses dari browser
Selanjutnya kalian juga harus memastikan di local path kalian file nya sudah tersimpan.
Letaknya ada di storage/app/public/books
Gambar 4.4 Konfirmasi file tersimpan di local path
36

Implementasikan juga pada method PATCH untuk memastikan datanya tetap bisa
diupdate.
5. CORS dan pengenalan integrasi API ke frontend
5.1. Cross Origin Resource Sharing (CORS)
CORS (Cross Origin Resource Sharing) adalah mekanisme keamanan pada
browser yang mengatur apakah sebuah web page diperbolehkan melakukan request ke
resource yang berada pada origin yang berbeda. Untuk memahami CORS, terlebih dahulu
perlu memahami konsep origin. Sebuah origin ditentukan oleh tiga komponen, yaitu
scheme, host dan port. Sebagai contoh, aplikasi Laravel berjalan di
http://localhost:8000. Untuk detail komponennya:
Tabel 5 komponen origin
Komponen Nilai
scheme http
host localhost
port 8000
Jika kedua aplikasi (frontend & backend) berjalan pada origin yang sama, misalnya saat
menggunakan Blade di Laravel, browser tidak menganggap request tersebut sebagai
cross origin. Kondisinya akan berbeda jika kita menggunakan library frontend javascript
seperti React, Vue atau sejenisnya yang biasanya berjalan di http://localhost:5173,
sedangkan Laravel sebagai backend API berjalan di http://localhost:8000. Dengan
kondisi seperti itu, browser perlu memeriksa apakah backend mengizinkan origin
frontend tersebut untuk melakukan permintaan. Jika origin tersebut diizinkan oleh
backend, browser dapat memberikan respons kepada frontend. Jika tidak diizinkan,
browser akan memblokir akses frontend terhadap respons tersebut dan menampilkan
error CORS pada console. Pada saat menggunakan Blade yang di render langsung oleh
Laravel, kebutuhan konfigurasi CORS umumnya tidak diperlukan karena keduanya dapat
berjalan dari origin yang sama. Meski begitu, Laravel tetap menyediakan konfigurasi
CORS untuk mengatur origin yang diperbolehkan mengakses resource tertentu jika nanti
dibutuhkan. Konfigurasi tersebut tentunya harus disesuaikan dengan kebutuhan aplikasi.
Contoh sederhana konfigurasi CORS di Laravel:
37

Jalankan command php artisan config:publish cors. Command tersebut
akan otomatis generate file baru yaitu cors.php berlokasi di config/cors.php
Gambar 5 Generate file config CORS
Buka file cors.php dan perhatikan pada bagian berikut:
Gambar 5.1 Isi dan setting default file cors.php
Perahtikan konfigurasinya:
Tabel 5.1 konfigurasi CORS
Konfigurasi Fungsi
paths Alamat route yang diberi aturan CORS
allowed_methods Method HTTP yang diizinkan
allowed_origins Origin frontend yang diizinkan
allowed_headers Header yang boleh dikirim client
38

Konfigurasi Fungsi
supports_credentials Mengizinkan browser mengirim
kredensial otomatis (cookie, HTTP
authentication, sertifikat TLS)
Beberapa hal yang harus diperhatikan:
● allowed_origins berisi alamat frontend, bukan alamat API. Yang diizinkan
adalah origin halaman yang memanggil API. Penulisan origin harus menyertakan
scheme, misalnya http://localhost:5173, tanpa tanda / di belakangnya. Jika
origin yang memanggil API lebih dari satu, tulis semuanya di dalam array
● Nilai ['*'] berarti mengizinkan semua. Praktis untuk pengembangan, tetapi
sebaiknya dihindari pada aplikasi yang sudah dipakai sungguhan.
● supports_credentials tidak perlu true pada modul ini. Opsi ini untuk
kredensial yang dikirim browser secara otomatis, seperti cookie pada autentikasi
berbasis session. Pada JWT, token dikirim secara eksplisit lewat header
Authorization oleh kode frontend, sehingga cukup false. Mengaktifkannya
bersama allowed_origins bernilai ['*'] adalah kombinasi yang tidak aman
dan tidak boleh dipakai.
5.2. Pengenalan Integrasi API dengan client
Setelah memahami CORS, langkah berikutnya adalah memahami bagaimana API
Laravel digunakan oleh client. REST API pada dasarnya tidak bergantung pada teknologi
frontend tertentu. API hanya menerima request dan memberikan response sesuai
dengan endpoint yang tersedia. Artinya, API yang telah dibuat tidak hanya digunakan
untuk satu jenis frontend.
Blade Laravel
Di Laravel, Blade merupakan template engine yang digunakan untuk menghasilkan
tampilan HTML yang diproses di sisi server. Karena itu, jika menggunakan Blade, kita
tidak perlu melakukan konfigurasi CORS karena berjalan pada origin yang sama. Karena
halaman dirender di server, controller Blade juga tidak perlu memanggil API lewat HTTP.
Controller cukup mengambil data dari model, lalu memakai resource yang sama dengan
API (BookResource) agar bentuk datanya identik dengan yang diterima client lain.Contoh
sederhana menggunakan Blade untuk menampilkan data buku:
39

Buat controller khusus untuk Blade dengan command php artisan
make:controller BookWebController
Gambar 5.2 Generate file BookWebController
Di file BookWebController buat kodenya kurang lebih seperti ini
BookWebController
Buat route di routes/web.php seperti kode berikut:
web.php
Kalian mungkin akan bertanya - tanya apa bedanya route web dan route API yang
sebelumnya juga sudah kita buat. Ilustrasinya seperti gambar ini:
Gambar 5.3 Ilustrasi perbedaan route web dan route API
Laravel memiliki dua file route dengan tujuan berbeda. Route pada routes/web.php
melayani browser dan menghasilkan halaman HTML, sedangkan route pada
routes/api.php melayani client apa pun (Postman, React, aplikasi mobile) dan
menghasilkan JSON. Karena itu halaman Blade pada bagian ini ditulis di web.php,
sementara GET /api/books yang sudah kita buat tetap berada di api.php. Keduanya
mengambil data yang sama.
40

Selanjutnya, buat direktori books di resources/views. Di dalam direktori books tadi, buat
file index.blade.php, kode lengkapnya ada di link berikut:
index.blade.php
Jika berhasil, ketika membuka url 127.0.0.1:8000/books atau localhost:8000/books di
browser, maka akan tampil seperti ini:
Gambar 5.4 Konfirmasi halaman blade berhasil tampil beserta datanya
Catatan: pendekatan tersebut merupakan contoh sederhana saja. Untuk versi yang lebih
lengkapnya, Anda bisa membaca dokumentasi resmi dari Laravel.
5.3. Sekilas frontend framework
Selain Blade, API Laravel juga dapat digunakan oleh framework frontend seperti
React, Vue, atau framework JavaScript lainnya. Perbedaan utamanya terletak pada cara
frontend dan backend berkomunikasi. Pada pendekatan blade, Laravel bertanggung
jawab untuk menghasilkan HTML yang akan ditampilkan. Sedangkan jika menggunakan
framework frontend seperti React, Laravel tidak lagi bertanggung jawab untuk
menghasilkan halaman. Laravel hanya bertindak sebagai backend API, sedangkan React
bertanggung jawab mengelola antarmuka pada sisi frontend. Di ekosistem React, kita
tidak menggunakan skema controller bertingkat seperti BookWebController. Komponen
React berjalan langsung di sisi pengguna (Client-Side) dan mengambil data dari Laravel
menggunakan fungsi fetch() atau library Axios. Berikut adalah contoh komponen React
sederhana untuk menampilkan data buku dari REST API Laravel:
41

Gambar 5.5 Contoh sederhana kode framework React JS
Jika Anda masih asing dengan React, Anda bisa membaca dokumentasi resmi React
dan juga Anda bisa membaca dokumentasi Laravel yang juga menjelaskan bagaimana
jika Anda ingin memadukan langsung project Laravel dengan framework frontend
javascript seperti React, Svelte atau Vue.
42

CODELAB
Lanjutkan pekerjaan dari proyek laravel di modul 4 lalu kerjakan codelab1, codelab2, codelab3,
dan codelab4 di modul ini secara berurutan. Kalau anda kebingungan, selama pekan materi
anda sangat diperbolehkan berdiskusi dengan teman atau asisten laboratorium.
Catatan: setelah implementasi selesai, tunjukkan langsung kepada asisten untuk diberi nilai.
43

DEMO
Pada modul ini, API FlipPlay dikembangkan lebih lanjut dengan autentikasi JWT, otorisasi
berbasis role, dan unggah file. Ketiganya digabungkan dalam fitur Creator Studio, yaitu area
pengelolaan konten yang hanya dapat diakses oleh pengguna dengan role creator. Sistem
memverifikasi identitas pengguna menggunakan JWT, membatasi akses fitur melalui
middleware, dan menyimpan file unggahan seperti gambar yang dapat diakses melalui URL
publik. Seluruh fitur API ini diuji menggunakan Postman.
Ketentuan pengerjaan:
Wajib melanjutkan API FlipPlay yang sudah anda buat pada demo Modul 4. Detail ketentuan
pengerjaan:
1. Autentikasi JWT
● Menggunakan JWT sebagai mekanisme autentikasi
● Memiliki endpoint wajib; register, login, logout, dan me (/api/auth/register,
/api/auth/login, /api/auth/logout, /api/auth/me)
● Login mengembalikan token, dan token yang sudah di-logout tidak dapat dipakai lagi.
2. Middleware dan proteksi route
● Menerapkan authentication middleware (auth:api) pada protected route
● Memiliki public route dan protected route yang terpisah jelas (disarankan menggunakan
route group). Request ke protected route tanpa token harus ditolak
3. Otorisasi berbasis role (RBAC)
● Menerapkan minimal dua role, yaitu user dan creator, dengan role default user
● Role tidak boleh ditentukan dari request register. Akun creator dibuat melalui seeder
● Menerapkan middleware role. Request dari role yang tidak berhak harus ditolak
4. Creator Studio
● Menyediakan operasi CRUD untuk konten
● Seluruh endpoint Creator Studio hanya dapat diakses oleh role creator. Role user harus
ditolak ketika melakukan request
5. File Upload
● Menyediakan fitur file upload pada salah satu resource, misalnya gambar atau thumbnail
konten
● File yang diunggah divalidasi tipe dan ukurannya, disimpan pada disk public, dan dapat
dibuka melalui URL publik yang dikembalikan pada respons
6. Pengujian Postman
● Menguji seluruh endpoint yang sudah dibuat, mencakup semua skenario ketika request
berhasil dan ketika request gagal
44

RUBRIK PENILAIAN
Aspek penilaian Persentase (%)
Codelab 1-4 Total 20%
Demo Total 50%
Autentikasi JWT 10
Middleware dan proteksi route 10
Otorisasi berbasis role (RBAC) 10
Creator Studio 10
File upload 5
Pengujian Postman 5
Pemahaman Total 30%
Ketepatan menjawab pertanyaan 30
45