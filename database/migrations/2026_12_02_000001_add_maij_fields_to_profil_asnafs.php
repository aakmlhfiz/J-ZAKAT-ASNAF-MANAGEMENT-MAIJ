<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_asnafs', function (Blueprint $table) {
            $table->decimal('pendapatan_pasangan', 10, 2)->default(0)->after('pendapatan');
            $table->decimal('pendapatan_lain', 10, 2)->default(0)->after('pendapatan_pasangan');
            $table->string('lokasi', 20)->default('bandar')->after('alamat');
            $table->string('status_rumah', 20)->default('percuma')->after('perumahan');
            $table->unsignedTinyInteger('n_kanak_tidak_bersekolah')->default(0)->after('n_kanak_rendah');
            $table->unsignedTinyInteger('n_kanak_bawah_5')->default(0)->after('n_kanak_tidak_bersekolah');
        });

        DB::table('profil_asnafs')
            ->where('perumahan', 'sewa')
            ->update(['status_rumah' => 'berbayar']);
    }

    public function down(): void
    {
        Schema::table('profil_asnafs', function (Blueprint $table) {
            $table->dropColumn([
                'pendapatan_pasangan',
                'pendapatan_lain',
                'lokasi',
                'status_rumah',
                'n_kanak_tidak_bersekolah',
                'n_kanak_bawah_5',
            ]);
        });
    }
};
