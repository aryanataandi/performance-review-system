<?php

namespace Database\Seeders;

use App\Models\Competency;
use App\Models\Question;
use Illuminate\Database\Seeder;

class ReviewTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $competencies = [
            ['name' => 'Communication', 'description' => 'Communicates clearly and effectively with others.'],
            ['name' => 'Collaboration', 'description' => 'Works well with teams and cross-functional partners.'],
            ['name' => 'Ownership', 'description' => 'Takes responsibility for outcomes and commitments.'],
            ['name' => 'Problem Solving', 'description' => 'Analyzes problems and creates practical solutions.'],
            ['name' => 'Leadership', 'description' => 'Guides, supports, and influences others positively.'],
        ];

        $questionTemplates = [
            'Demonstrates {competency} consistently in daily work.',
            'Shows improvement in {competency} over the review period.',
            // 'Applies {competency} when working with cross-functional teams.',
            // 'Communicates decisions related to {competency} clearly.',
            // 'Receives feedback about {competency} constructively.',
            // 'Supports team members through strong {competency}.',
            // 'Handles difficult situations with effective {competency}.',
            // 'Contributes measurable value through {competency}.',
            // 'Acts as a role model for {competency}.',
            // 'Needs further development in {competency}.',
        ];

        foreach ($competencies as $competencyData) {
            $competency = Competency::create($competencyData);

            foreach ($questionTemplates as $template) {
                Question::create([
                    'competency_id' => $competency->id,
                    'question' => str_replace('{competency}', strtolower($competency->name), $template),
                    'type' => Question::TYPE_RATING,
                    'weight' => 1,
                    'is_active' => true,
                ]);
            }
        }
    }
}
