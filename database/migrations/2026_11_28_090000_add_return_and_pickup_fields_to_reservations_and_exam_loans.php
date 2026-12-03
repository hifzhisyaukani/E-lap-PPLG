<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE reservations MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'menunggu'");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('reservations', function (Blueprint $table) {
                $table->string('status', 30)->default('menunggu')->change();
            });
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->text('pickup_note')->nullable()->after('approved_at');
            $table->unsignedBigInteger('returned_by_teacher_id')->nullable()->after('handover_notes');
            $table->dateTime('returned_at')->nullable()->after('returned_by_teacher_id');
            $table->string('return_condition', 30)->nullable()->after('returned_at');
            $table->text('return_notes')->nullable()->after('return_condition');

            $table->foreign('returned_by_teacher_id')->references('id_teacher')->on('teachers')->nullOnDelete();
        });

        Schema::table('exam_loans', function (Blueprint $table) {
            $table->unsignedBigInteger('returned_by_teacher_id')->nullable()->after('id_teacher');
            $table->foreign('returned_by_teacher_id')->references('id_teacher')->on('teachers')->nullOnDelete();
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
            $table->dropForeign(['returned_by_teacher_id']);
            $table->dropColumn([
                'pickup_note',
                'returned_by_teacher_id',
                'returned_at',
                'return_condition',
                'return_notes',
            ]);
        });

        Schema::table('exam_loans', function (Blueprint $table) {
            $table->dropForeign(['returned_by_teacher_id']);
            $table->dropColumn(['returned_by_teacher_id']);
        });

        Schema::enableForeignKeyConstraints();
    }
};
