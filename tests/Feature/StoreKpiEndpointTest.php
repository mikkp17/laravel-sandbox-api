<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreKpiEndpointTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        $token = $user->createToken('store-kpi-endpoint-test-token')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    public function test_kpis_returns_daily_kpi_payload_for_assigned_store(): void
    {
        config()->set('seeding.daily_metrics.days', 2);
        config()->set('seeding.daily_metrics.start_date', '2026-01-16');

        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/kpis?date=2026-01-15', $this->authHeadersFor($user))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'store' => [
                        'id' => 101,
                        'code' => 'CEN-001',
                        'name' => 'Central City',
                        'timezone' => 'Europe/Copenhagen',
                    ],
                    'date' => '2026-01-15',
                    'kpis' => [
                        'footfall' => 770,
                        'transactions' => 193,
                        'revenue_cents' => 4615788,
                        'conversion_rate' => 0.2506,
                        'avg_basket_value_cents' => 23916,
                        'data_status' => 'complete',
                    ],
                ],
            ]);
    }

    public function test_kpis_returns_store_not_found_for_unknown_store_id(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/999/kpis?date=2026-01-15', $this->authHeadersFor($user))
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

    public function test_kpis_returns_forbidden_for_unassigned_store(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/104/kpis?date=2026-01-15', $this->authHeadersFor($user))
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

    public function test_kpis_returns_data_not_found_when_daily_metric_is_missing(): void
    {
        config()->set('seeding.daily_metrics.days', 1);
        config()->set('seeding.daily_metrics.start_date', '2026-01-15');

        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/kpis?date=2026-01-14', $this->authHeadersFor($user))
            ->assertStatus(404)
            ->assertExactJson([
                'error' => [
                    'code' => 'DATA_NOT_FOUND',
                    'message' => 'No KPI data found for the requested store and date.',
                    'details' => [
                        'store_id' => 101,
                        'date' => '2026-01-14',
                    ],
                ],
            ]);
    }

    public function test_kpis_rejects_invalid_query_parameters(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/101/kpis?date=2026-02-30&unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Invalid query parameters.')
            ->assertJsonPath('error.details.date.0', 'The date must match format YYYY-MM-DD.')
            ->assertJsonPath('error.details.unexpected.0', 'The unexpected parameter is not allowed.');
    }

    public function test_kpis_checks_store_existence_before_query_validation(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores/999/kpis?unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'STORE_NOT_FOUND');
    }
}
