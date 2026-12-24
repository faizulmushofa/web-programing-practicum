<?php

namespace Database\Seeders;

use App\Models\Media;
use Illuminate\Database\Seeder;

class MediaSeeder extends Seeder{
    public function run() : void{
         $items = [
            [
                'title'     => 'One Piece',
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/one-piece.jpg',
                'rating'    => 86.4,
                'episodes'  => 1100,
                'status'    => 'current',
            ],
            [
                'title'     => 'Attack on Titan',
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/attack-on-titan.jpg',
                'rating'    => 87.2,
                'episodes'  => 87,
                'status'    => 'finished',
            ],
            [
                'title'     => 'Jujutsu Kaisen',
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/jujutsu-kaisen.jpg',
                'rating'    => 85.1,
                'episodes'  => 24,
                'status'    => 'finished',
            ],
            [
                'title'     => "Frieren: Beyond Journey's End",
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/frieren-beyond-journey-s-end.jpg',
                'rating'    => 91.5,
                'episodes'  => 28,
                'status'    => 'finished',
            ],
            [
                'title'     => 'Spirited Away',
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/spirited-away.jpg',
                'rating'    => 89.0,
                'episodes'  => 1,
                'status'    => 'finished',
            ],
            [
                'title'     => 'Demon Slayer',
                'url_image' => 'https://pwinozbcqdnqdfegaiaw.supabase.co/storage/v1/object/public/covers/thumbnails/demon-slayer.jpg',
                'rating'    => 84.3,
                'episodes'  => 26,
                'status'    => 'finished',
            ],
        ];
        
        foreach ($items as $item) {
           Media::firstOrCreate(['title' => $item['title']],$item);
        }
    }
}