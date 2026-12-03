<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * El catálogo llega al layout con @js(), así que se busca el slug codificado de la misma forma.
 */
function encodedCatalogSlug(string $slug): string
{
    return Str::between(Js::from(['slug' => $slug])->toHtml(), "('{", "}')");
}

/**
 * El carrito descarta los ítems guardados cuyo producto no está en el catálogo de la página,
 * así que cada página pública tiene que recibir todos los productos reservables.
 */
test('every public page gives the cart the full catalog', function (Closure $url) {
    $this->seed();
    $products = Product::where('active', true)->where('is_custom', false)->get();
    $hiddenProduct = Product::where('is_custom', true)->firstOrFail();

    expect($products->count())->toBeGreaterThan(1);

    $response = $this->get($url())->assertOk();

    foreach ($products as $product) {
        $response->assertSee(encodedCatalogSlug($product->slug), false);
    }

    $response->assertDontSee(encodedCatalogSlug($hiddenProduct->slug), false);
})->with([
    'home' => [fn () => route('home')],
    'catalog' => [fn () => route('catalog.index')],
    'category' => [fn () => route('catalog.categories.show', Category::whereHas('products', fn ($query) => $query->where('active', true)->where('is_custom', false))->firstOrFail())],
    'product page' => [fn () => route('catalog.products.show', Product::where('active', true)->where('is_custom', false)->firstOrFail()->slug)],
    'checkout' => [fn () => route('checkout')],
    'faq' => [fn () => route('faq')],
    'custom cakes' => [fn () => route('personalized')],
]);
