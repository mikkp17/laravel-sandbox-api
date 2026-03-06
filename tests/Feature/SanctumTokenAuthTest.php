<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SanctumTokenAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_route_requires_valid_sanctum_token(): void
    {
        Route::middleware('auth:sanctum')->get('/api/task-2-protected', static function (): array {
            return ['data' => ['ok' => true]];
        });

        $this->getJson('/api/task-2-protected')->assertUnauthorized();
        $this->withToken('not-a-real-token')->getJson('/api/task-2-protected')->assertUnauthorized();
    }

    public function test_user_can_create_a_personal_access_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('task-2-login-token');

        $this->assertIsString($token->plainTextToken);
        $this->assertNotSame('', $token->plainTextToken);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'task-2-login-token',
        ]);
    }
}
