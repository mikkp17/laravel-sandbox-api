<?php

return [
    'daily_metrics' => [
        'days' => (int) env('DAILY_METRIC_DAYS', 7),
        'start_date' => env('DAILY_METRIC_START_DATE'),
    ],
    'hourly_metrics' => [
        'days' => (int) env('HOURLY_METRIC_DAYS', 7),
        'start_date' => env('HOURLY_METRIC_START_DATE'),
    ],
];
