<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 120)->unique();
            $table->string('icon', 80)->nullable();
            $table->string('short_description', 160)->nullable();
            $table->text('description')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('service_hours')->nullable();
            $table->string('guide_url', 2048)->nullable();
            // Aturan akses: disimpan di S1, diperiksa rangkaian AccessRule di S2.
            $table->boolean('requires_login')->default(true);
            $table->string('network_scope', 20)->default('anywhere');
            $table->json('allowed_roles')->nullable();
            $table->json('allowed_units')->nullable();
            $table->foreignId('owner_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
