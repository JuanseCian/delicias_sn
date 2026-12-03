@extends('layouts.private')

@section('title', 'Descuentos · Delicias Sn')

@php
    $inputClass = 'mt-1 block w-full rounded-xl border border-[#263238]/15 bg-[#FBF5EE] px-3 py-2.5 text-sm';
    $labelClass = 'text-xs font-bold uppercase tracking-[0.1em] text-[#64747A]';
    $errorClass = 'mt-1 block text-xs font-semibold text-[#A85C22]';
@endphp

@section('content')
<main class="min-h-screen bg-crema px-4 py-6 text-ink sm:px-6 lg:px-10">
    <div class="mx-auto max-w-5xl">
        <header>
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#64747A] hover:text-[#263238]">← Volver al panel</a>
            <p class="mt-5 text-xs font-bold tracking-[0.14em] text-[#64747A] uppercase">Compras especiales</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#263238] sm:text-4xl">Códigos de descuento</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-[#263238]/60">Creá códigos para eventos, clientes frecuentes o pedidos grandes. Tus clientes los escriben al reservar y el descuento se aplica al total y a la seña.</p>
        </header>
        @if (session('status'))<p class="mt-6 rounded-xl bg-[#EEF8EF] px-4 py-3 text-sm font-semibold text-[#315D38]" role="status">{{ session('status') }}</p>@endif

        <section class="mt-6 rounded-[1.5rem] border border-[#263238]/10 bg-white p-6 shadow-[0_8px_24px_rgba(38,50,56,0.06)] sm:p-8" x-data="{ type: @js(old('type', \App\Models\DiscountCode::TYPE_PERCENTAGE)) }">
            <h2 class="text-xl font-bold text-[#263238]">Nuevo código</h2>
            <form action="{{ route('private.discount-codes.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-6">
                @csrf
                <label class="block sm:col-span-2">
                    <span class="{{ $labelClass }}">Código</span>
                    <input name="code" value="{{ old('code') }}" required maxlength="40" class="{{ $inputClass }} uppercase" placeholder="Ej: CUMPLE15" autocomplete="off">
                    @error('code')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>
                <label class="block sm:col-span-4">
                    <span class="{{ $labelClass }}">Descripción interna <span class="font-normal normal-case text-[#64747A]/70">(opcional)</span></span>
                    <input name="description" value="{{ old('description') }}" maxlength="160" class="{{ $inputClass }}" placeholder="Ej: Mesa dulce del cumple de Sofía">
                    @error('description')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>

                <fieldset class="sm:col-span-3">
                    <legend class="{{ $labelClass }}">Tipo de descuento</legend>
                    <div class="mt-1 grid grid-cols-2 gap-2">
                        <label class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-sm font-semibold transition" :class="type === '{{ \App\Models\DiscountCode::TYPE_PERCENTAGE }}' ? 'border-[#6B2D3C] bg-[#6B2D3C] text-white' : 'border-[#263238]/15 bg-[#FBF5EE] text-[#263238]'">
                            <input type="radio" name="type" value="{{ \App\Models\DiscountCode::TYPE_PERCENTAGE }}" x-model="type" class="sr-only">Porcentaje (%)
                        </label>
                        <label class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-sm font-semibold transition" :class="type === '{{ \App\Models\DiscountCode::TYPE_FIXED }}' ? 'border-[#6B2D3C] bg-[#6B2D3C] text-white' : 'border-[#263238]/15 bg-[#FBF5EE] text-[#263238]'">
                            <input type="radio" name="type" value="{{ \App\Models\DiscountCode::TYPE_FIXED }}" x-model="type" class="sr-only">Monto fijo ($)
                        </label>
                    </div>
                    @error('type')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </fieldset>
                <label class="block sm:col-span-3">
                    <span class="{{ $labelClass }}" x-text="type === '{{ \App\Models\DiscountCode::TYPE_PERCENTAGE }}' ? 'Porcentaje a descontar' : 'Monto a descontar ($)'">Valor</span>
                    <input name="value" value="{{ old('value') }}" required type="number" min="1" :max="type === '{{ \App\Models\DiscountCode::TYPE_PERCENTAGE }}' ? 100 : null" class="{{ $inputClass }}" :placeholder="type === '{{ \App\Models\DiscountCode::TYPE_PERCENTAGE }}' ? 'Ej: 10' : 'Ej: 5000'">
                    @error('value')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>

                <label class="block sm:col-span-3">
                    <span class="{{ $labelClass }}">Compra mínima ($) <span class="font-normal normal-case text-[#64747A]/70">(opcional)</span></span>
                    <input name="minimum_subtotal" value="{{ old('minimum_subtotal') }}" type="number" min="0" class="{{ $inputClass }}" placeholder="Sin mínimo">
                    @error('minimum_subtotal')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>
                <label class="block sm:col-span-3">
                    <span class="{{ $labelClass }}">Usos máximos <span class="font-normal normal-case text-[#64747A]/70">(opcional)</span></span>
                    <input name="max_uses" value="{{ old('max_uses') }}" type="number" min="1" class="{{ $inputClass }}" placeholder="Ilimitado">
                    @error('max_uses')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>

                <label class="block sm:col-span-3">
                    <span class="{{ $labelClass }}">Válido desde <span class="font-normal normal-case text-[#64747A]/70">(opcional)</span></span>
                    <input name="starts_on" value="{{ old('starts_on') }}" type="date" class="{{ $inputClass }}">
                    @error('starts_on')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>
                <label class="block sm:col-span-3">
                    <span class="{{ $labelClass }}">Válido hasta <span class="font-normal normal-case text-[#64747A]/70">(opcional)</span></span>
                    <input name="ends_on" value="{{ old('ends_on') }}" type="date" class="{{ $inputClass }}">
                    @error('ends_on')<span class="{{ $errorClass }}">{{ $message }}</span>@enderror
                </label>

                <div class="sm:col-span-6">
                    <button type="submit" class="rounded-xl bg-[#6B2D3C] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#3B2A2A]">+ Crear código</button>
                </div>
            </form>
        </section>

        <section class="mt-6 space-y-3">
            @forelse ($discountCodes as $discountCode)
                @php
                    $availability = $discountCode->rejectionReasonFor(PHP_INT_MAX, $discountCode->redemptions_count);
                    $conditions = array_filter([
                        $discountCode->minimum_subtotal > 0 ? 'Compra mínima '.format_price($discountCode->minimum_subtotal) : null,
                        $discountCode->starts_on ? 'Desde '.$discountCode->starts_on->format('d/m/Y') : null,
                        $discountCode->ends_on ? 'Hasta '.$discountCode->ends_on->format('d/m/Y') : null,
                    ]);
                @endphp
                <article class="rounded-[1.5rem] border border-[#263238]/10 bg-white p-5 shadow-[0_8px_24px_rgba(38,50,56,0.06)]">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-mono text-lg font-bold tracking-wide text-[#263238]">{{ $discountCode->code }}</h3>
                                <span class="rounded-full bg-[#F5F1EC] px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.1em] text-[#6B2D3C]">{{ $discountCode->label() }}</span>
                                <span class="rounded-full px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.1em] {{ $availability === null ? 'bg-[#EEF8EF] text-[#315D38]' : 'bg-[#F0F1F1] text-[#64747A]' }}">
                                    {{ $availability === null ? 'Disponible' : (! $discountCode->active ? 'Pausado' : 'No disponible') }}
                                </span>
                            </div>
                            @if ($discountCode->description)<p class="mt-2 text-sm text-[#263238]/70">{{ $discountCode->description }}</p>@endif
                            <p class="mt-2 text-xs text-[#263238]/55">
                                {{ $discountCode->redemptions_count }}{{ $discountCode->max_uses ? ' de '.$discountCode->max_uses : '' }} {{ $discountCode->redemptions_count === 1 ? 'uso' : 'usos' }}
                                · {{ format_price((int) $discountCode->discounted_total) }} descontados
                                @foreach ($conditions as $condition) · {{ $condition }}@endforeach
                            </p>
                            @if ($availability !== null && $discountCode->active)<p class="mt-1 text-xs font-semibold text-[#A85C22]">{{ $availability }}</p>@endif
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <form action="{{ route('private.discount-codes.update', $discountCode) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-xl bg-[#E9EFF0] px-4 py-2.5 text-sm font-bold text-[#263238]">{{ $discountCode->active ? 'Pausar' : 'Activar' }}</button>
                            </form>
                            @if ($discountCode->orders_count === 0)
                                <form action="{{ route('private.discount-codes.destroy', $discountCode) }}" method="POST" onsubmit="return confirm('¿Eliminar el código {{ $discountCode->code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-[#A85C22] transition hover:bg-[#FFF1EE]">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-[1.5rem] border border-dashed border-[#263238]/15 bg-white p-8 text-center text-sm text-[#263238]/55">Todavía no creaste códigos de descuento.</div>
            @endforelse
        </section>
    </div>
</main>
@endsection
