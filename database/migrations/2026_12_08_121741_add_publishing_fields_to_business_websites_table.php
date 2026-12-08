<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_websites', function (Blueprint $table) {
            if (! Schema::hasColumn('business_websites', 'slug')) {
                $table->string('slug', 180)->nullable()->unique();
            }
            if (! Schema::hasColumn('business_websites', 'published_at')) {
                $table->timestamp('published_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_websites', function (Blueprint $table) {
            if (Schema::hasColumn('business_websites', 'published_at')) {
                $table->dropColumn('published_at');
            }
            if (Schema::hasColumn('business_websites', 'slug')) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            }
        });
    }
};
