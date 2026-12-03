<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('page_count')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('raw_result')->nullable();
            $table->json('sections')->nullable();
            $table->text('error_message')->nullable();
            $table->string('applied_to_type', 50)->nullable();
            $table->unsignedBigInteger('applied_to_id')->nullable();
            $table->foreignId('applied_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ocr_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ocr_document_id')->constrained('ocr_documents')->cascadeOnDelete();
            $table->string('section', 80);
            $table->string('field_key', 80);
            $table->string('label', 150)->nullable();
            $table->text('value_text')->nullable();
            $table->decimal('value_numeric', 15, 2)->nullable();
            $table->date('value_date')->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->text('verified_value')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['ocr_document_id', 'section', 'field_key'], 'ocr_field_values_document_section_key_unique');
            $table->index(['ocr_document_id', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_field_values');
        Schema::dropIfExists('ocr_documents');
    }
};
