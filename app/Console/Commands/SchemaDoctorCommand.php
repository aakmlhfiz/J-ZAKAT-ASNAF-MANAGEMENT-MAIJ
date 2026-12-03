<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SchemaDoctorCommand extends Command
{
    protected $signature = 'j-zakat:doctor';

    protected $description = 'Verify that both the admin and portal databases have the columns the application expects';

    public function handle(): int
    {
        $checks = [
            'admin' => [
                'had_kifayah_settings' => [
                    'kategori', 'subkategori', 'lokasi', 'status_rumah', 'nilai', 'status', 'updated_by_admin_id',
                ],
                'profil_asnafs' => [
                    'lokasi', 'status_rumah', 'pendapatan_pasangan', 'pendapatan_lain',
                    'n_kanak_tidak_bersekolah', 'n_kanak_bawah_5',
                    'kos_sebut_harga_perubatan', 'jumlah_nilai_perubatan', 'bantuan_perubatan',
                ],
                'applications' => [
                    'lokasi', 'status_rumah',
                    'n_isteri_suami', 'n_ibu_bapa', 'n_dewasa_tidak_bekerja', 'n_dewasa_bekerja_tanggung',
                    'n_ipt', 'n_remaja', 'n_kanak_rendah', 'n_kanak_tadika',
                    'n_kanak_tidak_bersekolah', 'n_kanak_bawah_5',
                    'kos_sebut_harga_perubatan', 'jumlah_nilai_perubatan', 'bantuan_perubatan',
                ],
                'ocr_documents' => [
                    'original_filename', 'stored_path', 'mime_type', 'status', 'raw_result', 'sections',
                ],
                'ocr_field_values' => [
                    'ocr_document_id', 'section', 'field_key', 'value_text', 'verified_value',
                ],
            ],
            'user' => [
                'users' => [
                    'ic_no', 'mukim', 'occupation', 'marital_status', 'monthly_income',
                    'two_factor_secret', 'two_factor_confirmed_at', 'status',
                ],
            ],
        ];

        $missing = [];

        foreach ($checks as $connection => $tables) {
            $schema = Schema::connection($connection);

            foreach ($tables as $table => $columns) {
                if (! $schema->hasTable($table)) {
                    $missing[] = "[{$connection}] table {$table} is missing";

                    continue;
                }

                $existing = $schema->getColumnListing($table);

                foreach ($columns as $column) {
                    if (! in_array($column, $existing, true)) {
                        $missing[] = "[{$connection}] {$table}.{$column} is missing";
                    }
                }
            }
        }

        if ($missing !== []) {
            $this->error('Schema check failed:');
            foreach ($missing as $line) {
                $this->line(' - '.$line);
            }

            return self::FAILURE;
        }

        $this->info('Schema check passed for admin and portal databases.');

        return self::SUCCESS;
    }
}
