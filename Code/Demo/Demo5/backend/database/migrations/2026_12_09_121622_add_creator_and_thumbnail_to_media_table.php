<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambah kolom untuk Creator Studio pada tabel media (resource konten FlipPlay
     * dari Modul 4). Tabel tidak diduplikasi: cukup tambah kolom yang belum ada.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            // Pemilik konten (creator yang membuat). Nullable agar data katalog
            // lama dari seeder Modul 4 tetap valid.
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
