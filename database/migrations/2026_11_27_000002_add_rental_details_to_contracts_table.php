<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table): void {
            $table->decimal('agreed_rent', 10, 2)->nullable();
            $table->unsignedSmallInteger('occupants_count')->default(1);
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table): void {
            $table->dropColumn(['agreed_rent', 'occupants_count', 'notes']);
        });
    }
};
