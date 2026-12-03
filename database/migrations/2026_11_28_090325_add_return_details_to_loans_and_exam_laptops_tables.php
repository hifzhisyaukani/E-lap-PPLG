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
        Schema::table('loans', function (Blueprint $table) {
            $table->string('return_condition', 30)->nullable()->after('return_at');
            $table->text('return_notes')->nullable()->after('return_condition');
        });

        Schema::table('exam_laptops', function (Blueprint $table) {
            $table->unsignedBigInteger('returned_by_teacher_id')->nullable()->after('returned_at');
            $table->string('return_condition', 30)->nullable()->after('returned_at');
            $table->text('return_notes')->nullable()->after('return_condition');

            $table->foreign('returned_by_teacher_id')->references('id_teacher')->on('teachers')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['return_condition', 'return_notes']);
        });

        Schema::table('exam_laptops', function (Blueprint $table) {
            $table->dropForeign(['returned_by_teacher_id']);
            $table->dropColumn(['returned_by_teacher_id', 'return_condition', 'return_notes']);
        });
    }
};
