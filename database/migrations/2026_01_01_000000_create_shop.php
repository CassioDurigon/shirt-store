<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('google_id')->nullable()->unique();
            $t->string('avatar', 2048)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        foreach (['categories', 'clubs', 'sizes', 'order_statuses', 'product_types'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->string('name')->unique();
                $t->boolean('active')->default(true);
                if ($table === 'product_types') {
                    $t->decimal('default_price', 12, 2)->nullable();
                }
                if ($table === 'order_statuses') {
                    $t->boolean('is_initial')->default(false);
                }
                $t->timestamps();
            });
        }
        Schema::create('supplier_products', function (Blueprint $t) {
            $t->id();
            $t->string('external_id')->unique();
            $t->string('title');
            $t->string('url', 2048);
            $t->string('cover_url', 2048)->nullable();
            $t->string('content_hash', 64);
            $t->json('suggestions')->nullable();
            $t->boolean('source_available')->default(true);
            $t->timestamp('last_seen_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('supplier_product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_product_id')->constrained()->cascadeOnDelete();
            $t->string('url', 2048);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_product_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('club_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('product_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('season', 30)->nullable()->index();
            $t->string('audience', 50)->nullable()->index();
            $t->decimal('price', 12, 2)->nullable();
            $t->boolean('published')->default(false)->index();
            $t->boolean('active')->default(true);
            $t->boolean('featured')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('url', 2048);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('size_id')->constrained()->restrictOnDelete();
            $t->boolean('active')->default(true);
            $t->unique(['product_id', 'size_id']);
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->string('token_hash', 64)->unique();
            $t->string('checkout_key', 64)->unique();
            $t->foreignId('order_status_id')->constrained()->restrictOnDelete();
            $t->string('recipient');
            $t->string('state', 2);
            $t->string('city');
            $t->string('street');
            $t->string('number_address', 30);
            $t->string('complement')->nullable();
            $t->string('phone', 11);
            $t->string('cep', 8);
            $t->text('cpf');
            $t->string('email')->index();
            $t->decimal('total', 12, 2);
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('model')->nullable();
            $t->string('size');
            $t->unsignedSmallInteger('quantity');
            $t->string('custom_name', 30)->nullable();
            $t->string('custom_number', 3)->nullable();
            $t->decimal('unit_price', 12, 2);
            $t->decimal('extra_price', 12, 2);
            $t->decimal('line_total', 12, 2);
            $t->string('image_url', 2048)->nullable();
            $t->timestamps();
        });
        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('previous_status_id')->nullable()->constrained('order_statuses')->restrictOnDelete();
            $t->foreignId('order_status_id')->constrained()->restrictOnDelete();
            $t->string('status_name');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('sync_logs', function (Blueprint $t) {
            $t->id();
            $t->string('status');
            foreach (['found', 'added', 'updated', 'unchanged', 'missing', 'errors'] as $c) {
                $t->unsignedInteger($c)->default(0);
            }
            $t->json('messages')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sync_logs', 'settings', 'order_status_histories', 'order_items', 'orders', 'product_variants', 'product_images', 'products', 'supplier_product_images', 'supplier_products', 'product_types', 'order_statuses', 'sizes', 'clubs', 'categories', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
