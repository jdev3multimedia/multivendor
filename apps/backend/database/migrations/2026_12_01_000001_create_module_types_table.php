<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_types', function (Blueprint $table) {
            $table->id();
            $table->string('key', 20)->unique();
            $table->string('name');
            $table->string('description', 200)->nullable();
            $table->string('icon', 80)->nullable();
            $table->boolean('compliance_blocked')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['key' => 'grocery', 'name' => 'Grocery', 'description' => 'Daily essentials & groceries', 'icon' => 'shoppingBag', 'compliance_blocked' => false, 'sort_order' => 1],
            ['key' => 'pharmacy', 'name' => 'Pharmacy', 'description' => 'Healthcare & medicines', 'icon' => 'cross', 'compliance_blocked' => false, 'sort_order' => 2],
            ['key' => 'shop', 'name' => 'Shop', 'description' => 'Retail shop', 'icon' => 'store', 'compliance_blocked' => false, 'sort_order' => 3],
            ['key' => 'food', 'name' => 'Food', 'description' => 'Restaurants & food delivery', 'icon' => 'utensils', 'compliance_blocked' => false, 'sort_order' => 4],
            ['key' => 'parcel', 'name' => 'Parcel', 'description' => 'Parcel pickup and delivery', 'icon' => 'gift', 'compliance_blocked' => false, 'sort_order' => 5],
            ['key' => 'rental', 'name' => 'Rental', 'description' => 'Vehicle and item rental', 'icon' => 'car', 'compliance_blocked' => false, 'sort_order' => 6],
            ['key' => 'ecommerce', 'name' => 'eCommerce', 'description' => 'General marketplace', 'icon' => 'store', 'compliance_blocked' => false, 'sort_order' => 7],
        ];
        foreach ($rows as $row) {
            DB::table('module_types')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('module_types');
    }
};
