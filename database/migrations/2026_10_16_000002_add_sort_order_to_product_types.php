<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
        });

        // Preserve the current alphabetical storefront order when upgrading.
        $ids = DB::table('product_types')->orderBy('name')->orderBy('id')->pluck('id');
        foreach ($ids as $index => $id) {
            DB::table('product_types')->where('id', $id)->update(['sort_order' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
