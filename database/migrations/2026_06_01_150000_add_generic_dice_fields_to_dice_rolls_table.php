<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            $table->unsignedSmallInteger('dice_sides')->default(6)->after('dice_count');
            $table->json('interpreted_results')->nullable()->after('result');
        });
    }

    public function down(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            $table->dropColumn(['dice_sides', 'interpreted_results']);
        });
    }
};
