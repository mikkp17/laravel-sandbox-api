<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StoreAccessControlTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function storePayload(): array
    {
        return [
            'code' => fake()->unique()->regexify('[A-Z]{3}-[0-9]{3}'),
            'name' => fake()->company(),
            'city' => fake()->city(),
            'timezone' => 'Europe/Copenhagen',
        ];
    }

    public function test_user_store_assignment_relationship_works(): void
    {
        $user = User::factory()->create();
        $firstStore = Store::query()->create($this->storePayload());
        $secondStore = Store::query()->create($this->storePayload());

        $user->stores()->attach([$firstStore->id, $secondStore->id]);

        $this->assertSame(
            [$firstStore->id, $secondStore->id],
            $user->stores()->orderBy('stores.id')->pluck('stores.id')->all(),
        );
    }

    public function test_policy_based_store_access_rejects_unassigned_store_with_403(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'can:view,store'])->get('/api/task-4/stores/{store}', static function (Store $store): array {
            return [
                'data' => [
                    'id' => $store->id,
                ],
            ];
        });

        $user = User::factory()->create();
        $assignedStore = Store::query()->create($this->storePayload());
        $unassignedStore = Store::query()->create($this->storePayload());

        $user->stores()->attach($assignedStore->id);
        $token = $user->createToken('store-access-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/task-4/stores/'.$assignedStore->id)
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/task-4/stores/'.$unassignedStore->id)
            ->assertForbidden();
    }
}
