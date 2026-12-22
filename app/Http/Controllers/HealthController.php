<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $databaseStatus = 'disconnected';
        $cacheDriver = (string) config('cache.default');
        $cacheStatus = $cacheDriver === 'redis' ? 'disconnected' : 'ok';

        try {
            DB::connection()->getPdo();
            $databaseStatus = 'connected';
        } catch (Throwable) {
            return response()->json([
                'status' => 'error',
                'service' => 'pendekin',
                'database' => $databaseStatus,
                'cache_driver' => $cacheDriver,
                'cache' => $cacheStatus,
            ], 503);
        }

        if ($cacheDriver === 'redis') {
            try {
                Cache::store('redis')->get('pendekin-health-ping');
                $cacheStatus = 'connected';
            } catch (Throwable) {
                return response()->json([
                    'status' => 'error',
                    'service' => 'pendekin',
                    'database' => $databaseStatus,
                    'cache_driver' => $cacheDriver,
                    'cache' => 'disconnected',
                ], 503);
            }
        }

        return response()->json([
            'status' => 'ok',
            'service' => 'pendekin',
            'database' => $databaseStatus,
            'cache_driver' => $cacheDriver,
            'cache' => $cacheStatus,
        ], 200);
    }
}