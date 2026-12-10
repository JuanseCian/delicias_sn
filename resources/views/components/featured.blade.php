@php
    // @json() separa sus argumentos por comas: el array se arma acá y a la directiva le llega solo la variable.
    $galleryItems = $featured->take(4)->map(fn ($product) => [
        'id' => $product->id,
        'src' => product_image_url($product->image),
        'alt' => $product->name.' destacado',
        'title' => $product->name,
        'category' => $product->category->name,
        'price' => format_price($product->starting_price),
        'note' => $product->short_description,
        'href' => route('catalog.products.show', ['product' => $product->slug]),
    ])->values();
@endphp

<section id="destacados" class="overflow-hidden {{ config('delicias.christmas_theme_enabled') ? 'bg-pino' : 'bg-bordo' }} px-4 py-12 text-crema sm:px-6 sm:py-16 lg:px-8">
    <div class="mx-auto max-w-6xl">
        <div>
            <p class="section-kicker !text-blush before:!bg-blush">Selección de la casa</p>
            <h2 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">Los más <span class="font-script text-5xl font-normal text-blush">elegidos</span></h2>
        </div>

        <div class="mt-6" data-featured-gallery>
            <span class="sr-only">Productos destacados</span>
            <script type="application/json" data-featured-gallery-items>@json($galleryItems)</script>
        </div>
    </div>
</section>
