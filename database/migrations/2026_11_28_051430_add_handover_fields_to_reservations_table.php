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

        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedBigInteger('handover_by_teacher_id')->nullable()->after('approved_at');
            $table->dateTime('handed_over_at')->nullable()->after('handover_by_teacher_id');
            $table->text('handover_notes')->nullable()->after('handed_over_at');

            $table->foreign('handover_by_teacher_id')->references('id_teacher')->on('teachers')->nullOnDelete();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['handover_by_teacher_id']);
            $table->dropColumn(['handover_by_teacher_id', 'handed_over_at', 'handover_notes']);
        });

        Schema::enableForeignKeyConstraints();
    }
};
