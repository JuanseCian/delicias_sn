@extends('layouts.delicias')

@php
    $productUrl = delicias_canonical_url(route('catalog.products.show', ['product' => $product->slug], false));
    $productImage = delicias_absolute_url(product_image_url($product->image));
    $productOffers = $product->sizes->map(fn ($size): array => [
        '@type' => 'Offer',
        'name' => $size->label,
        'priceCurrency' => 'ARS',
        'price' => $size->price,
        'url' => $productUrl,
    ])->values()->all();
    $productSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        '@id' => $productUrl.'#product',
        'name' => $product->name,
        'description' => $product->description,
        'category' => $product->category->name,
        'url' => $productUrl,
        'image' => $productImage,
        'brand' => ['@type' => 'Brand', 'name' => 'Delicias SN'],
        'offers' => $productOffers,
    ]);
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => delicias_canonical_url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => delicias_canonical_url(route('catalog.categories.show', ['category' => $product->category->slug], false))],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => $productUrl],
        ],
    ];
@endphp

@section('title', $product->name.' | Delicias SN')
@section('description', $product->short_description.' Consultá tamaños, precios y opciones para reservar tu pedido en San Nicolás.')
@section('canonical', $productUrl)
@section('og_type', 'product')
@section('og_image', $productImage ?: delicias_canonical_url('img/icono_delicias.png'))
@section('og_image_alt', $product->name.' de Delicias SN')

@push('head')
    <meta property="product:price:currency" content="ARS">
    @if ($product->sizes->isNotEmpty())
        <meta property="product:price:amount" content="{{ $product->starting_price }}">
    @endif
@endpush

@push('structured-data')
    @include('partials.structured-data', ['schemas' => [$productSchema, $breadcrumbSchema]])
@endpush

