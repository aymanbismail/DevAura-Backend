<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('track_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_user_id')->constrained('website_users')->onDelete('cascade');
            $table->foreignId('learning_track_id')->constrained('learning_tracks')->onDelete('cascade');
            $table->timestamps();

            // منع المستخدم من عمل لايك مرتين لنفس الـ track
            $table->unique(['website_user_id', 'learning_track_id']);
            
            // فهرسة لتحسين الأداء
            $table->index(['learning_track_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('track_likes');
    }
};
