<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->longText('extracted_text')->nullable();
            $table->json('extraction_metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
        });

        Schema::table('business_sources', function (Blueprint $table) {
            $table->longText('content_excerpt')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('checked_at')->nullable();
        });

        Schema::create('business_research_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('pending');
            $table->longText('summary')->nullable();
            $table->json('citations')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_research_runs');

        Schema::table('business_sources', function (Blueprint $table) {
            $table->dropColumn(['content_excerpt', 'http_status', 'error_message', 'checked_at']);
        });

        Schema::table('business_documents', function (Blueprint $table) {
            $table->dropColumn(['extracted_text', 'extraction_metadata', 'error_message', 'processed_at']);
        });
    }
};
