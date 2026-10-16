<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('state', 2)->nullable()->change();
            $table->string('city')->nullable()->change();
            $table->string('street')->nullable()->change();
            $table->string('number_address', 30)->nullable()->change();
            $table->string('cep', 8)->nullable()->change();
            $table->text('cpf')->nullable()->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep these fields nullable so existing contact-only orders remain valid.
    }
};
