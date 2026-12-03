<div x-show="selectedProduct" x-cloak x-transition.opacity class="product-modal-backdrop fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-ink/55 p-4 pb-32 sm:p-8 sm:pb-36" @keydown.escape.window="closeProduct()" @click.self="closeProduct()" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
    <div x-show="selectedProduct" x-transition class="product-modal my-5 grid w-full max-w-4xl overflow-hidden rounded-[2rem] bg-crema shadow-2xl md:grid-cols-2" @click.stop>
        <div class="relative grid min-h-72 place-items-center bg-blush p-8 md:min-h-full">
            <template x-if="selectedProduct?.image"><img :src="selectedProduct?.image" :alt="selectedProduct?.name" class="absolute inset-0 h-full w-full object-cover"></template>
            <template x-if="!selectedProduct?.image"><span class="relative text-center font-script text-6xl text-bordo/65" x-text="selectedProduct?.name"></span></template>
            <button type="button" @click="closeProduct()" class="absolute right-4 top-4 grid h-10 w-10 place-items-center rounded-full bg-crema/90 text-2xl leading-none text-bordo" aria-label="Cerrar detalle">&times;</button>
        </div>
        <div class="max-h-[75vh] overflow-y-auto p-6 sm:p-9">
            <p class="eyebrow" x-text="selectedProduct?.category"></p>
            <h2 id="product-modal-title" class="mt-2 font-display text-3xl text-bordo" x-text="selectedProduct?.name"></h2>
            <p class="mt-4 text-sm leading-7 text-ink/70" x-text="selectedProduct?.description"></p>
            <div class="mt-6">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-bordo">Elegí el tamaño</p>
                <div class="mt-3 grid gap-2">
                    <template x-for="size in (selectedProduct?.sizes || [])" :key="size.id">
                        <button type="button" @click="selectedSize = size.id; detailQuantity = 1" :class="selectedSize === size.id ? 'border-bordo bg-blush' : 'border-bordo/10 bg-white'" class="flex items-center justify-between rounded-2xl border px-4 py-3 text-left transition"><span class="block text-sm" x-text="size.label"></span><strong class="text-sm text-bordo" x-text="money(size.price)"></strong></button>
                    </template>
                </div>
            </div>
            <div x-show="selectedProduct?.toppings?.length" class="mt-6">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-bordo">Sumale toppings <span class="font-normal normal-case tracking-normal text-ink/40">(opcional)</span></p>
                <div class="mt-3 grid gap-2">
                    <template x-for="topping in (selectedProduct?.toppings || [])" :key="topping.id">
                        <button type="button" @click="toggleTopping(topping.id)" :aria-pressed="selectedToppings.includes(topping.id).toString()" :class="selectedToppings.includes(topping.id) ? 'border-bordo bg-blush' : 'border-bordo/10 bg-white'" class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-left transition focus-visible:ring-2 focus-visible:ring-bordo">
                            <span class="flex items-center gap-3"><span :class="selectedToppings.includes(topping.id) ? 'border-bordo bg-bordo text-white' : 'border-bordo/25 bg-white text-transparent'" class="grid h-5 w-5 place-items-center rounded-md border text-xs" aria-hidden="true">✓</span><span class="text-sm" x-text="topping.name"></span></span>
                            <strong class="text-sm text-bordo" x-text="topping.price > 0 ? `+ ${money(topping.price)}` : 'Sin cargo'"></strong>
                        </button>
                    </template>
                </div>
            </div>
            <div class="mt-6 grid gap-3 sm:grid-cols-[auto_1fr] sm:items-end">
                <div>
                    <span class="form-label">Cantidad</span>
                    <div class="mt-2 flex h-12 items-center rounded-2xl border border-bordo/10 bg-white p-1">
                        <button type="button" @click="detailQuantity = Math.max(1, detailQuantity - 1)" class="grid h-10 w-10 place-items-center rounded-xl text-xl text-bordo transition hover:bg-blush" aria-label="Restar cantidad">−</button>
                        <output class="w-10 text-center text-sm font-bold text-ink" x-text="detailQuantity" aria-live="polite"></output>
                        <button type="button" @click="detailQuantity = Math.min(50, detailQuantity + 1)" class="grid h-10 w-10 place-items-center rounded-xl text-xl text-bordo transition hover:bg-blush" aria-label="Sumar cantidad">+</button>
                    </div>
                </div>
                <label class="block">
                    <span class="form-label flex items-center gap-2"><svg class="h-4 w-4 text-rosa-viejo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.5 4v-4h0A2.5 2.5 0 0 1 4 13.5v-8Z"/><path d="M8 8h8M8 11h5"/></svg> Nota <span class="font-normal normal-case tracking-normal text-ink/40">(opcional)</span></span>
                    <textarea maxlength="500" rows="2" x-model="detailNote" class="form-input mt-2 min-h-20 resize-none rounded-2xl border-bordo/10 bg-white/80 leading-6 placeholder:text-ink/35" placeholder="Mensaje, colores o algún detalle especial"></textarea>
                </label>
            </div>
            <button type="button" @click="addSelectedToCart()" :disabled="!selectedSize || detailQuantity < 1 || detailQuantity > 50" class="btn-primary mt-6 w-full justify-center disabled:cursor-not-allowed disabled:opacity-40">Agregar al carrito <span x-show="detailTotal > 0" x-text="`· ${money(detailTotal)}`"></span> <span aria-hidden="true">+</span></button>
        </div>
    </div>
</div>
