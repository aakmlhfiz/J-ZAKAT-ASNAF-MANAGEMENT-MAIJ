<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ocr_documents', function (Blueprint $table) {
            $table->string('engine', 20)->nullable()->after('status');
            $table->string('file_hash', 64)->nullable()->index()->after('file_size');
        });
    }

    public function down(): void
    {
        Schema::table('ocr_documents', function (Blueprint $table) {
            $table->dropIndex(['file_hash']);
            $table->dropColumn(['engine', 'file_hash']);
        });
    }
};
