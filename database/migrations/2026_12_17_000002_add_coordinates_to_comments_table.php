<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Coordinate comments: a pin on an image (x, y as % of its width/height) or a moment in video/audio (seconds).
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->decimal('x', 5, 2)->nullable();
            $table->decimal('y', 5, 2)->nullable();
            $table->unsignedInteger('at_second')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn(['x', 'y', 'at_second']);
        });
    }
};
