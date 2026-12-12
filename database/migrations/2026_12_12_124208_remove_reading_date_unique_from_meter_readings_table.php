<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('meter_readings', ['contract_id'])) {
            Schema::table('meter_readings', function (Blueprint $table): void {
                $table->index('contract_id', 'meter_readings_contract_id_index');
            });
        }

        if (Schema::hasIndex('meter_readings', 'meter_readings_contract_id_reading_date_unique', 'unique')) {
            Schema::table('meter_readings', function (Blueprint $table): void {
                $table->dropUnique('meter_readings_contract_id_reading_date_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('meter_readings', ['contract_id', 'reading_date'], 'unique')) {
            Schema::table('meter_readings', function (Blueprint $table): void {
                $table->unique(
                    ['contract_id', 'reading_date'],
                    'meter_readings_contract_id_reading_date_unique',
                );
            });
        }

        if (Schema::hasIndex('meter_readings', 'meter_readings_contract_id_index')) {
            Schema::table('meter_readings', function (Blueprint $table): void {
                $table->dropIndex('meter_readings_contract_id_index');
            });
        }
    }
};
