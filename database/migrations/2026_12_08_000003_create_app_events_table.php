<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan kejadian (lapis 1). Hanya ditambah, tidak pernah diubah atau dihapus
 * oleh aplikasi. actor_id sengaja tanpa foreign key agar catatan tetap utuh
 * walau pengguna dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_events', function (Blueprint $table) {
            $table->id();
            $table->timestamp('occurred_at', 3);
            $table->string('event_type', 100);
            $table->string('module', 30);
            $table->string('outcome', 10);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role', 50)->nullable();
            $table->string('subject_type', 100)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('request_id', 36)->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['event_type', 'occurred_at']);
            $table->index(['actor_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_events');
    }
};
