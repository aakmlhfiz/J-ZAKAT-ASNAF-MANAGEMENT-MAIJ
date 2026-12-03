<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HadKifayahSettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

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

        foreach ($categories as $category) {
            foreach ($locations as $location) {
                foreach ($houseStatuses as $houseStatus) {
                    DB::table('had_kifayah_settings')->updateOrInsert(
                        [
                            'kategori' => $category,
                            'lokasi' => $location,
                            'status_rumah' => $houseStatus,
                        ],
                        [
                            'subkategori' => null,
                            'nilai' => $rates[$category][$location] ?? 0,
                            'status' => 'active',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }
    }
}
