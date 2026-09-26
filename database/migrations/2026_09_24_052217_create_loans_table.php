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

        Schema::create('loans', function (Blueprint $table) {
            $table->bigInteger('id_loan')->primary()->autoIncrement();
            $table->bigInteger('id_student');
            $table->foreign('id_student')->references('id_student')->on('students');
            $table->bigInteger('id_laptop');
            $table->foreign('id_laptop')->references('id_laptop')->on('laptops');
            $table->bigInteger('given_by');
            $table->foreign('given_by')->references('id_user')->on('users');
            $table->bigInteger('returned_to')->nullable();
            $table->foreign('returned_to')->references('id_user')->on('users');
            $table->dateTime('borrowed_at');
            $table->dateTime('due_at');
            $table->dateTime('return_at')->nullable();
            $table->string('room', 100);
            $table->string('student_room', 100)->nullable();
            $table->enum('status', ["dipinjam","dikembalikan"]);
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
