<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('click_logs', function (Blueprint $table) {
            $table->id();
            // Tanpa FK: statistik tetap utuh walau layanan, aplikasi, atau pengguna dihapus.
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('source', 20);
            $table->string('result', 20);
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('clicked_at');

            $table->index('clicked_at');
            $table->index(['service_id', 'clicked_at']);
            $table->index(['result', 'clicked_at']);
            $table->index(['user_id', 'clicked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('click_logs');
    }
};
