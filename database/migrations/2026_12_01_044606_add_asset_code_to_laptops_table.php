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
        Schema::table('laptops', function (Blueprint $table) {
            $table->string('asset_code', 40)->nullable()->after('serial_number');
        });

        DB::table('laptops')
            ->select('id_laptop')
            ->orderBy('id_laptop')
            ->chunkById(100, function ($laptops): void {
                foreach ($laptops as $laptop) {
                    DB::table('laptops')
                        ->where('id_laptop', $laptop->id_laptop)
                        ->update([
                            'asset_code' => 'LPT-'.str_pad((string) $laptop->id_laptop, 8, '0', STR_PAD_LEFT),
                        ]);
                }
            }, 'id_laptop');

        Schema::table('laptops', function (Blueprint $table) {
            $table->string('asset_code', 40)->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laptops', function (Blueprint $table) {
            $table->dropUnique(['asset_code']);
            $table->dropColumn('asset_code');
        });
    }
};
