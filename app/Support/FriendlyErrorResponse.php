<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Reemplaza las pantallas de error de Laravel por un aviso amigable.
 *
 * Siempre que se puede, devuelve al usuario a la página donde estaba con un cartel;
 * si no hay a dónde volver, muestra una página de error propia sin detalles técnicos.
 * La excepción ya quedó registrada en el log antes de llegar acá.
 */
class FriendlyErrorResponse
{
    /** Marca que evita volver a redirigir si la página anterior también falla. */
    public const REDIRECTED_FLAG = 'friendly_error_redirected';

    /** @var list<string> */
    private const NEVER_FLASHED_INPUT = ['password', 'password_confirmation', 'current_password', '_token'];

    public function __invoke(Response $response, Throwable $exception, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (app()->environment('local') || $status < 400 || $status === Response::HTTP_NOT_FOUND) {
            return $response;
        }

        if ($request->expectsJson()) {
            return $this->jsonResponse($response, $status);
        }

        $message = $this->messageFor($status);
        $previousUrl = $this->previousUrl($request);

        if ($previousUrl === null) {
            return response()->view('errors.friendly', ['message' => $message], $status);
        }

        $request->session()->flash(self::REDIRECTED_FLAG, true);

        if ($request->header('X-Inertia')) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

            return redirect()->to($previousUrl, Response::HTTP_SEE_OTHER);
        }

        $redirect = redirect()->to($previousUrl)->with('error', $message);

        if (! $request->isMethod('GET')) {
            $redirect->withInput(Arr::except($request->input(), self::NEVER_FLASHED_INPUT));
        }

        return $redirect;
    }

    public function messageFor(int $status): string
    {
        return match ($status) {
            Response::HTTP_FORBIDDEN => 'No tenés permiso para hacer eso.',
            Response::HTTP_REQUEST_ENTITY_TOO_LARGE => 'El archivo es demasiado pesado. Probá con uno más liviano.',
            419 => 'La página estuvo abierta mucho tiempo y la sesión expiró. Volvé a intentarlo.',
            Response::HTTP_TOO_MANY_REQUESTS => 'Hiciste muchos intentos seguidos. Esperá un minuto y volvé a probar.',
            Response::HTTP_SERVICE_UNAVAILABLE => 'Estamos haciendo mejoras en la página. Volvé en unos minutos.',
            default => $status >= 500
                ? 'Ocurrió un error inesperado. Ya quedó registrado; por favor, probá de nuevo en unos minutos.'
                : 'No pudimos completar esa acción. Por favor, volvé a intentarlo.',
        };
    }

    /**
     * Los 4xx de JSON (validaciones, límites) ya traen su propio mensaje para el frontend;
     * solo se reemplazan los errores del servidor y la sesión expirada.
     */
    private function jsonResponse(Response $response, int $status): Response
    {
        if ($status < 500 && $status !== 419) {
            return $response;
        }

        return response()->json(['message' => $this->messageFor($status)], $status);
    }

    /**
     * Página del mismo sitio a la que se puede volver, o null si volver no es seguro
     * (sin sesión, sin página anterior, la misma página que falló o un error justo después de otro).
     */
    private function previousUrl(Request $request): ?string
    {
        if (! $request->hasSession() || ! $request->session()->isStarted() || $request->session()->get(self::REDIRECTED_FLAG)) {
            return null;
        }

        $previousUrl = $request->headers->get('referer') ?: $request->session()->previousUrl();

        if (! is_string($previousUrl) || $previousUrl === $request->fullUrl() || parse_url($previousUrl, PHP_URL_HOST) !== $request->getHost()) {
            return null;
        }

        return $previousUrl;
    }
}
