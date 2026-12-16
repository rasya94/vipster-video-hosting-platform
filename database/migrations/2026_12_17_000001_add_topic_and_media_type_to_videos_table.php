<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A post can now be a video, an image or an audio file, so the path column gets a neutral name.
        Schema::table('videos', function (Blueprint $table) {
            $table->renameColumn('video_path', 'media_path');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->string('media_type', 10)->default('video'); // video | image | audio
            $table->string('topic', 40)->nullable()->index();   // a key of Video::TOPICS
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex(['topic']);
            $table->dropColumn(['media_type', 'topic']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->renameColumn('media_path', 'video_path');
        });
    }
};