@section('content')
    <section class="px-4 pb-20 pt-36 sm:px-6 sm:pb-28 sm:pt-44 lg:px-8">
        <div class="mx-auto max-w-6xl">
            <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-ink/55 transition hover:text-bordo">← Volver al catálogo</a>
            <div x-data="{ infoOpen: false }" @keydown.escape.window="infoOpen = false" class="relative mx-auto mt-8 max-w-4xl [perspective:1400px]">
                <article class="relative min-h-[46rem] transition-transform duration-700 ease-[cubic-bezier(.16,1,.3,1)] [transform-style:preserve-3d]" :style="infoOpen ? 'transform: rotateY(180deg)' : ''">
                    <div class="grid min-h-[46rem] overflow-hidden rounded-[2rem] bg-white shadow-card [backface-visibility:hidden] lg:grid-cols-2">
                        <div class="product-modal-image min-h-64 lg:min-h-[29rem]">
                            @if ($product->image)
                                <img src="{{ product_image_url($product->image) }}" alt="{{ $product->name }}" width="1000" height="1000" fetchpriority="high" decoding="async" class="h-full min-h-64 w-full object-cover lg:min-h-[29rem]">
                            @else
                                <div class="grid h-full min-h-64 place-items-center p-8 text-center lg:min-h-[29rem]"><span class="font-script text-6xl text-bordo/65">{{ $product->name }}</span></div>
                            @endif
                        </div>
                        <div class="relative p-6 sm:p-8">
                            <a href="{{ route('catalog.categories.show', ['category' => $product->category->slug]) }}" class="eyebrow transition hover:text-rosa-viejo">{{ $product->category->name }}</a>
                            <h1 class="mt-3 pr-12 font-display text-4xl leading-tight text-bordo sm:text-5xl">{{ $product->name }}</h1>
                            <button type="button" @click="infoOpen = true" aria-label="Ver información del producto" class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full border border-bordo/15 bg-white text-bordo transition hover:border-bordo/35 hover:bg-blush focus-visible:ring-2 focus-visible:ring-bordo sm:right-7 sm:top-7">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 11v5" /><path d="M12 8h.01" /></svg>
                            </button>
                            <p class="mt-5 text-base leading-7 text-ink/70">{{ $product->description }}</p>

                            <div class="mt-8 rounded-[1.75rem] border border-bordo/10 bg-crema p-4 sm:p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <div><p class="text-xs font-bold uppercase tracking-[0.12em] text-bordo">Elegí tu tamaño</p><p class="mt-1 text-xs text-ink/50">Seleccioná una opción para continuar.</p></div>
                                    <span class="rounded-full bg-blush px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.1em] text-bordo">Obligatorio</span>
                                </div>
                                <div class="mt-4 grid gap-2">
                                    @foreach ($product->sizes as $size)
                                        <button type="button" @click="selectedSize = {{ $size->id }}" :class="selectedSize === {{ $size->id }} ? 'border-bordo bg-blush shadow-[0_0_0_2px_rgba(107,45,60,0.08)]' : 'border-bordo/10 bg-white hover:border-bordo/35'" class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3.5 text-left transition focus-visible:ring-2 focus-visible:ring-bordo">
                                            <span class="flex items-center gap-3"><span :class="selectedSize === {{ $size->id }} ? 'border-bordo bg-bordo' : 'border-bordo/25 bg-white'" class="grid h-5 w-5 place-items-center rounded-full border"><span x-show="selectedSize === {{ $size->id }}" class="h-2 w-2 rounded-full bg-white"></span></span><span class="text-sm font-semibold text-ink/75">{{ $size->label }}</span></span>
                                            <strong class="text-sm text-bordo">{{ format_price($size->price) }}</strong>
                                        </button>
                                    @endforeach
                                </div>
                                @if ($product->toppings->isNotEmpty())
                                    <div class="mt-5 border-t border-bordo/10 pt-5">
                                        <div class="flex items-center justify-between gap-3">
                                            <div><p class="text-xs font-bold uppercase tracking-[0.12em] text-bordo">Sumale toppings</p><p class="mt-1 text-xs text-ink/50">Podés elegir uno o varios.</p></div>
                                            <span class="rounded-full bg-white px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.1em] text-ink/50">Opcional</span>
                                        </div>
                                        <div class="mt-4 grid gap-2">
                                            @foreach ($product->toppings as $topping)
                                                <button type="button" @click="toggleTopping({{ $topping->id }})" :aria-pressed="selectedToppings.includes({{ $topping->id }}).toString()" :class="selectedToppings.includes({{ $topping->id }}) ? 'border-bordo bg-blush shadow-[0_0_0_2px_rgba(107,45,60,0.08)]' : 'border-bordo/10 bg-white hover:border-bordo/35'" class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3.5 text-left transition focus-visible:ring-2 focus-visible:ring-bordo">
                                                    <span class="flex items-center gap-3"><span :class="selectedToppings.includes({{ $topping->id }}) ? 'border-bordo bg-bordo text-white' : 'border-bordo/25 bg-white text-transparent'" class="grid h-5 w-5 place-items-center rounded-md border text-xs" aria-hidden="true">✓</span><span class="text-sm font-semibold text-ink/75">{{ $topping->name }}</span></span>
                                                    <strong class="text-sm text-bordo">{{ $topping->price > 0 ? '+ '.format_price($topping->price) : 'Sin cargo' }}</strong>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <div class="mt-5 grid gap-3 sm:grid-cols-[auto_1fr] sm:items-end">
                                    <div><span class="form-label">Cantidad</span><div class="mt-2 flex h-12 items-center rounded-2xl border border-bordo/10 bg-white p-1"><button type="button" @click="detailQuantity = Math.max(1, detailQuantity - 1)" class="grid h-10 w-10 place-items-center rounded-xl text-xl text-bordo transition hover:bg-blush" aria-label="Restar cantidad">−</button><output class="w-10 text-center text-sm font-bold text-ink" x-text="detailQuantity" aria-live="polite"></output><button type="button" @click="detailQuantity = Math.min(50, detailQuantity + 1)" class="grid h-10 w-10 place-items-center rounded-xl text-xl text-bordo transition hover:bg-blush" aria-label="Sumar cantidad">+</button></div></div>
                                    <label class="block"><span class="form-label flex items-center gap-2"><svg class="h-4 w-4 text-rosa-viejo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.5 4v-4h0A2.5 2.5 0 0 1 4 13.5v-8Z"/><path d="M8 8h8M8 11h5"/></svg> Nota <span class="font-normal normal-case tracking-normal text-ink/40">(opcional)</span></span><textarea maxlength="500" rows="2" x-model="detailNote" class="form-input mt-2 min-h-20 resize-none rounded-2xl border-bordo/10 bg-white/80 leading-6 placeholder:text-ink/35" placeholder="Mensaje, colores o algún detalle especial"></textarea></label>
                                </div>
                                <button type="button" @click="openProduct({{ $product->id }}, selectedSize); addSelectedToCart()" :disabled="!selectedSize" class="btn-primary mt-5 w-full justify-center disabled:cursor-not-allowed disabled:opacity-40">Agregar al carrito <span x-show="selectedSize" x-text="`· ${money(unitPrice({ product_id: {{ $product->id }}, product_size_id: selectedSize, topping_ids: selectedToppings }) * detailQuantity)}`"></span> <span aria-hidden="true">+</span></button>
                            </div>
                        </div>
                    </div>

                    <div class="absolute inset-0 grid min-h-[46rem] overflow-hidden rounded-[2rem] bg-crema p-6 shadow-card [backface-visibility:hidden] [transform:rotateY(180deg)] sm:p-8">
                        <div class="mx-auto flex w-full max-w-2xl flex-col">
                            <div class="flex items-start justify-between gap-4 border-b border-bordo/10 pb-5">
                                <div><p class="section-kicker">Para tener en cuenta</p><h2 class="mt-2 font-display text-3xl text-bordo sm:text-4xl">Información del producto</h2></div>
                                <button type="button" @click="infoOpen = false" class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-bordo/15 bg-white text-bordo transition hover:bg-blush" aria-label="Volver al producto">↩</button>
                            </div>
                            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                                @if ($product->ingredients->isNotEmpty())
                                    <div class="rounded-2xl bg-white p-4"><p class="text-[10px] font-bold uppercase tracking-[0.12em] text-bordo">Ingredientes</p><p class="mt-2 text-sm leading-6 text-ink/65">{{ $product->ingredients->pluck('name')->join(' · ') }}</p></div>
                                @endif
                                @if ($product->allergens->isNotEmpty())
                                    <div class="rounded-2xl bg-white p-4"><p class="text-[10px] font-bold uppercase tracking-[0.12em] text-bordo">Alérgenos</p><p class="mt-2 text-sm leading-6 text-ink/65">{{ $product->allergens->pluck('name')->join(' · ') }}</p></div>
                                @endif
                                @if ($product->colors->isNotEmpty())
                                    <div class="rounded-2xl bg-white p-4"><p class="text-[10px] font-bold uppercase tracking-[0.12em] text-bordo">Colores disponibles</p><p class="mt-2 text-sm leading-6 text-ink/65">{{ $product->colors->pluck('name')->join(' · ') }}</p></div>
                                @endif
                                <div class="rounded-2xl bg-white p-4"><p class="text-[10px] font-bold uppercase tracking-[0.12em] text-bordo">Conservación y pedido</p><p class="mt-2 text-sm leading-6 text-ink/65">{{ $product->storage_instructions }}</p><p class="mt-2 text-sm leading-6 text-ink/65">Reservá con al menos {{ $product->lead_time_hours }} horas de anticipación.</p></div>
                            </div>
                            <button type="button" @click="infoOpen = false" class="btn-primary mt-auto w-full justify-center">Volver al producto <span aria-hidden="true">↩</span></button>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
    <x-footer />
@endsection
