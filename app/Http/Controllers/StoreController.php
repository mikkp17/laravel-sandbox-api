<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIndexRequest;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    /**
     * Return stores assigned to the authenticated user.
     */
    public function index(StoreIndexRequest $request): JsonResponse
    {
        $user = $request->user();

        $stores = Store::query()
            ->select(['id', 'code', 'name', 'city', 'timezone'])
            ->whereHas('users', function (Builder $query) use ($user): void {
                $query->whereKey($user->id);
            })
            ->orderBy('id')
            ->get()
            ->map(static fn (Store $store): array => [
                'id' => $store->id,
                'code' => $store->code,
                'name' => $store->name,
                'city' => $store->city,
                'timezone' => $store->timezone,
            ])
            ->all();

        return response()->json([
            'data' => $stores,
        ]);
    }
}
