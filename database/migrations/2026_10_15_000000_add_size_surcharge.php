<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sizes', function (Blueprint $table) {
            $table->boolean('surcharge_enabled')->default(false);
            $table->decimal('surcharge', 10, 2)->default(0);
        });
        DB::table('sizes')->whereIn('name', ['3XL', '4XL'])->update(['surcharge_enabled' => true, 'surcharge' => '15.00']);
    }

    public function down(): void
    {
        Schema::table('sizes', fn (Blueprint $table) => $table->dropColumn(['surcharge_enabled', 'surcharge']));
    }
};
