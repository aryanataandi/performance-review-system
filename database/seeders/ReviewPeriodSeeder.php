<?php

namespace Database\Seeders;

use App\Models\ReviewPeriod;
use Illuminate\Database\Seeder;

class ReviewPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            [
                'name' => 'Q1 2026 Review',
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'status' => ReviewPeriod::STATUS_CLOSED,
            ],
            [
                'name' => 'Q2 2026 Review',
                'start_date' => '2026-04-01',
                'end_date' => '2026-06-30',
                'status' => ReviewPeriod::STATUS_ACTIVE,
            ],
            [
                'name' => 'Q3 2026 Review',
                'start_date' => '2026-07-01',
                'end_date' => '2026-09-30',
                'status' => ReviewPeriod::STATUS_DRAFT,
            ],
        ];

        foreach ($periods as $period) {
            ReviewPeriod::create($period);
        }
    }
}
