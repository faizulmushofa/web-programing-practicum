<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder tabel pivot media_user = BOOKMARK.
 *
 * Tabel `media_user` menyimpan relasi many-to-many User <-> Media:
 * media mana saja yang **di-bookmark** oleh seorang user.
 *
 * Catatan penting (jangan tertukar dengan Creator Studio):
 * - `media.user_id`  = PEMILIK konten (creator yang membuat). Diisi di Creator Studio.
 * - `media_user`     = BOOKMARK (user menandai media orang lain untuk disimpan).
 *   Tidak berarti user itu pemilik konten.
 *
 * Endpoint yang memakai tabel ini:
 *   GET    /api/users/{user}/media          -> daftar bookmark milik user
 *   POST   /api/users/{user}/media/{media}  -> tambah bookmark
 *   DELETE /api/users/{user}/media/{media}  -> hapus bookmark
 */
class UserMediaSeeder extends Seeder
{
    /**
     * Bookmark awal: email user => daftar judul media yang di-bookmark.
     *
     * Sengaja dicampur: sebagian katalog publik (user_id NULL) dan sebagian
     * konten creator (user_id terisi) supaya terlihat jelas beda bookmark vs
     * kepemilikan konten.
     */
    private array $bookmarks = [
        'user1@gmail.com' => [
            'One Piece',
            'Attack on Titan',
            'Jujutsu Kaisen',
            'Petualangan Langit',
        ],
        'user2@gmail.com' => [
            'Frieren: Beyond Journey\'s End',
            'Spirited Away',
            'Demon Slayer',
            'Samurai Nusantara',
        ],
        // Admin juga punya bookmark, supaya endpoint users/{user}/media
        // bisa didemokan dengan akun admin (superuser).
        'admin@gmail.com' => [
            'One Piece',
            'Demon Slayer',
            'Akademi Sihir',
        ],
        // Creator pun bisa mem-bookmark konten orang lain; ini bukan miliknya.
        'creator1@gmail.com' => [
            'Samurai Nusantara',
            'Attack on Titan',
        ],
        'creator2@gmail.com' => [
            'Petualangan Langit',
            'One Piece',
        ],
    ];

    public function run(): void
    {
        foreach ($this->bookmarks as $email => $titles) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                continue;
            }

            $mediaIds = Media::whereIn('title', $titles)->pluck('id')->all();

            // syncWithoutDetaching = tambahkan tanpa membuat duplikat baris pivot,
            // dan tidak menghapus bookmark yang sudah ada (aman dijalankan berulang).
            $user->media()->syncWithoutDetaching($mediaIds);
        }
    }
}
