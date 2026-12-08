<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('fact_key', 120);
            $table->string('label', 160);
            $table->text('value');
            $table->string('normalized_value', 255)->nullable();
            $table->longText('evidence')->nullable();
            $table->string('source_kind', 40);
            $table->string('source_reference', 120);
            $table->string('source_label')->nullable();
            $table->text('source_url')->nullable();
            $table->decimal('extraction_confidence', 5, 4)->nullable();
            $table->string('review_status', 20)->default('needs_review');
            $table->boolean('is_conflicting')->default(false);
            $table->text('confirmed_value')->nullable();
            $table->string('review_note', 1000)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('extraction_batch', 36)->nullable();
            $table->timestamps();

            $table->index(['business_id', 'fact_key']);
            $table->index(['business_id', 'review_status']);
            $table->index(['business_id', 'is_conflicting']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};
