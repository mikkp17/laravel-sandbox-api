<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKpiRequest;
use App\Models\DailyMetric;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreKpiController extends Controller
{
    /**
     * Return daily KPIs for one store and date.
     */
    public function show(Request $request, int $store): JsonResponse
    {
        $resolvedStore = Store::query()->find($store);

        if (! $resolvedStore instanceof Store) {
            return response()->json([
                'error' => [
                    'code' => 'STORE_NOT_FOUND',
                    'message' => 'Store not found.',
                    'details' => [
                        'store_id' => $store,
                    ],
                ],
            ], 404);
        }

        if ($request->user()->cannot('view', $resolvedStore)) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN_STORE_ACCESS',
                    'message' => 'You are not allowed to access this store.',
                    'details' => [
                        'store_id' => $resolvedStore->id,
                    ],
                ],
            ], 403);
        }

        $validated = StoreKpiRequest::validateQuery($request);

        $dailyMetric = DailyMetric::query()
            ->where('store_id', $resolvedStore->id)
            ->whereDate('date', $validated['date'])
            ->first();

        if (! $dailyMetric instanceof DailyMetric) {
            return response()->json([
                'error' => [
                    'code' => 'DATA_NOT_FOUND',
                    'message' => 'No KPI data found for the requested store and date.',
                    'details' => [
                        'store_id' => $resolvedStore->id,
                        'date' => $validated['date'],
                    ],
                ],
            ], 404);
        }

        return response()->json([
            'data' => [
                'store' => [
                    'id' => $resolvedStore->id,
                    'code' => $resolvedStore->code,
                    'name' => $resolvedStore->name,
                    'timezone' => $resolvedStore->timezone,
                ],
                'date' => $validated['date'],
                'kpis' => [
                    'footfall' => $dailyMetric->footfall,
                    'transactions' => $dailyMetric->transactions,
                    'revenue_cents' => $dailyMetric->revenue_cents,
                    'conversion_rate' => (float) $dailyMetric->conversion_rate,
                    'avg_basket_value_cents' => $dailyMetric->avg_basket_value_cents,
                    'data_status' => $dailyMetric->data_status,
                ],
            ],
        ]);
    }
}
