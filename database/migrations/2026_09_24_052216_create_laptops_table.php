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

        Schema::create('laptops', function (Blueprint $table) {
            $table->bigInteger('id_laptop')->primary()->autoIncrement();
            $table->string('name', 100);
            $table->string('serial_number', 100)->unique();
            $table->enum('condition', ["baik","kurang_baik","rusak"]);
            $table->enum('status', ["tersedia","dipinjam","ujian","maintenance"]);
            $table->string('room', 100)->nullable();
            $table->bigInteger('responsible_user_id')->nullable();
            $table->foreign('responsible_user_id')->references('id_user')->on('users');
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laptops');
    }
};
