<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('thumbnail_url')->nullable()->after('image_url');
            $table->string('medium_url')->nullable()->after('thumbnail_url');
            $table->string('large_url')->nullable()->after('medium_url');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn(['thumbnail_url', 'medium_url', 'large_url']);
        });
    }
};
