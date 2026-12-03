<?php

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
        Schema::disableForeignKeyConstraints();

        Schema::create('reservations', function (Blueprint $table) {
            $table->bigIncrements('id_reservation');
            $table->string('borrower_type', 20)->default('murid'); // murid / guru
            $table->unsignedBigInteger('id_student')->nullable();
            $table->unsignedBigInteger('id_user')->nullable(); // jika diajukan guru yang login

            // Biodata murid (bisa diisi langsung oleh murid tanpa login)
            $table->string('nis', 20)->nullable();
            $table->string('name', 100);
            $table->string('rayon', 50)->nullable();
            $table->string('rombel', 50)->nullable();

            $table->string('purpose', 255);
            $table->string('room', 100)->nullable();
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');

            // Status persetujuan
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->boolean('sop_agreed')->default(true);

            $table->timestamps();

            $table->foreign('id_student')->references('id_student')->on('students')->nullOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('reservation_laptops', function (Blueprint $table) {
            $table->bigIncrements('id_reservation_laptop');
            $table->unsignedBigInteger('id_reservation');
            $table->unsignedBigInteger('id_laptop');
            $table->timestamps();

            $table->foreign('id_reservation')->references('id_reservation')->on('reservations')->cascadeOnDelete();
            $table->foreign('id_laptop')->references('id_laptop')->on('laptops')->cascadeOnDelete();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('reservation_laptops');
        Schema::dropIfExists('reservations');
        Schema::enableForeignKeyConstraints();
    }
};
