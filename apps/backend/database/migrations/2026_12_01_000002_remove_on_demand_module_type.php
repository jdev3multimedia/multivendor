<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('module_types')->where('key', 'on_demand')->delete();

        $icons = [
            'grocery' => 'shoppingBag',
            'pharmacy' => 'cross',
            'shop' => 'store',
            'food' => 'utensils',
            'parcel' => 'gift',
            'rental' => 'car',
            'ecommerce' => 'store',
        ];
        foreach ($icons as $key => $icon) {
            DB::table('module_types')->where('key', $key)->update(['icon' => $icon]);
        }
    }

    public function down(): void
    {
        // The catalog row is optional. Restoring it would put On Demand back in the picker.
    }
};
