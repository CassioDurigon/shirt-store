<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SupplierImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/imagens/fornecedor', SupplierImageController::class)->middleware('signed:relative')->name('supplier.image');
Route::get('/catalogo', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/camisas/{slug}', [StoreController::class, 'product'])->name('product');
Route::get('/sitemap.xml', [StoreController::class, 'sitemap'])->name('sitemap');
Route::view('/privacidade', 'store.legal', ['page' => 'privacidade'])->name('privacy');
Route::view('/termos', 'store.legal', ['page' => 'termos'])->name('terms');
Route::get('/carrinho', [CartController::class, 'index'])->name('cart');
Route::post('/carrinho', [CartController::class, 'add'])->middleware('throttle:30,1')->block(10, 10)->name('cart.add');
Route::patch('/carrinho/{key}', [CartController::class, 'update'])->block(10, 10)->name('cart.update');
Route::delete('/carrinho/{key}', [CartController::class, 'remove'])->block(10, 10)->name('cart.remove');
Route::get('/checkout', [CheckoutController::class, 'index'])->block(30, 10)->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->block(30, 10)->name('checkout.store');
Route::get('/acompanhar/{token}', [CheckoutController::class, 'tracking'])->middleware('throttle:60,1')->name('tracking');
Route::view('/admin/login', 'admin.login')->name('login');
Route::get('/auth/google', [AuthController::class, 'redirect'])->middleware('throttle:oauth')->name('google');
Route::get('/auth/google/callback', [AuthController::class, 'callback'])->middleware('throttle:oauth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::middleware('admin')->group(function () {
    Route::get('/importacao', [Admin\SyncController::class, 'index'])->name('admin.sync');
    Route::post('/importacao', [Admin\SyncController::class, 'store'])->middleware('throttle:2,10')->name('admin.sync.store');
});
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/pedidos', [Admin\OrderController::class, 'index'])->name('orders');
    Route::get('/pedidos/novo', [Admin\OrderController::class, 'create'])->name('orders.create');
    Route::post('/pedidos/acoes', [Admin\OrderController::class, 'bulk'])->name('orders.bulk');
    Route::get('/pedidos/fornecedor', [Admin\SupplierMessageController::class, 'create'])->name('orders.supplier');
    Route::post('/pedidos/fornecedor', [Admin\SupplierMessageController::class, 'store'])->name('orders.supplier.store');
    Route::post('/pedidos', [Admin\OrderController::class, 'store'])->block(10, 10)->name('orders.store');
    Route::get('/pedidos/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pedidos/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::get('/produtos', [Admin\ProductController::class, 'index'])->name('products');
    Route::get('/produtos/novo', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/produtos', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/produtos/{product}/editar', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produtos/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::get('/cadastros/{kind}', [Admin\RegistryController::class, 'index'])->name('registry');
    Route::post('/cadastros/{kind}/{id?}', [Admin\RegistryController::class, 'save'])->whereNumber('id')->name('registry.save');
    Route::get('/configuracoes', [Admin\SettingsController::class, 'index'])->name('settings');
    Route::put('/configuracoes', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::redirect('/yupoo', '/importacao');
    Route::post('/yupoo', [Admin\SyncController::class, 'store'])->middleware('throttle:2,10');
});
