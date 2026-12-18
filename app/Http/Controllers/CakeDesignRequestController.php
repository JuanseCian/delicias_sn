<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCakeDesignRequest;
use App\Models\CakeDesignRequest;
use App\Services\CakeCustomizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class CakeDesignRequestController extends Controller
{
    public function store(StoreCakeDesignRequest $request, CakeCustomizer $customizer): JsonResponse
    {
        abort_unless(config('delicias.custom_cakes_enabled'), 404);

        $submissionToken = $request->validated('submission_token');

        if ($existingDesign = $this->designForSubmission($submissionToken)) {
            return $this->designResponse($existingDesign, 200);
        }

        $resolved = $customizer->resolve($request->validated('configuration'));

        try {
            $design = CakeDesignRequest::create([
                'submission_token' => $submissionToken,
                'customer_name' => $request->validated('customer_name'),
                'phone' => $request->validated('phone'),
                'prompt' => $request->validated('prompt'),
                'configuration' => $resolved['configuration'],
                'estimated_price' => $resolved['estimated_price'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // El mismo diseño se envió dos veces a la vez: se devuelve la solicitud que ya quedó guardada.
            $existingDesign = $this->designForSubmission($submissionToken) ?? throw $exception;

            return $this->designResponse($existingDesign, 200);
        }

        return $this->designResponse($design, 201);
    }

    private function designForSubmission(?string $submissionToken): ?CakeDesignRequest
    {
        return filled($submissionToken) ? CakeDesignRequest::firstWhere('submission_token', $submissionToken) : null;
    }

    private function designResponse(CakeDesignRequest $design, int $status): JsonResponse
    {
        return response()->json([
            'message' => 'Recibimos tu idea. Te vamos a contactar para confirmar los detalles.',
            'id' => $design->id,
            'estimated_price' => $design->estimated_price,
            'configuration' => $design->configuration,
        ], $status);
    }
}
