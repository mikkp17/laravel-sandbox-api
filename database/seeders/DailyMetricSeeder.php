<?php

namespace Database\Seeders;

use App\Models\DailyMetric;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class DailyMetricSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $days = (int) config('seeding.daily_metrics.days', 7);
        if ($days < 1) {
            throw new InvalidArgumentException('DAILY_METRIC_DAYS must be at least 1.');
        }

        $startDate = $this->resolveStartDate();
        $rows = [];
        foreach ($this->dailyMetricTemplates() as $storeId => $template) {
            for ($offset = 0; $offset < $days; $offset++) {
                $date = $startDate->subDays($offset);
                $rows[] = $this->buildMetricRow($storeId, $template, $date, $offset);
            }
        }

        DailyMetric::query()->upsert($rows, ['store_id', 'date'], [
            'footfall',
            'transactions',
            'revenue_cents',
            'conversion_rate',
            'avg_basket_value_cents',
            'data_status',
            'updated_at',
        ]);
    }

    /**
     * @return array<int, array{footfall: int, transactions: int, avg_basket_value_cents: int, data_status: 'complete'|'partial'}>
     */
    private function dailyMetricTemplates(): array
    {
        return [
            101 => [
                'footfall' => 770,
                'transactions' => 193,
                'avg_basket_value_cents' => 23826,
                'data_status' => 'complete',
            ],
            102 => [
                'footfall' => 740,
                'transactions' => 130,
                'avg_basket_value_cents' => 22000,
                'data_status' => 'complete',
            ],
            103 => [
                'footfall' => 640,
                'transactions' => 128,
                'avg_basket_value_cents' => 24200,
                'data_status' => 'partial',
            ],
        ];
    }

    private function resolveStartDate(): CarbonImmutable
    {
        $startDate = config('seeding.daily_metrics.start_date');
        if (! is_string($startDate) || $startDate === '') {
            return CarbonImmutable::now()->startOfDay();
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            throw new InvalidArgumentException('DAILY_METRIC_START_DATE must use Y-m-d format.');
        }

        try {
            return CarbonImmutable::parse($startDate)->startOfDay();
        } catch (\Throwable) {
            throw new InvalidArgumentException('DAILY_METRIC_START_DATE must use Y-m-d format.');
        }
    }

    /**
     * @param  array{footfall: int, transactions: int, avg_basket_value_cents: int, data_status: 'complete'|'partial'}  $template
     * @return array{
     *     store_id: int,
     *     date: string,
     *     footfall: int,
     *     transactions: int,
     *     revenue_cents: int,
     *     conversion_rate: string,
     *     avg_basket_value_cents: int,
     *     data_status: 'complete'|'partial',
     *     created_at: string,
     *     updated_at: string
     * }
     */
    private function buildMetricRow(int $storeId, array $template, CarbonImmutable $date, int $offset): array
    {
        $variationSeed = $storeId + $offset;
        $footfall = max(1, $template['footfall'] + (($variationSeed % 5) - 2) * 18);
        $transactions = max(1, $template['transactions'] + (($variationSeed % 5) - 2) * 7);
        if ($transactions > $footfall) {
            $transactions = $footfall;
        }

        $avgBasketValueCents = max(
            100,
            $template['avg_basket_value_cents'] + (($variationSeed % 7) - 3) * 90,
        );

        return [
            'store_id' => $storeId,
            'date' => $date->format('Y-m-d'),
            'footfall' => $footfall,
            'transactions' => $transactions,
            'revenue_cents' => $transactions * $avgBasketValueCents,
            'conversion_rate' => number_format($transactions / $footfall, 4, '.', ''),
            'avg_basket_value_cents' => $avgBasketValueCents,
            'data_status' => $storeId === 103 && $offset === 0 ? 'partial' : 'complete',
            'created_at' => $date->format('Y-m-d 00:00:00'),
            'updated_at' => $date->format('Y-m-d 00:00:00'),
        ];
    }
}
