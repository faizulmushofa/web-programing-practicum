<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Member;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class BookSeeder extends Seeder
{
    /**
     * Seed buku contoh beserta file sampulnya.
     *
     * Gambar sumber ada di database/seeders/covers/ lalu disalin ke
     * storage/app/public/books/ agar bisa diakses lewat /storage/books/...
     */
    public function run(): void
    {
        $sourceDir = database_path('seeders/covers');
        $member2   = Member::where('name', 'Another Member')->first();

        // Kolom member_id menentukan siapa yang sedang meminjam buku.
        // null  = buku tersedia
        // id    = sedang dipinjam member tersebut
        $books = [
            [
                'title'        => 'Laskar Pelangi',
                'author'       => 'Andrea Hirata',
                'cover'        => 'laskar-pelangi.jpg',
                'member_id'    => $member2?->id,
            ],
            [
                'title'        => 'Bumi Manusia',
                'author'       => 'Pramoedya Ananta Toer',
                'cover'        => 'bumi-manusia.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'Perahu Kertas',
                'author'       => 'Dee Lestari',
                'cover'        => 'perahu-kertas.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'Negeri 5 Menara',
                'author'       => 'Ahmad Fuadi',
                'cover'        => 'negeri-5-menara.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'The Alchemist',
                'author'       => 'Paulo Coelho',
                'cover'        => 'alchemist.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => '1984',
                'author'       => 'George Orwell',
                'cover'        => '1984.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'Animal Farm',
                'author'       => 'George Orwell',
                'cover'        => 'animal-farm.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'The Lord of the Rings',
                'author'       => 'J.R.R. Tolkien',
                'cover'        => 'lord-of-the-rings.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'Pride and Prejudice',
                'author'       => 'Jane Austen',
                'cover'        => 'pride-and-prejudice.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'To Kill a Mockingbird',
                'author'       => 'Harper Lee',
                'cover'        => 'to-kill-a-mockingbird.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'The Great Gatsby',
                'author'       => 'F. Scott Fitzgerald',
                'cover'        => 'great-gatsby.jpg',
                'member_id'    => null,
            ],
            [
                'title'        => 'The Old Man and the Sea',
                'author'       => 'Ernest Hemingway',
                'cover'        => 'old-man-and-the-sea.jpg',
                'member_id'    => null,
            ],
        ];

        foreach ($books as $data) {
            $filePath = null;
            $source   = $sourceDir . '/' . $data['cover'];

            if (File::exists($source)) {
                // Nama file acak seperti hasil upload asli lewat controller
                $filePath = 'books/' . basename($data['cover']);

                Storage::disk('public')->put(
                    $filePath,
                    File::get($source)
                );
            }

            Book::create([
                'title'        => $data['title'],
                'author'       => $data['author'],
                'is_available' => is_null($data['member_id']),
                'member_id'    => $data['member_id'],
                'file_path'    => $filePath,
            ]);
        }
    }
}
