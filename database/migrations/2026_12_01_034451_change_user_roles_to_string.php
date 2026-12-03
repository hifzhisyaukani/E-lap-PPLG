<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('sapras')->change();
        });

        DB::table('users')
            ->where('role', 'admin')
            ->update(['role' => 'guru']);

        DB::table('users')
            ->whereIn('role', ['laboran', 'public'])
            ->update(['role' => 'sapras']);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'sapras')
            ->update(['role' => 'laboran']);

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['guru', 'laboran'])->default('guru')->change();
        });
    }
};
