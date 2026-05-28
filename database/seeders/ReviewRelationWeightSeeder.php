<?php

namespace Database\Seeders;

use App\Models\ReviewAssignment;
use App\Models\ReviewRelationWeight;
use Illuminate\Database\Seeder;

class ReviewRelationWeightSeeder extends Seeder
{
    public function run(): void
    {
        $weights = [
            ReviewAssignment::RELATION_MANAGER => 50,
            ReviewAssignment::RELATION_PEER => 30,
            ReviewAssignment::RELATION_SELF => 20,
            ReviewAssignment::RELATION_SUBORDINATE => 0,
            ReviewAssignment::RELATION_OTHER => 0,
        ];

        foreach ($weights as $relation => $weight) {
            ReviewRelationWeight::updateOrCreate(
                ['reviewer_relation' => $relation],
                [
                    'weight' => $weight,
                    'is_active' => true,
                ],
            );
        }
    }
}
