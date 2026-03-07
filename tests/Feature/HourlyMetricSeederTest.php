<?php

namespace Tests\Feature;

use App\Models\HourlyMetric;
use Database\Seeders\HourlyMetricSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HourlyMetricSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Reset fake time after each test.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hourly_metric_seeder_defaults_to_seven_days_from_now(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');
        config()->set('seeding.hourly_metrics.days', 7);
        config()->set('seeding.hourly_metrics.start_date', null);

        $this->seed();

        $this->assertSame(504, HourlyMetric::query()->count());
        $this->assertDatabaseHas('hourly_metrics', [
            'store_id' => 101,
            'date' => '2026-01-15',
            'metric' => 'footfall',
            'hour' => 0,
            'value' => 3,
        ]);

        $this->assertDatabaseHas('hourly_metrics', [
            'store_id' => 103,
            'date' => '2026-01-15',
            'metric' => 'footfall',
            'hour' => 3,
            'value' => null,
        ]);

        $this->assertDatabaseHas('hourly_metrics', [
            'store_id' => 102,
            'date' => '2026-01-09',
            'metric' => 'footfall',
            'hour' => 23,
        ]);

        $this->assertDatabaseMissing('hourly_metrics', [
            'store_id' => 101,
            'date' => '2026-01-08',
            'metric' => 'footfall',
            'hour' => 0,
        ]);
    }

    public function test_hourly_metric_seeder_supports_custom_days_and_start_date(): void
    {
        config()->set('seeding.hourly_metrics.days', 2);
        config()->set('seeding.hourly_metrics.start_date', '2026-01-15');

        $this->seed();

        $this->assertSame(144, HourlyMetric::query()->count());
        $this->assertSame(
            [3, 2, 1, 1, 2, 4, 8, 15, 29, 43, 52, 58, 64, 61, 57, 55, 62, 71, 66, 49, 31, 19, 11, 6],
            HourlyMetric::query()
                ->where('store_id', 101)
                ->whereDate('date', '2026-01-15')
                ->where('metric', 'footfall')
                ->orderBy('hour')
                ->pluck('value')
                ->all(),
        );

        $this->assertSame(
            [2, 1, 1, null, null, null, 7, 14, 26, 40, 47, 53, 58, null, 52, 50, 56, 65, 60, 45, 29, 18, 10, 6],
            HourlyMetric::query()
                ->where('store_id', 103)
                ->whereDate('date', '2026-01-15')
                ->where('metric', 'footfall')
                ->orderBy('hour')
                ->pluck('value')
                ->all(),
        );

        $this->assertDatabaseMissing('hourly_metrics', [
            'store_id' => 101,
            'date' => '2026-01-13',
            'metric' => 'footfall',
            'hour' => 0,
        ]);
    }

    public function test_hourly_metric_seeder_restores_expected_values_when_re_run(): void
    {
        config()->set('seeding.hourly_metrics.days', 1);
        config()->set('seeding.hourly_metrics.start_date', '2026-01-15');

        $this->seed();

        $originalValue = HourlyMetric::query()
            ->where('store_id', 101)
            ->whereDate('date', '2026-01-15')
            ->where('metric', 'footfall')
            ->where('hour', 10)
            ->value('value');

        HourlyMetric::query()
            ->where('store_id', 101)
            ->whereDate('date', '2026-01-15')
            ->where('metric', 'footfall')
            ->where('hour', 10)
            ->update(['value' => 999]);

        $this->seed(HourlyMetricSeeder::class);

        $this->assertSame(72, HourlyMetric::query()->count());
        $this->assertDatabaseHas('hourly_metrics', [
            'store_id' => 101,
            'date' => '2026-01-15',
            'metric' => 'footfall',
            'hour' => 10,
            'value' => $originalValue,
        ]);
    }
}
