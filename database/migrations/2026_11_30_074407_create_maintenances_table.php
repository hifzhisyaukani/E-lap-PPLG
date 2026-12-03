<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id('id_maintenance');
            $table->unsignedBigInteger('id_laptop');
            $table->date('tanggal');
            $table->text('kerusakan');
            $table->text('komentar')->nullable();
            $table->enum('status', ['dalam_perbaikan', 'selesai'])->default('dalam_perbaikan');
            $table->unsignedBigInteger('reported_by')->nullable();
            $table->timestamps();

            $table->foreign('id_laptop')->references('id_laptop')->on('laptops')->cascadeOnDelete();
            $table->foreign('reported_by')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
