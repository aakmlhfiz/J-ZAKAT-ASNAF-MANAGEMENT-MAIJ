<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->decimal('kos_sebut_harga_perubatan', 10, 2)->default(0)->after('had_kifayah_result');
            $table->decimal('jumlah_nilai_perubatan', 10, 2)->nullable()->after('kos_sebut_harga_perubatan');
            $table->decimal('bantuan_perubatan', 10, 2)->default(0)->after('jumlah_nilai_perubatan');
        });

        Schema::table('profil_asnafs', function (Blueprint $table) {
            $table->decimal('kos_sebut_harga_perubatan', 10, 2)->default(0)->after('had_kifayah');
            $table->decimal('jumlah_nilai_perubatan', 10, 2)->nullable()->after('kos_sebut_harga_perubatan');
            $table->decimal('bantuan_perubatan', 10, 2)->default(0)->after('jumlah_nilai_perubatan');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'kos_sebut_harga_perubatan',
                'jumlah_nilai_perubatan',
                'bantuan_perubatan',
            ]);
        });

        Schema::table('profil_asnafs', function (Blueprint $table) {
            $table->dropColumn([
                'kos_sebut_harga_perubatan',
                'jumlah_nilai_perubatan',
                'bantuan_perubatan',
            ]);
        });
    }
};
