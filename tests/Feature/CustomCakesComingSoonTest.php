<?php

use App\Models\CakeDesignRequest;
use App\Models\CustomizerOption;

test('custom cakes show a coming soon page instead of the designer', function () {
    $this->seed();

    $this->get(route('personalized'))
        ->assertOk()
        ->assertViewIs('personalizadas-proximamente')
        ->assertSee('Próximamente')
        ->assertSee(route('catalog.index'), false)
        ->assertDontSee('data-cake-designer', false);
});

test('custom cake requests and ideas are not accepted while they are coming soon', function () {
    $this->seed();

    $this->postJson(route('custom-design-requests.store'), [
        'configuration' => [
            'size_id' => CustomizerOption::where('kind', 'size')->firstOrFail()->id,
            'coverage_id' => CustomizerOption::where('kind', 'coverage')->firstOrFail()->id,
            'color_ids' => [CustomizerOption::where('kind', 'color')->firstOrFail()->id],
        ],
    ])->assertNotFound();

    $this->postJson(route('custom-design-ideas.store'), ['prompt' => 'Una torta de unicornio'])->assertNotFound();

    expect(CakeDesignRequest::count())->toBe(0);
});

test('custom cakes are left out of the footer and the sitemap', function () {
    $this->seed();

    $this->get(route('faq'))
        ->assertOk()
        ->assertDontSee('Tortas personalizadas')
        ->assertDontSee('href="'.route('personalized').'"', false);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertDontSee('/personalizadas');
});

test('the sitemap lists custom cakes again once they are enabled', function () {
    config(['delicias.custom_cakes_enabled' => true]);
    $this->seed();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee('/personalizadas');
});

test('an order cannot be sent by WhatsApp before the receipt exists', function (string $routeName) {
    $this->seed();

    $this->get(route($routeName))
        ->assertOk()
        ->assertDontSee('Encargar por WhatsApp')
        ->assertDontSee('Seguir por WhatsApp')
        ->assertDontSee('whatsappUrl()', false)
        ->assertDontSee('openWhatsApp()', false);
})->with([
    'home with the cart' => ['home'],
    'checkout' => ['checkout'],
]);
