<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('lokasi', 20)->default('bandar')->after('household_count');
            $table->string('status_rumah', 20)->default('percuma')->after('lokasi');
            $table->unsignedTinyInteger('n_isteri_suami')->default(0)->after('status_rumah');
            $table->unsignedTinyInteger('n_ibu_bapa')->default(0)->after('n_isteri_suami');
            $table->unsignedTinyInteger('n_dewasa_tidak_bekerja')->default(0)->after('n_ibu_bapa');
            $table->unsignedTinyInteger('n_dewasa_bekerja_tanggung')->default(0)->after('n_dewasa_tidak_bekerja');
            $table->unsignedTinyInteger('n_ipt')->default(0)->after('n_dewasa_bekerja_tanggung');
            $table->unsignedTinyInteger('n_remaja')->default(0)->after('n_ipt');
            $table->unsignedTinyInteger('n_kanak_rendah')->default(0)->after('n_remaja');
            $table->unsignedTinyInteger('n_kanak_tadika')->default(0)->after('n_kanak_rendah');
            $table->unsignedTinyInteger('n_kanak_tidak_bersekolah')->default(0)->after('n_kanak_tadika');
            $table->unsignedTinyInteger('n_kanak_bawah_5')->default(0)->after('n_kanak_tidak_bersekolah');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'lokasi',
                'status_rumah',
                'n_isteri_suami',
                'n_ibu_bapa',
                'n_dewasa_tidak_bekerja',
                'n_dewasa_bekerja_tanggung',
                'n_ipt',
                'n_remaja',
                'n_kanak_rendah',
                'n_kanak_tadika',
                'n_kanak_tidak_bersekolah',
                'n_kanak_bawah_5',
            ]);
        });
    }
};
