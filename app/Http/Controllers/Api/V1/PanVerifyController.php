<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiService;
use App\Services\Gateway\GatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * POST /v1/kyc/pan/verify — unified customer endpoint (PRD §9).
 * Returns the CheckYourKYC envelope; the upstream provider identity stays
 * internal (meta.provider = allsandbox).
 */
class PanVerifyController extends Controller
{
    public function __construct(private readonly GatewayService $gateway)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $service = ApiService::where('slug', 'pan-verify')->first();
        if ($service === null) {
            return response()->json([
                'success' => false,
                'request_id' => 'as_req_'.Str::uuid()->toString(),
                'error' => ['code' => 'SERVICE_NOT_FOUND', 'message' => 'This API is not available.'],
                'meta' => GatewayService::META,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'pan' => ['required', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'name_as_per_pan' => ['required', 'string', 'min:3', 'max:128'],
            'date_of_birth' => ['required', 'date_format:d/m/Y'],
            'consent' => ['required', Rule::in([true, false, 'true', 'false', 'Y', 'N', 'y', 'n', 0, 1, '0', '1'])],
            'reason' => ['nullable', 'string', 'max:200'],
        ], [
            'pan.regex' => 'PAN must look like ABCDE1234F.',
            'date_of_birth.date_format' => 'date_of_birth must be formatted dd/mm/yyyy.',
            'consent.in' => 'consent must be true/Y (we store consent proof per RBI data minimisation).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'request_id' => 'as_req_'.Str::uuid()->toString(),
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => implode(' ', $validator->errors()->all()),
                ],
                'meta' => GatewayService::META,
            ], 400);
        }

        $payload = $validator->validated();
        $payload['pan'] = strtoupper(trim($payload['pan']));
        $payload['name_as_per_pan'] = trim($payload['name_as_per_pan']);
        $payload['consent'] = filter_var($payload['consent'], FILTER_VALIDATE_BOOLEAN);
        $payload['reason'] = $payload['reason'] ?? null;

        [$status, $envelope, $headers] = $this->gateway->execute(
            $service,
            $payload,
            $request->attributes->get('gateway_key'),
            $request->attributes->get('gateway_org'),
            $request->ip() ?? 'unknown',
        );

        $headers['X-Request-Id'] = (string) ($envelope['request_id'] ?? '');

        return response()->json($envelope, $status, $headers);
    }
}
