<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('label')->nullable();
            $table->text('url');
            $table->string('access_status', 30)->default('pending');
            $table->timestamps();

            $table->index(['business_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_sources');
    }
};
