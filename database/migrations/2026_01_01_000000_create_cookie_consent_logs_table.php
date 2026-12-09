<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cookie_consent_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('consent_id')->index();
            $table->string('site');
            $table->unsignedInteger('version');
            $table->string('decision');
            $table->json('categories');
            $table->string('ip')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('user_id')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_consent_logs');
    }
};
