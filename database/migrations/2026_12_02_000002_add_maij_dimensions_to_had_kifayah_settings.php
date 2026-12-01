<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('had_kifayah_settings', function (Blueprint $table) {
            $table->string('lokasi', 20)->default('bandar')->after('subkategori');
            $table->string('status_rumah', 20)->default('percuma')->after('lokasi');
        });

        // The old rows are legacy reference rates. Pilihan A starts from
        // zero MAIJ rates, so they must not be used for MAIJ calculations.
        DB::table('had_kifayah_settings')->delete();

        Schema::table('had_kifayah_settings', function (Blueprint $table) {
            $table->dropUnique('uk_kategori_subkategori');
            $table->unique(['kategori', 'lokasi', 'status_rumah'], 'uk_maij_kategori_lokasi_status');
        });

        $categories = [
            'Ketua Keluarga',
            'Dewasa',
            'Dewasa Bersekolah',
            'Remaja Bersekolah',
            'Kanak-Kanak Bersekolah',
            'Kanak-Kanak Tidak Bersekolah',
            'Kanak-Kanak Bawah 5',
        ];
        $locations = ['bandaraya', 'bandar', 'luar_bandar'];
        $houseStatuses = ['percuma', 'berbayar'];
        $now = now();

        $rows = [];
        foreach ($categories as $category) {
            foreach ($locations as $location) {
                foreach ($houseStatuses as $houseStatus) {
                    $rows[] = [
                        'kategori' => $category,
                        'subkategori' => null,
                        'lokasi' => $location,
                        'status_rumah' => $houseStatus,
                        'nilai' => 0,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        DB::table('had_kifayah_settings')->insert($rows);
    }

    public function down(): void
    {
        Schema::table('had_kifayah_settings', function (Blueprint $table) {
            $table->dropUnique('uk_maij_kategori_lokasi_status');
            $table->unique(['kategori', 'subkategori'], 'uk_kategori_subkategori');
            $table->dropColumn(['lokasi', 'status_rumah']);
        });
    }
};
