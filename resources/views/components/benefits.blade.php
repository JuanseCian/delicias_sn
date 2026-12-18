@php
    $benefits = [
        [
            'title' => 'Hecho con amor',
            'text' => 'Cada torta, box y cookie, en San Nicolás.',
            'shape' => 'rounded-[58%_42%_47%_53%/50%_56%_44%_50%] -rotate-3',
            'icon' => 'whisk',
        ],
        [
            'title' => 'Elegís el día',
            'text' => 'Encargá y reservá tu delicia con una seña del 50%.',
            'shape' => 'rounded-[45%_55%_52%_48%/56%_44%_56%_44%] rotate-2',
            'icon' => 'calendar',
        ],
        [
            'title' => 'Te lo llevamos o lo retirás',
            'text' => 'Enviamos dentro de San Nicolás, o retiros por '.config('delicias.address').'.',
            'shape' => 'rounded-[52%_48%_40%_60%/48%_58%_42%_52%] -rotate-1',
            'icon' => 'box',
        ],
    ];
@endphp

<section class="border-y border-bordo/10 bg-white/55 px-4 py-10 sm:px-6 lg:px-8">
    <div class="mx-auto grid max-w-7xl gap-8 sm:grid-cols-3 sm:gap-5 lg:gap-14">
        @foreach ($benefits as $benefit)
            <div class="love-benefit flex items-start gap-4 reveal" style="transition-delay: {{ $loop->index * 80 }}ms">
                <span class="love-icon grid h-14 w-14 shrink-0 place-items-center bg-blush text-bordo {{ $benefit['shape'] }}" aria-hidden="true">
                    @switch($benefit['icon'])
                        @case('whisk')
                            {{-- Batidor de mano con un poco de harina alrededor --}}
                            <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 19c-6 0-7.5-6-7.5-9.5a7.5 7.5 0 0 1 15 0C23.5 13 22 19 16 19Z"/>
                                <path d="M16 19c-3 0-3.5-6-3.5-9.5S14.2 2 16 2m0 17c3 0 3.5-6 3.5-9.5S17.8 2 16 2m0 0v17"/>
                                <path d="M14.6 19h2.8v7.8a1.4 1.4 0 0 1-2.8 0V19Z" class="text-caramelo" fill="currentColor" stroke="none"/>
                                <circle cx="25.5" cy="21.5" r=".9" class="text-rosa-viejo" fill="currentColor" stroke="none"/>
                                <circle cx="23.6" cy="26.4" r=".7" class="text-rosa-viejo" fill="currentColor" stroke="none"/>
                                <circle cx="6.8" cy="22.8" r=".7" class="text-rosa-viejo" fill="currentColor" stroke="none"/>
                            </svg>
                            @break
                        @case('calendar')
                            {{-- Almanaque con un día marcado a mano --}}
                            <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="5" y="7" width="22" height="20" rx="3.5"/>
                                <path d="M11 4.5v5M21 4.5v5M5 13h22"/>
                                <circle cx="10.5" cy="18" r=".9" fill="currentColor" stroke="none"/>
                                <circle cx="16" cy="18" r=".9" fill="currentColor" stroke="none"/>
                                <circle cx="10.5" cy="22.5" r=".9" fill="currentColor" stroke="none"/>
                                <circle cx="16" cy="22.5" r=".9" fill="currentColor" stroke="none"/>
                                <circle cx="21.5" cy="18.2" r="1.1" class="text-caramelo" fill="currentColor" stroke="none"/>
                                <path d="M18.2 18.6c-.3-2.1 1.4-3.5 3.4-3.4 2 .1 3.3 1.6 3.1 3.3-.2 1.9-1.8 3-3.5 2.9-1.7-.1-2.8-1-3-2.4" class="text-rosa-viejo"/>
                            </svg>
                            @break
                        @case('box')
                            {{-- Caja de torta con moño, lista para salir --}}
                            <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M7 14.5h19v11.8a1.7 1.7 0 0 1-1.7 1.7H8.7A1.7 1.7 0 0 1 7 26.3V14.5Z"/>
                                <rect x="5.5" y="11" width="22" height="3.5" rx="1.2"/>
                                <path d="M16.5 11v17" class="text-rosa-viejo"/>
                                <path d="M16.5 11c-1.6-3.6-6.2-4.6-6.2-1.9 0 1.7 3.5 1.9 6.2 1.9Zm0 0c1.6-3.6 6.2-4.6 6.2-1.9 0 1.7-3.5 1.9-6.2 1.9Z" class="text-rosa-viejo" fill="currentColor" fill-opacity=".25"/>
                                <path d="M1.8 19h2.6M1.2 23h3.2" class="text-caramelo"/>
                            </svg>
                            @break
                    @endswitch
                </span>
                <div>
                    <h3 class="font-display text-xl text-bordo">{{ $benefit['title'] }}</h3>
                    <p class="mt-1 text-sm leading-6 text-ink/60">{{ $benefit['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
