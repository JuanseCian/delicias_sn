@extends('layouts.private')

@section('title', 'Pedidos · Delicias Sn')

@php
    $statusLabels = [
        'pendiente' => 'Pendiente',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];
    $statusStyles = [
        'pendiente' => 'bg-[#FFF1EE] text-[#8A3C2E] ring-[#E9B9AE]',
        'entregado' => 'bg-[#EEF8EF] text-[#315D38] ring-[#B5D8B9]',
        'cancelado' => 'bg-[#F0F1F1] text-[#64747A] ring-[#D5DADC]',
    ];
    $statusDots = [
        'pendiente' => 'bg-[#C9573F]',
        'entregado' => 'bg-[#3F8A4B]',
        'cancelado' => 'bg-[#9AA5AA]',
    ];
    $today = now(config('delicias.timezone'))->startOfDay();
    $resultsLabel = $selectedStatus ? Str::lower($statusLabels[$selectedStatus]).($orders->total() === 1 ? '' : 's') : '';
@endphp

@section('content')
<main class="min-h-screen bg-crema px-4 py-6 text-ink sm:px-6 lg:px-10">
    <div class="mx-auto max-w-5xl" x-data="ordersLiveSearch(@js($filters['q']))">
        <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-[#64747A] hover:text-[#263238]">← Volver al panel</a>
                <h1 class="mt-3 text-3xl font-bold tracking-tight text-[#263238]">Pedidos</h1>
                <p class="mt-1 text-sm text-[#263238]/60">Cada reserva entra como pendiente. Desde acá la marcás como entregada o cancelada.</p>
            </div>
            <a href="{{ route('home') }}" target="_blank" rel="noreferrer" class="rounded-xl bg-[#E9EFF0] px-4 py-2.5 text-center text-sm font-bold text-[#263238] transition hover:bg-[#DCE5E7]">Ver página pública</a>
        </header>

        @if (session('status'))
            <p class="mt-5 rounded-xl bg-[#EEF8EF] px-4 py-3 text-sm font-semibold text-[#315D38]" role="status">{{ session('status') }}</p>
        @endif

        {{-- Buscador en tiempo real: queda fuera de los resultados para no perder el foco al actualizarlos. --}}
        <form method="GET" action="{{ route('private.orders.index') }}" role="search" class="mt-5" @submit.prevent="search()">
            @if ($filters['estado'])
                <input type="hidden" name="estado" value="{{ $filters['estado'] }}">
            @endif
            @if ($filters['fecha'])
                <input type="hidden" name="fecha" value="{{ $filters['fecha'] }}">
            @endif
            <label class="relative block">
                <span class="sr-only">Buscar pedidos</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#64747A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $filters['q'] }}" x-model="query" @input.debounce.300ms="search()" maxlength="80" autocomplete="off" placeholder="Buscar por código, nombre o teléfono" class="w-full rounded-xl border border-[#263238]/12 bg-white py-2.5 pl-10 pr-10 text-sm text-[#263238] shadow-[0_4px_14px_rgba(38,50,56,0.04)] placeholder:text-[#263238]/40 focus:border-[#6B2D3C]/40 focus:outline-none focus:ring-2 focus:ring-[#C98B8B]/30">
                <svg x-show="loading" x-cloak class="absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-[#6B2D3C]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".2"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </label>
        </form>

        <div class="transition-opacity duration-150" :class="loading ? 'opacity-60' : ''">
            <div data-orders-results>
                {{-- Estados --}}
                <nav class="mt-3 flex flex-wrap gap-2" aria-label="Filtrar pedidos por estado">
                    @foreach ($statusTabs as $tab)
                        <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-semibold transition {{ $tab['active'] ? 'border-[#6B2D3C] bg-[#6B2D3C] text-white' : 'border-[#263238]/10 bg-white text-[#263238]/80 hover:border-[#6B2D3C]/30 hover:text-[#6B2D3C]' }}">
                            @if ($tab['status'])
                                <span class="h-2 w-2 rounded-full {{ $tab['active'] ? 'bg-white/85' : $statusDots[$tab['status']] }}" aria-hidden="true"></span>
                            @endif
                            {{ $tab['label'] }}
                            <span class="rounded-full px-1.5 text-xs tabular-nums {{ $tab['active'] ? 'bg-white/20' : 'bg-[#F7F3EF] text-[#263238]/60' }}">{{ $tab['count'] }}</span>
                        </a>
                    @endforeach
                </nav>

                {{-- Próximas fechas con entregas --}}
                @if ($deliveryDates !== [] || $filters['fecha'])
                    <div class="mt-3 flex flex-wrap items-center gap-1.5" role="group" aria-label="Filtrar por fecha de entrega">
                        <span class="mr-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#64747A]">Entregas</span>
                        <a href="{{ route('private.orders.index', array_filter(['estado' => $filters['estado'], 'q' => $filters['q']])) }}" @if (! $filters['fecha']) aria-current="true" @endif class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ ! $filters['fecha'] ? 'bg-[#263238] text-white' : 'bg-white text-[#263238]/70 ring-1 ring-inset ring-[#263238]/10 hover:text-[#6B2D3C]' }}">Todas</a>
                        @foreach ($deliveryDates as $deliveryDate)
                            <a href="{{ $deliveryDate['url'] }}" @if ($deliveryDate['active']) aria-current="true" @endif class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ $deliveryDate['active'] ? 'bg-[#263238] text-white' : 'bg-white text-[#263238]/70 ring-1 ring-inset ring-[#263238]/10 hover:text-[#6B2D3C]' }}">
                                {{ $deliveryDate['label'] }} <span class="tabular-nums {{ $deliveryDate['active'] ? 'text-white/70' : 'text-[#263238]/40' }}">· {{ $deliveryDate['count'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <p class="mt-4 text-xs text-[#263238]/55">
                    @if ($orders->total() > 0)
                        {{ $orders->total() }} {{ $orders->total() === 1 ? 'pedido' : 'pedidos' }} {{ $resultsLabel }}@if ($orders->hasPages()) · mostrando {{ $orders->firstItem() }}–{{ $orders->lastItem() }}@endif · primero las próximas entregas
                    @endif
                </p>

                <div class="mt-2 grid gap-3">
                    @forelse ($orders as $order)
                        @php
                            $isToday = $order->delivery_date->isSameDay($today);
                            $deliveryLabel = $isToday ? 'Hoy' : Str::ucfirst(str_replace('.', '', $order->delivery_date->locale('es')->translatedFormat('D j/m')));
                        @endphp
                        <article class="overflow-hidden rounded-xl border border-[#263238]/10 bg-white shadow-[0_4px_14px_rgba(38,50,56,0.04)]">
                            <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 border-b border-[#263238]/[0.07] px-4 py-2.5">
                                <div class="flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1">
                                    <h2 class="font-mono text-xs font-semibold text-[#263238]/60">{{ $order->code }}</h2>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] ring-1 ring-inset {{ $statusStyles[$order->status] ?? 'bg-[#F0F1F1] text-[#64747A] ring-[#D5DADC]' }}">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</span>
                                    <span class="font-semibold text-[#263238]">{{ $order->customer_name }}</span>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $order->phone) }}" target="_blank" rel="noreferrer" class="text-xs font-medium text-[#6B2D3C] hover:underline">{{ $order->phone }}</a>
                                </div>
                                <p class="flex flex-wrap items-center gap-1.5 text-xs text-[#263238]/65">
                                    <svg class="h-3.5 w-3.5 text-[#64747A]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
                                    <strong class="font-semibold {{ $isToday ? 'text-[#8A3C2E]' : 'text-[#263238]' }}">{{ $deliveryLabel }}</strong>
                                    <span>· {{ $order->time_slot }}</span>
                                    <span class="rounded-full bg-[#F7F3EF] px-2 py-0.5 font-semibold text-[#263238]/70">{{ $order->delivery_type === 'envio' ? 'Envío' : 'Retiro' }}</span>
                                </p>
                            </header>

                            <div class="grid gap-x-6 gap-y-2 px-4 py-2 sm:grid-cols-[1fr_12rem]">
                                <ul class="divide-y divide-[#263238]/[0.06] text-sm">
                                    @foreach ($order->items as $item)
                                        <li class="flex items-baseline justify-between gap-3 py-1.5">
                                            <span class="min-w-0">
                                                <span class="font-semibold tabular-nums text-[#6B2D3C]">{{ $item->quantity }}×</span>
                                                <span class="font-medium text-[#263238]">{{ $item->product->name }}</span>
                                                <span class="text-xs text-[#263238]/55">· {{ $item->optionsLabel() }}</span>
                                                @if ($item->note)
                                                    <span class="mt-0.5 block text-xs italic text-[#263238]/55">“{{ $item->note }}”</span>
                                                @endif
                                            </span>
                                            <span class="shrink-0 tabular-nums text-[#263238]/70">{{ format_price($item->unit_price * $item->quantity) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <dl class="space-y-0.5 self-start rounded-lg bg-[#FBF7F3] px-3 py-2 text-xs text-[#263238]/60">
                                    @if ($order->discount > 0)
                                        <div class="flex justify-between gap-2 text-[#315D38]"><dt>Desc. <span class="font-mono">{{ $order->discount_code }}</span></dt><dd class="tabular-nums">−{{ format_price($order->discount) }}</dd></div>
                                    @endif
                                    <div class="flex justify-between gap-2 text-sm font-bold text-[#6B2D3C]"><dt>Total</dt><dd class="tabular-nums">{{ format_price($order->total) }}</dd></div>
                                    <div class="flex justify-between gap-2"><dt>Seña</dt><dd class="tabular-nums">{{ format_price($order->deposit) }}</dd></div>
                                    <div class="flex justify-between gap-2 font-semibold text-[#263238]/75"><dt>Saldo</dt><dd class="tabular-nums">{{ format_price($order->total - $order->deposit) }}</dd></div>
                                </dl>
                            </div>

                            @if (($order->delivery_type === 'envio' && filled($order->address)) || filled($order->notes))
                                <p class="px-4 pb-2 text-xs text-[#263238]/60">
                                    @if ($order->delivery_type === 'envio' && filled($order->address))
                                        <span class="font-semibold text-[#263238]/75">Dirección:</span> {{ $order->address }}
                                    @endif
                                    @if (filled($order->notes))
                                        @if ($order->delivery_type === 'envio' && filled($order->address)) · @endif
                                        <span class="font-semibold text-[#263238]/75">Notas:</span> {{ $order->notes }}
                                    @endif
                                </p>
                            @endif

                            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-[#263238]/[0.07] bg-[#FCFAF8] px-4 py-2">
                                <div class="text-xs text-[#263238]/60">
                                    @if ($order->status === 'entregado')
                                        @if ($order->review)
                                            <span class="text-[#C68B59]" aria-label="{{ $order->review->rating }} de 5 estrellas">@for ($star = 1; $star <= 5; $star++)<span class="{{ $star <= $order->review->rating ? '' : 'opacity-25' }}">★</span>@endfor</span>
                                            · {{ $order->review->approved ? 'Opinión publicada' : 'Opinión pendiente de aprobar' }}
                                        @else
                                            <a href="{{ $reviewInviteUrls[$order->id] }}" target="_blank" rel="noreferrer" class="font-semibold text-[#1B7F45] hover:underline">Pedir opinión por WhatsApp</a>
                                        @endif
                                    @endif
                                </div>
                                <form action="{{ route('private.orders.update', $order) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="status-{{ $order->id }}" class="sr-only">Estado del pedido</label>
                                    <select id="status-{{ $order->id }}" name="status" class="rounded-lg border border-[#263238]/15 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#263238] focus:border-[#6B2D3C]/40 focus:outline-none focus:ring-2 focus:ring-[#C98B8B]/30">
                                        <option value="pendiente" @selected($order->status === 'pendiente')>Pendiente</option>
                                        <option value="entregado" @selected($order->status === 'entregado')>Entregado</option>
                                        <option value="cancelado" @selected($order->status === 'cancelado')>Cancelado</option>
                                    </select>
                                    <button type="submit" class="rounded-lg bg-[#263238] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#455A64]">Guardar</button>
                                </form>
                            </footer>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-[#263238]/15 bg-white p-8 text-center">
                            <p class="text-sm font-semibold text-[#263238]">
                                @if ($hasListFilters)
                                    No hay pedidos {{ $resultsLabel }} con estos filtros.
                                @elseif ($selectedStatus)
                                    No hay pedidos {{ $resultsLabel }}.
                                @else
                                    Todavía no hay pedidos registrados.
                                @endif
                            </p>
                            @if ($hasListFilters)
                                <a href="{{ route('private.orders.index', array_filter(['estado' => $filters['estado']])) }}" class="mt-2 inline-block text-sm font-semibold text-[#6B2D3C] hover:underline">Limpiar filtros</a>
                            @endif
                        </div>
                    @endforelse
                </div>

                @if ($orders->hasPages())
                    <nav class="mt-5 flex items-center justify-between gap-3" aria-label="Paginación de pedidos">
                        @if ($orders->onFirstPage())
                            <span class="rounded-lg px-3 py-2 text-sm font-semibold text-[#263238]/30">← Anteriores</span>
                        @else
                            <a href="{{ $orders->previousPageUrl() }}" class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-[#263238] shadow-[0_4px_14px_rgba(38,50,56,0.06)] transition hover:bg-[#F7F3EF]">← Anteriores</a>
                        @endif
                        <span class="text-xs text-[#263238]/60">Página {{ $orders->currentPage() }} de {{ $orders->lastPage() }}</span>
                        @if ($orders->hasMorePages())
                            <a href="{{ $orders->nextPageUrl() }}" class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-[#263238] shadow-[0_4px_14px_rgba(38,50,56,0.06)] transition hover:bg-[#F7F3EF]">Siguientes →</a>
                        @else
                            <span class="rounded-lg px-3 py-2 text-sm font-semibold text-[#263238]/30">Siguientes →</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
