<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_ticket_type_check');
            DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_ticket_type_check CHECK (ticket_type IN ('vehicle_support', 'asset_request', 'asset_repair', 'other'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE tickets MODIFY COLUMN ticket_type ENUM('vehicle_support', 'asset_request', 'asset_repair', 'other') NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_ticket_type_check');
            DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_ticket_type_check CHECK (ticket_type IN ('vehicle_support', 'asset_request', 'asset_repair'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE tickets MODIFY COLUMN ticket_type ENUM('vehicle_support', 'asset_request', 'asset_repair') NOT NULL");
        }
    }
};
