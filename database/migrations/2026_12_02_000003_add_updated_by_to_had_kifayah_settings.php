<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('had_kifayah_settings', function (Blueprint $table) {
            $table->foreignId('updated_by_admin_id')
                ->nullable()
                ->after('status')
                ->constrained('admins')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('had_kifayah_settings', function (Blueprint $table) {
            $table->dropForeign(['updated_by_admin_id']);
            $table->dropColumn('updated_by_admin_id');
        });
    }
};
