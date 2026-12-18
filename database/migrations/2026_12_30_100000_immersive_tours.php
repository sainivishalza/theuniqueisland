<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->string('tour_mode', 12)->default('none')->after('video_url'); // none (automatic) | panorama | video | scan | illustrated
            $table->boolean('story_enabled')->default(false)->after('tour_mode');
            $table->json('story_scenes')->nullable()->after('story_enabled');    // ordered scene keys the host switched off or retitled
        });

        Schema::create('island_panoramas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->decimal('default_yaw', 6, 2)->default(0);
            $table->decimal('default_pitch', 6, 2)->default(0);
            $table->json('hotspots')->nullable(); // [{target: panorama id, yaw, pitch, label}]
            $table->timestamps();
            $table->index(['island_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('island_panoramas');
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn(['tour_mode', 'story_enabled', 'story_scenes']));
    }
};
