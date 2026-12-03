<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // MAIJ Had Kifayah rates effective August 2025. Bandaraya follows
        // Bandar, and the official table does not distinguish house status.
        $rates = [
            'Ketua Keluarga' => ['bandaraya' => 831.25, 'bandar' => 831.25, 'luar_bandar' => 806.25],
            'Dewasa' => ['bandaraya' => 262.50, 'bandar' => 262.50, 'luar_bandar' => 262.50],
            'Dewasa Bersekolah' => ['bandaraya' => 0.0, 'bandar' => 0.0, 'luar_bandar' => 0.0],
            'Remaja Bersekolah' => ['bandaraya' => 350.00, 'bandar' => 350.00, 'luar_bandar' => 350.00],
            'Kanak-Kanak Bersekolah' => ['bandaraya' => 262.50, 'bandar' => 262.50, 'luar_bandar' => 262.50],
            'Kanak-Kanak Tidak Bersekolah' => ['bandaraya' => 0.0, 'bandar' => 0.0, 'luar_bandar' => 0.0],
            'Kanak-Kanak Bawah 5' => ['bandaraya' => 250.00, 'bandar' => 250.00, 'luar_bandar' => 250.00],
        ];

        foreach ($rates as $category => $locations) {
            foreach ($locations as $location => $value) {
                foreach (['percuma', 'berbayar'] as $houseStatus) {
                    DB::table('had_kifayah_settings')->updateOrInsert(
                        [
                            'kategori' => $category,
                            'lokasi' => $location,
                            'status_rumah' => $houseStatus,
                        ],
                        [
                            'subkategori' => null,
                            'nilai' => $value,
                            'status' => 'active',
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        DB::table('had_kifayah_settings')->update(['nilai' => 0]);
    }
};
