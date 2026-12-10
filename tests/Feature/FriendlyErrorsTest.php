<?php

use App\Support\FriendlyErrorResponse;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

const UNEXPECTED_ERROR_MESSAGE = 'Ocurrió un error inesperado. Ya quedó registrado; por favor, probá de nuevo en unos minutos.';

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::get('/__pruebas/explota', fn () => throw new RuntimeException('detalle interno secreto'));
        Route::post('/__pruebas/explota', fn () => throw new RuntimeException('detalle interno secreto'));
        Route::post('/__pruebas/expirada', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
        Route::get('/__pruebas/prohibida', fn () => abort(403));
    });
});

test('an unexpected error sends the visitor back to the previous page with a notice', function () {
    $this->seed();

    $response = $this->from(route('faq'))->get('/__pruebas/explota');

    $response->assertRedirect(route('faq'))
        ->assertSessionHas('error', UNEXPECTED_ERROR_MESSAGE);

    $this->get(route('faq'))
        ->assertOk()
        ->assertSee('Algo salió mal')
        ->assertSee(UNEXPECTED_ERROR_MESSAGE);
});

test('a failed form submission goes back with the typed data but never the password', function () {
    $this->from(route('checkout'))
        ->post('/__pruebas/explota', ['customer_name' => 'Ada Lovelace', 'password' => 'secreta'])
        ->assertRedirect(route('checkout'))
        ->assertSessionHas('error', UNEXPECTED_ERROR_MESSAGE)
        ->assertSessionHasInput('customer_name', 'Ada Lovelace')
        ->assertSessionMissing('_old_input.password');
});

test('without a page to go back to, a friendly error page is shown without technical details', function (Closure $request) {
    $response = $request($this);

    $response->assertInternalServerError()
        ->assertViewIs('errors.friendly')
        ->assertSee(UNEXPECTED_ERROR_MESSAGE)
        ->assertDontSee('detalle interno secreto')
        ->assertDontSee('RuntimeException')
        ->assertDontSee('vendor/laravel');
})->with([
    'direct visit' => [fn ($test) => $test->get('/__pruebas/explota')],
    'previous page on another site' => [fn ($test) => $test->get('/__pruebas/explota', ['referer' => 'https://otro-sitio.com/pagina'])],
    'error right after another error' => [fn ($test) => $test->withSession([FriendlyErrorResponse::REDIRECTED_FLAG => true])->from(route('faq'))->get('/__pruebas/explota')],
]);

test('an expired session goes back with a notice to try again', function () {
    $this->from(route('checkout'))
        ->post('/__pruebas/expirada')
        ->assertRedirect(route('checkout'))
        ->assertSessionHas('error', 'La página estuvo abierta mucho tiempo y la sesión expiró. Volvé a intentarlo.');
});

test('a forbidden action goes back with a notice', function () {
    $this->from(route('faq'))
        ->get('/__pruebas/prohibida')
        ->assertRedirect(route('faq'))
        ->assertSessionHas('error', 'No tenés permiso para hacer eso.');
});

test('a failed form in the admin panel shows the notice as an Inertia toast', function () {
    $this->from(route('dashboard'))
        ->post('/__pruebas/explota', [], ['X-Inertia' => 'true'])
        ->assertStatus(303)
        ->assertRedirect(route('dashboard'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => UNEXPECTED_ERROR_MESSAGE]);
});

test('requests that expect JSON get a friendly message without technical details', function () {
    $this->getJson('/__pruebas/explota')
        ->assertInternalServerError()
        ->assertExactJson(['message' => UNEXPECTED_ERROR_MESSAGE]);
});

test('the local environment keeps the detailed error page for debugging', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->from(route('faq'))
        ->get('/__pruebas/explota')
        ->assertInternalServerError();
});
