<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MockEnrichmentController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $forcedMode = $request->string('mode')->toString();
        $roll = random_int(1, 100);

        if ($forcedMode === 'timeout' || $roll <= 5) {
            sleep(10);
        }

        if ($forcedMode === 'error' || ($roll > 5 && $roll <= 15)) {
            return response()->json([
                'message' => 'Temporary enrichment failure',
            ], 500);
        }

        if ($forcedMode === 'rate_limited' || ($roll > 15 && $roll <= 20)) {
            return response()->json([
                'message' => 'Rate limit exceeded',
            ], 429);
        }

        return response()->json([
            'profile' => [
                'risk_band' => ['low', 'medium', 'high'][random_int(0, 2)],
                'region' => fake()->randomElement(['us-east', 'us-west', 'eu-central']),
            ],
            'signals' => [
                'historical_success_rate' => random_int(30, 99),
                'priority_candidate' => (bool) random_int(0, 1),
            ],
            'fallback' => false,
        ]);
    }
}
