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

        Schema::create('students', function (Blueprint $table) {
            $table->bigInteger('id_student')->primary()->autoIncrement();
            $table->string('nis', 20)->unique();
            $table->string('name', 100);
            $table->bigInteger('id_major');
            $table->foreign('id_major')->references('id_major')->on('majors');
            $table->string('rombel', 50);
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
