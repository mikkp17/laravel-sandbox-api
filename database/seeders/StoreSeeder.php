<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $timestamp = '2026-01-01 00:00:00';

        Store::query()->upsert([
            [
                'id' => 101,
                'code' => 'CEN-001',
                'name' => 'Central City',
                'city' => 'Copenhagen',
                'timezone' => 'Europe/Copenhagen',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'id' => 102,
                'code' => 'CEN-002',
                'name' => 'Central City Annex',
                'city' => 'Copenhagen',
                'timezone' => 'Europe/Copenhagen',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'id' => 103,
                'code' => 'RIV-001',
                'name' => 'Riverside Mall',
                'city' => 'Aarhus',
                'timezone' => 'Europe/Copenhagen',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'id' => 104,
                'code' => 'AIR-001',
                'name' => 'Airport Kiosk',
                'city' => 'Copenhagen',
                'timezone' => 'Europe/Copenhagen',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ], ['id'], ['code', 'name', 'city', 'timezone', 'updated_at']);
    }
}
