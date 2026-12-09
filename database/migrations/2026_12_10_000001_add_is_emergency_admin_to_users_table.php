<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Akun administrator darurat: satu-satunya akun yang boleh masuk dengan
            // kata sandi lewat /masuk/darurat bila Google tidak bisa diakses.
            $table->boolean('is_emergency_admin')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_emergency_admin');
        });
    }
};
