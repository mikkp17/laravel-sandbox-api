<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class StoreUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $demoUser = User::query()->find(1);

        if ($demoUser === null) {
            throw new RuntimeException('Expected demo user with id 1 to exist before StoreUserSeeder runs.');
        }

        $demoUser->stores()->sync([101, 102, 103]);
    }
}
