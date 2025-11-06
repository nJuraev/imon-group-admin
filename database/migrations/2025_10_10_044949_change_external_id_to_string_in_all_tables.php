<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Изменяем external_id с uuid на string для всех таблиц
        $tables = [
            'blocks',
            'properties', 
            'clients',
            'sales',
            'payments',
            'payment_plans',
            'cash_orders'
        ];

        foreach ($tables as $tableName) {
            // Используем raw SQL для более точного контроля
            DB::statement("ALTER TABLE {$tableName} DROP CONSTRAINT IF EXISTS {$tableName}_external_id_unique");
            DB::statement("ALTER TABLE {$tableName} ALTER COLUMN external_id TYPE VARCHAR(255)");
            DB::statement("ALTER TABLE {$tableName} ADD CONSTRAINT {$tableName}_external_id_unique UNIQUE (external_id)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Возвращаем external_id обратно к uuid
        $tables = [
            'blocks',
            'properties',
            'clients', 
            'sales',
            'payments',
            'payment_plans',
            'cash_orders'
        ];

        foreach ($tables as $tableName) {
            // Используем raw SQL для отката
            DB::statement("ALTER TABLE {$tableName} DROP CONSTRAINT IF EXISTS {$tableName}_external_id_unique");
            DB::statement("ALTER TABLE {$tableName} ALTER COLUMN external_id TYPE UUID");
            DB::statement("ALTER TABLE {$tableName} ADD CONSTRAINT {$tableName}_external_id_unique UNIQUE (external_id)");
        }
    }
};
