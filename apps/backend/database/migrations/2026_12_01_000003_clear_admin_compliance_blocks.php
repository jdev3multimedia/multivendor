<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('module_types')->update(['compliance_blocked' => false]);
        if (DB::getSchemaBuilder()->hasTable('business_modules')) {
            DB::table('business_modules')->update(['compliance_blocked' => false]);
        }
    }

    public function down(): void
    {
        DB::table('module_types')->where('key', 'pharmacy')->update(['compliance_blocked' => true]);
    }
};
