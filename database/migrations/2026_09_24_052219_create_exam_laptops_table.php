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

        Schema::create('exam_laptops', function (Blueprint $table) {
            $table->bigInteger('id_exam_laptop')->primary()->autoIncrement();
            $table->bigInteger('exam_loan_id');
            $table->foreign('exam_loan_id')->references('id_exam_loan')->on('exam_loans');
            $table->bigInteger('laptop_id');
            $table->foreign('laptop_id')->references('id_laptop')->on('laptops');
            $table->boolean('returned');
            $table->dateTime('returned_at')->nullable();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_laptops');
    }
};
