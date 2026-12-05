<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the visibility of categories previously hidden by their catalog.
        // Historical catalog rows and references stay intact; the shop no longer uses them.
        DB::table('categories')->where('is_active', true)
            ->whereIn('catalog_id', DB::table('catalogs')->select('id')->where('is_active', false))
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Do not reactivate hidden products or overwrite subsequent owner decisions on rollback.
    }
};
