@extends('layouts.delicias')

@section('title', 'Tortas personalizadas · Próximamente | Delicias SN')
@section('description', 'Muy pronto vas a poder diseñar tu torta personalizada en Delicias SN. Mientras tanto, mirá todo lo que ya podés encargar.')
@section('robots', 'noindex, follow')

@section('content')
<main class="px-4 pb-20 pt-36 sm:px-6 sm:pb-28 sm:pt-44 lg:px-8">
    <section class="mx-auto flex max-w-2xl flex-col items-center text-center">
        <span class="rounded-full bg-blush px-4 py-2 text-[11px] font-bold uppercase tracking-[0.16em] text-bordo">Próximamente</span>
        <h1 class="mt-6 font-display text-5xl leading-tight tracking-[-0.04em] text-bordo sm:text-6xl">
            Tortas <span class="font-script text-6xl font-normal text-rosa-viejo sm:text-7xl">personalizadas</span>
        </h1>
        <p class="mt-6 max-w-lg text-base leading-7 text-ink/65">
            Estamos terminando de armar todo para que puedas diseñar tu torta a tu gusto. Muy pronto la vas a encontrar acá.
        </p>
        <div class="mt-9 flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row">
            <a href="{{ route('catalog.index') }}" class="btn-primary">Ver lo que ya podés encargar <span aria-hidden="true">→</span></a>
            <a href="{{ route('home') }}" class="btn-secondary">Volver al inicio</a>
        </div>
    </section>
</main>
<x-footer />
@endsection
