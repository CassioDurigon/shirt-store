<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_statuses', fn (Blueprint $table) => $table->boolean('is_closed')->default(false));
        Schema::table('order_items', fn (Blueprint $table) => $table->string('supplier_url', 2048)->nullable());
        Schema::table('users', fn (Blueprint $table) => $table->text('supplier_recipient')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('supplier_recipient'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('supplier_url'));
        Schema::table('order_statuses', fn (Blueprint $table) => $table->dropColumn('is_closed'));
    }
};
