<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $timestamp = '2026-01-01 00:00:00';

        User::query()->upsert([
            [
                'id' => 1,
                'name' => 'Demo Analyst',
                'email' => 'student@example.com',
                'password' => '$2y$12$0R7gIDL3J8Pxqx7sB2SNF.wL0GLKFpD4pFFoFlgW6Of.ohD89ms1.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ], ['id'], ['name', 'email', 'password', 'updated_at']);
    }
}
