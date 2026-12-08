<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('city');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->string('google_business_url', 2048)->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->index(['city', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
