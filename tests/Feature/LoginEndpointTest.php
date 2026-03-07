<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class LoginEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_user_payload_for_valid_credentials(): void
    {
        $this->seed();

        $response = $this->postJson('/api/login', [
            'email' => 'student@example.com',
            'password' => 'password123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', 1)
            ->assertJsonPath('data.user.name', 'Demo Analyst')
            ->assertJsonPath('data.user.email', 'student@example.com')
            ->assertJsonPath('data.user.assigned_store_ids', [101, 102, 103]);

        $this->assertIsString($response->json('data.token'));
        $this->assertNotSame('', $response->json('data.token'));
        $this->assertSame(1, PersonalAccessToken::query()->count());
    }

    public function test_login_returns_invalid_credentials_error_for_wrong_password(): void
    {
        $this->seed();

        $this->postJson('/api/login', [
            'email' => 'student@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(401)
            ->assertExactJson([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'Email or password is incorrect.',
                    'details' => [],
                ],
            ]);
    }

    public function test_login_returns_validation_error_for_invalid_body_and_unknown_key(): void
    {
        $this->postJson('/api/login', [
            'email' => 'not-an-email',
            'unexpected' => 'value',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Invalid request body.')
            ->assertJsonPath('error.details.email.0', 'The email field must be a valid email address.')
            ->assertJsonPath('error.details.password.0', 'The password field is required.')
            ->assertJsonPath('error.details.unexpected.0', 'The unexpected parameter is not allowed.');
    }
}
