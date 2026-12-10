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

<section id="destacados" class="relative isolate overflow-hidden {{ config('delicias.christmas_theme_enabled') ? 'bg-pino' : 'bg-bordo' }} px-4 py-16 text-crema sm:px-6 sm:py-20 lg:px-8">
    <div class="pointer-events-none absolute -right-32 top-10 -z-10 size-96 rounded-full bg-blush/10 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-40 bottom-0 -z-10 size-[28rem] rounded-full bg-caramelo/10 blur-3xl" aria-hidden="true"></div>
    <div class="mx-auto max-w-6xl">
        <div>
            <p class="section-kicker !text-blush before:!bg-blush">Selección de la casa</p>
            <h2 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">Los más <span class="font-script text-5xl font-normal text-blush">elegidos</span></h2>
            <p class="mt-3 max-w-xl text-sm leading-6 text-crema/65">Una selección de productos para celebrar, compartir o darte un gusto. Explorá cada propuesta y elegí tu favorita.</p>
        </div>

        <div class="mt-8" data-featured-gallery>
            <span class="sr-only">Productos destacados</span>
            <script type="application/json" data-featured-gallery-items>@json($galleryItems)</script>
        </div>
    </div>
</section>
