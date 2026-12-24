<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    /**
     * Membuat 2 akun creator beserta konten miliknya (Creator Studio).
     *
     * - role_id TIDAK ada di $fillable, jadi diisi memakai forceFill().
     * - Password di-hash otomatis oleh cast 'hashed' pada model User.
     */
    public function run(): void
    {
        $creators = [
            [
                'name' => 'Rina Creator',
                'email' => 'creator1@gmail.com',
                'contents' => [
                    [
                        'title' => 'Petualangan Langit',
                        'url_image' => 'https://media.kitsu.app/anime/poster_images/472/medium.jpg',
                        'rating' => 88.5,
                        'episodes' => 12,
                        'status' => 'ongoing',
                    ],
                    [
                        'title' => 'Misteri Kota Tua',
                        'url_image' => 'https://media.kitsu.app/anime/poster_images/11339/medium.jpg',
                        'rating' => 82.0,
                        'episodes' => 24,
                        'status' => 'finished',
                    ],
                ],
            ],
            [
                'name' => 'Doni Creator',
                'email' => 'creator2@gmail.com',
                'contents' => [
                    [
                        'title' => 'Samurai Nusantara',
                        'url_image' => 'https://media.kitsu.app/anime/poster_images/181/medium.jpg',
                        'rating' => 91.2,
                        'episodes' => 26,
                        'status' => 'finished',
                    ],
                    [
                        'title' => 'Akademi Sihir',
                        'url_image' => 'https://media.kitsu.app/anime/poster_images/7115/medium.jpg',
                        'rating' => 79.4,
                        'episodes' => 10,
                        'status' => 'current',
                    ],
                ],
            ],
        ];

        $creatorRoleId = Role::firstOrCreate(['name' => 'creator'])->id;

        foreach ($creators as $creatorData) {
            $creator = User::firstOrNew(['email' => $creatorData['email']]);
            $creator->forceFill([
                'name' => $creatorData['name'],
                'password' => 'password123',
                'role_id' => $creatorRoleId,
            ])->save();

            foreach ($creatorData['contents'] as $item) {
                $existing = Media::where('user_id', $creator->id)->where('title', $item['title'])->first();

                if ($existing) {
                    $existing->update(['url_image' => $item['url_image']]);

                    continue;
                }

                Media::create([
                    'user_id' => $creator->id,
                    'title' => $item['title'],
                    'url_image' => $item['url_image'],
                    'rating' => $item['rating'],
                    'episodes' => $item['episodes'],
                    'status' => $item['status'],
                ]);
            }
        }
    }
}
