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

        Schema::create('exam_loans', function (Blueprint $table) {
            $table->bigInteger('id_exam_loan')->primary()->autoIncrement();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id_user')->on('users');
            $table->string('room', 100);
            $table->text('description')->nullable();
            $table->dateTime('borrowed_at');
            $table->dateTime('due_at');
            $table->dateTime('returned_at')->nullable();
            $table->enum('status', ["berlangsung","selesai"]);
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_loans');
    }
};
