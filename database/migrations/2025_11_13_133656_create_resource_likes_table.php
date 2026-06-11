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
        Schema::create('resource_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_user_id')->constrained('website_users')->onDelete('cascade');
            $table->foreignId('resource_id')->constrained('resources')->onDelete('cascade');
            $table->timestamps();

            // منع المستخدم من عمل لايك مرتين لنفس الـ resource
            $table->unique(['website_user_id', 'resource_id']);
            
            // فهرسة لتحسين الأداء
            $table->index(['resource_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resource_likes');
    }
};
