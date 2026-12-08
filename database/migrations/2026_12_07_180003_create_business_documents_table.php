<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->text('stored_path');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->string('file_type', 30);
            $table->string('processing_status', 30)->default('pending');
            $table->timestamps();

            $table->index(['business_id', 'processing_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_documents');
    }
};
