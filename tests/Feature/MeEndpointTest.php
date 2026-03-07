<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeEndpointTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function authHeadersFor(User $user): array
    {
        $token = $user->createToken('me-endpoint-test-token')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    public function test_me_returns_authenticated_user_profile_and_assigned_store_ids(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/me', $this->authHeadersFor($user))
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => 1,
                    'name' => 'Demo Analyst',
                    'email' => 'student@example.com',
                    'assigned_store_ids' => [101, 102, 103],
                ],
            ]);
    }

    public function test_me_returns_unauthorized_when_token_is_missing(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertExactJson([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication token is missing or invalid.',
                    'details' => [],
                ],
            ]);
    }

    public function test_me_returns_json_error_without_accept_header(): void
    {
        $response = $this->get('/api/me');

        $response
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('error.code', 'UNAUTHORIZED')
            ->assertJsonPath('error.message', 'Authentication token is missing or invalid.');
    }

    public function test_me_returns_unauthorized_when_token_is_invalid(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ])
            ->getJson('/api/me')
            ->assertStatus(401)
            ->assertExactJson([
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication token is missing or invalid.',
                    'details' => [],
                ],
            ]);
    }

    public function test_me_rejects_unknown_query_parameters(): void
    {
        $this->seed();

        $user = User::query()->findOrFail(1);

        $this->getJson('/api/me?unexpected=value', $this->authHeadersFor($user))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Invalid query parameters.')
            ->assertJsonPath('error.details.unexpected.0', 'The unexpected parameter is not allowed.');
    }
}
