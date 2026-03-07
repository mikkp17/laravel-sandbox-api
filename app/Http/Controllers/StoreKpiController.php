<?php

namespace App\Http\Controllers;

use App\Models\DailyMetric;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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

        $validated = $this->validateQueryParameters($request);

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

    /**
     * @return array{date: string}
     */
    private function validateQueryParameters(Request $request): array
    {
        $validator = Validator::make(
            $request->query(),
            [
                'date' => [
                    'required',
                    'string',
                    'date_format:Y-m-d',
                    static function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! is_string($value) || ! preg_match('/^(\\d{4})-(\\d{2})-(\\d{2})$/', $value, $parts)) {
                            return;
                        }

                        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                            $fail('The '.$attribute.' must match format YYYY-MM-DD.');
                        }
                    },
                ],
            ],
            [
                'date.date_format' => 'The date must match format YYYY-MM-DD.',
            ],
        );

        $validator->after(function ($validator) use ($request): void {
            $unexpectedKeys = array_values(array_diff(array_keys($request->query()), ['date']));

            foreach ($unexpectedKeys as $unexpectedKey) {
                $validator->errors()->add($unexpectedKey, 'The '.$unexpectedKey.' parameter is not allowed.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array{date: string} $validated */
        $validated = $validator->validated();

        return $validated;
    }
}
