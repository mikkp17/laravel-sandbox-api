<?php

namespace App\Http\Controllers;

use App\Models\HourlyMetric;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreTimeseriesController extends Controller
{
    /**
     * Return one day's hourly timeseries for a single metric.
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

        $rows = HourlyMetric::query()
            ->where('store_id', $resolvedStore->id)
            ->whereDate('date', $validated['date'])
            ->where('metric', $validated['metric'])
            ->orderBy('hour')
            ->get(['hour', 'value']);

        if ($rows->isEmpty()) {
            return response()->json([
                'error' => [
                    'code' => 'DATA_NOT_FOUND',
                    'message' => 'No timeseries data found for the requested store, metric, and date.',
                    'details' => [
                        'store_id' => $resolvedStore->id,
                        'metric' => $validated['metric'],
                        'date' => $validated['date'],
                    ],
                ],
            ], 404);
        }

        /** @var array<int, int|null> $valuesByHour */
        $valuesByHour = $rows
            ->pluck('value', 'hour')
            ->map(static fn (mixed $value): ?int => is_null($value) ? null : (int) $value)
            ->all();

        $points = [];
        $total = 0;
        $missingHours = 0;

        for ($hour = 0; $hour < 24; $hour++) {
            $value = $valuesByHour[$hour] ?? null;
            if ($value === null) {
                $missingHours++;
            } else {
                $total += $value;
            }

            $points[] = [
                'hour' => sprintf('%02d:00', $hour),
                'value' => $value,
            ];
        }

        return response()->json([
            'data' => [
                'store' => [
                    'id' => $resolvedStore->id,
                    'code' => $resolvedStore->code,
                    'name' => $resolvedStore->name,
                    'timezone' => $resolvedStore->timezone,
                ],
                'metric' => $validated['metric'],
                'date' => $validated['date'],
                'granularity' => 'hour',
                'unit' => 'count',
                'points' => $points,
                'summary' => [
                    'total' => $total,
                    'missing_hours' => $missingHours,
                ],
            ],
        ]);
    }

    /**
     * @return array{metric: string, date: string}
     */
    private function validateQueryParameters(Request $request): array
    {
        $validator = Validator::make(
            $request->query(),
            [
                'metric' => ['required', 'string', 'in:footfall'],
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
                'metric.in' => 'The selected metric is invalid. Allowed: footfall.',
                'date.date_format' => 'The date must match format YYYY-MM-DD.',
            ],
        );

        $validator->after(function ($validator) use ($request): void {
            $unexpectedKeys = array_values(array_diff(array_keys($request->query()), ['metric', 'date']));

            foreach ($unexpectedKeys as $unexpectedKey) {
                $validator->errors()->add($unexpectedKey, 'The '.$unexpectedKey.' parameter is not allowed.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array{metric: string, date: string} $validated */
        $validated = $validator->validated();

        return $validated;
    }
}
