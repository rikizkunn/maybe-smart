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
        Schema::create('deteksi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kamera_id');
            $table->dateTime('waktu_deteksi');
            $table->enum('jenis_deteksi', ['gerakan', 'wajah', 'objek']);
            $table->string('gambar', 500)->nullable();
            $table->decimal('konfiden', 5, 2)->nullable()->comment('Detection confidence 0-100');
            $table->timestamps();

            $table->foreign('kamera_id')->references('id')->on('kamera')->cascadeOnDelete();
            $table->index('kamera_id');
            $table->index('waktu_deteksi');
            $table->index('jenis_deteksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deteksi');
    }
};
