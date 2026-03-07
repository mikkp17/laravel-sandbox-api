<?php

namespace Database\Seeders;

use App\Models\HourlyMetric;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class HourlyMetricSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $days = (int) config('seeding.hourly_metrics.days', 7);
        if ($days < 1) {
            throw new InvalidArgumentException('HOURLY_METRIC_DAYS must be at least 1.');
        }

        $startDate = $this->resolveStartDate();
        $rows = [];
        foreach ($this->hourlyMetricTemplates() as $storeId => $template) {
            for ($offset = 0; $offset < $days; $offset++) {
                $date = $startDate->subDays($offset);
                foreach ($template as $hour => $value) {
                    $rows[] = $this->buildMetricRow($storeId, $date, $hour, $value, $offset);
                }
            }
        }

        HourlyMetric::query()->upsert($rows, ['store_id', 'date', 'metric', 'hour'], [
            'value',
            'updated_at',
        ]);
    }

    /**
     * @return array<int, array<int, int|null>>
     */
    private function hourlyMetricTemplates(): array
    {
        return [
            101 => [3, 2, 1, 1, 2, 4, 8, 15, 29, 43, 52, 58, 64, 61, 57, 55, 62, 71, 66, 49, 31, 19, 11, 6],
            102 => [2, 1, 1, 1, 2, 3, 7, 15, 27, 43, 52, 58, 63, 59, 55, 52, 58, 68, 63, 47, 30, 18, 10, 5],
            103 => [2, 1, 1, null, null, null, 7, 14, 26, 40, 47, 53, 58, null, 52, 50, 56, 65, 60, 45, 29, 18, 10, 6],
        ];
    }

    private function resolveStartDate(): CarbonImmutable
    {
        $startDate = config('seeding.hourly_metrics.start_date');
        if (! is_string($startDate) || $startDate === '') {
            return CarbonImmutable::now()->startOfDay();
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            throw new InvalidArgumentException('HOURLY_METRIC_START_DATE must use Y-m-d format.');
        }

        try {
            return CarbonImmutable::parse($startDate)->startOfDay();
        } catch (\Throwable) {
            throw new InvalidArgumentException('HOURLY_METRIC_START_DATE must use Y-m-d format.');
        }
    }

    private function buildMetricRow(
        int $storeId,
        CarbonImmutable $date,
        int $hour,
        ?int $templateValue,
        int $offset
    ): array {
        $value = $templateValue;
        if ($templateValue !== null && $offset > 0) {
            $variationSeed = $storeId + $hour + $offset;
            $value = max(0, $templateValue + (($variationSeed % 5) - 2) * 2 + $offset);
        }

        $timestamp = $date->setTime($hour, 0);

        return [
            'store_id' => $storeId,
            'date' => $date->format('Y-m-d'),
            'metric' => 'footfall',
            'hour' => $hour,
            'value' => $value,
            'created_at' => $timestamp->format('Y-m-d H:i:s'),
            'updated_at' => $timestamp->format('Y-m-d H:i:s'),
        ];
    }
}
