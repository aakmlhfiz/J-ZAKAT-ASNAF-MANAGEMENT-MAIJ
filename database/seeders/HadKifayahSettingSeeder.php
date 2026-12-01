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
                            'nilai' => 0,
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
