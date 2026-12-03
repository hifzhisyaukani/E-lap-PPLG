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
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_major')->change();
            });

            if (! Schema::hasIndex('students', 'students_nis_unique', 'unique')) {
                Schema::table('students', function (Blueprint $table): void {
                    $table->unique('nis');
                });
            }

            if (! Schema::hasForeignKey('students', ['id_major'])) {
                Schema::table('students', function (Blueprint $table): void {
                    $table->foreign('id_major')->references('id_major')->on('majors');
                });
            }

            return;
        }

        Schema::disableForeignKeyConstraints();

        Schema::create('students', function (Blueprint $table): void {
            $table->id('id_student');
            $table->string('nis', 20)->unique();
            $table->string('name', 100);
            $table->unsignedBigInteger('id_major');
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
