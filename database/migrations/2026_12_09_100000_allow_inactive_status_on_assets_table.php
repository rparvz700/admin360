<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The assets.status enum was created as active/repair/retired, but the asset
 * form, list filter and import data all use "inactive". Allow it.
 */
return new class extends Migration
{
    private array $old = ['active', 'repair', 'retired'];
    private array $new = ['active', 'inactive', 'repair', 'retired'];

    public function up(): void
    {
        $this->setAllowed($this->new);
    }

    public function down(): void
    {
        // Rows using "inactive" would break the old constraint, so move them to "retired" first.
        DB::table('assets')->where('status', 'inactive')->update(['status' => 'retired']);
        $this->setAllowed($this->old);
    }

    private function setAllowed(array $values): void
    {
        $driver = DB::getDriverName();
        $quoted = implode(', ', array_map(fn($v) => "'" . $v . "'", $values));

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE assets DROP CONSTRAINT IF EXISTS assets_status_check');
            DB::statement("ALTER TABLE assets ADD CONSTRAINT assets_status_check CHECK (status::text IN ({$quoted}))");
        } elseif ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE assets MODIFY status ENUM({$quoted}) NOT NULL DEFAULT 'active'");
        }
        // sqlite: enum is not enforced in a way we can alter in place; nothing to do.
    }
};
