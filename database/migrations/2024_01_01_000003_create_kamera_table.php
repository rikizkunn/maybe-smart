<?php

declare(strict_types=1);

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
        Schema::create('kamera', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kamera', 100);
            $table->string('lokasi', 100);
            $table->string('ip_address', 45);
            $table->string('stream_url', 255)->nullable();
            $table->enum('status', ['aktif', 'nonaktif', 'error'])->default('nonaktif');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index('status');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kamera');
    }
};
