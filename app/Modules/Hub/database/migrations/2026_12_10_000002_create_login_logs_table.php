<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            // Email tersamar (bu***@gmail.com) dan HMAC-nya, bukan email utuh (ADR 0003).
            $table->string('email_masked', 100)->nullable();
            $table->char('email_hash', 64)->nullable();
            $table->boolean('success');
            $table->string('reason', 40)->nullable();
            $table->string('method', 20);
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at');

            $table->index('created_at');
            $table->index(['email_hash', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_logs');
    }
};
