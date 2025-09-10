<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Nomor telepon sebagai identitas utama
            $table->string('phone', 32)->unique();
            $table->string('name')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->rememberToken(); // optional utk SPA
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('users');
    }
};
