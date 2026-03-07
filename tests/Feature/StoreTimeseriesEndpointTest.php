<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTimeseriesEndpointTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        $token = $user->createToken('store-timeseries-endpoint-test-token')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    public function test_timeseries_returns_24_hour_points_and_summary_for_assigned_store(): void
    {
        config()->set('seeding.hourly_metrics.days', 1);
        config()->set('seeding.hourly_metrics.start_date', '2026-01-15');

        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/timeseries?metric=footfall&date=2026-01-15', $this->authHeadersFor($user))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'store' => [
                        'id' => 101,
                        'code' => 'CEN-001',
                        'name' => 'Central City',
                        'timezone' => 'Europe/Copenhagen',
                    ],
                    'metric' => 'footfall',
                    'date' => '2026-01-15',
                    'granularity' => 'hour',
                    'unit' => 'count',
                    'points' => [
                        ['hour' => '00:00', 'value' => 3],
                        ['hour' => '01:00', 'value' => 2],
                        ['hour' => '02:00', 'value' => 1],
                        ['hour' => '03:00', 'value' => 1],
                        ['hour' => '04:00', 'value' => 2],
                        ['hour' => '05:00', 'value' => 4],
                        ['hour' => '06:00', 'value' => 8],
                        ['hour' => '07:00', 'value' => 15],
                        ['hour' => '08:00', 'value' => 29],
                        ['hour' => '09:00', 'value' => 43],
                        ['hour' => '10:00', 'value' => 52],
                        ['hour' => '11:00', 'value' => 58],
                        ['hour' => '12:00', 'value' => 64],
                        ['hour' => '13:00', 'value' => 61],
                        ['hour' => '14:00', 'value' => 57],
                        ['hour' => '15:00', 'value' => 55],
                        ['hour' => '16:00', 'value' => 62],
                        ['hour' => '17:00', 'value' => 71],
                        ['hour' => '18:00', 'value' => 66],
                        ['hour' => '19:00', 'value' => 49],
                        ['hour' => '20:00', 'value' => 31],
                        ['hour' => '21:00', 'value' => 19],
                        ['hour' => '22:00', 'value' => 11],
                        ['hour' => '23:00', 'value' => 6],
                    ],
                    'summary' => [
                        'total' => 770,
                        'missing_hours' => 0,
                    ],
                ],
            ]);
    }

    public function test_timeseries_returns_nulls_and_missing_hour_count_for_partial_data(): void
    {
        config()->set('seeding.hourly_metrics.days', 1);
        config()->set('seeding.hourly_metrics.start_date', '2026-01-15');

        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/103/timeseries?metric=footfall&date=2026-01-15', $this->authHeadersFor($user))
            ->assertOk()
            ->assertJsonPath('data.summary.total', 640)
            ->assertJsonPath('data.summary.missing_hours', 4)
            ->assertJsonPath('data.points.3.hour', '03:00')
            ->assertJsonPath('data.points.3.value', null)
            ->assertJsonPath('data.points.4.hour', '04:00')
            ->assertJsonPath('data.points.4.value', null)
            ->assertJsonPath('data.points.5.hour', '05:00')
            ->assertJsonPath('data.points.5.value', null)
            ->assertJsonPath('data.points.13.hour', '13:00')
            ->assertJsonPath('data.points.13.value', null)
            ->assertJsonCount(24, 'data.points');
    }

    public function test_timeseries_returns_store_not_found_for_unknown_store_id(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/999/timeseries?metric=footfall&date=2026-01-15', $this->authHeadersFor($user))
            ->assertStatus(404)
            ->assertExactJson([
                'error' => [
                    'code' => 'STORE_NOT_FOUND',
                    'message' => 'Store not found.',
                    'details' => [
                        'store_id' => 999,
                    ],
                ],
            ]);
    }

    public function test_timeseries_returns_forbidden_for_unassigned_store(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/104/timeseries?metric=footfall&date=2026-01-15', $this->authHeadersFor($user))
            ->assertStatus(403)
            ->assertExactJson([
                'error' => [
                    'code' => 'FORBIDDEN_STORE_ACCESS',
                    'message' => 'You are not allowed to access this store.',
                    'details' => [
                        'store_id' => 104,
                    ],
                ],
            ]);
    }

    public function test_timeseries_returns_data_not_found_when_series_is_missing(): void
    {
        config()->set('seeding.hourly_metrics.days', 1);
        config()->set('seeding.hourly_metrics.start_date', '2026-01-15');

        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/timeseries?metric=footfall&date=2026-01-14', $this->authHeadersFor($user))
            ->assertStatus(404)
            ->assertExactJson([
                'error' => [
                    'code' => 'DATA_NOT_FOUND',
                    'message' => 'No timeseries data found for the requested store, metric, and date.',
                    'details' => [
                        'store_id' => 101,
                        'metric' => 'footfall',
                        'date' => '2026-01-14',
                    ],
                ],
            ]);
    }

    public function test_timeseries_rejects_invalid_query_parameters(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/timeseries?metric=sales&date=2026-02-30&unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Invalid query parameters.')
            ->assertJsonPath('error.details.metric.0', 'The selected metric is invalid. Allowed: footfall.')
            ->assertJsonPath('error.details.date.0', 'The date must match format YYYY-MM-DD.')
            ->assertJsonPath('error.details.unexpected.0', 'The unexpected parameter is not allowed.');
    }

    public function test_timeseries_checks_store_existence_before_query_validation(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/999/timeseries?unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'STORE_NOT_FOUND');
    }
}
