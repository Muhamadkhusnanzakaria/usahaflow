<?php

namespace App\Http\Controllers;

use App\Support\HealthCheck;
use Illuminate\Http\JsonResponse;

/**
 * Public liveness probe. It only evaluates critical dependencies and returns a
 * minimal body, so an outage cannot leak configuration or infrastructure
 * details to anonymous callers.
 */
class HealthController extends Controller
{
    public function __invoke(HealthCheck $health): JsonResponse
    {
        $healthy = $health->criticalHealthy();

        return response()
            ->json(['status' => $healthy ? 'ok' : 'unavailable'], $healthy ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}
