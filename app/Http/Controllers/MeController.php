<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeRequest;
use Illuminate\Http\JsonResponse;

class MeController extends Controller
{
    /**
     * Return the authenticated user's profile.
     */
    public function show(MeRequest $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'assigned_store_ids' => $user->stores()
                    ->orderBy('stores.id')
                    ->pluck('stores.id')
                    ->all(),
            ],
        ]);
    }
}
