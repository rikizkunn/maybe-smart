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
        Schema::create('rekaman', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kamera_id');
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('file_path', 500);
            $table->bigInteger('ukuran_file')->nullable()->comment('File size in bytes');
            $table->timestamps();

            $table->foreign('kamera_id')->references('id')->on('kamera')->cascadeOnDelete();
            $table->index('kamera_id');
            $table->index('waktu_mulai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekaman');
    }
};
