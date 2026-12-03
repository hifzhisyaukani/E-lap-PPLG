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
            $table->unsignedBigInteger('returned_by_teacher_id')->nullable()->after('returned_to');
            $table->foreign('returned_by_teacher_id')
                ->references('id_teacher')
                ->on('teachers')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['returned_by_teacher_id']);
            $table->dropColumn('returned_by_teacher_id');
        });
    }
};
