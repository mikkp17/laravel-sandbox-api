<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoresEndpointTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        $token = $user->createToken('stores-endpoint-test-token')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    public function test_stores_returns_assigned_stores_sorted_by_id(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores', $this->authHeadersFor($user))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    [
                        'id' => 101,
                        'code' => 'CEN-001',
                        'name' => 'Central City',
                        'city' => 'Copenhagen',
                        'timezone' => 'Europe/Copenhagen',
                    ],
                    [
                        'id' => 102,
                        'code' => 'CEN-002',
                        'name' => 'Central City Annex',
                        'city' => 'Copenhagen',
                        'timezone' => 'Europe/Copenhagen',
                    ],
                    [
                        'id' => 103,
                        'code' => 'RIV-001',
                        'name' => 'Riverside Mall',
                        'city' => 'Aarhus',
                        'timezone' => 'Europe/Copenhagen',
                    ],
                ],
            ]);
    }

    public function test_stores_returns_unauthorized_when_token_is_missing(): void
    {
        $this->getJson('/api/stores')
            ->assertStatus(401)
            ->assertExactJson([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication token is missing or invalid.',
                    'details' => [],
                ],
            ]);
    }

    public function test_stores_returns_unauthorized_when_token_is_invalid(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ])
            ->getJson('/api/stores')
            ->assertStatus(401)
            ->assertExactJson([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication token is missing or invalid.',
                    'details' => [],
                ],
            ]);
    }

    public function test_stores_rejects_unknown_query_parameters(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/stores?unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Invalid query parameters.')
            ->assertJsonPath('error.details.unexpected.0', 'The unexpected parameter is not allowed.');
    }
}
