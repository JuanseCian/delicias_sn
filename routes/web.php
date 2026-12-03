<?php

use App\Http\Controllers\CakeDesignIdeasController;
use App\Http\Controllers\CakeDesignRequestController;
use App\Http\Controllers\CategoryAdminController;
use App\Http\Controllers\CustomizerAdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountCodeAdminController;
use App\Http\Controllers\DiscountCodePreviewController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderAdminController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PersonalizationController;
use App\Http\Controllers\ProductAdminController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\ReviewAdminController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WhatsappAdminController;
use App\Http\Controllers\WhatsappWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/preguntas-frecuentes', FaqController::class)->name('faq');
Route::get('/personalizadas', PersonalizationController::class)->name('personalized');
Route::redirect('/opiniones', '/#opiniones')->name('reviews.public');
Route::get('/pedidos/valorar/{token}', [ReviewController::class, 'create'])->name('reviews.create');
Route::get('/productos', [PublicCatalogController::class, 'index'])->name('catalog.index');
Route::get('/categorias/{category:slug}', [PublicCatalogController::class, 'category'])->name('catalog.categories.show');
Route::get('/productos/{product:slug}', [PublicCatalogController::class, 'product'])->name('catalog.products.show');
Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
Route::post('/pedidos', [OrderController::class, 'store'])->name('orders.store');
Route::post('/descuentos/validar', DiscountCodePreviewController::class)
    ->middleware('throttle:discount-codes')
    ->name('discount-codes.preview');
Route::get('/pedidos/confirmado/{token}', [OrderController::class, 'confirmed'])->name('orders.confirmed');
Route::post('/valoraciones', [ReviewController::class, 'store'])->middleware('throttle:6,1')->name('reviews.store');
Route::post('/personalizadas/solicitudes', [CakeDesignRequestController::class, 'store'])
    ->middleware('throttle:custom-design')
    ->name('custom-design-requests.store');
Route::post('/personalizadas/ideas', [CakeDesignIdeasController::class, 'store'])
    ->middleware('throttle:custom-design')
    ->name('custom-design-ideas.store');
Route::post('/webhooks/evolution', WhatsappWebhookController::class)
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('whatsapp.webhook');

Route::middleware(['auth', 'verified'])->prefix('gestion-delicias-sn-privada')->name('private.')->group(function () {
    Route::get('/productos', [ProductAdminController::class, 'index'])->name('products.index');
    Route::get('/productos/nuevo', [ProductAdminController::class, 'create'])->name('products.create');
    Route::post('/productos', [ProductAdminController::class, 'store'])->name('products.store');
    Route::get('/productos/{product}/editar', [ProductAdminController::class, 'edit'])->name('products.edit');
    Route::put('/productos/{product}', [ProductAdminController::class, 'update'])->name('products.update');
    Route::delete('/productos/{product}', [ProductAdminController::class, 'destroy'])->name('products.destroy');
    Route::delete('/productos/{product}/imagen', [ProductAdminController::class, 'destroyImage'])->name('products.image.destroy');
    Route::get('/categorias', [CategoryAdminController::class, 'index'])->name('categories.index');
    Route::post('/categorias', [CategoryAdminController::class, 'store'])->name('categories.store');
    Route::delete('/categorias/{category}', [CategoryAdminController::class, 'destroy'])->name('categories.destroy');
    Route::get('/pedidos', [OrderAdminController::class, 'index'])->name('orders.index');
    Route::patch('/pedidos/{order}', [OrderAdminController::class, 'update'])->name('orders.update');
    Route::get('/descuentos', [DiscountCodeAdminController::class, 'index'])->name('discount-codes.index');
    Route::post('/descuentos', [DiscountCodeAdminController::class, 'store'])->name('discount-codes.store');
    Route::patch('/descuentos/{discountCode}', [DiscountCodeAdminController::class, 'update'])->name('discount-codes.update');
    Route::delete('/descuentos/{discountCode}', [DiscountCodeAdminController::class, 'destroy'])->name('discount-codes.destroy');
    Route::get('/personalizadas', [CustomizerAdminController::class, 'index'])->name('customizer.index');
    Route::post('/personalizadas/opciones', [CustomizerAdminController::class, 'store'])->name('customizer.options.store');
    Route::patch('/personalizadas/opciones/{option}', [CustomizerAdminController::class, 'update'])->name('customizer.options.update');
    Route::get('/valoraciones', [ReviewAdminController::class, 'index'])->name('reviews.index');
    Route::patch('/valoraciones/{review}', [ReviewAdminController::class, 'update'])->name('reviews.update');
    Route::get('/whatsapp', [WhatsappAdminController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/conectar', [WhatsappAdminController::class, 'connect'])->name('whatsapp.connect');
    Route::get('/whatsapp/qr', [WhatsappAdminController::class, 'qr'])->name('whatsapp.qr');
    Route::delete('/whatsapp/desconectar', [WhatsappAdminController::class, 'logout'])->name('whatsapp.logout');
    Route::patch('/whatsapp/configuracion', [WhatsappAdminController::class, 'toggle'])->name('whatsapp.toggle');
    Route::patch('/whatsapp/automatizaciones/{automation}', [WhatsappAdminController::class, 'updateAutomation'])->name('whatsapp.automations.update');
    Route::put('/whatsapp/plantillas/{template}', [WhatsappAdminController::class, 'updateTemplate'])->name('whatsapp.templates.update');
    Route::post('/whatsapp/prueba', [WhatsappAdminController::class, 'sendTest'])->name('whatsapp.test');
    Route::post('/whatsapp/mensajes/{message}/reintentar', [WhatsappAdminController::class, 'retry'])->name('whatsapp.messages.retry');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
