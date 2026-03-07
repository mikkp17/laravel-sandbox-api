<?php

namespace Tests\Feature;

use App\Models\DailyMetric;
use Database\Seeders\DailyMetricSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DailyMetricSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_daily_metric_seeder_defaults_to_seven_days_from_now(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');
        config()->set('seeding.daily_metrics.days', 7);
        config()->set('seeding.daily_metrics.start_date', null);

        $this->seed();

        $this->assertSame(21, DailyMetric::query()->count());
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 101, 'date' => '2026-01-15']);
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 102, 'date' => '2026-01-12']);
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 103, 'date' => '2026-01-09']);

        $this->assertDatabaseMissing('daily_metrics', ['store_id' => 101, 'date' => '2026-01-08']);
    }

    public function test_daily_metric_seeder_supports_custom_days_and_start_date(): void
    {
        config()->set('seeding.daily_metrics.days', 3);
        config()->set('seeding.daily_metrics.start_date', '2026-02-02');

        $this->seed();

        $this->assertSame(9, DailyMetric::query()->count());
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 101, 'date' => '2026-02-02']);
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 101, 'date' => '2026-02-01']);
        $this->assertDatabaseHas('daily_metrics', ['store_id' => 101, 'date' => '2026-01-31']);
        $this->assertDatabaseMissing('daily_metrics', ['store_id' => 101, 'date' => '2026-01-30']);
    }

    public function test_daily_metric_seeder_restores_expected_values_when_re_run(): void
    {
        config()->set('seeding.daily_metrics.days', 2);
        config()->set('seeding.daily_metrics.start_date', '2026-02-02');

        $this->seed();

        $originalRow = DailyMetric::query()
            ->where('store_id', 101)
            ->whereDate('date', '2026-02-02')
            ->firstOrFail(['footfall', 'transactions', 'revenue_cents', 'conversion_rate', 'avg_basket_value_cents', 'data_status'])
            ->toArray();

        DailyMetric::query()
            ->where('store_id', 101)
            ->whereDate('date', '2026-02-02')
            ->update([
                'footfall' => 1,
                'transactions' => 1,
                'revenue_cents' => 1,
                'conversion_rate' => '0.0001',
                'avg_basket_value_cents' => 1,
                'data_status' => 'partial',
            ]);

        $this->seed(DailyMetricSeeder::class);

        $this->assertSame(6, DailyMetric::query()->count());
        $this->assertDatabaseHas('daily_metrics', [
            'store_id' => 101,
            'date' => '2026-02-02',
            'footfall' => $originalRow['footfall'],
            'transactions' => $originalRow['transactions'],
            'revenue_cents' => $originalRow['revenue_cents'],
            'conversion_rate' => $originalRow['conversion_rate'],
            'avg_basket_value_cents' => $originalRow['avg_basket_value_cents'],
            'data_status' => $originalRow['data_status'],
        ]);
    }
}
