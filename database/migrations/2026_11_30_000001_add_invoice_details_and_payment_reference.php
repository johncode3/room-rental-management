<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->decimal('room_rent', 10, 2)->nullable();
            $table->decimal('electric_rate', 10, 2)->nullable();
            $table->decimal('electric_cost', 10, 2)->nullable();
            $table->decimal('water_rate', 10, 2)->nullable();
            $table->decimal('water_cost', 10, 2)->nullable();
            $table->decimal('extra_fee', 10, 2)->nullable();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('reference_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn([
                'room_rent',
                'electric_rate',
                'electric_cost',
                'water_rate',
                'water_cost',
                'extra_fee',
            ]);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('reference_note');
        });
    }
};
