<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name');
            // Unik global karena dipakai di /go/{slug}.
            $table->string('slug', 120)->unique();
            $table->string('description', 500)->nullable();
            // URL tujuan tidak pernah dicetak di HTML katalog; selalu lewat /go/{slug}.
            $table->string('url', 2048);
            $table->string('icon_path')->nullable();
            // Pemilik aplikasi (bisa instansi luar, misalnya Kemenkeu).
            $table->string('owner_unit')->nullable();
            $table->boolean('inherit_access')->default(true);
            $table->boolean('requires_login')->default(true);
            $table->string('network_scope', 20)->default('anywhere');
            $table->json('allowed_roles')->nullable();
            // Tambahan terhadap Model data (F07/AC04), lihat docs/adr/0002.
            $table->json('allowed_units')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('health_check_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['service_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
