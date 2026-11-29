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
            $table->unsignedBigInteger('reservation_id')->nullable()->after('id_student');
            $table->foreign('reservation_id')
                ->references('id_reservation')
                ->on('reservations')
                ->nullOnDelete();
        });

        Schema::table('exam_laptops', function (Blueprint $table) {
            $table->unsignedBigInteger('reservation_id')->nullable()->after('laptop_id');
            $table->foreign('reservation_id')
                ->references('id_reservation')
                ->on('reservations')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropColumn('reservation_id');
        });

        Schema::table('exam_laptops', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropColumn('reservation_id');
        });
    }
};
